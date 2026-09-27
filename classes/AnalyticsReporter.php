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
    private $objPinnedMessagePoster;
    private $config;

    public function __construct(
        $config,
        $objData,
        $objAnalyticsModule,
        $objBots,
        $objTGbot,
        $objScenarios,
        $objVariableManager,
        $objMessageSender,
        $objPinnedMessagePoster
    ) {
        $this->config                 = $config;
        $this->objData                = $objData;
        $this->objAnalyticsModule     = $objAnalyticsModule;
        $this->objBots                = $objBots;
        $this->objTGbot               = $objTGbot;
        $this->objScenarios           = $objScenarios;
        $this->objVariableManager     = $objVariableManager;
        $this->objMessageSender       = $objMessageSender;
        $this->objPinnedMessagePoster = $objPinnedMessagePoster;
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

                // Scenario settings: {name} resolves from context, {tag:name} falls back to scenarioSettings
                $this->objVariableManager->setScenarioSettings($settings);
                $render_context = array_merge($settings, ['id_scenario' => $id_scenario, 'id_bot' => $id_bot]);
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
                    $this->objPinnedMessagePoster->postOrUpdate(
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
}
