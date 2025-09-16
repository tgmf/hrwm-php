<?php
// Файл: /__HR/processing/schedules/saveScheduleSettings.php - ФИНАЛЬНАЯ ВЕРСИЯ
header('Content-Type: application/json');

// Проверяем, что запрос сделан методом POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['status' => 'error', 'message' => 'Неверный метод запроса.']);
    exit;
}

// Подключаем конфигурацию и классы
$config = require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../classes/requireClasses.php';

// Проверяем сессию
$objSession->startSession();
if (!isset($_SESSION['login'])) {
    http_response_code(403); // Forbidden
    echo json_encode(['status' => 'error', 'message' => 'Доступ запрещен.']);
    exit;
}
$id_user = $_SESSION['id_user'];

// Получаем и декодируем JSON от клиента
$payload = json_decode(file_get_contents('php://input'), true);

// Проверяем, корректно ли раскодировался JSON
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Ошибка в формате JSON.']);
    exit;
}

// Извлекаем и очищаем все данные из payload
$schedule_id = isset($payload['schedule_id']) ? (int)$payload['schedule_id'] : 0;
$schedule_name = isset($payload['schedule_name']) ? trim($payload['schedule_name']) : '';
$lead_time = isset($payload['booking_lead_time_minutes']) ? (int)$payload['booking_lead_time_minutes'] : 0;
$window_days = isset($payload['booking_window_days']) ? (int)$payload['booking_window_days'] : 7;
$reporting_group_id = isset($payload['reporting_group_id']) ? trim($payload['reporting_group_id']) : '';

// Проверяем обязательные поля
if (empty($schedule_id) || empty($schedule_name)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID или имя расписания не указаны.']);
    exit;
}

try {
    // Готовим SQL-запрос со всеми полями
    $query = "
        UPDATE schedules 
        SET 
            name = :name, 
            booking_lead_time_minutes = :lead_time,
            booking_window_days = :window_days,
            reporting_group_id = :reporting_group_id
        WHERE 
            id = :id AND id_user = :id_user
    ";
    
    // Безопасно подготавливаем ID группы: если не число или пусто - записываем NULL
    $reporting_group_id_to_db = ($reporting_group_id !== '' && is_numeric($reporting_group_id)) ? (string)$reporting_group_id : null;

    // Готовим массив параметров для запроса
    $params = [
        ':name' => $schedule_name,
        ':lead_time' => $lead_time,
        ':window_days' => $window_days,
        ':reporting_group_id' => $reporting_group_id_to_db,
        ':id' => $schedule_id,
        ':id_user' => $id_user
    ];

    // Выполняем запрос
    $stmt = $objData->getPDO()->prepare($query);
    $stmt->execute($params);

    // Если все прошло успешно, возвращаем статус success
    echo json_encode(['status' => 'success', 'message' => 'Настройки успешно сохранены.']);

} catch (Throwable $e) { // Используем Throwable для перехвата всех ошибок
    http_response_code(500); // Internal Server Error
    // Логируем реальную ошибку для себя
    error_log("Ошибка сохранения настроек расписания: " . $e->getMessage()); 
    // Отправляем пользователю безопасное сообщение в формате JSON
    echo json_encode(['status' => 'error', 'message' => 'Внутренняя ошибка сервера. Обратитесь к администратору.']);
}
?>