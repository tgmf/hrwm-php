<?php
// Файл: /.../processing/schedules/cron_update_schedule.php
// Этот файл запускается по расписанию (крон)

// Set execution limits to prevent timeout
set_time_limit(300); // 5 minutes max
ini_set('memory_limit', '256M'); // Increase memory limit

$config = require(__DIR__ . '/../../config.php');
// Подключаем все необходимое
require_once __DIR__ . '/../../classes/requireClasses.php';
// Подключаем функцию ротации логов
require_once __DIR__ . '/../../log_rotation.php';

// Определяем путь к файлу лога
$log_file_path = __DIR__ . '/cron_log.txt';

// Redirect error_log to our cron log file
ini_set('error_log', $log_file_path);

// Функция для логирования с автоматической ротацией
function cron_log($message) {
    global $log_file_path;
    
    // Проверяем и выполняем ротацию логов при необходимости (1MB, 10 файлов)
    rotateLogIfNeeded($log_file_path, 1, 10);
    
    // Записываем лог
    file_put_contents($log_file_path, date('Y-m-d H:i:s') . " | " . $message . "\n", FILE_APPEND);
}

cron_log("--- [CRON START] Запуск автоматического обновления отчетов ---");

// Инициализируем объекты, которые нам понадобятся
$objBots->getObjDatabase($objData);
$objHistory->getObjDatabase($objData); // objHistory нужен для ScheduleReporter

try {
    // 1. Находим все уникальные группы, для которых настроены отчеты.
    // Берем любой (первый) бот для каждой группы, т.к. generateReportForGroup 
    // уже обрабатывает ВСЕ расписания для группы внутри себя.
    $sql_tasks = "SELECT s.reporting_group_id, MIN(sc.id_bot) as id_bot
                  FROM schedules s
                  JOIN scenarios sc ON s.id_scenario = sc.id_scenario
                  WHERE s.reporting_group_id IS NOT NULL 
                  AND sc.id_bot IS NOT NULL AND sc.id_bot != 'disconnect'
                  GROUP BY s.reporting_group_id";
                  
    $report_tasks = $objData->Query($sql_tasks, [], true, true);

    if (empty($report_tasks)) {
        cron_log("Активных задач на обновление не найдено. Завершение работы.");
        exit;
    }

    cron_log("Найдено уникальных групп для обновления: " . count($report_tasks));

    // 2. Создаем экземпляр нашего отчетника ОДИН РАЗ
    $reporter = new ScheduleReporter($config, $objData, $objHistory, $objTGbot);

    // 3. Проходим в цикле по каждой уникальной группе
    foreach ($report_tasks as $task) {
        $group_id = $task['reporting_group_id'];
        $id_bot = $task['id_bot'];

        if (empty($group_id) || empty($id_bot)) {
            continue; // Пропускаем некорректные записи
        }

        // 4. Получаем токен для бота, который должен отправить сообщение
        $token = $objBots->getTokenByIdBot($id_bot, 0); // 0 = только активные боты

        if (empty($token)) {
            cron_log("ОШИБКА: Не найден токен для id_bot = {$id_bot}. Пропуск задачи для группы {$group_id}.");
            continue;
        }

        try {
            // 5. Вызываем наш главный метод из ScheduleReporter, который сделает всю работу
            // Метод сам найдет ВСЕ расписания для этой группы и создаст отчет для каждого
            cron_log("Обработка группы {$group_id} с ботом {$id_bot}");
            $reporter->generateReportForGroup($token, $group_id, 'week');
        } catch (Exception $e) {
            cron_log("ОШИБКА при генерации отчета для группы {$group_id}: " . $e->getMessage());
        }
        
        // Добавим небольшую паузу между отправками, чтобы не превышать лимиты Telegram
        sleep(1); 
    }

} catch (Exception $e) {
    cron_log("КРИТИЧЕСКАЯ ОШИБКА: " . $e->getMessage());
}

cron_log("--- [CRON END] Обновление отчетов завершено ---");