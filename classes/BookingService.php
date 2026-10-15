<?php
/**
 * BookingService - the only writer of a user's booking state.
 *
 * Every change of a booking (book, replace with a new slot, cancel, admin clean-up) goes through here, so
 * schedule_bookings, trigger_queue and fsm_subscribers.scenario_variables[tag] change together and the
 * stored booking_* variables are always a full, consistent set (see defaults()).
 *
 * Tag = the schedule block's primary tag (History::resolveTag). Blocks sharing a tag share the booking.
 * Scenario code reads booking state from the stored variables (getVars), never from schedule_bookings.
 */

class BookingService
{
    private $objData;
    private $objScheduleModule;
    private $objVariableManager;

    /** @var array<int,string[]> schedule tags per scenario, cached per request */
    private $scheduleTagsCache = [];

    public function __construct($objData, $objScheduleModule, $objVariableManager)
    {
        $this->objData            = $objData;
        $this->objScheduleModule  = $objScheduleModule;
        $this->objVariableManager = $objVariableManager;
    }

    /**
     * The booking variable set of a tag with no booking.
     *
     * booking_start_time / booking_end_time / booking_created_at: raw DB values (server time), the machine
     * anchors for reminders (trigger_checker converts them to the bot timezone).
     * booking_datetime, booking_date, booking_time_*: the same moment in the bot timezone, for texts,
     * routers, analytics and subscriber groups.
     */
    public static function defaults()
    {
        return [
            'booking_status'         => 'none',
            'booking_start_time'     => '',
            'booking_end_time'       => '',
            'booking_created_at'     => '',
            'booking_datetime'       => '',
            'booking_date'           => '',
            'booking_time_formatted' => '',
            'booking_time_start'     => '',
            'booking_time_end'       => '',
            'cancellation_count'     => 0,
            'reschedule_count'       => 0,
        ];
    }

    /**
     * Tags of the scenario's schedule blocks: the tags that carry booking variables.
     *
     * @return string[]
     */
    public function scheduleTags($id_scenario)
    {
        if (isset($this->scheduleTagsCache[$id_scenario])) {
            return $this->scheduleTagsCache[$id_scenario];
        }

        $rows = $this->objData->Query(
            "SELECT block_tags FROM fsm_states WHERE id_scenario = :id_scenario AND type_text = 'module' AND module_key = 'schedule'",
            ['id_scenario' => $id_scenario], true, true
        );

        $tags = [];
        foreach ((array)$rows as $row) {
            $decoded = !empty($row['block_tags']) ? json_decode($row['block_tags'], true) : null;
            $tags[] = (is_array($decoded) && !empty($decoded[0])) ? $decoded[0] : 'default';
        }

        return $this->scheduleTagsCache[$id_scenario] = array_values(array_unique($tags));
    }

    /** The block's tag: first of block_tags, 'default' without tags (same rule as History::resolveTag) */
    public static function tagOf(array $block)
    {
        if (!empty($block['block_tags'])) {
            $tags = json_decode($block['block_tags'], true);
            if (!empty($tags) && is_array($tags) && !empty($tags[0])) {
                return $tags[0];
            }
        }
        return 'default';
    }

    /**
     * Whether a schedule block shows its «Назад» button to this user: the pin is connected and, when the block
     * hides the button for new subscribers, the user holds a booking in the block's tag.
     */
    public function backButtonVisible(array $block, $chat_id, $id_scenario)
    {
        $params = !empty($block['params_json']) ? json_decode($block['params_json'], true) : [];
        if (!is_array($params) || empty($params['back_target'])) {
            return false;
        }
        if (empty($params['hide_back_for_new'])) {
            return true;
        }

        return $this->getVars($chat_id, $id_scenario, self::tagOf($block))['booking_status'] === 'active';
    }

    /**
     * scenario_variables a new subscriber row starts with: the "no booking" set under every schedule tag.
     *
     * @return array [tag => defaults], empty when the scenario has no schedule block
     */
    public function initialVariables($id_scenario)
    {
        $variables = [];
        foreach ($this->scheduleTags($id_scenario) as $tag) {
            $variables[$tag] = self::defaults();
        }
        return $variables;
    }

    /**
     * Stored booking state of a tag; keys that were never written come back as defaults.
     */
    public function getVars($chat_id, $id_scenario, $tag)
    {
        $stored = $this->objVariableManager->get($chat_id, $id_scenario, null, $tag);
        $defaults = self::defaults();

        return array_merge($defaults, array_intersect_key(is_array($stored) ? $stored : [], $defaults));
    }

    /**
     * The user's latest active booking among all schedule tags of the scenario (for blocks that are not
     * tied to one schedule tag, e.g. a questionnaire); "no booking" defaults when there is none.
     */
    public function latestBookingVars($chat_id, $id_scenario)
    {
        $latest = self::defaults();

        foreach ($this->scheduleTags($id_scenario) as $tag) {
            $vars = $this->getVars($chat_id, $id_scenario, $tag);
            if ($vars['booking_status'] === 'active'
                && ($latest['booking_status'] !== 'active' || $vars['booking_created_at'] > $latest['booking_created_at'])) {
                $latest = $vars;
            }
        }

        return $latest;
    }

    /**
     * The full booking variable set for a booking row (as returned by ScheduleModule::getUserBooking) or,
     * with null, for "no booking". Counters are carried over, never reset.
     */
    public function buildVars($booking, $bot_timezone, array $counters = [])
    {
        $vars = self::defaults();
        $vars['cancellation_count'] = (int)($counters['cancellation_count'] ?? 0);
        $vars['reschedule_count']   = (int)($counters['reschedule_count'] ?? 0);

        if (empty($booking)) {
            return $vars;
        }

        $vars['booking_status']     = 'active';
        $vars['booking_start_time'] = (string)$booking['slot_time_start'];
        $vars['booking_end_time']   = (string)$booking['slot_time_end'];
        $vars['booking_created_at'] = (string)($booking['booking_time'] ?? '');

        $start = TimezoneHelper::convertToBotTimezone($booking['slot_time_start'], $bot_timezone);
        $end   = TimezoneHelper::convertToBotTimezone($booking['slot_time_end'], $bot_timezone);

        if ($start && $end) {
            $vars['booking_datetime']       = $start->format('Y-m-d H:i:s');
            $vars['booking_date']           = $start->format('Y-m-d');
            $vars['booking_time_formatted'] = $start->format('d.m.Y в H:i');
            $vars['booking_time_start']     = $start->format('H:i');
            $vars['booking_time_end']       = $end->format('H:i');
        } else {
            // Conversion failed (logged by TimezoneHelper): show the stored server time as it is
            $start_ts = strtotime($booking['slot_time_start']);
            $end_ts   = strtotime($booking['slot_time_end']);
            $vars['booking_datetime']       = date('Y-m-d H:i:s', $start_ts);
            $vars['booking_date']           = date('Y-m-d', $start_ts);
            $vars['booking_time_formatted'] = date('d.m.Y в H:i', $start_ts);
            $vars['booking_time_start']     = date('H:i', $start_ts);
            $vars['booking_time_end']       = date('H:i', $end_ts);
        }

        return $vars;
    }

    /**
     * Rewrites the tag's booking variables from the DB (the manual re-sync, e.g. for subscribers who
     * predate a schedule block). Counters are kept.
     *
     * @return array The written variables
     */
    public function syncFromDb($chat_id, $id_scenario, $tag, $schedule_id)
    {
        $booking  = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);
        $timezone = TimezoneHelper::getBotTimezoneFromScheduleId($schedule_id, $this->objData);
        $vars     = $this->buildVars($booking, $timezone, $this->getVars($chat_id, $id_scenario, $tag));

        $this->objVariableManager->set($chat_id, $id_scenario, $vars, $tag);

        return $vars;
    }

    /**
     * Adds the booking keys a tag is missing (defaults), keeping every existing value.
     *
     * @return array The tag's booking variables after the call
     */
    public function ensureDefaults($chat_id, $id_scenario, $tag)
    {
        $stored  = $this->objVariableManager->get($chat_id, $id_scenario, null, $tag);
        $missing = array_diff_key(self::defaults(), is_array($stored) ? $stored : []);

        if (!empty($missing)) {
            $this->objVariableManager->set($chat_id, $id_scenario, $missing, $tag);
        }

        return $this->getVars($chat_id, $id_scenario, $tag);
    }

    /**
     * Books a slot. A user who already holds a booking in this schedule/tag moves to the new slot (that
     * is the reschedule): the new booking is created first, the old one is cancelled only after it succeeded.
     *
     * @return array ['result' => 'ok'|'taken'|'refetch_failed', 'vars' => written variables, 'reschedule' => bool]
     * @throws Exception when the booking transaction itself fails (nothing was changed)
     */
    public function book($chat_id, $id_scenario, $tag, $schedule_id, $slot_id, $block_tags, $bot_timezone)
    {
        $lock = $this->lock($chat_id, $id_scenario);
        try {
            $stored  = $this->getVars($chat_id, $id_scenario, $tag);
            $current = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);

            // Picking the slot the user already holds changes nothing (a full slot would reject their own seat)
            if ($current && (int)$current['id_slot'] === (int)$slot_id) {
                $vars = $this->buildVars($current, $bot_timezone, $stored);
                $this->objVariableManager->set($chat_id, $id_scenario, $vars, $tag);
                return ['result' => 'ok', 'vars' => $vars, 'reschedule' => false];
            }

            if ($this->objScheduleModule->createBooking($slot_id, $chat_id, $block_tags) !== true) {
                return ['result' => 'taken', 'vars' => [], 'reschedule' => false];
            }

            $is_reschedule = false;
            if ($current && isset($current['booking_id'])) {
                $this->objScheduleModule->cancelBooking($current['booking_id']);
                $is_reschedule = true;
            }

            $booking = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);
            if (empty($booking)) {
                logEvent('BookingService: booking not found after createBooking', ['slot_id' => $slot_id, 'chat_id' => $chat_id], 'ERROR');
                return ['result' => 'refetch_failed', 'vars' => [], 'reschedule' => $is_reschedule];
            }

            if ($is_reschedule) {
                $stored['reschedule_count']++;
            }
            $vars = $this->buildVars($booking, $bot_timezone, $stored);

            $this->requeueAbsoluteTriggers($chat_id, $id_scenario, $tag, $vars['booking_datetime']);

            // A failure code from an earlier attempt must not outlive a successful booking
            $to_write = $vars;
            if (!empty($this->objVariableManager->get($chat_id, $id_scenario, 'booking_error', $tag))) {
                $to_write['booking_error'] = '';
            }
            $this->objVariableManager->set($chat_id, $id_scenario, $to_write, $tag);

            return ['result' => 'ok', 'vars' => $vars, 'reschedule' => $is_reschedule];
        } finally {
            $this->unlock($lock);
        }
    }

    /**
     * Cancels the user's booking, clears the booking variables, counts the cancellation and drops the
     * pending reminders.
     *
     * @return array|false The written variables, or false when there was no booking
     */
    public function cancel($chat_id, $id_scenario, $tag, $schedule_id, $count_as = 'cancellation_count')
    {
        $lock = $this->lock($chat_id, $id_scenario);
        try {
            $booking = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);
            if (empty($booking) || !isset($booking['booking_id'])) {
                return false;
            }
            if (!$this->objScheduleModule->cancelBooking($booking['booking_id'])) {
                return false;
            }

            $counters = $this->getVars($chat_id, $id_scenario, $tag);
            $counters[$count_as]++;
            $vars = $this->buildVars(null, null, $counters);

            if ($count_as === 'cancellation_count') {
                // A reschedule keeps the reminders: the new booking replaces them
                $this->cancelPendingTriggers($chat_id, $id_scenario, $tag);
            }
            $this->objVariableManager->set($chat_id, $id_scenario, $vars, $tag);

            return $vars;
        } finally {
            $this->unlock($lock);
        }
    }

    /**
     * Users holding an active booking in a schedule. Call before the bookings are deleted.
     *
     * @return array[] [['chat_id', 'id_scenario', 'tag'], ...]
     */
    public function bookedUsers($schedule_id)
    {
        $rows = $this->objData->Query(
            "SELECT DISTINCT b.chat_id, sch.id_scenario, b.primary_tag
            FROM schedule_bookings AS b
            JOIN schedule_slots AS sl ON sl.id = b.id_slot
            JOIN schedules AS sch ON sch.id = sl.id_schedule
            WHERE sl.id_schedule = :schedule_id AND b.status = 'active'",
            ['schedule_id' => $schedule_id], true, true
        );

        $users = [];
        foreach ((array)$rows as $row) {
            $users[] = ['chat_id' => $row['chat_id'], 'id_scenario' => $row['id_scenario'], 'tag' => $row['primary_tag'] ?: 'default'];
        }
        return $users;
    }

    /**
     * Admin clean-up (schedule deleted): back to "no booking" for the given users, counters kept, reminders dropped.
     */
    public function clearUsers(array $users)
    {
        foreach ($users as $user) {
            if (empty($user['id_scenario'])) continue;

            $counters = $this->getVars($user['chat_id'], $user['id_scenario'], $user['tag']);
            $this->cancelPendingTriggers($user['chat_id'], $user['id_scenario'], $user['tag']);
            $this->objVariableManager->set($user['chat_id'], $user['id_scenario'], $this->buildVars(null, null, $counters), $user['tag']);
        }
    }

    /**
     * What the absolute triggers of a user already fired for: trigger_block_key => ["uuid@anchor_timestamp", ...].
     * The newest task of every trigger holds the whole history (it is carried into each new task), so a
     * condition never fires twice for the same datetime, however many times the tasks are replaced.
     */
    public function getFiredTriggerMemory($chat_id, $id_scenario, $tag)
    {
        $memory = [];
        $tasks = $this->objData->Query(
            'SELECT trigger_block_key, processed_conditions FROM trigger_queue
            WHERE chat_id = :chat_id AND id_scenario = :id_scenario AND trigger_block_tag = :tag
            ORDER BY id DESC',
            ['chat_id' => $chat_id, 'id_scenario' => $id_scenario, 'tag' => $tag], true, true
        );
        foreach ((array)$tasks as $task) {
            $trigger_key = $task['trigger_block_key'];
            if (isset($memory[$trigger_key])) continue; // an older task of the same trigger
            $entries = !empty($task['processed_conditions']) ? json_decode($task['processed_conditions'], true) : [];
            $memory[$trigger_key] = array_values(array_filter((array)$entries, function ($entry) {
                return strpos($entry, '@') !== false; // bare uuids belong to the old once-per-task format
            }));
        }
        return $memory;
    }

    public function cancelPendingTriggers($chat_id, $id_scenario, $tag)
    {
        $this->objData->Query(
            'UPDATE trigger_queue SET status = \'cancelled\'
            WHERE chat_id = :chat_id AND id_scenario = :id_scenario AND trigger_block_tag = :tag AND status = \'pending\'',
            ['chat_id' => $chat_id, 'id_scenario' => $id_scenario, 'tag' => $tag]
        );
    }

    /**
     * Replaces the pending reminders of the tag by one task per absolute trigger of that tag, anchored on the
     * new booking, carrying what each trigger already fired for.
     */
    private function requeueAbsoluteTriggers($chat_id, $id_scenario, $tag, $base_datetime)
    {
        $fired_memory = $this->getFiredTriggerMemory($chat_id, $id_scenario, $tag);

        $this->cancelPendingTriggers($chat_id, $id_scenario, $tag);

        // Only triggers that have an absolute rule
        $triggers = $this->objData->Query(
            "SELECT state_key FROM fsm_states
            WHERE id_scenario = :id_scenario
            AND type_text = 'trigger'
            AND JSON_CONTAINS(conditions_json, '{\"rule_type\": \"absolute\"}')
            AND JSON_CONTAINS(block_tags, JSON_QUOTE(:primary_tag))",
            ['id_scenario' => $id_scenario, 'primary_tag' => $tag], true, true
        );

        if (empty($triggers)) {
            logEvent('Нет абсолютных триггеров для планирования после бронирования.', ['scenario_id' => $id_scenario], 'INFO');
            return;
        }

        foreach ($triggers as $trigger) {
            $carried = $fired_memory[$trigger['state_key']] ?? [];
            $this->objData->Query(
                'INSERT INTO trigger_queue (chat_id, id_scenario, trigger_block_key, trigger_block_tag, base_datetime, processed_conditions)
                VALUES (:chat_id, :id_scenario, :trigger_block_key, :trigger_block_tag, :base_datetime, :processed_conditions)',
                [
                    'chat_id'              => $chat_id,
                    'id_scenario'          => $id_scenario,
                    'trigger_block_key'    => $trigger['state_key'],
                    'trigger_block_tag'    => $tag,
                    'base_datetime'        => $base_datetime,
                    'processed_conditions' => !empty($carried) ? json_encode($carried) : null
                ]
            );
        }
    }

    /**
     * One lock per user and scenario: the DB change and the variable write of a booking action happen as one
     * unit, and read-modify-write counters of two simultaneous actions can't interleave.
     *
     * @return string|null Lock name when acquired
     */
    private function lock($chat_id, $id_scenario)
    {
        $name = 'bk_' . $chat_id . '_' . $id_scenario;
        $row = $this->objData->Query('SELECT GET_LOCK(:name, 5) AS got', ['name' => $name], false, true);
        if (empty($row) || (int)$row['got'] !== 1) {
            logEvent('BookingService: user lock not acquired, continuing without it', ['lock' => $name], 'WARNING');
            return null;
        }
        return $name;
    }

    private function unlock($name)
    {
        if ($name !== null) {
            $this->objData->Query('SELECT RELEASE_LOCK(:name)', ['name' => $name], false, true);
        }
    }
}
