<?php
// scenarioController.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
if (!function_exists('array_column')) {
    function array_column(array $input, $columnKey, $indexKey = null) {
        $result = array();
        if (null === $indexKey) {
            if (null === $columnKey) {
                $result = $input;
            } else {
                foreach ($input as $row) {
                    $result[] = $row[$columnKey];
                }
            }
        } else {
            if (null === $columnKey) {
                foreach ($input as $row) {
                    $result[$row[$indexKey]] = $row;
                }
            } else {
                foreach ($input as $row) {
                    $result[$row[$indexKey]] = $row[$columnKey];
                }
            }
        }
        return $result;
    }
}

header('Content-Type: text/html; charset=utf-8');

// переменная для включения отладочного режима
$ViewAll = 0; // ← включай/выключай отладку тут 

// подключаем файл конфигурации  
$config = require(__DIR__ . '/../../config.php');

// подгружаем классы
require_once '../../classes/requireClasses.php';

// открываем сессию
$objSession->startSession();
// проверям пользователя в сессии 
$objSession->checkUserInSession($_SESSION['login']);
 
$id_user = $_SESSION['id_user'];
$login = $_SESSION['login'];
$password = $_SESSION['password'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];

// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    var_dump($objView);
    var_dump($objSession);
    echo '</pre><br>';
}

// Получаем ID сценария из URL, который пользователь хочет редактировать.
$id_scenario_to_edit = isset($_GET['id_scenario']) ? (int)$_GET['id_scenario'] : 0;

// Проверяем, что ID был передан и он корректный
if (empty($id_scenario_to_edit)) {
    die("Критическая ошибка: ID сценария для редактирования не был передан в URL.");
}

// Устанавливаем этому сценарию статус 'Active' в базе данных.
// Это гарантирует, что при последующей публикации будет обновлен именно он.
$objScenarios->getObjDatabase($objData); // Убедимся, что у объекта есть доступ к БД
$objScenarios->setActiveScenarioInScenarios(
    $id_scenario_to_edit, 
    $id_user
);

// передаём объект objData в другие классы
$objBots->getObjDatabase($objData);
$objScenario->getObjDatabase($objData); 
$objTests->getObjDatabase($objData);  
$objSchedules->getObjDatabase($objData);
$objVariableRegistry->getObjDatabase($objData);
$objBulkMessagesModule->getObjDatabase($objData);

// ПОЛУЧАЕМ ЕДИНЫЙ СПИСОК ВСЕХ ПЕРЕМЕННЫХ ИЗ ОДНОГО ИСТОЧНИКА
$all_variables = VariableRegistry::getAvailableVariables();

// Добавляем переменные из настроек сценария
$scenario_settings = $objScenarios->getSettings($id_scenario_to_edit);

if (!empty($scenario_settings) && is_array($scenario_settings)) {
    // Системные ключи, которые не должны быть переменными
    $system_keys = ['chat_ids', 'group_chat_id', 'thread_ids', 'google_credentials', 'google_location', 'save_all_steps_to_history'];
    
    foreach ($scenario_settings as $key => $value) {
        // Пропускаем системные ключи
        if (in_array($key, $system_keys)) {
            continue;
        }
        
        // Добавляем пользовательские переменные из настроек (flat!)
        $all_variables['{' . $key . '}'] = [
            'label' => $key,
            'type' => 'string',
            'count' => 1,
            'group' => 'Настройки сценария'
        ];
    }
}

// // Роутеру нужна полная структура с типом данных, поэтому просто кодируем.
// $variables_for_router_json = json_encode($all_variables, JSON_UNESCAPED_UNICODE);

// // ГОТОВИМ ДАННЫЕ ДЛЯ ВЫПАДАЮЩЕГО СПИСКА В ТЕКСТОВОМ РЕДАКТОРЕ
// // Ему нужна упрощенная структура: только ключ и название (label).
// $variables_for_text_editor = [];
// foreach ($all_variables as $group_name => $group_data) {
//     $simplified_group = [];
//     foreach ($group_data as $variable_key => $variable_details) {
//         // Из массива ['label' => 'Имя', 'type' => 'string']
//         // берем только 'label'
//         $simplified_group[$variable_key] = $variable_details['label'];
//     }
//     $variables_for_text_editor[$group_name] = $simplified_group;
// }

// Кодируем упрощенную структуру в JSON
$variables_json = json_encode($all_variables, JSON_UNESCAPED_UNICODE);

// Готовим данные для модулей
$available_schedules_for_module = ['0' => 'Не выбран'];
$available_tests_for_module = ['0' => 'Не выбран'];
$available_bulk_messages_modules = ['0' => 'Не выбран'];

// Готовим данные для ДЕЙСТВИЙ (actions)
// Нам нужны ВСЕ расписания этого пользователя, чтобы он мог выбрать любое в роутере.
// Используем ваш существующий метод, который получает все расписания по id_user.
$schedules_for_actions_from_db = $objSchedules->getSchedulesForUser($id_user);

$all_schedules_for_actions = ['0' => 'Не выбран'];
// Преобразуем массив в нужный нам формат "id" => "name"
if (!empty($schedules_for_actions_from_db)) {
    foreach ($schedules_for_actions_from_db as $schedule_item) {
        $all_schedules_for_actions[$schedule_item['id']] = $schedule_item['name'];
    }
}

// Если есть активный сценарий, загружаем для него расписания
if (!empty($id_scenario_to_edit)) {
    // Вызываем ваш готовый метод
    $schedules_from_db = $objSchedules->getSchedulesForScenario($id_scenario_to_edit);
    
    // Ручная замена для array_column
    if (!empty($schedules_from_db)) {
        foreach ($schedules_from_db as $schedule_item) {
            $available_schedules_for_module[$schedule_item['id']] = $schedule_item['name'];
        }
    }
}

// === BULK MESSAGES FOR MODULE BLOCKS ===
$all_bulk_campaigns = $objBulkMessagesModule->getAllCampaigns($id_user);

// Start with empty option using a key that will stay first
$available_bulk_messages_for_module =['0' => 'Не выбран'];
if (!empty($all_bulk_campaigns)) {
    foreach ($all_bulk_campaigns as $campaign) {
        $available_bulk_messages_for_module[$campaign['id']] = $campaign['name'];
    }
}

// Загружаем все тесты пользователя
$tests_from_db = $objTests->getAllTestsForUser($id_user);

// Ручная замена для array_column
$available_tests_for_module = ['0' => 'Не выбран'];
if (!empty($tests_from_db)) {
    foreach ($tests_from_db as $test_item) {
        $available_tests_for_module[$test_item['id_test']] = $test_item['name'];
    }
}
	
// подключаем вид scenarios
require_once '../../views/scenarios/scenarioView.php';
?>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
      new bootstrap.Tooltip(tooltipTriggerEl);
    });
  });
</script>