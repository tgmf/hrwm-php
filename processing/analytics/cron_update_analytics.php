<?php
/**
 * processing/analytics/cron_update_analytics.php
 *
 * Runs on schedule to update analytics dashboard messages in Telegram groups.
 * Discovers bots to process via analytics_blocks_index (maintained on scenario publish
 * and bot connect/disconnect) instead of scanning fsm_states directly.
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Browser runs are Admin-only (see cronWebGuard.php); the real cron runs via CLI
require_once __DIR__ . '/../cronWebGuard.php';

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';
require_once __DIR__ . '/../../classes/PinnedMessagePoster.php';
require_once __DIR__ . '/../../classes/AnalyticsReporter.php';

$log_file_path = __DIR__ . '/analytics_cron_log.txt';
rotateLogIfNeeded($log_file_path, 1, 10);

function analytics_cron_log($message) {
    global $log_file_path;
    file_put_contents($log_file_path, date('Y-m-d H:i:s') . ' | ' . $message . "\n", FILE_APPEND);
}

analytics_cron_log('--- [CRON Analytics START] Обновление АНАЛИТИКИ ---');

$objBots->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);
$objAnalytics->getObjDatabase($objData);
$objAnalyticsModule->getObjDatabase($objData);
$objAnalyticsModule->setObjAnalytics($objAnalytics);
$objVariableManager->getObjDatabase($objData);
$objVariableManager->getObjAnalyticsModule($objAnalyticsModule);

try {
    // Fetch distinct connected bots from pre-built index — no fsm_states scan needed
    $bot_ids = $objAnalyticsModule->getBotsWithAnalyticsBlocks();

    if (empty($bot_ids)) {
        analytics_cron_log('[CRON Analytics] Ботов с аналитическими блоками не найдено. Завершение работы.');
        exit;
    }

    analytics_cron_log('[CRON Analytics] Найдено ботов для обновления: ' . count($bot_ids));

    $objPinnedMessagePoster = new PinnedMessagePoster(
        $objData,
        $objTelegramDispatcher,
        new DestinationPruner($config, $objData, $objSchedules, $objAnalyticsModule, $objGamificationModule)
    );

    $reporter = new AnalyticsReporter(
        $config, $objData, $objAnalyticsModule, $objBots,
        $objTGbot, $objScenarios, $objVariableManager,
        $objPinnedMessagePoster
    );

    foreach ($bot_ids as $id_bot) {
        if (empty($id_bot)) continue;

        $token = $objBots->getTokenByIdBot($id_bot, 0);
        if (empty($token)) {
            analytics_cron_log('[CRON Analytics] ОШИБКА: Не найден токен для id_bot = ' . $id_bot . '. Пропуск.');
            continue;
        }

        analytics_cron_log('[CRON Analytics] Обработка бота ' . $id_bot);
        $reporter->generateAnalyticsReport($token, $id_bot);
        analytics_cron_log('[CRON Analytics] Завершена обработка бота ' . $id_bot);
    }

} catch (Exception $e) {
    analytics_cron_log('[CRON Analytics] КРИТИЧЕСКАЯ ОШИБКА: ' . $e->getMessage());
}

// Clean up stale bot_pinned_messages — entries older than 2 months that are not linked to any existing analytics block
$objData->Query(
    'DELETE FROM bot_pinned_messages
    WHERE last_updated < DATE_SUB(NOW(), INTERVAL 2 MONTH)
    AND message_type LIKE \'analytics_%\'
    AND NOT EXISTS (
        SELECT 1 FROM analytics_blocks_index idx
        WHERE CONCAT(\'analytics_\', idx.id_template, \'_\', idx.id_scenario) = bot_pinned_messages.message_type
           OR CONCAT(\'analytics_anon_\', idx.state_key) = bot_pinned_messages.message_type
    )',
    [], false, false
);
analytics_cron_log('[CRON Analytics] Stale bot_pinned_messages cleaned up');

analytics_cron_log('--- [CRON Analytics END] Обновление аналитики завершено ---');