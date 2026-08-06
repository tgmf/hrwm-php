<?php
// classes/AnalyticsReporter.php

class AnalyticsReporter
{
    private $objData;
    private $objAnalyticsModule;
    private $objBots;
    private $objTGbot;
    private $objScenarios;
    private $objVariableManager;
    private $objMessageSender;
    private $config;

    public function __construct(
        $config,
        $objData,
        $objAnalyticsModule,
        $objBots,
        $objTGbot,
        $objScenarios,
        $objVariableManager,
        $objMessageSender
    ) {
        $this->config             = $config;
        $this->objData            = $objData;
        $this->objAnalyticsModule = $objAnalyticsModule;
        $this->objBots            = $objBots;
        $this->objTGbot           = $objTGbot;
        $this->objScenarios       = $objScenarios;
        $this->objVariableManager = $objVariableManager;
        $this->objMessageSender   = $objMessageSender;
    }

    /**
     * Main entry point — called by cron per bot.
     * Loops all analytics blocks for the bot, renders each template, posts/updates.
     *
     * @param string $bot_token  Telegram bot token
     * @param int    $id_bot     Bot ID
     */
    public function generateAnalyticsReport(string $bot_token, int $id_bot): void
    {
        $blocks = $this->objAnalyticsModule->getAnalyticsBlocksForBot($id_bot);

        if (empty($blocks)) {
            logEvent('[AnalyticsReporter] No analytics blocks found', ['id_bot' => $id_bot], 'WARNING');
            return;
        }

        foreach ($blocks as $block) {
            try {
                $id_scenario  = $block['id_scenario'];
                $settings = $this->objScenarios->getSettings($id_scenario);
                $destinations = ReportingHelper::parseDestinations($block['destinations'] ?: $settings['destinations'] ?? '', $settings);

                if (empty($destinations)) {
                    logEvent('[AnalyticsReporter] No destinations resolved', [
                        'id_bot'    => $id_bot,
                        'state_key' => $block['state_key'],
                    ], 'WARNING');
                    continue;
                }

                $render_context = ['id_scenario' => $id_scenario, 'id_bot' => $id_bot];
                $rendered_text = $this->objVariableManager->replaceVarsInText(
                    ['message_text' => $block['template_text'], 'block_tags' => null],
                    null,
                    $render_context,
                    null,
                    null
                );

                $message_type = !empty($block['id_template'])
                    ? 'analytics_' . $block['id_template'] . '_' . $id_scenario
                    : 'analytics_anon_' . $block['state_key'];

                foreach ($destinations as $dest) {
                    $this->postOrUpdateMessage(
                        $bot_token,
                        $id_bot,
                        $dest['chat_id'],
                        $message_type,
                        $rendered_text,
                        $dest['thread_id']
                    );
                }
            } catch (Exception $e) {
                logEvent('[AnalyticsReporter] Error processing block', [
                    'state_key' => $block['state_key'],
                    'error'     => $e->getMessage(),
                ], 'ERROR');
            }
        }
    }

    /**
     * Posts a new pinned message or edits the existing one.
     * Cleans up stale DB record if message was deleted in Telegram.
     */
    private function postOrUpdateMessage(
        string $bot_token,
        int $id_bot,
        string $group_chat_id,
        string $message_type,
        string $text,
        ?int $thread_id = null
    ): void {
        $options = ['parse_mode' => 'HTML', 'disable_web_page_preview' => true];
        if (!empty($thread_id)) {
            $options['message_thread_id'] = (int)$thread_id;
        }

        $result     = $this->objData->Query(
            'SELECT message_id FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ? LIMIT 1',
            [$group_chat_id, $message_type, $thread_id],
            false,
            true
        );
        $message_id = is_array($result) && isset($result['message_id']) ? $result['message_id'] : null;

        if ($message_id) {
            if (!$this->objMessageSender->claimRateSlot($id_bot, $this->objData, 5)) {
                logEvent('[AnalyticsReporter] Rate limit deadline exceeded, skipping edit', [
                    'id_bot'       => $id_bot,
                    'message_type' => $message_type,
                ], 'ERROR');
                return;
            }
            $this->objMessageSender->cleanRateLog($id_bot, $this->objData);

            $update = $this->objTGbot->editMessageText($bot_token, $group_chat_id, $message_id, $text, null, $options);

            if (isset($update['ok']) && $update['ok'] === false) {
                $desc = $update['description'] ?? '';
                if (strpos($desc, 'message to edit not found') !== false || strpos($desc, 'message not found') !== false) {
                    // Message was deleted in Telegram, clean up DB record and proceed to send a new message
                    $this->objData->Query(
                        'DELETE FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ?',
                        [$group_chat_id, $message_type, $thread_id],
                        false,
                        false
                    );
                    $message_id = null;
                } else {
                    // Some other error occurred, log and skip
                    logEvent('[AnalyticsReporter] editMessageText failed', [
                        'id_bot'      => $id_bot,
                        'description' => $desc,
                    ], 'ERROR');
                    return;
                }
            } else {
                // Update was successful, update last_updated timestamp
                $this->objData->Query(
                    'UPDATE bot_pinned_messages SET last_updated = NOW() WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ?',
                    [$group_chat_id, $message_type, $thread_id],
                    false, false
                );
                return;
            }
        }

        // Send new message
        if (!$this->objMessageSender->claimRateSlot($id_bot, $this->objData, 5)) {
            logEvent('[AnalyticsReporter] Rate limit deadline exceeded, skipping send', [
                'id_bot'       => $id_bot,
                'message_type' => $message_type,
            ], 'ERROR');
            return;
        }
        $this->objMessageSender->cleanRateLog($id_bot, $this->objData);

        $response = $this->objTGbot->sendMessage($bot_token, $group_chat_id, $text, null, $options);

        if (isset($response['ok']) && $response['ok'] === true) {
            $insert_rows = $this->objData->Query(
                'INSERT INTO bot_pinned_messages (group_chat_id, thread_id, message_type, message_id) VALUES (?, ?, ?, ?)',
                [$group_chat_id, $thread_id, $message_type, $response['result']['message_id']],
                false,
                false
            );
            if ($insert_rows === false) {
                logEvent('[AnalyticsReporter] Failed to insert pinned message record', [
                    'group_chat_id' => $group_chat_id,
                    'message_type'  => $message_type,
                    'thread_id'     => $thread_id,
                ], 'ERROR');
            }
        } else {
            logEvent('[AnalyticsReporter] sendMessage failed', [
                'id_bot'   => $id_bot,
                'response' => $response,
            ], 'ERROR');
        }
    }
}
