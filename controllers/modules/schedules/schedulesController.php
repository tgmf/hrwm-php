<?php
header('Content-Type: text/html; charset=utf-8');

// schedulesController.php
// контроллер сайта

// переменная для включения отладочного режима
$ViewAll = 0; 

// подключаем файл конфигурации  
$config = require(__DIR__ . '/../../../config.php');

// подгружаем классы
require_once '../../../classes/requireClasses.php';

// открываем сессию
$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
 
$id_user = $objAccess->accountId();
$objAccess->requireCan('schedules');
 
// передаем объект db 
$objSchedules->getObjDatabase($objData); 
 
// --- Получаем ID расписания из URL ---
$schedule_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

// ИСПРАВЛЕНИЕ 1: Удалена строка "$schedule_id = 1;", чтобы ID брался из URL
// $schedule_id = 1; 

if ($schedule_id === 0) {
    // Эта проверка теперь работает правильно
    die("Ошибка: Не указан ID расписания в URL.");
}

$objAccess->requireSchedule($schedule_id);

// --- Загружаем данные из БД ---
$query = "SELECT name, settings_json FROM schedules WHERE id = :id AND id_user = :id_user";
$params = [
    'id' => $schedule_id,
    'id_user' => $id_user
];

// ИСПРАВЛЕНИЕ 2: Уточнен вызов метода Query.
// Предполагаем, что `1, 0` означает "получить 1 строку как ассоциативный массив".
// Если ваш метод работает по-другому, адаптируйте эти параметры.
$schedule_data = $objData->Query($query, $params, 1, 0); 

// Полезно для отладки, чтобы увидеть, что возвращает Query
if ($ViewAll == 1) {
    echo 'Результат запроса к БД: <pre>';
    var_dump($schedule_data);
    echo '</pre>';
}

if (!$schedule_data) {
    die("Ошибка: Расписание с ID {$schedule_id} не найдено или у вас нет прав на его редактирование.");
}

// Теперь этот блок должен работать без ошибок, т.к. $schedule_data - это ассоциативный массив
// $schedule_name = $schedule_data['name'];
// $settings_json = $schedule_data['settings_json'];
 
// подключаем вид modules
require_once '../../../views/modules/schedules/schedulesView.php';

?>

 
