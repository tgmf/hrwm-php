<?php
// Показываем абсолютно все ошибки
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Увеличиваем лимит памяти на всякий случай
ini_set('memory_limit', '512M');

// Регистрируем функцию, которая сработает ПЕРЕД самым завершением скрипта,
// даже если это завершение из-за критической ошибки.
register_shutdown_function(function () {
    $error = error_get_last();
    // Если была фатальная ошибка, запишем её в отдельный лог-файл
    if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        $log_message = date('Y-m-d H:i:s') . " | FATAL ERROR: \n";
        $log_message .= "Message: " . $error['message'] . "\n";
        $log_message .= "File: " . $error['file'] . "\n";
        $log_message .= "Line: " . $error['line'] . "\n\n";
        
        // ВАЖНО: лог будет в этой же папке, где лежит cron_update_analytics.php
        file_put_contents(__DIR__ . '/fatal_error_log.txt', $log_message, FILE_APPEND);
    }
});

// /processing/analytics/cron_update_analytics.php
// Этот файл запускается по расписанию (крон) для обновления ОТЧЕТОВ ПО АНАЛИТИКЕ

$config = require(__DIR__ . '/../../config.php');
// Подключаем все необходимое
require_once __DIR__ . '/../../classes/requireClasses.php';

// Ротация логов перед началом работы
rotateLogIfNeeded(__DIR__ . '/analytics_cron_log.txt', 1, 10);
rotateLogIfNeeded(__DIR__ . '/fatal_error_log.txt', 1, 10);

// Функция для логирования
function analytics_cron_log($message) {
    file_put_contents(__DIR__ . '/analytics_cron_log.txt', date('Y-m-d H:i:s') . " | " . $message . "\n", FILE_APPEND);
}

analytics_cron_log("--- [CRON START] Запуск автоматического обновления АНАЛИТИКИ ---");

// Инициализируем объекты, которые нам понадобятся
$objBots->getObjDatabase($objData);
// Добавляем наш новый класс Analytics
$objAnalytics = new Analytics($config);
$objAnalytics->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);

try {
    // Находим всех уникальных ботов для отчетов по аналитике.
    $sql_tasks = "SELECT DISTINCT sc.id_bot, MIN(sc.id_user) as id_user
                FROM scenarios sc
                WHERE sc.id_bot IS NOT NULL
              AND sc.id_bot != 'disconnect'
              GROUP BY sc.id_bot";
                  
    $report_tasks = $objData->Query($sql_tasks, [], true, true);

    if (empty($report_tasks)) {
        analytics_cron_log("Активных задач на обновление аналитики не найдено. Завершение работы.");
        exit;
    }

    analytics_cron_log("Найдено ботов для обновления: " . count($report_tasks));

    // Создаем экземпляр нашего нового репортера
    $reporter = new AnalyticsReporter($config, $objData, $objAnalytics, $objBots, $objTGbot, $objScenarios);

    // Проходим в цикле по каждой уникальной группе
    foreach ($report_tasks as $task) {
        $id_bot = $task['id_bot'];
        $id_user = $task['id_user'];

        if (empty($id_bot) || empty($id_user)) continue; // Пропускаем некорректные записи

        // Получаем токен для бота
        $token = $objBots->getTokenByIdBot($id_bot, 0);

        if (empty($token)) {
            analytics_cron_log("ОШИБКА: Не найден токен для id_bot = {$id_bot}. Пропуск.");
            continue;
        }

        // Вызываем главный метод из AnalyticsReporter
        analytics_cron_log("Обработка бота {$id_bot}");		
        $reporter->generateAnalyticsReport($token, $id_bot, $id_user);
        
        usleep(250000); // Пауза, чтобы не попасть под лимиты Telegram
    }

} catch (Exception $e) {
    analytics_cron_log("КРИТИЧЕСКАЯ ОШИБКА: " . $e->getMessage());
}

analytics_cron_log("--- [CRON END] Обновление аналитики завершено ---");