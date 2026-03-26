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
    public function generateReportForGroup($bot_token, $id_bot, $period = 'day')
    {
        try {
            // Get all schedules for this bot via scenario
            $sql = 'SELECT s.id, s.name, s.reporting_group_id, s.id_scenario
                    FROM schedules s
                    JOIN scenarios sc ON s.id_scenario = sc.id_scenario
                    WHERE sc.id_bot = :id_bot';
            $schedules = $this->objData->Query($sql, [':id_bot' => $id_bot], true, true);

            if (empty($schedules)) {
                return;
            }

            foreach ($schedules as $schedule) {
                $schedule_id   = $schedule['id'];
                $schedule_name = $schedule['name'];
                $id_scenario   = $schedule['id_scenario'];
                $message_type  = 'schedule_report_' . $schedule_id;

                // Resolve destinations: schedule setting takes priority, fall back to scenario settings
                $destinations = $this->resolveScheduleDestinations($schedule, $id_scenario);

                if (empty($destinations)) {
                    logEvent('[ScheduleReporter] No destinations for schedule', ['schedule_id' => $schedule_id]);
                    continue;
                }

                try {
                    $report_text = $this->generateScheduleText($period, $schedule_id, $schedule_name);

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
     * Resolves where to send a schedule report.
     * Priority: schedule's own reporting_group_id > scenario's group_chat_id + thread_ids['schedule']
     * Returns array of ['chat_id' => ..., 'thread_id' => ...]
     */
    private function resolveScheduleDestinations($schedule, $id_scenario)
    {
        // Priority 1: schedule-level setting (supports multi-destination + thread)
        if (!empty($schedule['reporting_group_id'])) {
            $fallback = $this->getFallbackChatId($id_scenario);
            return ReportingHelper::parseDestinations($schedule['reporting_group_id'], $fallback);
        }

        // Priority 2: scenario settings
        $settings  = $this->objScenarios->getSettings($id_scenario);
        $group_chat_id = $settings['group_chat_id'] ?? null;

        if (empty($group_chat_id)) return [];

        $dest_string = null;
        if (!empty($settings['thread_ids'])) {
            $thread_ids_array = json_decode($settings['thread_ids'], true);
            $dest_string = $thread_ids_array['schedule'] ?? $thread_ids_array['default'] ?? null;
        }

        if ($dest_string) {
            return ReportingHelper::parseDestinations($dest_string, $group_chat_id);
        }

        return [['chat_id' => $group_chat_id, 'thread_id' => null]];
    }

    // Получает fallback chat_id для сценария, если он нужен для разбора destinations
    private function getFallbackChatId($id_scenario)
    {
        $settings = $this->objScenarios->getSettings($id_scenario);
        return $settings['group_chat_id'] ?? null;
    }
    
    /**
     * Генерирует текст отчета по расписанию с учетом часового пояса бота
     */
    private function generateScheduleText($period = 'day', $schedule_id, $schedule_name)
    {
        // Получаем ID сценария для отображения баллов
        $sql_get_scenario = 'SELECT id_scenario FROM schedules WHERE id = :schedule_id LIMIT 1';
        $scenario_info = $this->objData->Query($sql_get_scenario, [':schedule_id' => $schedule_id], false, true);
        $report_scenario_id = (is_array($scenario_info) && isset($scenario_info['id_scenario'])) ? $scenario_info['id_scenario'] : null;
 
        // Get id_bot from scenarios table (schedules table doesn't have id_bot column)
        $report_bot_id = null;
        if ($report_scenario_id) {
            $sql_get_bot = 'SELECT id_bot FROM scenarios WHERE id_scenario = :id_scenario LIMIT 1';
            $bot_info = $this->objData->Query($sql_get_bot, [':id_scenario' => $report_scenario_id], false, true);
            $report_bot_id = (is_array($bot_info) && isset($bot_info['id_bot'])) ? $bot_info['id_bot'] : null;
        }

        // CRITICAL: Get bot timezone for proper time display
        $bot_timezone = TimezoneHelper::getBotTimezoneFromScheduleId($schedule_id, $this->objData);
        $current_time_in_bot_tz = TimezoneHelper::formatForDisplay(
            date('Y-m-d H:i:s'), 
            $bot_timezone, 
            'd.m.Y H:i'
        );

        $date_from = date('Y-m-d');
        $date_to = ($period === 'day') ? date('Y-m-d') : date('Y-m-d', strtotime('+30 days'));
        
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
        $period_text = ($period === 'day') ? 'на сегодня' : 'на неделю';
        $header = "<b>{$schedule_name}: расписание {$period_text}</b>";
        $header .= "\n<i>Обновлено: " . $current_time_in_bot_tz . "</i>";

        $slots = $this->objData->Query($sql, $params, true, true);

        if (empty($slots)) {
            return $header . "\n\nНа выбранный период нет слотов.";
        }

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

            if ((int)$slot['current_bookings'] > 0 && !empty($slot['bookings_info'])) {
                // Слот занят
                $line .= "⛔️ <b>Занят:</b>";
                $booked_users_list = explode('|', $slot['bookings_info']);
                $booking_number = 1;
                foreach (array_unique($booked_users_list) as $user_data_str) {
                    if (empty($user_data_str)) continue;

                    $parts = explode(';', $user_data_str);
                    $chat_id_user = isset($parts[0]) ? $parts[0] : null;
                    $user_name = (isset($parts[1]) && !empty($parts[1])) ? $parts[1] : 'no_username';
                    $first_name = (isset($parts[2]) && !empty($parts[2])) ? $parts[2] : 'Имя не указано';

                    // Truncate username if total length exceeds 30 characters
                    // Format: "{booking_number}. {first_name} @{user_name}"
                    $booking_num_str = (string)$booking_number;
                    $total_length = strlen($booking_num_str) + 2 + strlen($first_name) + 2 + strlen($user_name);
                    if ($total_length > 30) {
                        $max_username_length = 28 - strlen($booking_num_str) - 2 - strlen($first_name) - 2;
                        if ($max_username_length > 3) {
                            $user_name = substr($user_name, 0, $max_username_length - 3) . '...';
                        } else {
                            $user_name = substr($user_name, 0, 3) . '...';
                        }
                    }

                    if($chat_id_user) {
                        if ($report_scenario_id && $report_bot_id) {
                            try {
                                // Get all unique tags with their last attempt numbers for this user in this scenario
                                $tags_result = $this->objHistory->getTagsWithLatestAttempts(
                                    $chat_id_user,
                                    $report_scenario_id
                                );
     
                                if ($tags_result && !empty($tags_result) && is_array($tags_result)) {
                                    // Build scores for each tag
                                    // $score_parts = array();
                                    // foreach ($tags_result as $tag_data) {
                                    //     if (!is_array($tag_data) || !isset($tag_data['primary_tag'])) {
                                    //         continue;
                                    //     }
                                        
                                    //     $tag = $tag_data['primary_tag'];
                                    //     $try_num = (int)$tag_data['latest_try'];
     
                                    //     // Get score for this tag's last attempt
                                    //     $user_score = $this->objHistory->getTotalScoreForTry(
                                    //         $chat_id_user,
                                    //         $report_scenario_id,
                                    //         null, // no stepData
                                    //         $tag, // explicit tag
                                    //         $try_num // explicit attempt
                                    //     );
     
                                    //     // Skip tag name for 'default' tag, show all others
                                    //     if ($tag === 'default') {
                                    //         $score_parts[] = "<b>" . $user_score . "</b>";
                                    //     } else {
                                    //         $score_parts[] = $tag . ": <b>" . $user_score . "</b>";
                                    //     }
                                    // }
     
                                    // if (!empty($score_parts)) {
                                    //     // $scores_text = implode(' | ', $score_parts);
                                    //     $line .= "\n  <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> (@" . htmlspecialchars($user_name) . ")";// | " . $scores_text;
                                    // } else {
                                        // No scores calculated
                                        $line .= "\n  {$booking_number}. <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> @" . htmlspecialchars($user_name);
                                    // }
                                } else {
                                    // No history found for this user in this scenario
                                    $line .= "\n  {$booking_number}. <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> @" . htmlspecialchars($user_name);
                                }
                            } catch (Exception $e) {
                                // If score fetching fails, just show user without score
                                $line .= "\n  {$booking_number}. <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> @" . htmlspecialchars($user_name);
                                logEvent("Error fetching scores for user", ['chat_id' => $chat_id_user, 'error' => $e->getMessage()], 'ERROR');
                            }
                        } else {
                            // No scenario/bot configured, show user without score
                            $line .= "\n  {$booking_number}. <a href=\"tg://user?id=" . htmlspecialchars($chat_id_user) . "\">" . htmlspecialchars($first_name) . "</a> @" . htmlspecialchars($user_name);
                        }
                        $booking_number++;
                    }
                }
            } elseif ($slot['is_visible'] == 0 || $booking_is_closed) {
                // Слот закрыт
                $line .= "🔒 <b>Закрыта</b>";
            } elseif ($slot_is_in_the_past) {
                // Слот в прошлом
                $line .= "⏳ <i>Истек</i>";
            } else {
                // Слот свободен
                $line .= "✅ <b>Свободен</b>";
            }

            $report_lines[] = $line;
        }

        return $header . "\n\n" . implode("\n", $report_lines);
    }

    // /**
    //  * Получает расписания по ID группы отчетов
    //  */
    // private function getSchedulesByGroupId($group_id) {
    //     $sql = 'SELECT id, name FROM schedules WHERE reporting_group_id = :group_id';
    //     return $this->objData->Query($sql, [':group_id' => $group_id], true, true);
    // }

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
        $sql_find = "SELECT message_id FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ? LIMIT 1";
        $result = $this->objData->Query($sql_find, array($group_chat_id, $message_type), false, true);
        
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
                    $sql_delete = "DELETE FROM bot_pinned_messages WHERE group_chat_id = ? AND message_type = ?";
                    $this->objData->Query($sql_delete, array($group_chat_id, $message_type), false, false);
                    
                    // Set to null so we create a new message below
                    $message_id_to_edit = null;
                } else {
                    // Different error, just return
                    return;
                }
            } else {
                // Update was successful, return
                return;
            }
        }
        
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

                $sql_insert = "INSERT INTO bot_pinned_messages (group_chat_id, message_type, message_id) VALUES (?, ?, ?)";
                $insert_result = $this->objData->Query($sql_insert, array($group_chat_id, $message_type, $new_message_id), false, false);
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
}