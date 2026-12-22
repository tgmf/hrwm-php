<?php
// /processing/schedules/loadSlots.php

header('Content-Type: application/json'); 

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

// открываем сессию
$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();
$objAccess->requireCan('schedules');
$objSchedules->getObjDatabase($objData);

// Проверяем, что ID расписания передан
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Некорректный ID расписания.']);
    exit;
}
$scheduleId = (int)$_GET['id'];
$objAccess->requireSchedule($scheduleId);

try {
    // --- ЗАГРУЖАЕМ ИНФОРМАЦИЮ О РАСПИСАНИИ ---
    $schedule_info_query = "
        SELECT name, settings_json 
        FROM schedules 
        WHERE id = :id_schedule AND id_user = :id_user
    ";
    $schedule_info_params = ['id_schedule' => $scheduleId, 'id_user' => $id_user];
    $schedule_info_result = $objData->Query($schedule_info_query, $schedule_info_params, 1, 1);

    if (empty($schedule_info_result)) {
        throw new Exception('Расписание не найдено или у вас нет к нему доступа.');
    }
    $scheduleInfo = $schedule_info_result[0];

    // Get bot timezone for conversion
    $bot_timezone = TimezoneHelper::getBotTimezoneFromScheduleId($scheduleId, $objData);

    // --- ЗАГРУЖАЕМ СЛОТЫ ---
    $slots_query = "
        SELECT 
            ss.id, 
            ss.slot_time_start, 
            ss.slot_time_end,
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
            // ✅ Convert from server timezone (UTC) to bot timezone for display
            // DB stores UTC, we need to show in bot timezone
            $dateTimeStart = TimezoneHelper::convertToBotTimezone($slot['slot_time_start'], $bot_timezone);
            $dateTimeEnd = TimezoneHelper::convertToBotTimezone($slot['slot_time_end'], $bot_timezone);
            
            if ($dateTimeStart === null || $dateTimeEnd === null) {
                // Fallback if conversion fails
                $dateTimeStart = new DateTime($slot['slot_time_start']);
                $dateTimeEnd = new DateTime($slot['slot_time_end']);
            }
            
            // Group by date in bot timezone
            $dateKey = $dateTimeStart->format('Y-m-d');

            if (!isset($slotsByDate[$dateKey])) {
                $slotsByDate[$dateKey] = [];
            }
            
            $slotsByDate[$dateKey][] = [
                'id' => $slot['id'],
                'time_start' => $dateTimeStart->format('H:i'),  // Time in bot timezone
                'time_end' => $dateTimeEnd->format('H:i'),      // Time in bot timezone
                'is_visible' => (int)$slot['is_visible'],
                'max_bookings' => (int)$slot['max_bookings'],
                'current_bookings' => (int)$slot['current_bookings']
            ];
        }
    }
    
    // --- ОТПРАВЛЯЕМ ВСЕ ДАННЫЕ ВМЕСТЕ ---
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