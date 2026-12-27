<?php

class ScheduleModule extends Base // Наследуемся от Base, как и другие твои классы
{
    /**
     * Messages and button labels of a schedule block, used while the block's own one (same key in params) is
     * empty; the editor prefills new blocks with them. {schedule_date} and {schedule_timezone} work only in
     * messages shown with slots, see buildBookingMessageText(); {free_places} only in free_places_*label, which
     * follows the time on a slot button (the short one from 8 slots a day, two buttons in a row).
     * date_format, date_months and report_weekdays (from Monday) form {schedule_date}, see formatDate(); the weekdays
     * are also used in the auto-report (ScheduleReporter), hence the key.
     */
    const DEFAULT_TEXTS = [
        'text'            => "Сейчас выбрана дата:\n\n 📅 {schedule_date}\n\nОсталось выбрать удобный вам слот времени ({schedule_timezone}):",
        'no_slots_text'   => 'К сожалению, в данный момент свободных дат для записи нет. Нажмите на /start чтобы попробовать позже.',
        'slot_taken_text' => '⚠️ Увы, этот слот только что заняли. Пожалуйста, выберите другой.',
        'pick_slot_text'  => '⚠️ Пожалуйста, выберите время кнопкой ниже.',
        'booked_text'     => '✅ Запись прошла успешно!',
        'prev_label'              => '◀️ Пред. дата',
        'next_label'              => 'След. дата ▶️',
        'back_label'              => '◀️ Назад',
        'free_places_label'       => '(Свободных мест: {free_places})',
        'free_places_short_label' => '(Своб: {free_places})',
        'date_format'     => '{day} {month}, {weekday}',
        'date_months'     => 'января, февраля, марта, апреля, мая, июня, июля, августа, сентября, октября, ноября, декабря',
        'report_weekdays' => 'Пн, Вт, Ср, Чт, Пт, Сб, Вс',
    ];


    private $bot_timezone = 'UTC';
	
    /**
     * Конструктор класса
     * @param array $config Конфигурационный массив
     */
    public function __construct(array $config)
    {
        // Вызов конструктора родительского класса
        parent::__construct($config);
    }

    /**
     * Главная функция. Генерирует полный интерфейс выбора даты и времени.
     *
     * @param int         $schedule_id    ID расписания, которое нужно показать.
     * @param string      $state_key       state_key блока расписания. В кнопках он идет как "k{state_key}", см. FSM_states::getScheduleBlock(); id_state нельзя: он меняется при каждой публикации.
     * @param string      $navigation_key  Ключ для возврата в сценарий (напр., "Sc:14:slot_booked").
     * @param string|null $target_date     Дата для отображения ('Y-m-d'). Если null, покажется первый доступный день.
     * @param bool        $show_back       Добавить кнопку «Назад» (callback Sch:k{state_key}:back), см. BookingService::backButtonVisible().
     * @param array       $texts           Тексты блока, все ключи DEFAULT_TEXTS. Переменные сценария в них подставляет BlockExecutor::getScheduleInterface().
     *
     * @return array Массив с 'text' и 'keyboard_json'.
     */
    public function getScheduleInterface($schedule_id, $state_key, $navigation_key, $target_date = null, $show_back = false, array $texts = self::DEFAULT_TEXTS)
    {
        // 1. Найти все доступные для записи дни в этом расписании
        $all_available_days = $this->getAvailableDays($schedule_id);

        if (empty($all_available_days)) {
            return [
                'text' => $texts['no_slots_text'],
                'keyboard_json' => $show_back ? ['inline_keyboard' => [$this->backButtonRow($state_key, $navigation_key, $texts)]] : null,
                'no_slots' => true,
            ];
        }

        // 2. Определить, какой именно день мы будем показывать сейчас
        $current_date_str = $target_date;
        // Если дата не передана, или переданная дата уже недоступна, берем первую из списка
        if (!$current_date_str || !in_array($current_date_str, $all_available_days)) {
            $current_date_str = $all_available_days[0];
        }

        // 3. Найти все свободные слоты для этого конкретного дня
        $slots_for_day = $this->getAvailableSlotsForDay($schedule_id, $current_date_str);

        // 4. Собрать клавиатуру из слотов и кнопок навигации
        $keyboard = $this->buildKeyboard($slots_for_day, $all_available_days, $current_date_str, $state_key, $navigation_key, $texts);
        if ($show_back) {
            $keyboard[] = $this->backButtonRow($state_key, $navigation_key, $texts);
        }

        // 5. Сформировать текст сообщения
        $text = $this->buildBookingMessageText($texts, $current_date_str);

        return [
            'text' => $text,
            // Возвращаем просто готовый массив для клавиатуры
            'keyboard_json' => ['inline_keyboard' => $keyboard]
        ];
    }

    /**
     * Получает из БД массив всех доступных для записи дней С УЧЕТОМ НАСТРОЕК.
     * Сначала выбирает все подходящие даты, а затем ограничивает их количество,
     * чтобы показать нужное количество именно доступных дней, а не календарных.
     */
    private function getAvailableDays($schedule_id)
    {
        $result = $this->fetchAvailableSlotRows($schedule_id);

        if (empty($result)) {
            return [];
        }

        return $this->limitedLocalDates($result);
    }

    /**
     * Number of places a user can still book in the schedule, by the same rule as the booking screen: the free
     * places (max_bookings - current_bookings) of the offered slots, within the first booking_window_days local
     * days that have any.
     */
    public function countAvailablePlaces($schedule_id)
    {
        $rows = $this->fetchAvailableSlotRows($schedule_id);
        if (empty($rows)) {
            return 0;
        }

        $row_dates = [];
        $shown_dates = $this->limitedLocalDates($rows, $row_dates);

        $places = 0;
        foreach ($rows as $i => $row) {
            if (in_array($row_dates[$i], $shown_dates, true)) {
                $places += max(0, (int)$row['max_bookings'] - (int)$row['current_bookings']);
            }
        }
        return $places;
    }

    /**
     * The slots the booking screen offers (visible, free places, starting after the lead time), oldest first.
     * Slot times are stored in UTC; the days a user sees are the bot's local days, so the slots are selected
     * here and grouped by local date in PHP (a DATE() in SQL would group by the UTC day).
     */
    private function fetchAvailableSlotRows($schedule_id)
    {
        $current_datetime = date('Y-m-d H:i:s');

        // The booking window (booking_window_days) is not limited in SQL: it counts days that HAVE free slots,
        // so it is applied in PHP, see limitedLocalDates().
        $query = "
            SELECT
                sl.slot_time_start,
                sl.max_bookings,
                sl.current_bookings,
                s.booking_window_days
            FROM schedule_slots sl
            JOIN schedules s ON sl.id_schedule = s.id
            WHERE
                sl.id_schedule = :id
                AND sl.is_visible = 1
                AND sl.current_bookings < sl.max_bookings
                AND sl.slot_time_start >= DATE_ADD(:current_datetime, INTERVAL IFNULL(s.booking_lead_time_minutes, 0) MINUTE)
            ORDER BY sl.slot_time_start ASC;
        ";

        $result = $this->objDatabase->Query($query, ['id' => $schedule_id, 'current_datetime' => $current_datetime], true, true);

        return empty($result) ? [] : $result;
    }

    /**
     * The bot's local dates of the offered slots, cut to the booking window.
     *
     * @param array $rows      Rows of fetchAvailableSlotRows() (at least one)
     * @param array $row_dates Filled with the local date of every row, same keys as $rows
     * @return string[] The dates ('Y-m-d') a user can pick from, oldest first
     */
    private function limitedLocalDates(array $rows, array &$row_dates = [])
    {
        // Шаг 2: Извлекаем из результата только (локальные) даты.
        $all_available_dates = array();
        foreach ($rows as $i => $row) {
            $local = TimezoneHelper::convertToBotTimezone($row['slot_time_start'], $this->bot_timezone);
            $local_date = $local ? $local->format('Y-m-d') : substr($row['slot_time_start'], 0, 10);
            $row_dates[$i] = $local_date;
            if (!in_array($local_date, $all_available_dates, true)) {
                $all_available_dates[] = $local_date; // slots are ordered, so the dates come out ordered
            }
        }

        // Получаем значение booking_window_days из первой строки результата (оно везде одинаковое).
        // Если значение не установлено (NULL), по умолчанию ставим 7.
        $booking_window_days = isset($rows[0]['booking_window_days']) ? (int)$rows[0]['booking_window_days'] : 7;

        // Шаг 3: Теперь, когда у нас есть ПОЛНЫЙ список доступных дней,
        // мы обрезаем его до нужного количества с помощью PHP.
        // Это и есть ключевое исправление.
        return array_slice($all_available_dates, 0, $booking_window_days);
    }


    /**
     * Получает из БД массив слотов на конкретный день С УЧЕТОМ НАСТРОЕК.
     */
    private function getAvailableSlotsForDay($schedule_id, $date_str)
    {
        $current_datetime = date('Y-m-d H:i:s');
        list($day_from, $day_to) = $this->localDayBounds($date_str);

        $query = "
            SELECT sl.id, sl.slot_time_start, sl.slot_time_end, sl.max_bookings, sl.current_bookings
            FROM schedule_slots sl
            JOIN schedules s ON sl.id_schedule = s.id
            WHERE
                sl.id_schedule = :id
                AND sl.slot_time_start >= :day_from AND sl.slot_time_start < :day_to
                AND sl.is_visible = 1
                AND sl.current_bookings < sl.max_bookings
                -- Новое условие: Слот должен начаться не раньше, чем сейчас + X минут.
                AND sl.slot_time_start >= DATE_ADD(:current_datetime, INTERVAL IFNULL(s.booking_lead_time_minutes, 0) MINUTE)
            ORDER BY 
                sl.slot_time_start ASC;
        ";
        
        $params = [
            'id' => $schedule_id,
            'day_from' => $day_from,
            'day_to' => $day_to,
            'current_datetime' => $current_datetime
        ];

        return $this->objDatabase->Query($query, $params, true, true);
    }

    /**
     * The bot's local day as a [from, to) range of server-time (UTC) datetimes, for comparing with slot_time_start.
     * The end is the next local midnight, so a day with a DST change is 23 or 25 hours long, never wrong.
     *
     * @param string $date_str Local date, 'Y-m-d'
     * @return array [from, to] as 'Y-m-d H:i:s'
     */
    private function localDayBounds($date_str)
    {
        try {
            $start = new DateTime($date_str . ' 00:00:00', new DateTimeZone($this->bot_timezone));
            $end = clone $start;
            $end->modify('+1 day');
        } catch (Exception $e) {
            // Unknown timezone: treat the date as a server-time day, as it was before
            return [$date_str . ' 00:00:00', date('Y-m-d H:i:s', strtotime($date_str . ' 00:00:00 +1 day'))];
        }

        $server = new DateTimeZone(TimezoneHelper::getServerTimezone());
        return [
            $start->setTimezone($server)->format('Y-m-d H:i:s'),
            $end->setTimezone($server)->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Set the bot's timezone for proper time display
     * Should be called before using getScheduleInterface()
     * 
     * @param string $timezone Bot's timezone (e.g., 'Europe/Moscow', 'Asia/Kathmandu')
     */
    public function setBotTimezone($timezone)
    {
        if (!empty($timezone)) {
            $this->bot_timezone = $timezone;
        }
    }

    /**
     * «Назад» row: leaves the module through the block's back pin without touching any booking.
     */
    private function backButtonRow($state_key, $nav_key, array $texts)
    {
        return array(array('text' => $texts['back_label'], 'callback_data' => "Sch:k{$state_key}:back||{$nav_key}"));
    }

    /**
     * Собирает клавиатуру из слотов и кнопок навигации.
     */
    private function buildKeyboard($slots, $all_days, $current_date, $state_key, $nav_key, array $texts)
    {
        $keyboard = [];

        // --- ЛОГИКА ДЛЯ СЛОТОВ С ГРУППИРОВКОЙ ---
        if (!empty($slots)) {
            // Если слотов 8 или больше, группируем по 2 в ряд
            if (count($slots) >= 8) {
                $row = [];
                foreach ($slots as $slot) {

                    $time_start = TimezoneHelper::formatTimeOnly($slot['slot_time_start'], $this->bot_timezone);
                    $time_end = TimezoneHelper::formatTimeOnly($slot['slot_time_end'], $this->bot_timezone);
                    
                    $button_text = "{$time_start}-{$time_end}";

                    // Используем intval() для совместимости с PHP 5.4
                    $max_bookings = intval($slot['max_bookings']);
                    $current_bookings = intval($slot['current_bookings']);

                    if ($max_bookings > 1) {
                        $free_seats = $max_bookings - $current_bookings;
                        $button_text .= ' ' . str_replace('{free_places}', $free_seats, $texts['free_places_short_label']);
                    }
                    
                    $event = "Sch:k{$state_key}:{$slot['id']}";
                    $params = "booking=1";
                    
                    $button = array('text' => $button_text, 'callback_data' => "{$event}|{$params}|{$nav_key}");
                    
                    $row[] = $button;
                    
                    if (count($row) == 2) {
                        $keyboard[] = $row;
                        $row = [];
                    }
                }
                if (!empty($row)) {
                    $keyboard[] = $row;
                }
            } else {
                // ОРИГИНАЛЬНАЯ ЛОГИКА для < 16 слотов (по одной кнопке в ряд)
                foreach ($slots as $slot) {
                    
                    $time_start = TimezoneHelper::formatTimeOnly($slot['slot_time_start'], $this->bot_timezone);
                    $time_end = TimezoneHelper::formatTimeOnly($slot['slot_time_end'], $this->bot_timezone);
                    
                    $button_text = "{$time_start}-{$time_end}";

                    // Используем intval() для совместимости с PHP 5.4
                    $max_bookings = intval($slot['max_bookings']);
                    $current_bookings = intval($slot['current_bookings']);

                    if ($max_bookings > 1) {
                        $free_seats = $max_bookings - $current_bookings;
                        $button_text .= ' ' . str_replace('{free_places}', $free_seats, $texts['free_places_label']);
                    }
                    
                    $event = "Sch:k{$state_key}:{$slot['id']}";
                    $params = "booking=1";
                    
                    $keyboard[] = array(array('text' => $button_text, 'callback_data' => "{$event}|{$params}|{$nav_key}"));
                }
            }
        }

        // --- ЛОГИКА НАВИГАЦИИ ---
        
        $current_idx = array_search($current_date, $all_days);
        $nav_row = [];
        if ($current_idx !== false && $current_idx > 0) {
            $prev_day = $all_days[$current_idx - 1];
            $event = "Sch:k{$state_key}:show_day";
            $params = "date={$prev_day}";
            $nav_row[] = array('text' => $texts['prev_label'], 'callback_data' => "{$event}|{$params}|{$nav_key}");
        }
        if ($current_idx !== false && $current_idx < count($all_days) - 1) {
            $next_day = $all_days[$current_idx + 1];
            $event = "Sch:k{$state_key}:show_day";
            $params = "date={$next_day}";
            $nav_row[] = array('text' => $texts['next_label'], 'callback_data' => "{$event}|{$params}|{$nav_key}");
        }
        if (!empty($nav_row)) {
            $keyboard[] = $nav_row;
        }
    
        return $keyboard;
    }

    /**
     * The names of a comma-separated text (date_months, report_weekdays). An incomplete list would name the days
     * or months wrong, so the standard one is used instead.
     */
    public static function nameList(array $texts, $key)
    {
        $standard = explode(', ', self::DEFAULT_TEXTS[$key]);
        $names = array_map('trim', explode(',', $texts[$key]));
        return count($names) === count($standard) ? $names : $standard;
    }

    private function formatDate($date_str, array $texts)
    {
        $timestamp = strtotime($date_str);

        return strtr($texts['date_format'], [
            '{day}'     => date('j', $timestamp),
            '{month}'   => self::nameList($texts, 'date_months')[date('n', $timestamp) - 1],
            '{weekday}' => self::nameList($texts, 'report_weekdays')[date('N', $timestamp) - 1],
        ]);
    }

    /**
     * Формирует текст сообщения: подставляет переменные экрана записи (выбранная дата и часовой пояс).
     */
    private function buildBookingMessageText(array $texts, $date_str)
    {
        $tz_label = ($this->bot_timezone === 'Europe/Moscow') ? 'по МСК' : 'по времени ' . $this->bot_timezone;
        return strtr($texts['text'], [
            '{schedule_date}'     => $this->formatDate($date_str, $texts),
            '{schedule_timezone}' => $tz_label,
        ]);
    }
	
    /**
     * Создает бронирование.
     * Возвращает true/false. Слот другого расписания (в блоке сменили расписание после отправки календаря) — false.
     */
    public function createBooking($slot_id, $chat_id, $block_tags, $schedule_id) {
        
        $this->objDatabase->beginTransaction();
        try {
            $query_check = "SELECT current_bookings, max_bookings FROM schedule_slots WHERE id = :id_slot AND id_schedule = :id_schedule FOR UPDATE";
            $slot_info = $this->objDatabase->Query($query_check, ['id_slot' => $slot_id, 'id_schedule' => $schedule_id], false, true);
            
            if (!$slot_info || $slot_info['current_bookings'] >= $slot_info['max_bookings']) {
                $this->objDatabase->rollBack(); 
                return false;
            }

            // booking_time is set here, not by the column default: the DB clock/timezone must not matter,
            // it has to be in the same timezone as the slot times (the PHP default, UTC via config.php)
            $this->objDatabase->Query("INSERT INTO schedule_bookings (id_slot, chat_id, block_tags, status, booking_time) VALUES (:id_slot, :chat_id, :block_tags, 'active', :booking_time)", ['id_slot' => $slot_id, 'chat_id' => $chat_id, 'block_tags' => $block_tags, 'booking_time' => TimezoneHelper::nowServer()], false, false);
            
            $new_bookings_count = $slot_info['current_bookings'] + 1;

            $this->objDatabase->Query("UPDATE schedule_slots SET current_bookings = :new_count WHERE id = :id_slot", [':new_count' => $new_bookings_count, ':id_slot' => $slot_id], false, false);
            
            $this->objDatabase->commit();
        
            logEvent('Booking created with tag', [
                'slot_id' => $slot_id,
                'chat_id' => $chat_id,
                'block_tags' => $block_tags
            ]);

            return true;
        } catch (Exception $e) {
            $this->objDatabase->rollBack();
            log_to_file("[createBooking] CRITICAL ERROR: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Просто отменяет бронь по ее ID.
     * @param int $booking_id ID бронирования.
     * @return bool True в случае успеха, false в случае ошибки.
     */
    public function cancelBooking($booking_id)
    {    
        $this->objDatabase->beginTransaction();
        try {
            $booking_info = $this->objDatabase->Query("SELECT id_slot FROM schedule_bookings WHERE id = :booking_id", ['booking_id' => $booking_id], false, true);

            if (!$booking_info) {
                $this->objDatabase->commit();
                return true; 
            }
            $slot_id = $booking_info['id_slot'];

            $this->objDatabase->Query("DELETE FROM schedule_bookings WHERE id = :booking_id", ['booking_id' => $booking_id], false, false);
            $this->objDatabase->Query("UPDATE schedule_slots SET current_bookings = GREATEST(0, current_bookings - 1) WHERE id = :slot_id", ['slot_id' => $slot_id], false, false);
            
            $this->objDatabase->commit();
            return true;

        } catch (Exception $e) {
            log_to_file("[cancelBooking] CRITICAL ERROR: " . $e->getMessage());
            $this->objDatabase->rollBack();
            return false;
        }
    }

    /**
     * Находит активную бронь пользователя для КОНКРЕТНОГО расписания и конкретного тэга.
     * @param int $chat_id ID пользователя в Telegram.
     * @param int $schedule_id ID расписания, в котором ищем бронь.
     * @param string $tag Тэг блока.
     * @return array|null Данные о брони или null, если ничего не найдено.
     */
    public function getUserBooking($chat_id, $schedule_id, $tag='default') {
        $query = "
            SELECT 
                b.id AS booking_id,
                b.id_slot,
                b.booking_time,
                b.block_tags,
                b.primary_tag,
                s.slot_time_start,
                s.slot_time_end
            FROM schedule_bookings b
            JOIN schedule_slots s ON b.id_slot = s.id 
            WHERE 
                b.chat_id = :chat_id 
                AND s.id_schedule = :id_schedule
                AND b.status = 'active' 
                AND b.primary_tag = :tag
            ORDER BY b.id DESC LIMIT 1
            ";
        $params = ['chat_id' => $chat_id, 'id_schedule' => $schedule_id, 'tag' => $tag];
        $result = $this->objDatabase->Query($query, $params, false, true);
        return $result ?: null;
    }

    /**
     * Get all active bookings for a schedule, grouped by tag
     * Useful for analytics and reporting
     * 
     * @param int $schedule_id Schedule ID
     * @return array Bookings grouped by tag
     */
    public function getBookingsGroupedByTag($schedule_id)
    {
        $query = "
            SELECT 
                b.primary_tag,
                COUNT(*) as booking_count,
                GROUP_CONCAT(b.chat_id) as chat_ids
            FROM schedule_bookings b
            JOIN schedule_slots s ON b.id_slot = s.id
            WHERE s.id_schedule = :id_schedule
            AND b.status = 'active'
            GROUP BY b.primary_tag
            ORDER BY b.primary_tag
        ";
        
        $result = $this->objDatabase->Query($query, ['id_schedule' => $schedule_id], true, true);
        return $result ?: [];
    }

    /**
     * Check if user has booking for specific tag
     * Quick boolean check without fetching full booking data
     * 
     * @param string $chat_id User's chat ID
     * @param int $schedule_id Schedule ID
     * @param string $tag Tag to check
     * @return bool True if booking exists
     */
    public function hasBooking($chat_id, $schedule_id, $tag = 'default')
    {
        $query = "
            SELECT COUNT(*) as count
            FROM schedule_bookings b
            JOIN schedule_slots s ON b.id_slot = s.id
            WHERE b.chat_id = :chat_id
            AND s.id_schedule = :id_schedule
            AND b.primary_tag = :tag
            AND b.status = 'active'
        ";
        
        $result = $this->objDatabase->Query($query, [
            'chat_id' => $chat_id,
            'id_schedule' => $schedule_id,
            'tag' => $tag
        ], false, true);
        
        return !empty($result) && $result['count'] > 0;
    }
}
