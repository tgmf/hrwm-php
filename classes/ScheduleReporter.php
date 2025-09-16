<?php
// Файл: classes/ScheduleReporter.php - НОВАЯ ВЕРСИЯ С ИЗОЛЯЦИЕЙ ОТЧЕТОВ

class ScheduleReporter
{
    private $objData;
    private $objHistory;
    private $objTGbot;
    private $config;

    public function __construct($config, $objData, $objHistory, $objTGbot)
    {
        $this->config = $config;
        $this->objData = $objData;
        $this->objHistory = $objHistory;
        $this->objTGbot = $objTGbot;
    }

    // =========================================================================
    // >>>>> ИЗМЕНЕНИЕ 1: Новый главный метод <<<<<
    // Он заменяет старый updateReport. Теперь он принимает ID группы как точку входа.
    // =========================================================================
    public function generateReportForGroup($bot_token, $group_chat_id, $period = 'day')
    {
        // 1. Находим все расписания, которые привязаны к этой группе
        $schedules = $this->getSchedulesByGroupId($group_chat_id);

        if (empty($schedules)) {
            // Если для этой группы нет настроенных отчетов, можно уведомить администратора.
            // $this->objTGbot->sendMessage($bot_token, $group_chat_id, "Для этой группы не настроено ни одного отчета по расписаниям.");
            return;
        }

        // 2. Для КАЖДОГО найденного расписания генерируем и публикуем свой отчет.
        foreach ($schedules as $schedule) {
            $schedule_id = $schedule['id'];
            $schedule_name = $schedule['name'];
            $message_type = 'schedule_report_' . $schedule_id; // Уникальный тип сообщения для каждого расписания

            // 3. Генерируем текст отчета, передавая ID конкретного расписания
            $report_text = $this->generateScheduleText($period, $schedule_id, $schedule_name);

            // 4. Публикуем или обновляем отчет, используя уникальный message_type
            $this->postOrUpdateSchedule($bot_token, $group_chat_id, $message_type, $report_text);
        }
    }
    
    // =========================================================================
    // >>>>> ИЗМЕНЕНИЕ 2: Метод generateScheduleText теперь принимает ID расписания <<<<<
    // =========================================================================
// Файл: classes/ScheduleReporter.php

private function generateScheduleText($period = 'day', $schedule_id, $schedule_name)
{
    // =========================================================================
    // >>>>> ИЗМЕНЕНИЕ 1: Получаем ID сценария, к которому привязан этот отчет <<<<<
    // =========================================================================
    $sql_get_scenario = "SELECT id_scenario FROM schedules WHERE id = :schedule_id LIMIT 1";
    $scenario_info = $this->objData->Query($sql_get_scenario, [':schedule_id' => $schedule_id], false, true);
    
    // Сохраняем ID сценария в переменную. Если он не найден, балл отображаться не будет.
    $report_scenario_id = (is_array($scenario_info) && isset($scenario_info['id_scenario'])) ? $scenario_info['id_scenario'] : null;

    $date_from = date('Y-m-d');
    $date_to = ($period === 'day') ? date('Y-m-d') : date('Y-m-d', strtotime('+6 days'));
    
    // >>>>> ВАШ SQL-ЗАПРОС ОСТАЕТСЯ БЕЗ ИЗМЕНЕНИЙ <<<<<
    $sql = "
        SELECT 
            s.id as slot_id, 
            s.slot_time_start, 
            s.slot_time_end, 
            s.current_bookings, 
            s.is_visible,
            s.status as slot_status, -- Добавляем статус слота для отображения
            sch.booking_lead_time_minutes,
            GROUP_CONCAT(DISTINCT
                CONCAT_WS(';', 
                    b.chat_id, 
                    sub.user_name, 
                    sub.first_name
                )
                SEPARATOR '|'
            ) as bookings_info
        FROM 
            schedule_slots s
        LEFT JOIN 
            schedules sch ON s.id_schedule = sch.id
        LEFT JOIN 
            schedule_bookings b ON s.id = b.id_slot AND b.status = 'active'
        LEFT JOIN 
            subscribers sub ON b.chat_id = sub.chat_id
        WHERE 
            DATE(s.slot_time_start) BETWEEN :date_from AND :date_to
            AND s.id_schedule = :schedule_id
        GROUP BY 
            s.id -- Убираем sub.chat_id из GROUP BY, чтобы не дублировать слоты
        ORDER BY 
            s.slot_time_start ASC
    ";
    
    $params = [
        ':date_from' => $date_from, 
        ':date_to' => $date_to,
        ':schedule_id' => $schedule_id
    ];

    $slots = $this->objData->Query($sql, $params, true, true);

    $period_text = ($period === 'day') ? "на сегодня" : "на неделю";
    $header = "<b>{$schedule_name}: расписание {$period_text}</b>";

    if (empty($slots)) {
        return $header . "\n\nНа выбранный период нет слотов.";
    }
    
    $report_lines = array();
    $current_date = '';
    $russian_weekdays = array('Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб');
    $now_timestamp = time();

    // =========================================================
    // >>>>> ВОТ ЦИКЛ, КОТОРЫЙ ВЫ ИСКАЛИ <<<<<
    // =========================================================
    foreach ($slots as $slot) {
        $slot_timestamp = strtotime($slot['slot_time_start']);
        
        // Пропускаем скрытые слоты в выходные, если это ваша бизнес-логика
        if ($slot['is_visible'] == 0 && in_array(date('N', $slot_timestamp), array(6, 7))) {
            continue;
        }
        
        $slot_date = date('d.m.Y', $slot_timestamp);
        $day_of_week = $russian_weekdays[date('w', $slot_timestamp)];
        
        if ($slot_date !== $current_date) {
            if ($current_date !== '') $report_lines[] = ''; // Пустая строка для разделения дней
            $report_lines[] = "<b>🗓 " . $slot_date . " (" . $day_of_week . ")</b>";
            $current_date = $slot_date;
        }

        $time_start = date('H:i', $slot_timestamp);
        $time_end = date('H:i', strtotime($slot['slot_time_end']));
        $line = "🕒 " . $time_start . "-" . $time_end . " ";
        
        $minutes_to_slot = ($slot_timestamp - $now_timestamp) / 60;
        $lead_time = isset($slot['booking_lead_time_minutes']) ? (int)$slot['booking_lead_time_minutes'] : 30;

// >>>>>>>>> НАЧАЛО ФИНАЛЬНОГО БЛОКА ЛОГИКИ (ЗАМЕНИТЕ СТАРЫЙ) <<<<<<<<<<<
$now_timestamp = time(); // Убедимся, что переменная определена здесь
$slot_timestamp = strtotime($slot['slot_time_start']);
$slot_is_in_the_past = ($slot_timestamp < $now_timestamp);
$minutes_to_slot = ($slot_timestamp - $now_timestamp) / 60;
$lead_time = isset($slot['booking_lead_time_minutes']) ? (int)$slot['booking_lead_time_minutes'] : 30;
$booking_is_closed = ($minutes_to_slot < $lead_time);

if ((int)$slot['current_bookings'] > 0 && !empty($slot['bookings_info'])) {
    // 1. ПРИОРИТЕТ: Слот кем-то занят.
    $line .= "⛔️ <b>Занят:</b>";
    $booked_users_list = explode('|', $slot['bookings_info']);
    foreach (array_unique($booked_users_list) as $user_data_str) {
        if (empty($user_data_str)) continue;

        $parts = explode(';', $user_data_str);

        // Код, совместимый со старым PHP
        $chat_id_user = isset($parts[0]) ? $parts[0] : null;
        $user_name = (isset($parts[1]) && !empty($parts[1])) ? $parts[1] : 'no_username';
        $first_name = (isset($parts[2]) && !empty($parts[2])) ? $parts[2] : 'Имя не указано';

        // =========================================================================
        // >>>>> ИЗМЕНЕНИЕ 2: Используем правильную логику подсчета балла <<<<<
        // =========================================================================
        if($chat_id_user) {
            // Проверяем, удалось ли нам на Шаге 1 найти ID сценария для этого отчета
            if ($report_scenario_id) {
                 // Сначала получаем номер ПОСЛЕДНЕЙ попытки пользователя в НУЖНОМ сценарии
                 $last_try_number = $this->objHistory->getLastTryNumber($chat_id_user, $report_scenario_id);
                 
                 // Теперь считаем балл для этой конкретной попытки в этом конкретном сценарии
                 $user_score = $this->objHistory->getTotalScoreForTry($chat_id_user, $report_scenario_id, $last_try_number);

                 $line .= "\n  <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> (@" . htmlspecialchars($user_name) . ")|<b>" . $user_score . "</b>";
            } else {
                 // Аварийный случай: если ID сценария не найден, просто выводим имя пользователя без балла
                 $line .= "\n  <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> (@" . htmlspecialchars($user_name) . ")";
            }
        }
    }
} elseif ($slot['is_visible'] == 0) {
    // 2. НОВАЯ ПРОВЕРКА: Слот вручную заблокирован администратором.
    $line .= "🔒 <b>Заблокирован</b>";

} elseif ($slot_is_in_the_past) {
    // 3. Если слот не занят и не заблокирован, но его время уже прошло.
    $line .= "⏳ <i>Истек</i>";

} else {
    // 6. Во всех остальных случаях слот свободен.
    $line .= "✅ <i>Свободен</i>";
}

$report_lines[] = $line;
		// >>>>>>>>> КОНЕЦ НОВОГО БЛОКА <<<<<<<<<<<
    }

    return $header . "\n\n" . implode("\n", $report_lines);
}
    
    // Этот метод не трогаем, он работает как надо.
    private function postOrUpdateSchedule($bot_token, $group_chat_id, $message_type, $text)
    {
        $sql_find = "SELECT message_id FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? LIMIT 1";
        $result = $this->objData->Query($sql_find, array($group_chat_id, $message_type), false, true);
        
        $message_id_to_edit = (is_array($result) && isset($result['message_id'])) ? $result['message_id'] : null;
        
        if ($message_id_to_edit) {
            $this->objTGbot->editMessageText($bot_token, $group_chat_id, $message_id_to_edit, $text, null, array('parse_mode' => 'HTML', 'disable_web_page_preview' => true));
            return;
        }
        
        $response = $this->objTGbot->sendMessage($bot_token, $group_chat_id, $text, null, array('parse_mode' => 'HTML', 'disable_web_page_preview' => true));
        
        if (isset($response['ok']) && $response['ok'] === true) {
            $new_message_id = $response['result']['message_id'];
            
            $sql_delete = "DELETE FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ?";
            $this->objData->Query($sql_delete, array($group_chat_id, $message_type), false, false);

            $sql_insert = "INSERT INTO bot_pinned_messages (group_chat_id, message_type, message_id) VALUES (?, ?, ?)";
            $this->objData->Query($sql_insert, array($group_chat_id, $message_type, $new_message_id), false, false);
        }
    }

    // =========================================================================
    // >>>>> ИЗМЕНЕНИЕ 3: Новый вспомогательный метод для поиска расписаний <<<<<
    // =========================================================================
    private function getSchedulesByGroupId($group_id) {
        $sql = "SELECT id, name FROM schedules WHERE reporting_group_id = :group_id";
        return $this->objData->Query($sql, [':group_id' => $group_id], true, true);
    }
}