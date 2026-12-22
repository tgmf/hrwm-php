<?php
// Файл: /__HR/processing/schedules/linkScenario.php

// Устанавливаем заголовок, чтобы ответ всегда был в формате JSON
header('Content-Type: application/json');

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once '../../classes/requireClasses.php';

// Запускаем сессию и проверяем пользователя
$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();

// Передаем объект БД в нужные классы
$objData->getPDO(); // Убедимся, что соединение установлено

// Получаем данные из AJAX-запроса (тело запроса в формате JSON)
$payload = json_decode(file_get_contents('php://input'), true);

// Проверяем, что данные пришли и они корректны
$schedule_id = isset($payload['schedule_id']) ? (int)$payload['schedule_id'] : 0;
// scenario_id может быть пустым (когда мы выбираем "-- Не привязан --"), тогда в базу запишем NULL
$scenario_id = !empty($payload['scenario_id']) ? (int)$payload['scenario_id'] : null;

if (empty($schedule_id)) {
    // Если ID расписания не передан, возвращаем ошибку
    echo json_encode(['status' => 'error', 'message' => 'Не передан ID расписания.']);
    exit;
}

$objScenarios->getObjDatabase($objData);
if ($scenario_id !== null && empty($objScenarios->getScenarioById($scenario_id, $id_user))) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Сценарий не найден.']);
    exit;
}

try {
    // Готовим SQL-запрос для обновления
    // Он обновит ТОЛЬКО поле id_scenario для конкретного расписания
    // ВАЖНО: Добавляем проверку id_user, чтобы пользователь не мог случайно (или намеренно) изменить чужое расписание
    $query = "
        UPDATE schedules 
        SET id_scenario = :id_scenario 
        WHERE id = :id_schedule AND id_user = :id_user
    ";
    
    // Готовим параметры для запроса
    $params = [
        ':id_scenario' => $scenario_id,
        ':id_schedule' => $schedule_id,
        ':id_user' => $id_user
    ];

    // Выполняем запрос
    // Т.к. нам не нужно получать результат (только выполнить), можно использовать $pdo->prepare->execute
    $stmt = $objData->getPDO()->prepare($query);
    $stmt->execute($params);

    // Если все прошло успешно, возвращаем ответ об успехе
    echo json_encode(['status' => 'success', 'message' => 'Привязка обновлена.']);

} catch (Exception $e) {
    // Если произошла ошибка с базой данных, возвращаем ошибку
    http_response_code(500); // Устанавливаем HTTP-статус "Ошибка сервера"
    echo json_encode(['status' => 'error', 'message' => 'Ошибка базы данных: ' . $e->getMessage()]);
}
?>