<?php
// scenarioProc.php

// Увеличиваем уровень логирования ошибок для отладки
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

// Начинаем с установки правильного заголовка для ответа
header('Content-Type: application/json; charset=utf-8'); 

// $log_file = __DIR__ . '/scenario_proc_log.txt';
// // Очищаем лог-файл при первом запросе для чистоты эксперимента
// // file_put_contents($log_file, ''); 

// function write_log($message) {
//     global $log_file;
//     file_put_contents($log_file, date('Y-m-d H:i:s') . " | " . $message . "\n", FILE_APPEND);
// }

// write_log("--- НАЧАЛО ЗАПРОСА НА СОХРАНЕНИЕ ---");

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

// =========================================================
// >>>>> ШАГ 1: Сессия и парсинг данных <<<<<
// =========================================================
// write_log("Шаг 1: Проверка сессии и пользователя.");
try {
    $objSession->startSession();
    $objSession->checkUserInSession($_SESSION['login']);
    $id_user = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : null;
    
    if (!$id_user) {
        // write_log("КРИТИЧЕСКАЯ ОШИБКА: Пользователь в сессии не найден!");
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated.']);
        exit();
    }
} catch (Exception $e) {
    // write_log("Исключение при проверке сессии: " . $e->getMessage());
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'User not authenticated.']);
    exit();
}

// write_log("Шаг 2: Получение и декодирование JSON.");
$raw_input = file_get_contents('php://input');
// write_log("RAW JSON: " . $raw_input);
$data = json_decode($raw_input, true);

if (!$data) {
    // write_log("ОШИБКА: Не удалось декодировать JSON.");
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON received.']);
    exit();
}

$id_scenario = isset($data['id_scenario']) ? (int)$data['id_scenario'] : 0;
$received_token = isset($data['editingToken']) ? $data['editingToken'] : null;

// write_log("Извлеченные данные: id_scenario = {$id_scenario}, received_token = '{$received_token}'");

if (empty($id_scenario) || $received_token === null) {
    // write_log("ОШИБКА: Отсутствует id_scenario или токен.");
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing scenario ID or editing token.']);
    exit();
}

// =========================================================
// >>>>> ШАГ 2: Проверка токена <<<<<
// =========================================================
// write_log("Шаг 3: Проверка токена.");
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
        // write_log("Успех. Токен из БД получен: '{$current_db_token}'");
    } else {
        // write_log("ПРЕДУПРЕЖДЕНИЕ: Токен для сценария ID {$id_scenario} в БД не найден.");
    }

} catch (Exception $e) {
    // write_log("Исключение при получении токена из БД: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error on token fetch.', 'db_error' => $e->getMessage()]);
    exit();
}

// СРАВНИВАЕМ ТОКЕНЫ
if ($received_token !== $current_db_token) {
    // write_log("!!! ОСТАНОВКА !!! Токены НЕ совпали. Скрипт прерван.");
    // write_log("Полученный: '{$received_token}' (тип: " . gettype($received_token) . ")");
    // write_log("Из базы: '{$current_db_token}' (тип: " . gettype($current_db_token) . ")");
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => 'Stale editing session. Please refresh the page.']);
    exit();
}

// write_log("Шаг 4: Токены совпали. Продолжаем сохранение.");

// =========================================================
// >>>>> ШАГ 3: Сохранение сценария <<<<<
// =========================================================
$json_to_save = json_encode(['blocks' => $data['blocks']], JSON_UNESCAPED_UNICODE);

try {
    // write_log("Вызов метода saveScenario...");
    $objScenario->saveScenario(
        $id_user,
        $json_to_save,
        $id_scenario
    );
    // write_log("Метод saveScenario выполнен успешно.");
} catch (Exception $e) {
    // write_log("Исключение при вызове saveScenario: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to save scenario.', 'db_error' => $e->getMessage()]);
    exit();
}

// write_log("--- УСПЕШНОЕ ЗАВЕРШЕНИЕ ---");
echo json_encode(['status' => 'success', 'message' => 'Scenario saved successfully.']);
?>