<?php
// processing/analytics/cron_update_analytics.php
// Показываем абсолютно все ошибки
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Этот файл запускается по расписанию (крон) для обновления ОТЧЕТОВ ПО АНАЛИТИКЕ
$config = require(__DIR__ . '/../../config.php');
require_once __DIR__ . '/../../classes/requireClasses.php';
require_once __DIR__ . '/../../classes/AnalyticsReporter.php';

$log_file_path = __DIR__ . '/analytics_cron_log.txt';
rotateLogIfNeeded($log_file_path, 1, 10);

function analytics_cron_log($message) {
    global $log_file_path;
    file_put_contents($log_file_path, date('Y-m-d H:i:s') . ' | ' . $message . "\n", FILE_APPEND);
}

analytics_cron_log("--- [CRON START] Обновление АНАЛИТИКИ ---");

$objBots->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);
$objAnalytics->getObjDatabase($objData);
$objAnalyticsModule->getObjDatabase($objData);
$objAnalyticsModule->setObjAnalytics($objAnalytics);
$objVariableManager->getObjDatabase($objData);
$objVariableManager->getObjAnalyticsModule($objAnalyticsModule);

try {
    $sql_tasks = 'SELECT DISTINCT sc.id_bot, MIN(sc.id_user) as id_user
                  FROM scenarios sc
                  JOIN fsm_states fs ON fs.id_scenario = sc.id_scenario
                  WHERE sc.id_bot IS NOT NULL
                  AND sc.id_bot != :disconnect
                  AND fs.module_key = :module_key
                  GROUP BY sc.id_bot';

    $report_tasks = $objData->Query($sql_tasks, [':disconnect' => 'disconnect', ':module_key' => 'analytics'], true, true);

    if (empty($report_tasks)) {
        analytics_cron_log('Ботов с аналитическими блоками не найдено. Завершение работы.');
        exit;
    }

    analytics_cron_log('Найдено ботов для обновления: ' . count($report_tasks));

    // Создаем экземпляр нашего нового репортера
    $reporter = new AnalyticsReporter($config, $objData, $objAnalyticsModule, $objBots, $objTGbot, $objScenarios, $objVariableManager, $objMessageSender);

    // Проходим в цикле по каждой уникальной группе
    foreach ($report_tasks as $task) {
        $id_bot = $task['id_bot'];
        $id_user = $task['id_user'];

        if (empty($id_bot) || empty($id_user)) continue;
        $token = $objBots->getTokenByIdBot($id_bot, 0);
        if (empty($token)) {
            analytics_cron_log('ОШИБКА: Не найден токен для id_bot = ' . $id_bot . '. Пропуск.');
            continue;
        }

        // Вызываем главный метод из AnalyticsReporter
        analytics_cron_log('Обработка бота ' . $id_bot);
        $reporter->generateAnalyticsReport($token, $id_bot, $id_user);
    }

} catch (Exception $e) {
    analytics_cron_log('КРИТИЧЕСКАЯ ОШИБКА: ' . $e->getMessage());
}

analytics_cron_log('--- [CRON END] Обновление аналитики завершено ---');