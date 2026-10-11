<?php
/**
 * processing/gamification/cron_update_gamification.php
 *
 * Runs on schedule to update leaderboard messages in Telegram groups.
 * Discovers bots to process via gamification_blocks_index (maintained on scenario
 * publish and bot connect/disconnect) instead of scanning fsm_states directly.
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Browser runs are Admin-only (see cronWebGuard.php); the real cron runs via CLI
require_once __DIR__ . '/../cronWebGuard.php';

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';
require_once __DIR__ . '/../../classes/PinnedMessagePoster.php';
require_once __DIR__ . '/../../classes/GamificationReporter.php';

$log_file_path = __DIR__ . '/gamification_cron_log.txt';
rotateLogIfNeeded($log_file_path, 1, 10);

function gamification_cron_log($message) {
    global $log_file_path;
    file_put_contents($log_file_path, date('Y-m-d H:i:s') . ' | ' . $message . "\n", FILE_APPEND);
}

gamification_cron_log('--- [CRON Gamification START] Обновление ЛИДЕРБОРДОВ ---');

$objBots->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);
$objGamificationModule->getObjDatabase($objData);
$objSubscribers->getObjDatabase($objData);

try {
    // Fetch distinct connected bots from pre-built index — no fsm_states scan needed
    $bot_ids = $objGamificationModule->getBotsWithGamificationBlocks();

    if (empty($bot_ids)) {
        gamification_cron_log('[CRON Gamification] Ботов с блоками геймификации не найдено. Завершение работы.');
        exit;
    }

    gamification_cron_log('[CRON Gamification] Найдено ботов для обновления: ' . count($bot_ids));

    $objPinnedMessagePoster = new PinnedMessagePoster(
        $objData,
        $objTelegramDispatcher,
        new DestinationPruner($config, $objData, $objSchedules, $objAnalyticsModule, $objGamificationModule)
    );

    $reporter = new GamificationReporter(
        $config, $objData, $objGamificationModule, $objScenarios, $objPinnedMessagePoster,
        $objSubscribers, $objBots
    );

    foreach ($bot_ids as $id_bot) {
        if (empty($id_bot)) continue;

        $token = $objBots->getTokenByIdBot($id_bot, 0);
        if (empty($token)) {
            gamification_cron_log('[CRON Gamification] ОШИБКА: Не найден токен для id_bot = ' . $id_bot . '. Пропуск.');
            continue;
        }

        gamification_cron_log('[CRON Gamification] Обработка бота ' . $id_bot);
        $reporter->generateGamificationReport($token, (int)$id_bot);
        gamification_cron_log('[CRON Gamification] Завершена обработка бота ' . $id_bot);
    }

} catch (Exception $e) {
    gamification_cron_log('[CRON Gamification] КРИТИЧЕСКАЯ ОШИБКА: ' . $e->getMessage());
}

// Clean up stale bot_pinned_messages — entries older than 2 months that are not linked to any existing gamification block
$objData->Query(
    'DELETE FROM bot_pinned_messages
    WHERE last_updated < DATE_SUB(NOW(), INTERVAL 2 MONTH)
    AND message_type LIKE \'gamification_%\'
    AND NOT EXISTS (
        SELECT 1 FROM gamification_blocks_index idx
        WHERE CONCAT(\'gamification_\', idx.id_scenario, \'_\', idx.state_key) = bot_pinned_messages.message_type
    )',
    [], false, false
);
gamification_cron_log('[CRON Gamification] Stale bot_pinned_messages cleaned up');

gamification_cron_log('--- [CRON Gamification END] Обновление лидербордов завершено ---');
