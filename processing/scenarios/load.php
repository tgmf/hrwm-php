<?php
// load.php

header('Content-Type: application/json; charset=utf-8');

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');
  
// открываем сессию и проверяем пользователя
try {
    $objSession->startSession();
    $objSession->checkUserInSession($_SESSION['login']);
    $id_user = $objAccess->accountId();
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['error' => 'User not authenticated.']);
    exit();
}
 
// >>>>> НАЧАЛО ГЛАВНОГО ИЗМЕНЕНИЯ <<<<<

// 1. Получаем ID сценария ИЗ URL, а не ищем "активный"
$id_scenario = isset($_GET['id_scenario']) ? (int)$_GET['id_scenario'] : 0;

if (empty($id_scenario)) {
    http_response_code(400);
    echo json_encode(['error' => 'Scenario ID is missing from URL.']);
    exit();
}

$objAccess->requireCan('scenarios');
$objAccess->requireScenario($id_scenario);

// Передаём соединение с БД 
$objScenarios->getObjDatabase($objData);

// 2. Получаем данные КОНКРЕТНОГО сценария по его ID
// Вам понадобится новый метод в вашем классе objScenarios
$DataScenario = $objScenarios->getScenarioById($id_scenario, $id_user); // Добавляем $id_user для проверки прав

// >>>>> КОНЕЦ ГЛАВНОГО ИЗМЕНЕНИЯ <<<<<


// Проверка, что сценарий найден и принадлежит пользователю
if (empty($DataScenario) || empty($DataScenario[0]['id_scenario'])) {
    http_response_code(404);
    echo json_encode(['error' => 'Scenario not found or you do not have permission to access it.']);
    exit();
}

$json_scenario = $DataScenario[0]['json_scenario'];
$json_scenario_data = json_decode($json_scenario, true);

// ... дальше идет ваш код для генерации и записи токена ...
// Он будет работать правильно, так как $id_scenario теперь определен корректно
$new_token = 'edit_session_' . uniqid('', true) . '_' . mt_rand(10000000, 99999999);
try {
    $objData->Query(
        "UPDATE scenarios SET editing_token = :token WHERE id_scenario = :id_scenario",
        ['token' => $new_token, 'id_scenario' => $id_scenario]
    );
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to update editing session.', 'db_error' => $e->getMessage()]);
    exit();
}

// Отправляем на фронтенд
echo json_encode([
    'blocks' => isset($json_scenario_data['blocks']) ? $json_scenario_data['blocks'] : [],
    'editingToken' => $new_token,
    'id_bot' => $DataScenario[0]['id_bot'] ?? null 
]);

?>