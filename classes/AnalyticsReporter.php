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

        logEvent('[AnalyticsReporter] getAnalyticsBlocksForBot result', ['id_bot' => $id_bot, 'blocks_count' => count($blocks)], 'INFO');

        if (empty($blocks)) {
            logEvent('[AnalyticsReporter] No analytics blocks found', ['id_bot' => $id_bot], 'WARNING');
            return;
        }

        foreach ($blocks as $block) {
            try {
                $id_scenario  = $block['id_scenario'];
                logEvent('[AnalyticsReporter] Processing block', ['id_bot' => $id_bot, 'state_key' => $block['state_key'], 'id_scenario' => $id_scenario, 'id_template' => $block['id_template']], 'INFO');
                $destinations = $this->resolveDestinations($id_scenario, $block['thread_id']);
                logEvent('[AnalyticsReporter] Destinations resolved', ['id_bot' => $id_bot, 'state_key' => $block['state_key'], 'destinations' => $destinations], 'INFO');

                if (empty($destinations)) {
                    logEvent('[AnalyticsReporter] No destinations resolved', [
                        'id_bot'    => $id_bot,
                        'state_key' => $block['state_key'],
                    ], 'WARNING');
                    continue;
                }

                logEvent('[AnalyticsReporter] Rendering template', ['id_bot' => $id_bot, 'state_key' => $block['state_key']], 'INFO');

                $empty_vars = [];
                $rendered_text = $this->objVariableManager->replaceVarsInText(
                    ['message_text' => $block['template_text'], 'block_tags' => null],
                    null,
                    $empty_vars,
                    null,
                    null,
                    $id_bot
                );

                $message_type = !empty($block['id_template'])
                    ? 'analytics_' . $block['id_template'] . '_' . $id_scenario
                    : 'analytics_anon_' . $block['state_key'];

                foreach ($destinations as $dest) {
                    logEvent('[AnalyticsReporter] Sending to destination', ['id_bot' => $id_bot, 'chat_id' => $dest['chat_id'], 'thread_id' => $dest['thread_id'], 'message_type' => $message_type], 'INFO');

                    $this->postOrUpdateMessage(
                        $bot_token,
                        $id_bot,
                        $dest['chat_id'],
                        $message_type,
                        $rendered_text,
                        $dest['thread_id']
                    );

                    logEvent('[AnalyticsReporter] postOrUpdateMessage done', ['id_bot' => $id_bot, 'chat_id' => $dest['chat_id']], 'INFO');
                }
            } catch (Exception $e) {
                logEvent('[AnalyticsReporter] Error processing block', [
                    'state_key' => $block['state_key'],
                    'error'     => $e->getMessage(),
                ], 'ERROR');
            }
        }
        logEvent('[AnalyticsReporter] generateAnalyticsReport complete', ['id_bot' => $id_bot], 'INFO');
    }

    /**
     * Resolves send destinations for a scenario's analytics block.
     * Priority: block-level thread_id > scenario thread_ids['analytics'] > group_chat_id
     */
    private function resolveDestinations(int $id_scenario, ?string $block_thread_id): array
    {
        $settings      = $this->objScenarios->getSettings($id_scenario);
        $group_chat_id = $settings['group_chat_id'] ?? null;

        if (empty($group_chat_id)) return [];

        // Priority 1: block-level thread override
        if (!empty($block_thread_id)) {
            return ReportingHelper::parseDestinations($block_thread_id, $group_chat_id);
        }

        // Priority 2: scenario thread_ids['analytics']
        if (!empty($settings['thread_ids'])) {
            $thread_ids  = json_decode($settings['thread_ids'], true);
            $dest_string = $thread_ids['analytics'] ?? $thread_ids['default'] ?? null;
            if ($dest_string) {
                return ReportingHelper::parseDestinations($dest_string, $group_chat_id);
            }
        }

        // Priority 3: group general
        return [['chat_id' => $group_chat_id, 'thread_id' => null]];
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
            'SELECT message_id FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? LIMIT 1',
            [$group_chat_id, $message_type],
            false,
            true
        );
        $message_id = is_array($result) && isset($result['message_id']) ? $result['message_id'] : null;

        logEvent('[AnalyticsReporter] postOrUpdateMessage start', ['id_bot' => $id_bot, 'group_chat_id' => $group_chat_id, 'message_type' => $message_type, 'existing_message_id' => $message_id], 'INFO');

        if ($message_id) {
            logEvent('[AnalyticsReporter] Claiming rate slot for edit', ['id_bot' => $id_bot], 'INFO');
            if (!$this->objMessageSender->claimRateSlot($id_bot, $this->objData, 5)) {
                logEvent('[AnalyticsReporter] Rate limit deadline exceeded, skipping edit', [
                    'id_bot'       => $id_bot,
                    'message_type' => $message_type,
                ], 'ERROR');
                return;
            }
            $this->objMessageSender->cleanRateLog($id_bot, $this->objData);

            logEvent('[AnalyticsReporter] Calling editMessageText', ['id_bot' => $id_bot, 'message_id' => $message_id], 'INFO');
            $update = $this->objTGbot->editMessageText($bot_token, $group_chat_id, $message_id, $text, null, $options);
            logEvent('[AnalyticsReporter] editMessageText response', ['id_bot' => $id_bot, 'response' => $update], 'INFO');

            if (isset($update['ok']) && $update['ok'] === false) {
                $desc = $update['description'] ?? '';
                if (strpos($desc, 'message to edit not found') !== false || strpos($desc, 'message not found') !== false) {
                    $this->objData->Query(
                        'DELETE FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ?',
                        [$group_chat_id, $message_type],
                        false,
                        false
                    );
                    $message_id = null;
                } else {
                    logEvent('[AnalyticsReporter] editMessageText failed', [
                        'id_bot'      => $id_bot,
                        'description' => $desc,
                    ], 'ERROR');
                    return;
                }
            } else {
                return;
            }
        }

        // Send new message
        logEvent('[AnalyticsReporter] Claiming rate slot for send', ['id_bot' => $id_bot], 'INFO');
        if (!$this->objMessageSender->claimRateSlot($id_bot, $this->objData, 5)) {
            logEvent('[AnalyticsReporter] Rate limit deadline exceeded, skipping send', [
                'id_bot'       => $id_bot,
                'message_type' => $message_type,
            ], 'ERROR');
            return;
        }
        $this->objMessageSender->cleanRateLog($id_bot, $this->objData);

        logEvent('[AnalyticsReporter] Calling sendMessage', ['id_bot' => $id_bot, 'group_chat_id' => $group_chat_id], 'INFO');
        $response = $this->objTGbot->sendMessage($bot_token, $group_chat_id, $text, null, $options);
        logEvent('[AnalyticsReporter] sendMessage response', ['id_bot' => $id_bot, 'response' => $response], 'INFO');

        if (isset($response['ok']) && $response['ok'] === true) {
            $this->objData->Query(
                'INSERT INTO bot_pinned_messages (group_chat_id, message_type, message_id) VALUES (?, ?, ?)',
                [$group_chat_id, $message_type, $response['result']['message_id']],
                false,
                false
            );
            logEvent('[AnalyticsReporter] Message saved to bot_pinned_messages', ['id_bot' => $id_bot, 'new_message_id' => $response['result']['message_id']], 'INFO');
        } else {
            logEvent('[AnalyticsReporter] sendMessage failed', [
                'id_bot'   => $id_bot,
                'response' => $response,
            ], 'ERROR');
        }
    }
}
