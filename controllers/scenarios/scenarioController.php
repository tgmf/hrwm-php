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
 
$id_user = $objAccess->accountId();
$objAccess->requireCan('scenarios');
$login = $_SESSION['login'];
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
$objAccess->requireScenario($id_scenario_to_edit);
$objScenarios->setActiveScenarioInScenarios(
    $id_scenario_to_edit, 
    $id_user
);

// Списки для блоков: ограниченный менеджер видит расписания в своём доступе. Чужое расписание, которое в этом
// сценарии уже стоит, остаётся в списке: без него редактор показал бы «Не выбран» и затёр выбор при сохранении.
$scenario_json = (string)($objScenarios->getScenarioById($id_scenario_to_edit, $id_user)[0]['json_scenario'] ?? '');

// передаём объект objData в другие классы
$objBots->getObjDatabase($objData);
$objScenario->getObjDatabase($objData);
$objSchedules->getObjDatabase($objData);
$objVariableRegistry->getObjDatabase($objData);
$objBulkMessagesModule->getObjDatabase($objData);
$objAnalyticsModule->getObjDatabase($objData);
$objGamificationModule->getObjDatabase($objData);
$objSubscribers->getObjDatabase($objData);

// ПОЛУЧАЕМ ЕДИНЫЙ СПИСОК ВСЕХ ПЕРЕМЕННЫХ ИЗ ОДНОГО ИСТОЧНИКА
$all_variables = VariableRegistry::getAvailableVariables();
$agg_variables = AnalyticsModule::getRegisteredAggVars();

// Добавляем переменные из настроек сценария
$scenario_settings = $objScenarios->getSettings($id_scenario_to_edit);

if (!empty($scenario_settings) && is_array($scenario_settings)) {
    // Системные ключи, которые не должны быть переменными
    $system_keys = ['administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history', 'forward_user_messages', 'forward_user_messages_destinations', '_var_meta'];
    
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
            'group' => 'Настройки сценария',
            // Editor hint only (not the registry's is_date): the text may hold a date. The value is known here:
            // a plain date, or text with variables / a slash date (bot format unknown here)
            'may_be_date' => is_string($value)
                && (DateValue::parse($value) !== null || strpos($value, '{') !== false || preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4}/', $value) === 1)
        ];
    }
}

// Расписания этого сценария. «Проверить свободные места» пишет число свободных мест ещё и в переменную
// с ID расписания - по ней расписания сравнивают между собой независимо от тегов блоков.
$scenario_schedules = !empty($id_scenario_to_edit) ? $objSchedules->getSchedulesForScenario($id_scenario_to_edit) : [];
foreach ((array)$scenario_schedules as $schedule_item) {
    $all_variables['{booking_places_available_' . $schedule_item['id'] . '}'] = [
        'label' => 'Свободных мест: ' . $schedule_item['name'],
        'type' => 'number',
        'source' => 'Проверить свободные места',
        'count' => 1,
        'group' => 'Переменные из модулей'
    ];
}

// Кодируем упрощенную структуру в JSON
$variables_json = json_encode($all_variables, JSON_UNESCAPED_UNICODE);
$agg_variables_json = json_encode($agg_variables, JSON_UNESCAPED_UNICODE);

// Готовим данные для модулей
$available_schedules_for_module = ['0' => 'Не выбран'];

// Готовим данные для ДЕЙСТВИЙ (actions)
// Нам нужны ВСЕ расписания этого пользователя, чтобы он мог выбрать любое в роутере.
// Используем ваш существующий метод, который получает все расписания по id_user.
$schedules_for_actions_from_db = array_filter($objSchedules->getSchedulesForUser($id_user) ?: [], function ($schedule) use ($objAccess, $scenario_json) {
    return $objAccess->canUseSchedule($schedule) || preg_match('/(?<!\d)' . (int)$schedule['id'] . '(?!\d)/', $scenario_json);
});

$all_schedules_for_actions = ['0' => 'Не выбран'];
// Преобразуем массив в нужный нам формат "id" => "name"
if (!empty($schedules_for_actions_from_db)) {
    foreach ($schedules_for_actions_from_db as $schedule_item) {
        $all_schedules_for_actions[$schedule_item['id']] = $schedule_item['name'];
    }
}

// Если есть активный сценарий, загружаем для него расписания
if (!empty($id_scenario_to_edit)) {
    // Уже загружены выше (для списка переменных)
    $schedules_from_db = $scenario_schedules;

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

// === ANALYTICS TEMPLATES FOR ANALYTICS BLOCKS ===
$available_analytics_templates = ['0' => 'Не выбран'];
$analytics_templates = $objAnalyticsModule->getTemplatesForUser($id_user);
if (!empty($analytics_templates)) {
    foreach ($analytics_templates as $tpl) {
        $available_analytics_templates[$tpl['id']] = $tpl['name'];
    }
}

// === GAMIFICATION CONFIGS FOR GAMIFICATION BLOCKS ===
$available_gamification_configs = ['0' => 'Не выбран'];
$gamification_configs = $objGamificationModule->getConfigsForUser($id_user);
if (!empty($gamification_configs)) {
    foreach ($gamification_configs as $cfg) {
        $available_gamification_configs[$cfg['id']] = $cfg['name'];
    }
}

// === SUBSCRIBER GROUPS FOR GAMIFICATION BLOCKS (group audience override) ===
$available_subscriber_groups = ['0' => 'Свой сценарий (по умолчанию)'];
$subscriber_groups = $objSubscribers->getGroups($id_user);
if (!empty($subscriber_groups) && is_array($subscriber_groups)) {
    foreach ($subscriber_groups as $group) {
        $available_subscriber_groups[$group['id']] = $group['group_name'];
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