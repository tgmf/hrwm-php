<?php
// classes/ScheduleReporter.php

require_once __DIR__ . '/../logger.php';

class ScheduleReporter
{
    private $objData;
    private $objHistory;
    private $objTGbot;
    private $objScenarios;
    private $config;

    public function __construct($config, $objData, $objHistory, $objTGbot, $objScenarios)
    {
        $this->config = $config;
        $this->objData = $objData;
        $this->objHistory = $objHistory;
        $this->objTGbot = $objTGbot;
        $this->objScenarios = $objScenarios;
    }

    /**
     * Главный метод - генерирует отчеты для группы
     */
    public function generateReportForGroup($bot_token, $id_scenario, $period = 'day')
    {
        try {
            // Get all schedules for this bot via scenario
            $sql = 'SELECT id, name, destinations, id_scenario
                    FROM schedules
                    WHERE id_scenario = :id_scenario';
            $schedules = $this->objData->Query($sql, ['id_scenario' => $id_scenario], true, true);

            if (empty($schedules)) return;

            foreach ($schedules as $schedule) {
                $schedule_id   = $schedule['id'];
                $schedule_name = $schedule['name'];
                $message_type  = 'schedule_report_' . $schedule_id;

                // Resolve destinations: schedule setting takes priority, fall back to scenario settings
                $settings = $this->objScenarios->getSettings($id_scenario);
                $destinations = ReportingHelper::parseDestinations($schedule['destinations'] ?: $settings['destinations'] ?? '', $settings);

                if (empty($destinations)) {
                    logEvent('[ScheduleReporter] No destinations for schedule', ['schedule_id' => $schedule_id]);
                    continue;
                }

                try {
                    $report_text = $this->generateScheduleText($period, $schedule_id, $schedule_name, $id_scenario);

                    foreach ($destinations as $dest) {
                        $this->postOrUpdateSchedule($bot_token, $dest['chat_id'], $message_type, $report_text, $dest['thread_id']);
                    }
                } catch (Exception $e) {
                    logEvent('[ScheduleReporter] Error generating report', ['schedule_id' => $schedule_id, 'error' => $e->getMessage()], 'ERROR');
                }
            }
        } catch (Exception $e) {
            logEvent('[ScheduleReporter] Fatal error in generateReportForGroup', ['error' => $e->getMessage()], 'ERROR');
            throw $e;
        }
    }

    /**
     * Генерирует текст отчета по расписанию с учетом часового пояса бота.
     *
     * Поведение метода:
     * - подтягивает id_scenario, если оно не передано;
     * - определяет часовой пояс бота и форматирует все даты/время в нем;
     * - собирает слоты по периоду (day = текущий день, иначе окно в 30 дней);
     * - ограничивает вывод первыми 7 уникальными датами;
     * - формирует строки статусов слотов (занят/закрыт/истек/свободен);
     * - обрезает результат до безопасного лимита Telegram, не разрывая блоки дней.
     *
     * @param string|null $period Тип периода отчета: 'day' или расширенный режим.
     * @param int|string $schedule_id ID расписания.
     * @param string $schedule_name Название расписания для заголовка отчета.
     * @param int|string|null $id_scenario ID сценария (может быть null и тогда будет найден из БД).
     *
     * @return string Готовый HTML-текст отчета для отправки в Telegram.
     */
    private function generateScheduleText($period, $schedule_id, $schedule_name, $id_scenario)
    {
        // Single lookup: resolve id_scenario fallback + window settings in one query
        $schedule_meta = $this->objData->Query(
            'SELECT id_scenario, booking_window_days, report_window_days FROM schedules WHERE id = :schedule_id',
            [':schedule_id' => $schedule_id], false, true
        );

        if (empty($id_scenario)) {
            $id_scenario = $schedule_meta['id_scenario'] ?? null;
        }

        // report_window_days falls back to booking_window_days, then 30
        $report_window = (int)(
            $schedule_meta['report_window_days'] ??
            30
        );

        // CRITICAL: Get bot timezone for proper time display
        $bot_timezone = TimezoneHelper::getBotTimezoneFromScheduleId($schedule_id, $this->objData);
        $current_time_in_bot_tz = TimezoneHelper::formatForDisplay(
            date('Y-m-d H:i:s'), 
            $bot_timezone, 
            'd.m.Y H:i'
        );

        // Reporting window boundaries in server time; slot rendering below uses bot timezone.
        $date_from = date('Y-m-d');
        $period = $period ?? 'day';
        $date_to = ($period === 'day') ? date('Y-m-d') : date('Y-m-d', strtotime('+' . $report_window . ' days'));
        
        $sql = '
            SELECT 
                s.id as slot_id, 
                s.slot_time_start, 
                s.slot_time_end, 
                s.current_bookings, 
                s.is_visible,
                s.status as slot_status,
                sch.booking_lead_time_minutes,
                GROUP_CONCAT(DISTINCT
                    CONCAT_WS(";", 
                        b.chat_id, 
                        sub.user_name, 
                        sub.first_name
                    )
                    SEPARATOR "|"
                ) as bookings_info
            FROM 
                schedule_slots s
            LEFT JOIN 
                schedules sch ON s.id_schedule = sch.id
            LEFT JOIN 
                schedule_bookings b ON s.id = b.id_slot AND b.status = "active"
            LEFT JOIN 
                subscribers sub ON b.chat_id = sub.chat_id
            WHERE 
                DATE(s.slot_time_start) BETWEEN :date_from AND :date_to
                AND s.id_schedule = :schedule_id
            GROUP BY 
                s.id
            ORDER BY 
                s.slot_time_start ASC
        ';

        $params = [
            ':date_from' => $date_from, 
            ':date_to' => $date_to,
            ':schedule_id' => $schedule_id
        ];
        $header = "<b>РАСПИСАНИЕ {$schedule_name}</b>";
        $header .= "\n<i>Обновлено: " . $current_time_in_bot_tz . "</i> (" . $bot_timezone . ")";

        $slots = $this->objData->Query($sql, $params, true, true);

        if (empty($slots)) {
            return $header . "\n\nНа выбранный период нет слотов.";
        }

        // Keep at most 7 calendar days in the final report.
        $unique_dates = array();
        $filtered_slots = array();
        
        foreach ($slots as $slot) {
            $slot_dt_start = TimezoneHelper::convertToBotTimezone($slot['slot_time_start'], $bot_timezone);
            if ($slot_dt_start === null) {
                $slot_dt_start = new DateTime($slot['slot_time_start']);
            }
            
            $slot_date = $slot_dt_start->format('Y-m-d');
            
            if (!in_array($slot_date, $unique_dates)) {
                if (count($unique_dates) >= 7) {
                    break; // Stop after 7 days
                }
                $unique_dates[] = $slot_date;
            }
            
            $filtered_slots[] = $slot;
        }
        
        $slots = $filtered_slots;
        
        // Flat lines that are grouped by day and then packed under Telegram length limit.
        $report_lines = array();
        $current_date = '';
        $russian_weekdays = array('Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб');
        $now_timestamp = time();

        foreach ($slots as $slot) {
            // Convert UTC datetime from DB to bot timezone for display
            $slot_dt_start = TimezoneHelper::convertToBotTimezone($slot['slot_time_start'], $bot_timezone);
            $slot_dt_end = TimezoneHelper::convertToBotTimezone($slot['slot_time_end'], $bot_timezone);
            
            if ($slot_dt_start === null || $slot_dt_end === null) {
                // Fallback if conversion fails
                $slot_dt_start = new DateTime($slot['slot_time_start']);
                $slot_dt_end = new DateTime($slot['slot_time_end']);
            }
            
            $slot_timestamp = $slot_dt_start->getTimestamp();
            
            // Пропускаем скрытые слоты в выходные
            if ($slot['is_visible'] == 0 && in_array((int)$slot_dt_start->format('N'), array(6, 7))) {
                continue;
            }

            // Format date and time in bot timezone
            $slot_date = $slot_dt_start->format('d.m.Y');
            $day_of_week = $russian_weekdays[(int)$slot_dt_start->format('w')];

            if ($slot_date !== $current_date) {
                if ($current_date !== '') $report_lines[] = '';
                $report_lines[] = "<b>🗓 " . $slot_date . "  " . $day_of_week . "</b>";
                $current_date = $slot_date;
            }

            // Format times in bot timezone
            $time_start = $slot_dt_start->format('H:i');
            $time_end = $slot_dt_end->format('H:i');
            $line = "🕒 " . $time_start . "-" . $time_end . " ";

            $slot_is_in_the_past = ($slot_timestamp < $now_timestamp);
            $minutes_to_slot = ($slot_timestamp - $now_timestamp) / 60;
            $lead_time = isset($slot['booking_lead_time_minutes']) ? (int)$slot['booking_lead_time_minutes'] : 30;
            $booking_is_closed = ($minutes_to_slot < $lead_time);

            // Priority of states: booked -> closed -> expired -> available.
            if ((int)$slot['current_bookings'] > 0 && !empty($slot['bookings_info'])) {
                // Слот занят
                // $line .= "⛔️ <b>Занят:</b>";
                $booked_users_list = explode('|', $slot['bookings_info']);
                $booking_number = 1;

                foreach (array_unique($booked_users_list) as $user_data_str) {
                    if (empty($user_data_str)) continue;

                    $parts = explode(';', $user_data_str);
                    $chat_id_user = (isset($parts[0]) && !empty($parts[0])) ? trim($parts[0]) : null;
                    $user_name    = (isset($parts[1]) && !empty($parts[1]) && $parts[1] !== 'no_username') ? trim($parts[1]) : null;
                    $first_name   = (isset($parts[2]) && !empty($parts[2])) ? trim($parts[2]) : 'Имя не указано';

                    if ($chat_id_user) {
                        // Безопасная очистка имени для HTML
                        $clean_name = htmlspecialchars(trim($first_name), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        if ($clean_name === '') {
                            $clean_name = 'Имя не указано';
                        }

                        // Если есть username, делаем ссылку через t.me (Telegram не заменяет имя на юзернейм)
                        // Если username нет, делаем через tg://user?id=
                        if ($user_name) {
                            $profile_url = "https://t.me/" . urlencode($user_name);
                        } else {
                            $profile_url = "tg://user?id=" . urlencode($chat_id_user);
                        }

                        $name_link = '<a href="' . $profile_url . '">' . $clean_name . '</a>';

                        // Дополнительная информация (если нужна)
                        $user_info_extra = '';

                        // if($chat_id_user) {
                        //     if ($id_scenario) {
                        //         try {
                        //             // Get all unique tags with their last attempt numbers for this user in this scenario
                        //             $tags_result = $this->objHistory->getTagsWithLatestAttempts(
                        //                 $chat_id_user,
                        //                 $id_scenario
                        //             );

                        //             if ($tags_result && !empty($tags_result) && is_array($tags_result)) {
                        //                 $line .= "\n  {$booking_number}. <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> @" . htmlspecialchars($user_name);
                        //             } else {
                        //                 // No history found for this user in this scenario
                        //                 $line .= "\n  {$booking_number}. <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> @" . htmlspecialchars($user_name);
                        //             }
                        //         } catch (Exception $e) {
                        //             // If score fetching fails, just show user without score
                        //             $line .= "\n  {$booking_number}. <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> @" . htmlspecialchars($user_name);
                        //             logEvent("Error fetching scores for user", ['chat_id' => $chat_id_user, 'error' => $e->getMessage()], 'ERROR');
                        //         }
                        //     } else {
                        //         // No scenario/bot configured, show user without score
                        //         $line .= "\n  {$booking_number}. <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> @" . htmlspecialchars($user_name);
                        //     }
                        // }

                        // Выводим ТОЛЬКО номер и Имя-ссылку (без юзернейма рядом)
                        $line .= "\n  {$booking_number}. {$name_link}{$user_info_extra}";
                        $booking_number++;
                    }
                }
            } elseif ($slot['is_visible'] == 0 || $booking_is_closed) {
                // Слот закрыт
                // $line .= "🔒 <b>Закрыт</b>";
            } elseif ($slot_is_in_the_past) {
                // Слот в прошлом
                // $line .= "⏳ <i>Истек</i>";
            } else {
                // Слот свободен
                // $line .= "✅ <b>Свободен</b>";
            }

            $report_lines[] = $line;
        }

        // Fit as many complete days as possible within Telegram's 4096 char limit.
        // Never cut mid-day: if the next day block does not fit, stop before it.
        $limit = 4000;
        $output = $header . "\n\n";
        $current_day_lines = [];

        foreach ($report_lines as $line) {
            $is_day_header = (strpos($line, '🗓') !== false);

            if ($is_day_header && !empty($current_day_lines)) {
                $day_block = implode("\n", $current_day_lines) . "\n";
                if (strlen($output . $day_block) > $limit) break;
                $output .= $day_block;
                $current_day_lines = [];
            }

            $current_day_lines[] = $line;
        }

        // Append final day if it fits
        if (!empty($current_day_lines)) {
            $day_block = implode("\n", $current_day_lines);
            if (strlen($output . $day_block) <= $limit) $output .= $day_block;
        }

        return $output;
    }

    /**
    * Публикует или обновляет сообщение с отчетом
    * 
    * @param string $bot_token Bot token
    * @param string $group_chat_id Group chat ID
    * @param string $message_type Unique message type identifier
    * @param string $text Message text
    * @param int|null $thread_id Optional thread ID for forum supergroups
    */
    private function postOrUpdateSchedule($bot_token, $group_chat_id, $message_type, $text, $thread_id = null)
    {
        $sql_find = "SELECT message_id FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ? LIMIT 1";
        $result = $this->objData->Query($sql_find, array($group_chat_id, $message_type, $thread_id), false, true);
        
        $message_id_to_edit = (is_array($result) && isset($result['message_id'])) ? $result['message_id'] : null;

        // Build options with thread_id if provided
        $options = array(
            'parse_mode' => 'HTML', 
            'disable_web_page_preview' => true
        );

        if (!empty($thread_id) && is_numeric($thread_id)) {
            $options['message_thread_id'] = (int)$thread_id;
        }

        if ($message_id_to_edit) {    
            // ✅ Update existing message with HTML formatting
            $update_result = $this->objTGbot->editMessageText(
                $bot_token, 
                $group_chat_id, 
                $message_id_to_edit, 
                $text, 
                null, 
                $options
            );
            
            // Check if update failed because message was deleted
            if (isset($update_result['ok']) && $update_result['ok'] === false) {
                if (isset($update_result['description']) && 
                    (strpos($update_result['description'], 'message to edit not found') !== false ||
                     strpos($update_result['description'], 'message not found') !== false)) {
                    
                    // Delete the stale record from database
                    $sql_delete = "DELETE FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ?";
                    $this->objData->Query($sql_delete, array($group_chat_id, $message_type, $thread_id), false, false);
                    
                    // Set to null so we create a new message below
                    $message_id_to_edit = null;
                } else {
                    // Different error, just return
                    return;
                }
            } else {
                // Update was successful, update last_updated timestamp
                $this->objData->Query(
                    'UPDATE bot_pinned_messages SET last_updated = NOW() WHERE group_chat_id = ? AND message_type = ? AND thread_id <=> ?',
                    [$group_chat_id, $message_type, $thread_id],
                    false, false
                );
                return;
            }
        }
        
        // TODO: refactor to use messageSender
        // Send new message with HTML formatting (either no message_id or update failed due to deleted message)
        if (!$message_id_to_edit) {
            $response = $this->objTGbot->sendMessage(
                $bot_token, 
                $group_chat_id, 
                $text, 
                null, 
                $options
            );

            if (isset($response['ok']) && $response['ok'] === true) {
                $new_message_id = $response['result']['message_id'];

                $sql_insert = "INSERT INTO bot_pinned_messages (group_chat_id, thread_id, message_type, message_id) VALUES (?, ?, ?, ?)";
                $insert_result = $this->objData->Query($sql_insert, array($group_chat_id, $thread_id, $message_type, $new_message_id), false, false);
                if ($insert_result === false) {
                    logEvent("[ScheduleReporter] ERROR: Failed to insert new pinned message record", [
                        'group_chat_id' => $group_chat_id,
                        'message_type' => $message_type,
                        'message_id' => $new_message_id
                    ], 'ERROR');
                }
            } else {
                logEvent("[ScheduleReporter] ERROR: Failed to send new message", ['response' => $response], 'ERROR');
            }
        }
    }

    private function splitIntoChunks(string $text, int $limit = 3900): array
    {
        if (strlen($text) <= $limit) return [$text];

        $chunks = [];
        while (strlen($text) > $limit) {
            $pos = strrpos(substr($text, 0, $limit), "\n");
            $pos = ($pos !== false && $pos > $limit * 0.7) ? $pos : $limit;
            $chunks[] = substr($text, 0, $pos);
            $text = ltrim(substr($text, $pos), "\n");
        }
        if ($text !== '') $chunks[] = $text;
        return $chunks;
    }
}
