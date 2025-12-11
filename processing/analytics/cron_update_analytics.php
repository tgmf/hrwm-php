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

// https://tgbot.tech/processing/analytics/cron_update_analytics.php
// Этот файл запускается по расписанию (крон) для обновления ОТЧЕТОВ ПО АНАЛИТИКЕ

$config = require(__DIR__ . '/../../config.php');
// Подключаем все необходимое
require_once __DIR__ . '/../../classes/requireClasses.php';
require_once __DIR__ . '/../../log_rotation.php';

// Ротация лога перед началом работы
rotateLogIfNeeded(__DIR__ . '/analytics_cron_log.txt', 1, 10);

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
    // 1. Находим все уникальные группы для отчетов по аналитике.
    // Используем GROUP BY чтобы каждая группа обрабатывалась только ОДИН РАЗ,
    // независимо от количества сценариев, которые отправляют в нее отчеты.
    $sql_tasks = "SELECT s.reporting_group_id, MIN(sc.id_bot) as id_bot, MIN(sc.id_user) as id_user
                  FROM schedules s
                  JOIN scenarios sc ON s.id_scenario = sc.id_scenario
                  WHERE s.reporting_group_id IS NOT NULL 
                  AND sc.id_bot IS NOT NULL 
                  AND sc.id_bot != 'disconnect'
                  GROUP BY s.reporting_group_id";
                  
    $report_tasks = $objData->Query($sql_tasks, [], true, true);

    if (empty($report_tasks)) {
        analytics_cron_log("Активных задач на обновление аналитики не найдено. Завершение работы.");
        exit;
    }

    analytics_cron_log("Найдено уникальных групп для обновления: " . count($report_tasks));

    // 2. Создаем экземпляр нашего нового репортера
    $reporter = new AnalyticsReporter($config, $objData, $objAnalytics, $objBots, $objTGbot);

    // 3. Проходим в цикле по каждой уникальной группе
    foreach ($report_tasks as $task) {
        $group_id = $task['reporting_group_id'];
        $id_bot = $task['id_bot'];
        $id_user = $task['id_user'];

        if (empty($group_id) || empty($id_bot) || empty($id_user)) {
            continue; // Пропускаем некорректные записи
        }

        // 4. Получаем токен для бота
        $token = $objBots->getTokenByIdBot($id_bot, 0);
		//echo 'token: '.$token.'<br>';

        if (empty($token)) {
            analytics_cron_log("ОШИБКА: Не найден токен для id_bot = {$id_bot}. Пропуск задачи для группы {$group_id}.");
            continue;
        }

        // 5. Вызываем главный метод из AnalyticsReporter
        analytics_cron_log("Обработка группы {$group_id} с ботом {$id_bot}");

		//echo 'token: '.$token.'<br>';		
		// echo 'group_id: '.$group_id.'<br>';
		// echo 'id_bot: '.$id_bot.'<br>';
		// echo 'id_user: '.$id_user.'<br><br>';		
		
        $reporter->generateAnalyticsReport($token, $group_id, $id_bot, $id_user);
        
        sleep(1); // Пауза, чтобы не попасть под лимиты Telegram
    }

} catch (Exception $e) {
    analytics_cron_log("КРИТИЧЕСКАЯ ОШИБКА: " . $e->getMessage());
}

analytics_cron_log("--- [CRON END] Обновление аналитики завершено ---");