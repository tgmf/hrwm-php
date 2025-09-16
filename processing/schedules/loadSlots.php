<?php
// /__HR/processing/schedules/loadSlots.php

header('Content-Type: application/json; charset=utf-8'); 

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');
     
// открываем сессию
$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
	 
$id_user = $_SESSION['id_user'];

// Проверяем, что ID расписания передан
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Неверный ID расписания.']);
    exit;
}
$scheduleId = (int)$_GET['id'];

try {
    // --- ИЗМЕНЕНИЕ 1: ЗАГРУЖАЕМ ИНФОРМАЦИЮ О РАСПИСАНИИ ---
    $schedule_info_query = "
        SELECT name, settings_json 
        FROM schedules 
        WHERE id = :id_schedule AND id_user = :id_user
    ";
    $schedule_info_params = ['id_schedule' => $scheduleId, 'id_user' => $id_user];
    $schedule_info_result = $objData->Query($schedule_info_query, $schedule_info_params, 1, 1);

    if (empty($schedule_info_result)) {
        throw new Exception("Расписание не найдено или у вас нет к нему доступа.");
    }
    $scheduleInfo = $schedule_info_result[0];


    // --- ЗАГРУЖАЕМ СЛОТЫ (этот блок без изменений) ---
    $slots_query = "
        SELECT 
            ss.id, 
            ss.slot_time_start, 
            ss.slot_time_end, 
            ss.status,
            ss.is_visible,
            ss.max_bookings,
            ss.current_bookings
        FROM 
            schedule_slots ss
        JOIN 
            schedules s ON ss.id_schedule = s.id
        WHERE 
            ss.id_schedule = :id_schedule AND s.id_user = :id_user
        ORDER BY 
            ss.slot_time_start ASC
    ";
    
    $slots_params = [
        'id_schedule' => $scheduleId,
        'id_user' => $id_user
    ];
    
    $slots_from_db = $objData->Query($slots_query, $slots_params, 1, 1);
    
    $slotsByDate = [];
    if (!empty($slots_from_db)) {
        foreach ($slots_from_db as $slot) {
            $dateObj = new DateTime($slot['slot_time_start']);
            $dateKey = $dateObj->format('Y-m-d');
            
            if (!isset($slotsByDate[$dateKey])) {
                $slotsByDate[$dateKey] = [];
            }
            
            $slotsByDate[$dateKey][] = [
                'id' => $slot['id'],
                'time_start' => $dateObj->format('H:i'),
                'time_end' => (new DateTime($slot['slot_time_end']))->format('H:i'),
                'status' => $slot['status'],
                'is_visible' => (int)$slot['is_visible'],
                'max_bookings' => (int)$slot['max_bookings'],
                'current_bookings' => (int)$slot['current_bookings']
            ];
        }
    }
    
    // --- ИЗМЕНЕНИЕ 2: ОТПРАВЛЯЕМ ВСЕ ДАННЫЕ ВМЕСТЕ ---
    echo json_encode([
        'status' => 'success', 
        'slots' => $slotsByDate,
        'schedule_name' => $scheduleInfo['name'],
        'settings' => json_decode($scheduleInfo['settings_json'], true) // Декодируем JSON для JS
    ]);

} catch (Exception $e) {
    // Обработка ошибок
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Ошибка сервера: ' . $e->getMessage()]);
}