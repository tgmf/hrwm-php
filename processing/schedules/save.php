<?php
// /processing/schedules/save.php

header('Content-Type: application/json');

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');
     
// открываем сессию
$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();
$objSchedules->getObjDatabase($objData); 

// --- Получение данных ---
$scheduleId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$payload = json_decode(file_get_contents('php://input'), true);

if ($scheduleId === 0 || $payload === null) {
    echo json_encode(['status' => 'error', 'message' => 'Недостаточно данных.']);
    exit;
}

if (!$objSchedules->scheduleBelongsToUser($id_user, $scheduleId)) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Расписание не найдено.']);
    exit;
}

$settings = $payload['settings'];
$editedSlots = $payload['slots'] ?? [];
$mode = $payload['mode'] ?? 'save'; // 'generate' | 'save'

// Get bot timezone from schedule
$bot_timezone = TimezoneHelper::getBotTimezoneFromScheduleId($scheduleId, $objData);

try {
    // --- 1. Сохраняем основные настройки расписания ---
    $settings_json = json_encode($settings);
    $objSchedules->updateSchedules($scheduleId, $id_user, $settings, $settings_json);

    if ($mode === 'generate') {
        // >>> СЦЕНАРИЙ 1: Генерация слотов <<<
        
        // Проверяем, выбрал ли пользователь хотя бы один рабочий день
        $workdays = isset($settings['workdays']) && is_array($settings['workdays']) ? $settings['workdays'] : [];
        if (empty($workdays)) {
            // Если дни не выбраны, сообщаем об ошибке и выходим
            echo json_encode(['status' => 'error', 'message' => 'Ошибка: Не выбраны рабочие дни недели в настройках. Генерация невозможна.']);
            exit;
        }
        
        // Slot times are stored in UTC; the dates compared with the period below are the bot's local days
        $query_existing_dates = "SELECT slot_time_start FROM schedule_slots WHERE id_schedule = :id_schedule";
        $results = $objData->Query($query_existing_dates, ['id_schedule' => $scheduleId], 1, 1);
        $existingDates = [];
        foreach ((array)$results as $row) {
            $local = TimezoneHelper::convertToBotTimezone($row['slot_time_start'], $bot_timezone);
            $existingDates[] = $local ? $local->format('Y-m-d') : substr($row['slot_time_start'], 0, 10);
        }
        $existingDates = array_values(array_unique($existingDates));

        $requiredDates = [];
        $startDate = new DateTime($settings['period_start']);
        $endDate = new DateTime($settings['period_end']);
        $interval = new DateInterval('P1D');
        // Используем старый, совместимый синтаксис для PHP < 7.0
        $periodEndDate = clone $endDate;
        $periodEndDate->modify('+1 day');
        $period = new DatePeriod($startDate, $interval, $periodEndDate);
        foreach ($period as $date) {
            $requiredDates[] = $date->format('Y-m-d');
        }
        
        $datesToGenerate = array_diff($requiredDates, $existingDates);
        
        if (empty($datesToGenerate)) {
            echo json_encode(['status' => 'success', 'message' => 'Все слоты в указанном диапазоне уже существуют.']);
            exit;
        }

        $slotsToSave = [];
        $default_max_bookings = isset($settings['default_max_bookings']) ? (int)$settings['default_max_bookings'] : 1;
        if ($default_max_bookings < 1) $default_max_bookings = 1;
        
        foreach ($datesToGenerate as $dateString) {
            $date = new DateTime($dateString);
            $dayOfWeek = (int)$date->format('w');
            
            if (in_array($dayOfWeek, $workdays)) {
                // $currentTime = new DateTime($date->format('Y-m-d') . ' ' . $settings['worktime_start']);
                // $workEndTime = new DateTime($date->format('Y-m-d') . ' ' . $settings['worktime_end']);
                
                // Because worktime_start/worktime_end from settings_json are in bot timezone
                $currentTime = new DateTime(
                    $date->format('Y-m-d') . ' ' . $settings['worktime_start'],
                    new DateTimeZone($bot_timezone)
                );
                $workEndTime = new DateTime(
                    $date->format('Y-m-d') . ' ' . $settings['worktime_end'],
                    new DateTimeZone($bot_timezone)
                );

                while ($currentTime < $workEndTime) {
                    $slotStartTime = clone $currentTime;
                    $currentTime->modify('+' . $settings['slot_duration'] . ' minutes');
                    if ($currentTime > $workEndTime) break;
                    $slotEndTime = clone $currentTime;
                    
                    $slotStartTime->setTimezone(new DateTimeZone(TimezoneHelper::getServerTimezone()));
                    $slotEndTime->setTimezone(new DateTimeZone(TimezoneHelper::getServerTimezone()));
                    
                    $slotsToSave[] = [
                        'slot_time_start' => $slotStartTime->format('Y-m-d H:i:s'),
                        'slot_time_end' => $slotEndTime->format('Y-m-d H:i:s'),
                        'is_visible' => 1,
                        'max_bookings' => $default_max_bookings
                    ];
                    $currentTime->modify('+' . $settings['break_duration'] . ' minutes');
                }
            }
        }
        
        if (!empty($slotsToSave)) {
            $query_insert = "INSERT INTO schedule_slots (id_schedule, slot_time_start, slot_time_end, is_visible, max_bookings, current_bookings) VALUES (:id_schedule, :start, :end, :is_visible, :max_bookings, 0)";
            foreach ($slotsToSave as $slot) {
                $params_insert = [ 
                    'id_schedule' => $scheduleId, 
                    'start' => $slot['slot_time_start'], 
                    'end' => $slot['slot_time_end'], 
                    'is_visible' => $slot['is_visible'], 
                    'max_bookings' => $slot['max_bookings'] 
                ];
                $objData->Query($query_insert, $params_insert, 0, 0);
            }
            $message = 'Расписание успешно дополнено. Добавлено ' . count($slotsToSave) . ' новых слотов.';
        } else {
            $message = 'Новые слоты для генерации не найдены (возможно, пропущенные дни являются выходными).';
        }
        echo json_encode(['status' => 'success', 'message' => $message]);

    } else {
        // >>> СЦЕНАРИЙ 2: РУЧНОЕ ОБНОВЛЕНИЕ СЛОТОВ <<<
        
        $query_get_ids = "SELECT id, slot_time_start, slot_time_end, current_bookings FROM schedule_slots WHERE id_schedule = :id_schedule";
        $existingSlotsDb = $objData->Query($query_get_ids, ['id_schedule' => $scheduleId], 1, 1);
        $existingIds = array_map(function($slot) { return $slot['id']; }, $existingSlotsDb);

        // The time of a slot that already has bookings can't change: the booked users' reminders and their stored
        // booking times would no longer match. Checked before anything is written, so a rejected save changes nothing.
        $existingById = [];
        foreach ($existingSlotsDb as $existingSlot) {
            $existingById[(int)$existingSlot['id']] = $existingSlot;
        }
        foreach ($editedSlots as $slot) {
            $slotId = !empty($slot['id']) ? (int)$slot['id'] : null;
            if (!$slotId || empty($existingById[$slotId]) || (int)$existingById[$slotId]['current_bookings'] === 0) continue;

            $start_server = TimezoneHelper::convertToServerTimezone($slot['date'] . ' ' . $slot['time_start'] . ':00', $bot_timezone);
            $end_server   = TimezoneHelper::convertToServerTimezone($slot['date'] . ' ' . $slot['time_end'] . ':00', $bot_timezone);
            if (strtotime($start_server) !== strtotime($existingById[$slotId]['slot_time_start'])
                || strtotime($end_server) !== strtotime($existingById[$slotId]['slot_time_end'])) {
                http_response_code(409);
                echo json_encode(['status' => 'error', 'message' => 'Нельзя изменить время слота, на который уже есть записи. Сначала отмените записи.']);
                exit;
            }
        }

        $idsFromFrontend = [];

        foreach ($editedSlots as $slot) {
            $slotId = !empty($slot['id']) ? (int)$slot['id'] : null;
            if ($slotId) { $idsFromFrontend[] = $slotId; }

            // Convert from bot timezone to server timezone before saving
            // Frontend sends times in bot timezone, we need to save in server timezone
            $start_server = TimezoneHelper::convertToServerTimezone(
                $slot['date'] . ' ' . $slot['time_start'] . ':00',
                $bot_timezone
            );
            $end_server = TimezoneHelper::convertToServerTimezone(
                $slot['date'] . ' ' . $slot['time_end'] . ':00',
                $bot_timezone
            );

            $params = [
                'id_schedule' => $scheduleId,
                'start' => $start_server,
                'end' => $end_server,
                'is_visible' => $slot['is_visible'] ? 1 : 0,
                'max_bookings' => isset($slot['max_bookings']) && (int)$slot['max_bookings'] > 0 ? (int)$slot['max_bookings'] : 1
            ];

            if ($slotId && in_array($slotId, $existingIds)) {
                $query_update = "
                    UPDATE schedule_slots SET
                        slot_time_start = :start,
                        slot_time_end = :end,
                        is_visible = :is_visible,
                        max_bookings = :max_bookings
                    WHERE id = :id AND id_schedule = :id_schedule
                ";
                $params['id'] = $slotId;
                $objData->Query($query_update, $params, 0, 0);
            } else {
                $query_insert = "
                    INSERT INTO schedule_slots 
                        (id_schedule, slot_time_start, slot_time_end, is_visible, max_bookings, current_bookings)
                    VALUES
                        (:id_schedule, :start, :end, :is_visible, :max_bookings, 0)
                ";
                $objData->Query($query_insert, $params, 0, 0);
            }
        }

        $idsToDelete = array_diff($existingIds, $idsFromFrontend);
        $keptWithBookings = 0;
        if (!empty($idsToDelete)) {
            $placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
            // Slots with bookings are never deleted
            $query_delete = "
                DELETE FROM schedule_slots
                WHERE id IN ($placeholders) AND id_schedule = ? AND current_bookings = 0
            ";
            $deleteParams = array_merge(array_values($idsToDelete), [$scheduleId]);
            $deletedCount = (int)$objData->Query($query_delete, $deleteParams, 0, 0);
            $keptWithBookings = count($idsToDelete) - $deletedCount;
        }

        $message = 'Изменения в слотах успешно сохранены.';
        if ($keptWithBookings > 0) {
            $message .= ' Не удалено слотов с записями: ' . $keptWithBookings . '.';
        }
        echo json_encode(['status' => 'success', 'message' => $message]);
    }

} catch (Exception $e) {
    http_response_code(500); 
    echo json_encode(['status' => 'error', 'message' => 'Ошибка сервера: ' . $e->getMessage()]);
}