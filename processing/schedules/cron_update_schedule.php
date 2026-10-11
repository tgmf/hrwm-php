<?php
// Файл: /.../processing/schedules/cron_update_schedule.php
// Этот файл запускается по расписанию (крон)

// Set execution limits to prevent timeout
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Browser runs are Admin-only (see cronWebGuard.php); the real cron runs via CLI
require_once __DIR__ . '/../cronWebGuard.php';

$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';
require_once __DIR__ . '/../../classes/PinnedMessagePoster.php';
require_once __DIR__ . '/../../classes/ScheduleReporter.php';

// Определяем путь к файлу лога
$log_file_path = __DIR__ . '/cron_log.txt';
rotateLogIfNeeded($log_file_path, 1, 10);

// Redirect error_log to our cron log file
ini_set('error_log', $log_file_path);

// Функция для логирования с автоматической ротацией
function schedule_cron_log($message) {
    global $log_file_path;
    // Записываем лог
    file_put_contents($log_file_path, date('Y-m-d H:i:s') . " | " . $message . "\n", FILE_APPEND);
}

schedule_cron_log("--- [CRON START] Запуск автоматического обновления отчетов ---");

$objBots->getObjDatabase($objData);
$objHistory->getObjDatabase($objData); // objHistory нужен для ScheduleReporter
$objScenarios->getObjDatabase($objData); // objScenarios нужен для ScheduleReporter

try {
    // Get distinct active bots that have any schedule attached
    $sql_tasks = "SELECT DISTINCT sc.id_scenario, sc.id_bot
                FROM schedules s
                JOIN scenarios sc ON s.id_scenario = sc.id_scenario
                JOIN bots b ON b.id_bot = sc.id_bot
                WHERE sc.id_bot IS NOT NULL AND sc.id_bot != 'disconnect'
                AND " . Bots::ACTIVE_SQL;
                  
    $report_tasks = $objData->Query($sql_tasks, [], true, true);

    if (empty($report_tasks)) {
        schedule_cron_log("Активных задач на обновление не найдено. Завершение работы.");
        exit;
    }

    schedule_cron_log("Найдено уникальных ботов для обновления: " . count($report_tasks));

    // 2. Создаем экземпляр нашего отчетника ОДИН РАЗ
    $objPinnedMessagePoster = new PinnedMessagePoster(
        $objData,
        $objTelegramDispatcher,
        new DestinationPruner($config, $objData, $objSchedules, $objAnalyticsModule, $objGamificationModule)
    );
    $reporter = new ScheduleReporter($config, $objData, $objHistory, $objTGbot, $objScenarios, $objPinnedMessagePoster);

    // 3. Проходим в цикле по каждому уникальному боту
    foreach ($report_tasks as $task) {
        $id_scenario = $task['id_scenario'];
        $id_bot = $task['id_bot'];

        if (empty($id_scenario) || empty($id_bot)) continue; // Пропускаем некорректные записи

        // 4. Получаем токен для бота, который должен отправить сообщение
        $token = $objBots->getTokenByIdBot($id_bot, 0); // 0 = только активные боты

        if (empty($token)) {
            schedule_cron_log("ОШИБКА: Не найден токен для id_bot = {$id_bot}. Пропуск задачи.");
            continue;
        }

        $reporter->generateReportForGroup($token, (int)$id_bot, $id_scenario, 'week');
        sleep(1);
    }

} catch (Exception $e) {
    schedule_cron_log("КРИТИЧЕСКАЯ ОШИБКА: " . $e->getMessage());
}

// Clean up stale bot_pinned_messages — entries older than 2 months
// with no corresponding active schedule block
$objData->Query(
    'DELETE FROM bot_pinned_messages
    WHERE last_updated < DATE_SUB(NOW(), INTERVAL 2 MONTH)
    AND message_type LIKE \'schedule_report_%\'
    AND NOT EXISTS (
        SELECT 1 FROM schedules s
        WHERE CONCAT(\'schedule_report_\', s.id) = bot_pinned_messages.message_type
    )',
    [], false, false
);
schedule_cron_log('Stale bot_pinned_messages cleaned up');

schedule_cron_log("--- [CRON END] Обновление отчетов завершено ---");