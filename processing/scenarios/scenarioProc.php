<?php
// scenarioProc.php

// Начинаем с установки правильного заголовка для ответа
header('Content-Type: application/json; charset=utf-8'); 

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

// =========================================================
// >>>>> ШАГ 1: Сессия и парсинг данных <<<<<
// =========================================================
try {
    $objSession->startSession();
    $objSession->checkUserInSession($_SESSION['login']);
    $id_user = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null;
    
    if (!$id_user) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated.']);
        exit();
    }
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'User not authenticated.']);
    exit();
}

$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON received.']);
    exit();
}

$id_scenario = isset($data['id_scenario']) ? (int)$data['id_scenario'] : 0;
$blocks = $data['blocks'] ?? [];
$received_token = $data['editingToken'] ?? null;
$update_variables = $data['updateVariables'] ?? false;

if (empty($id_scenario) || $received_token === null) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing scenario ID or editing token.']);
    exit();
}

// =========================================================
// >>>>> ШАГ 2: Проверка токена <<<<<
// =========================================================
$objScenarios->getObjDatabase($objData);
$objScenario->getObjDatabase($objData);

$current_db_token = null;
try {
    $sql_get_token = "SELECT editing_token FROM scenarios WHERE id_scenario = :id_scenario";
    $params = ['id_scenario' => $id_scenario];
    // Используем fetchAll=false (второй параметр 0 или false), так как нужна только одна строка
    $result = $objData->Query($sql_get_token, $params, false, true); 
    
    if (isset($result['editing_token'])) {
        $current_db_token = $result['editing_token'];
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Editing token for the scenario not found in DB.']);
        exit();
    }
} catch (Exception $e) {
    // write_log("Исключение при получении токена из БД: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error on token fetch.', 'db_error' => $e->getMessage()]);
    exit();
}

// СРАВНИВАЕМ ТОКЕНЫ
if ($received_token !== $current_db_token) {
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => 'Stale editing session. Please refresh the page.']);
    exit();
}

// =========================================================
// >>>>> ШАГ 3: Сохранение сценария <<<<<
// =========================================================
$json_to_save = json_encode(['blocks' => $data['blocks']], JSON_UNESCAPED_UNICODE);

try {
    $objScenario->saveScenario(
        $id_user,
        $json_to_save,
        $id_scenario
    );
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to save scenario.', 'db_error' => $e->getMessage()]);
    exit();
}

echo json_encode(['status' => 'success', 'message' => 'Scenario saved successfully.']);
?>