<?php
// Файл: /processing/schedules/cron_update_analytics.php
// https://helpseller.ru/__HR/processing/analytics/cron_update_analytics.php
// Этот файл запускается по расписанию (крон) для обновления ОТЧЕТОВ ПО АНАЛИТИКЕ

$config = require(__DIR__ . '/../../config.php');
// Подключаем все необходимое
require_once __DIR__ . '/../../classes/requireClasses.php';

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

try {
    // 1. Используем ту же логику для поиска задач:
    // находим все группы, куда уже отправляются отчеты по расписаниям.
    // Запрос также вернет нам id_bot и id_user.
    $sql_tasks = "SELECT DISTINCT s.reporting_group_id, sc.id_bot, sc.id_user 
                  FROM schedules s
                  JOIN scenarios sc ON s.id_scenario = sc.id_scenario
                  WHERE s.reporting_group_id IS NOT NULL 
                  AND sc.id_bot IS NOT NULL AND sc.id_bot != 'disconnect'";
                  
    $report_tasks = $objData->Query($sql_tasks, [], true, true);

    if (empty($report_tasks)) {
        analytics_cron_log("Активных задач на обновление аналитики не найдено. Завершение работы.");
        exit;
    }

    analytics_cron_log("Найдено задач на обновление: " . count($report_tasks));

    // 2. Создаем экземпляр нашего нового репортера
    $reporter = new AnalyticsReporter($config, $objData, $objAnalytics, $objBots, $objTGbot);

    // 3. Проходим в цикле по каждой найденной задаче
    foreach ($report_tasks as $task) {
        $group_id = $task['reporting_group_id'];
        $id_bot = $task['id_bot'];
        $id_user = $task['id_user'];

        if (empty($group_id) || empty($id_bot) || empty($id_user)) {
            continue; // Пропускаем некорректные записи
        }

        // 4. Получаем токен для бота
        $token = $objBots->getTokenByIdBot($id_bot, 0);

        if (empty($token)) {
            analytics_cron_log("ОШИБКА: Не найден токен для id_bot = {$id_bot}. Пропуск задачи для группы {$group_id}.");
            continue;
        }

        analytics_cron_log("Обработка задачи: Группа={$group_id}, Бот={$id_bot}, Владелец={$id_user}.");

        // 5. Вызываем главный метод из AnalyticsReporter
        $reporter->generateAnalyticsReport($token, $group_id, $id_bot, $id_user);
        
        sleep(1); // Пауза, чтобы не попасть под лимиты Telegram
    }

} catch (Exception $e) {
    analytics_cron_log("КРИТИЧЕСКАЯ ОШИБКА: " . $e->getMessage());
}

analytics_cron_log("--- [CRON END] Обновление аналитики завершено ---");