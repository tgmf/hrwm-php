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

// Занимаем сценарий для редактирования, если он свободен; иначе вкладка только смотрит.
// До чтения сценария: после этого предыдущий редактор уже ничего не запишет, и мы прочитаем последнюю версию.
try {
    $editing_token = $objScenarioEditor->open($id_scenario, $objAccess->userId(), (string)($_POST['own_token'] ?? ''));
    $editor = $editing_token === null ? $objScenarioEditor->current($id_scenario, $id_user, $objAccess->userId()) : null;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to update editing session.', 'db_error' => $e->getMessage()]);
    exit();
}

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

// Отправляем на фронтенд
echo json_encode([
    'blocks' => isset($json_scenario_data['blocks']) ? $json_scenario_data['blocks'] : [],
    'editingToken' => $editing_token, // null: только просмотр, редактирует editor
    'editor' => $editor,
    'id_bot' => $DataScenario[0]['id_bot'] ?? null 
]);

?>