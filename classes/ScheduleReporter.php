<?php
// classes/ScheduleReporter.php

require_once __DIR__ . '/../logger.php';

class ScheduleReporter
{
    /**
     * Texts of the report, used while the schedule block's own one (same key in params) is empty; the editor
     * prefills new blocks with them. HTML works in the header and the "no slots" text; {schedule_name},
     * {updated_at} and {timezone} only in the header. The weekdays are a comma-separated list from Monday to Sunday.
     */
    const DEFAULT_TEXTS = [
        'report_header'        => "<b>РАСПИСАНИЕ {schedule_name}</b>\n<i>Обновлено: {updated_at}</i> ({timezone})",
        'report_weekdays'      => 'Пн, Вт, Ср, Чт, Пт, Сб, Вс',
        'report_no_slots_text' => 'На выбранный период нет слотов.',
        'report_no_name_label' => 'Имя не указано',
    ];

    private $objData;
    private $objHistory;
    private $objTGbot;
    private $objScenarios;
    private $objPinnedMessagePoster;
    private $config;

    public function __construct($config, $objData, $objHistory, $objTGbot, $objScenarios, $objPinnedMessagePoster)
    {
        $this->config = $config;
        $this->objData = $objData;
        $this->objHistory = $objHistory;
        $this->objTGbot = $objTGbot;
        $this->objScenarios = $objScenarios;
        $this->objPinnedMessagePoster = $objPinnedMessagePoster;
    }

    /**
     * Главный метод - генерирует отчеты для группы
     */
    public function generateReportForGroup($bot_token, $id_bot, $id_scenario, $period = 'day')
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

                // Every module block of the schedule reports its own tag to its own destinations
                // (block field > schedule setting > scenario setting); see composeTargets
                $settings = $this->objScenarios->getSettings($id_scenario);
                $targets = self::composeTargets($this->getScheduleBlocks($id_scenario, $schedule_id), $schedule['destinations'], $settings);

                if (empty($targets)) {
                    logEvent('[ScheduleReporter] No destinations for schedule', ['schedule_id' => $schedule_id]);
                    continue;
                }

                try {
                    // One text per distinct composition of tags and report texts, shared by the destinations that have it
                    $texts = [];
                    foreach ($targets as $target) {
                        $signature = json_encode([$target['tag_map'], $target['texts']]);
                        if (!isset($texts[$signature])) {
                            $texts[$signature] = $this->generateScheduleText($period, $schedule_id, $schedule_name, $id_scenario, $target['tag_map'], $target['texts']);
                        }
                        $this->objPinnedMessagePoster->postOrUpdate($bot_token, (int)$id_bot, $target['chat_id'], $message_type, $texts[$signature], $target['thread_id'], (int)$id_scenario);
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

    /** The published module blocks that point at the schedule (their tags, destinations and report settings) */
    private function getScheduleBlocks($id_scenario, $schedule_id)
    {
        return (array)$this->objData->Query(
            "SELECT block_tags, params_json FROM fsm_states
            WHERE id_scenario = :id_scenario AND module_key = 'schedule' AND next_module_id = :schedule_id
            ORDER BY id_state",
            ['id_scenario' => $id_scenario, 'schedule_id' => $schedule_id], true, true
        );
    }

    /**
     * Who gets which report. Each module block of the schedule sends its own tag's subscribers to ITS destinations:
     * block field > schedule setting > scenario setting (each may hold ids, id:thread, {var} and {var}:thread).
     * Blocks that resolve to the same destination are merged: that destination's report shows every one of their tags.
     * A schedule without blocks reports everybody to the schedule / scenario destinations.
     * The report texts (DEFAULT_TEXTS) come from the blocks too: of merged blocks, the first one that changed a text wins.
     *
     * @param array       $blocks               Rows with block_tags and params_json
     * @param string|null $schedule_destinations schedules.destinations
     * @param array       $settings             Scenario settings (destination variables, fallback)
     * @return array[] [['chat_id', 'thread_id', 'tag_map', 'texts']], tag_map = tag => show the tag in the report,
     *                 null = everybody; texts = the changed report texts only
     */
    public static function composeTargets(array $blocks, $schedule_destinations, array $settings)
    {
        $fallback = $schedule_destinations ?: ($settings['destinations'] ?? '');

        if (empty($blocks)) {
            $targets = [];
            foreach (ReportingHelper::parseDestinations($fallback, $settings) as $dest) {
                $targets[$dest['chat_id'] . '|' . $dest['thread_id']] = ['chat_id' => $dest['chat_id'], 'thread_id' => $dest['thread_id'], 'tag_map' => null, 'texts' => []];
            }
            return array_values($targets);
        }

        $targets = [];
        foreach ($blocks as $block) {
            $params = !empty($block['params_json']) ? json_decode($block['params_json'], true) : [];
            $params = is_array($params) ? $params : [];

            $own = $params['destinations'] ?? '';
            $own = is_array($own) ? implode(',', $own) : trim((string)$own);
            $tag = BookingService::tagOf($block);
            $show = !empty($params['show_tag_in_report']);
            $texts = [];
            foreach (self::DEFAULT_TEXTS as $text_key => $default) {
                $text = trim($params[$text_key] ?? '');
                if ($text !== '' && $text !== $default) {
                    $texts[$text_key] = $text;
                }
            }

            foreach (ReportingHelper::parseDestinations($own !== '' ? $own : $fallback, $settings) as $dest) {
                $key = $dest['chat_id'] . '|' . $dest['thread_id'];
                if (!isset($targets[$key])) {
                    $targets[$key] = ['chat_id' => $dest['chat_id'], 'thread_id' => $dest['thread_id'], 'tag_map' => [], 'texts' => []];
                }
                $targets[$key]['texts'] += $texts;
                $targets[$key]['tag_map'][$tag] = !empty($targets[$key]['tag_map'][$tag]) || $show;
            }
        }
        return array_values($targets);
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
     * @param array|null $tag_map Теги, чьи записи попадают в отчет: тег => показывать ли тег перед именем
     *                            (null = все записи, без тегов); см. composeTargets().
     * @param array $texts Тексты отчета, заданные в блоке; остальные берутся из DEFAULT_TEXTS.
     *
     * @return string Готовый HTML-текст отчета для отправки в Telegram.
     */
    private function generateScheduleText($period, $schedule_id, $schedule_name, $id_scenario, $tag_map = null, array $texts = [])
    {
        $texts += self::DEFAULT_TEXTS;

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
            $schedule_meta['booking_window_days'] ??
            30
        );

        // CRITICAL: Get bot timezone for proper time display
        $bot_timezone = TimezoneHelper::getBotTimezoneFromScheduleId($schedule_id, $this->objData);
        $current_time_in_bot_tz = TimezoneHelper::formatForDisplay(
            date('Y-m-d H:i:s'), 
            $bot_timezone, 
            'd.m.Y H:i'
        );

        // Reporting window: whole local days of the bot (today .. today + window), as UTC bounds for the slot
        // times, which are stored in UTC. Slot rendering below uses the bot timezone as well.
        $period = $period ?? 'day';
        try {
            $zone = new DateTimeZone($bot_timezone);
            $server_zone = new DateTimeZone(TimezoneHelper::getServerTimezone());
            $window_start = new DateTime('today', $zone);
            $window_end = new DateTime('today', $zone);
            $window_end->modify('+' . (($period === 'day') ? 1 : $report_window + 1) . ' days');
            $date_from = $window_start->setTimezone($server_zone)->format('Y-m-d H:i:s');
            $date_to = $window_end->setTimezone($server_zone)->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            $date_from = date('Y-m-d') . ' 00:00:00';
            $date_to = date('Y-m-d', strtotime('+' . (($period === 'day') ? 1 : $report_window + 1) . ' days')) . ' 00:00:00';
        }
        
        $sql = '
            SELECT 
                s.id as slot_id, 
                s.slot_time_start, 
                s.slot_time_end, 
                s.current_bookings, 
                s.is_visible,
                sch.booking_lead_time_minutes,
                GROUP_CONCAT(DISTINCT
                    IF(b.chat_id IS NULL, NULL, CONCAT_WS(";",
                        b.chat_id,
                        IFNULL(sub.user_name, ""),
                        IFNULL(sub.first_name, ""),
                        IFNULL(HEX(b.primary_tag), "")
                    ))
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
                s.slot_time_start >= :date_from AND s.slot_time_start < :date_to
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
        $header = strtr($texts['report_header'], [
            '{schedule_name}' => $schedule_name,
            '{updated_at}'    => $current_time_in_bot_tz,
            '{timezone}'      => $bot_timezone,
        ]);

        $slots = $this->objData->Query($sql, $params, true, true);

        if (empty($slots)) {
            return $header . "\n\n" . $texts['report_no_slots_text'];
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
        // Monday first; an incomplete list would name the days wrong, so the standard one is used instead
        $weekdays = array_map('trim', explode(',', $texts['report_weekdays']));
        if (count($weekdays) !== 7) {
            $weekdays = explode(', ', self::DEFAULT_TEXTS['report_weekdays']);
        }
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
            $day_of_week = htmlspecialchars($weekdays[(int)$slot_dt_start->format('N') - 1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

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
                    $first_name   = (isset($parts[2]) && !empty($parts[2])) ? trim($parts[2]) : $texts['report_no_name_label'];

                    // The tag of the block the booking was made through (hex); no tag = the default tag
                    $booking_tag = (isset($parts[3]) && $parts[3] !== '') ? (string)hex2bin($parts[3]) : '';
                    $booking_tag_key = $booking_tag !== '' ? $booking_tag : 'default';
                    if ($tag_map !== null && !array_key_exists($booking_tag_key, $tag_map)) {
                        continue; // not a tag of this report
                    }

                    if ($chat_id_user) {
                        // Безопасная очистка имени для HTML
                        $clean_name = htmlspecialchars(trim($first_name), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        if ($clean_name === '') {
                            $clean_name = htmlspecialchars($texts['report_no_name_label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
                        $tag_prefix = ($tag_map !== null && $booking_tag !== '' && !empty($tag_map[$booking_tag_key]))
                            ? htmlspecialchars($booking_tag, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ' · '
                            : '';
                        $line .= "\n  {$booking_number}. {$tag_prefix}{$name_link}{$user_info_extra}";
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
