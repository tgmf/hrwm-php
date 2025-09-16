<?php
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

// scenarioController.php
// контроллер сайта
// https://helpseller.ru/__HR/controllers/scenarios/scenarioController.php

//echo 'Контроллер сайта подключен.' . '<br>';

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

// $id_scenario = $_SESSION['id_scenario'];
// echo 'id_scenario: ' . $id_scenario . '<br>';

// echo 'id_user: ' . $id_user . '<br>';
// echo 'login: ' . $login . '<br>';
// echo 'password: ' . $password . '<br>';
// echo 'ip: ' . $ip . '<br>';
// echo 'rights: ' . $rights . '<br>';
// echo 'id_user_tg: ' . $id_user_tg . '<br>';
 

// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    var_dump($objView);
    var_dump($objSession);
    echo '</pre><br>';
}
// >>>>>>>>>>>>>>>> НАЧАЛО ГЛАВНОГО ИСПРАВЛЕНИЯ <<<<<<<<<<<<<<<<

// Шаг 1: Получаем ID сценария из URL, который пользователь хочет редактировать.
$id_scenario_to_edit = isset($_GET['id_scenario']) ? (int)$_GET['id_scenario'] : 0;

// Проверяем, что ID был передан и он корректный
if (empty($id_scenario_to_edit)) {
    die("Критическая ошибка: ID сценария для редактирования не был передан в URL.");
}

// Шаг 2: Устанавливаем этому сценарию статус 'Active' в базе данных.
// Это гарантирует, что при последующей публикации будет обновлен именно он.
$objScenarios->getObjDatabase($objData); // Убедимся, что у объекта есть доступ к БД
$objScenarios->setActiveScenarioInScenarios(
    $id_scenario_to_edit, 
    $id_user
);

// >>>>>>>>>>>>>>>> КОНЕЦ ГЛАВНОГО ИСПРАВЛЕНИЯ <<<<<<<<<<<<<<<<
// передаём объект objData в другие классы
$objBots->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);
$objScenario->getObjDatabase($objData); 
$objTests->getObjDatabase($objData);  
$objSchedules->getObjDatabase($objData);
$objVariableRegistry->getObjDatabase($objData);
 

// =========================================================================
// ШАГ 1: ПОЛУЧАЕМ ЕДИНЫЙ СПИСОК ВСЕХ ПЕРЕМЕННЫХ ИЗ ОДНОГО ИСТОЧНИКА
// =========================================================================
$all_variables = VariableRegistry::getAvailableVariables();


// =========================================================================
// ШАГ 2: ГОТОВИМ ДАННЫЕ ДЛЯ РОУТЕРА
// Роутеру нужна полная структура с типом данных, поэтому просто кодируем.
// =========================================================================
$variables_for_router_json = json_encode($all_variables, JSON_UNESCAPED_UNICODE);


// =========================================================================
// ШАГ 3: ГОТОВИМ ДАННЫЕ ДЛЯ ВЫПАДАЮЩЕГО СПИСКА В ТЕКСТОВОМ РЕДАКТОРЕ
// Ему нужна упрощенная структура: только ключ и название (label).
// =========================================================================
$variables_for_text_editor = [];
foreach ($all_variables as $group_name => $group_data) {
    $simplified_group = [];
    foreach ($group_data as $variable_key => $variable_details) {
        // Из массива ['label' => 'Имя', 'type' => 'string']
        // берем только 'label'
        $simplified_group[$variable_key] = $variable_details['label'];
    }
    $variables_for_text_editor[$group_name] = $simplified_group;
}
// Кодируем упрощенную структуру в JSON
$variables_json = json_encode($variables_for_text_editor, JSON_UNESCAPED_UNICODE);


/* $DataScenario = $objScenario->getDataScenario(
		$id_scenario	// id сценария 
	); */

 
// --- Шаг 1: Получаем ID активного сценария ---
$id_scenario_to_edit = $objScenario->getActiveScenario($id_user);

// --- Шаг 2: Готовим данные для модулей ---
$available_schedules_for_module = array(); // Используем array() вместо [] для совместимости
$available_tests_for_module = array();

// --- Шаг 2А: Готовим данные для ДЕЙСТВИЙ (actions) ---
// Нам нужны ВСЕ расписания этого пользователя, чтобы он мог выбрать любое в роутере.
// Используем ваш существующий метод, который получает все расписания по id_user.
$schedules_for_actions_from_db = $objSchedules->getSchedulesForUser($id_user);
//print_r($schedules_for_actions_from_db);

$all_schedules_for_actions = array(); // Инициализируем пустой массив

// Преобразуем массив в нужный нам формат "id" => "name"
if (!empty($schedules_for_actions_from_db)) {
    foreach ($schedules_for_actions_from_db as $schedule_item) {
        $all_schedules_for_actions[$schedule_item['id']] = $schedule_item['name'];
    }
}



// 2.1. Если есть активный сценарий, загружаем для него расписания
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

// 2.2. Загружаем все тесты пользователя
$tests_from_db = $objTests->getAllTestsForUser($id_user);

/* echo '<pre>';
var_dump($tests_from_db); // Показываем, что внутри переменной
echo '</pre>'; */
// die(); // Пока не останавливаем, посмотрим, что будет дальше

// Ручная замена для array_column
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

