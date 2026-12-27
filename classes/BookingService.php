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
     * The stored booking variable set of a tag with no booking.
     *
     * booking_start_at / booking_end_at / booking_created_at are UTC 'Y-m-d H:i:s' (copied from the DB, no
     * conversion). Scenarios never see them raw: replaceVarsInText shows them in the bot's timezone and forms
     * the derived booking_date / booking_time_formatted (those are not stored).
     */
    public static function defaults()
    {
        return [
            'booking_status'           => 'none',
            'booking_start_at'         => '',
            'booking_end_at'           => '',
            'booking_created_at'       => '',
            'booking_cancel_count'     => 0,
            'booking_reschedule_count' => 0,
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

    /**
     * Tags of the schedule blocks that point at one schedule: the tags its bookings are kept under.
     * 'default' when no block of the scenario points at it.
     *
     * @return string[]
     */
    public function tagsOfSchedule($id_scenario, $schedule_id)
    {
        $rows = $this->objData->Query(
            "SELECT block_tags FROM fsm_states
            WHERE id_scenario = :id_scenario AND module_key = 'schedule' AND next_module_id = :schedule_id",
            ['id_scenario' => $id_scenario, 'schedule_id' => $schedule_id], true, true
        );

        $tags = [];
        foreach ((array)$rows as $row) {
            $tags[] = self::tagOf($row);
        }

        return $tags ? array_values(array_unique($tags)) : ['default'];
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
     * The schedule tag holding the user's latest active booking (for blocks that are not tied to one
     * schedule tag, e.g. a questionnaire, which reads it as {tag:booking_...}); null when there is none.
     */
    public function latestBookingTag($chat_id, $id_scenario)
    {
        $latest_tag = null;
        $latest_created = '';

        foreach ($this->scheduleTags($id_scenario) as $tag) {
            $vars = $this->getVars($chat_id, $id_scenario, $tag);
            if ($vars['booking_status'] === 'active' && ($latest_tag === null || $vars['booking_created_at'] > $latest_created)) {
                $latest_tag = $tag;
                $latest_created = $vars['booking_created_at'];
            }
        }

        return $latest_tag;
    }

    /**
     * The full booking variable set for a booking row (as returned by ScheduleModule::getUserBooking) or,
     * with null, for "no booking". Counters are carried over, never reset.
     */
    public static function buildVars($booking, array $counters = [])
    {
        $vars = self::defaults();
        $vars['booking_cancel_count']     = (int)($counters['booking_cancel_count'] ?? 0);
        $vars['booking_reschedule_count'] = (int)($counters['booking_reschedule_count'] ?? 0);

        if (empty($booking)) {
            return $vars;
        }

        // The DB columns are in the server timezone; make the stored copy explicitly UTC whatever the server
        // timezone is (config.php sets UTC, so this is the identity there)
        $vars['booking_status']     = 'active';
        $vars['booking_start_at']   = self::toUtc($booking['slot_time_start']);
        $vars['booking_end_at']     = self::toUtc($booking['slot_time_end']);
        $vars['booking_created_at'] = self::toUtc($booking['booking_time'] ?? '');

        return $vars;
    }

    /**
     * A DB datetime (server timezone) as UTC 'Y-m-d H:i:s'; '' for an empty or unparseable value.
     */
    private static function toUtc($server_datetime)
    {
        if (empty($server_datetime)) {
            return '';
        }
        try {
            $dt = new DateTime($server_datetime, new DateTimeZone(TimezoneHelper::getServerTimezone()));
            return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            logEvent('BookingService: unparseable booking datetime', ['value' => $server_datetime], 'ERROR');
            return '';
        }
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
        $vars     = $this->buildVars($booking, $this->getVars($chat_id, $id_scenario, $tag));

        return $this->objVariableManager->set($chat_id, $id_scenario, $vars, $tag);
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
    public function book($chat_id, $id_scenario, $tag, $schedule_id, $slot_id, $block_tags)
    {
        $lock = $this->lock($chat_id, $id_scenario);
        try {
            $stored  = $this->getVars($chat_id, $id_scenario, $tag);
            $current = $this->objScheduleModule->getUserBooking($chat_id, $schedule_id, $tag);

            // Picking the slot the user already holds changes nothing (a full slot would reject their own seat)
            if ($current && (int)$current['id_slot'] === (int)$slot_id) {
                $vars = $this->objVariableManager->set($chat_id, $id_scenario, $this->buildVars($current, $stored), $tag);
                return ['result' => 'ok', 'vars' => $vars, 'reschedule' => false];
            }

            if ($this->objScheduleModule->createBooking($slot_id, $chat_id, $block_tags, $schedule_id) !== true) {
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
                $stored['booking_reschedule_count']++;
            }
            $vars = $this->buildVars($booking, $stored);

            // A failure code from an earlier attempt must not outlive a successful booking
            $to_write = $vars;
            if (!empty($this->objVariableManager->get($chat_id, $id_scenario, 'booking_error', $tag))) {
                $to_write['booking_error'] = '';
            }
            $vars = $this->objVariableManager->set($chat_id, $id_scenario, $to_write, $tag);

            return ['result' => 'ok', 'vars' => $vars, 'reschedule' => $is_reschedule];
        } finally {
            $this->unlock($lock);
        }
    }

    /**
     * Cancels the user's booking, clears the booking variables and counts the cancellation. The reminders
     * need no action: writing the variables marks the user's queue rows, and with no booking nothing is due.
     *
     * @param string $count_as Counter to increase: 'booking_cancel_count' or 'booking_reschedule_count'
     * @return array|false The written variables, or false when there was no booking
     */
    public function cancel($chat_id, $id_scenario, $tag, $schedule_id, $count_as = 'booking_cancel_count')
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
            return $this->objVariableManager->set($chat_id, $id_scenario, $this->buildVars(null, $counters), $tag);
        } finally {
            $this->unlock($lock);
        }
    }

    /**
     * Users holding an active booking in a schedule. Call before the bookings are deleted.
     *
     * @param bool $future_only Only bookings whose slot has not started yet
     * @return array[] [['chat_id', 'id_scenario', 'tag'], ...]
     */
    public function bookedUsers($schedule_id, $future_only = false)
    {
        $params = ['schedule_id' => $schedule_id];
        $future = '';
        if ($future_only) {
            $future = ' AND sl.slot_time_start >= :now'; // slot columns are in the server timezone
            $params['now'] = date('Y-m-d H:i:s');
        }

        $rows = $this->objData->Query(
            "SELECT DISTINCT b.chat_id, sch.id_scenario, b.primary_tag
            FROM schedule_bookings AS b
            JOIN schedule_slots AS sl ON sl.id = b.id_slot
            JOIN schedules AS sch ON sch.id = sl.id_schedule
            WHERE sl.id_schedule = :schedule_id AND b.status = 'active'" . $future,
            $params, true, true
        );

        $users = [];
        foreach ((array)$rows as $row) {
            $users[] = ['chat_id' => $row['chat_id'], 'id_scenario' => $row['id_scenario'], 'tag' => $row['primary_tag'] ?: 'default'];
        }
        return $users;
    }

    /**
     * Admin clean-up (schedule deleted): back to "no booking" for the given users, counters kept.
     * The writes mark the users' queue rows, so their reminders stop by themselves.
     */
    public function clearUsers(array $users)
    {
        foreach ($users as $user) {
            if (empty($user['id_scenario'])) continue;

            $counters = $this->getVars($user['chat_id'], $user['id_scenario'], $user['tag']);
            $this->objVariableManager->set($user['chat_id'], $user['id_scenario'], $this->buildVars(null, $counters), $user['tag']);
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
