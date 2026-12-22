<?php
// /__HR/processing/schedules/deleteSchedule.php
header('Content-Type: application/json');

$config = require(__DIR__ . '/../../config.php');
require_once '../../classes/requireClasses.php';

$objSession->startSession();
// Проверяем авторизацию пользователя
if (!isset($_SESSION['login'])) {
    http_response_code(403); // Forbidden
    echo json_encode(['status' => 'error', 'message' => 'Доступ запрещен. Требуется авторизация.']);
    exit;
}
$id_user = $objAccess->accountId();
$objAccess->requireCan('schedules');

$payload = json_decode(file_get_contents('php://input'), true);
$schedule_id = isset($payload['schedule_id']) ? (int)$payload['schedule_id'] : 0;

if (empty($schedule_id)) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Не передан ID расписания.']);
    exit;
}

$objAccess->requireSchedule($schedule_id);

$pdo = $objData->getPDO();
$objVariableManager->getObjDatabase($objData);

try {
    // Начинаем транзакцию
    $pdo->beginTransaction();

    // Users holding a booking in this schedule: their booking variables and reminders are cleaned below
    // (read before the bookings are deleted)
    $booked_users = $objBookingService->bookedUsers($schedule_id);

    // Шаг 1: Найти все слоты, принадлежащие этому расписанию
    $stmt_get_slots = $pdo->prepare("SELECT id FROM schedule_slots WHERE id_schedule = :schedule_id");
    $stmt_get_slots->execute([':schedule_id' => $schedule_id]);
    $slot_ids = $stmt_get_slots->fetchAll(PDO::FETCH_COLUMN);

    if (!empty($slot_ids)) {
        // Шаг 2: Удалить все бронирования, связанные с найденными слотами
        // Используем плейсхолдеры для IN (...)
        $placeholders = implode(',', array_fill(0, count($slot_ids), '?'));
        $stmt_delete_bookings = $pdo->prepare("DELETE FROM schedule_bookings WHERE id_slot IN ($placeholders)");
        $stmt_delete_bookings->execute($slot_ids);

        // Шаг 3: Удалить все слоты этого расписания
        $stmt_delete_slots = $pdo->prepare("DELETE FROM schedule_slots WHERE id_schedule = :schedule_id");
        $stmt_delete_slots->execute([':schedule_id' => $schedule_id]);
    }

    // Шаг 4: Удалить само расписание.
    // Добавляем проверку id_user, чтобы пользователь не мог удалить чужое расписание.
    $stmt_delete_schedule = $pdo->prepare("DELETE FROM schedules WHERE id = :schedule_id AND id_user = :id_user");
    $stmt_delete_schedule->execute([':schedule_id' => $schedule_id, ':id_user' => $id_user]);

    // Проверяем, была ли удалена запись (защита от удаления чужих расписаний)
    if ($stmt_delete_schedule->rowCount() === 0) {
        // Если ничего не удалилось, значит, либо расписания нет, либо оно чужое. Откатываем транзакцию.
        throw new Exception("Расписание не найдено или у вас нет прав на его удаление.");
    }

    // Back to "no booking" for everyone who held one (counters kept, reminders cancelled)
    $objBookingService->clearUsers($booked_users);

    // Если все прошло успешно, подтверждаем транзакцию
    $pdo->commit();

    echo json_encode(['status' => 'success', 'message' => 'Расписание и все связанные данные успешно удалены.']);

} catch (Exception $e) {
    // Если на любом шаге произошла ошибка, откатываем все изменения
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => 'Ошибка сервера при удалении: ' . $e->getMessage()]);
}
?>