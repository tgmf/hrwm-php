<?php
/**
 * TimezoneChangeService - the explicit operation of changing a bot's timezone.
 *
 * A bot with schedules or pending reminders can't just get a new zone: the editor says what the change means.
 *   fix  - the zone was set wrong: keep the wall-clock times the users see. Future slots are shifted in UTC, the
 *          bookings follow their slots, the stored booking variables (UTC copies) are re-synced.
 *   move - the bot relocates: keep the real moments. Nothing stored in UTC changes; the schedules' wall-clock work
 *          hours are converted to the new zone.
 * A bot with neither schedules nor pending reminders just gets the new zone.
 *
 * The zone itself is written by Bots::setTimeZoneIntoBotsTable() (it also forgets the cached zone and marks the
 * bot's reminders dirty). Values typed by users/editors ({deadline} etc.) are never converted in either mode.
 */

class TimezoneChangeService
{
    const MODE_FIX  = 'fix';
    const MODE_MOVE = 'move';

    private $objData;
    private $objBots;
    private $objBookingService;

    public function __construct($objData, $objBots, $objBookingService)
    {
        $this->objData            = $objData;
        $this->objBots            = $objBots;
        $this->objBookingService  = $objBookingService;
    }

    /**
     * @param string $mode 'fix' | 'move' | '' (only needed when the bot has schedules or pending reminders)
     * @return array ['result' => 'unchanged'|'invalid'|'mode_required'|'changed', counts..., 'warnings' => string[]]
     */
    public function change($id_user, $id_bot, $new_timezone, $mode = '')
    {
        $report = [
            'result' => 'unchanged', 'mode' => '', 'slots_shifted' => 0, 'users_synced' => 0,
            'worktime_converted' => 0, 'warnings' => []
        ];

        if ($id_user == '' || $id_bot == '' || $new_timezone == '') {
            return $report;
        }
        if (!in_array($new_timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL), true)) {
            $report['result'] = 'invalid';
            return $report;
        }

        $bot = $this->objBots->getAllAboutBot($id_bot);
        if (empty($bot) || (string)$bot['id_user'] !== (string)$id_user) {
            return $report; // setTimeZoneIntoBotsTable() writes only the owner's bot: don't shift anything for another user
        }
        $old_timezone = !empty($bot['timezone']) ? $bot['timezone'] : TimezoneHelper::getServerTimezone();
        if ($old_timezone === $new_timezone) {
            return $report;
        }

        if (!$this->needsMode($id_bot)) {
            $this->objBots->setTimeZoneIntoBotsTable($id_user, $id_bot, $new_timezone);
            $report['result'] = 'changed';
            return $report;
        }

        if ($mode !== self::MODE_FIX && $mode !== self::MODE_MOVE) {
            $report['result'] = 'mode_required'; // never changed silently
            return $report;
        }
        $report['mode'] = $mode;

        $pdo = $this->objData->getPDO();
        $pdo->beginTransaction();
        try {
            if ($mode === self::MODE_FIX) {
                $report['slots_shifted'] = $this->shiftFutureSlots($id_bot, $old_timezone, $new_timezone);
            } else {
                $report['worktime_converted'] = $this->convertWorktime($id_bot, $old_timezone, $new_timezone, $report['warnings']);
            }
            $this->objBots->setTimeZoneIntoBotsTable($id_user, $id_bot, $new_timezone);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            TimezoneHelper::forgetBotTimezone($id_bot);
            throw $e;
        }
        $report['result'] = 'changed';

        // After the commit: the stored copies of the slot times follow the shifted slots
        if ($mode === self::MODE_FIX) {
            $report['users_synced'] = $this->resyncBookings($id_bot);
        }
        // TODO: on move, tell the users with a future booking that their booking time changed. It needs a queued
        // free-text send that survives a long run (bulk_messages executions have no text column, and
        // Subscribers::sendBulkMessages is a synchronous loop), the user's booking tag for {tag:booking_time_formatted},
        // and an inline «Назад» button to the user's {current_state}. See the spec, section 6.

        logEvent('[TimezoneChangeService] Bot timezone changed', [
            'id_bot' => $id_bot, 'from' => $old_timezone, 'to' => $new_timezone, 'report' => $report
        ]);

        return $report;
    }

    /** Whether the change must be a fix or a move: the bot has schedules or pending reminders */
    public function needsMode($id_bot)
    {
        if (!empty($this->schedules($id_bot))) {
            return true;
        }

        $row = $this->objData->Query(
            "SELECT 1 AS found FROM trigger_queue AS tq
            JOIN scenarios AS sc ON sc.id_scenario = tq.id_scenario
            WHERE sc.id_bot = :id_bot AND tq.status = 'pending' LIMIT 1",
            ['id_bot' => $id_bot], 0, 1
        );
        return !empty($row);
    }

    private function schedules($id_bot)
    {
        return (array)$this->objData->Query(
            "SELECT sch.id, sch.id_scenario, sch.name, sch.settings_json
            FROM schedules AS sch
            JOIN scenarios AS sc ON sc.id_scenario = sch.id_scenario
            WHERE sc.id_bot = :id_bot",
            ['id_bot' => $id_bot], true, true
        );
    }

    /**
     * Fix: every future slot keeps its wall-clock time in the new zone (converted per slot, so a DST change
     * between the two zones doesn't matter). Past slots, bookings' created moments and last_visit stay.
     */
    private function shiftFutureSlots($id_bot, $old_timezone, $new_timezone)
    {
        // Slot columns are in the server timezone
        $slots = (array)$this->objData->Query(
            "SELECT sl.id, sl.slot_time_start, sl.slot_time_end
            FROM schedule_slots AS sl
            JOIN schedules AS sch ON sch.id = sl.id_schedule
            JOIN scenarios AS sc ON sc.id_scenario = sch.id_scenario
            WHERE sc.id_bot = :id_bot AND sl.slot_time_start >= :now",
            ['id_bot' => $id_bot, 'now' => date('Y-m-d H:i:s')], true, true
        );

        $shifted = 0;
        foreach ($slots as $slot) {
            $start = $this->sameWallClock($slot['slot_time_start'], $old_timezone, $new_timezone);
            $end   = $this->sameWallClock($slot['slot_time_end'], $old_timezone, $new_timezone);
            if ($start === null || $end === null) {
                throw new RuntimeException('Cannot convert slot ' . $slot['id']);
            }
            $this->objData->Query(
                'UPDATE schedule_slots SET slot_time_start = :start, slot_time_end = :end WHERE id = :id',
                ['start' => $start, 'end' => $end, 'id' => $slot['id']], 0, 0
            );
            $shifted++;
        }
        return $shifted;
    }

    /** A server-timezone datetime read in the old zone, taken to the same wall clock in the new zone, as server time */
    private function sameWallClock($server_datetime, $old_timezone, $new_timezone)
    {
        $as_old = TimezoneHelper::convertToBotTimezone($server_datetime, $old_timezone);
        return $as_old ? TimezoneHelper::convertToServerTimezone($as_old->format('Y-m-d H:i:s'), $new_timezone) : null;
    }

    /**
     * Move: the schedules' work hours are wall-clock times of the old zone; the same real hours in the new zone
     * (reference date = today). A range that would cross midnight is left as it is and reported.
     */
    private function convertWorktime($id_bot, $old_timezone, $new_timezone, array &$warnings)
    {
        $old_zone = new DateTimeZone($old_timezone);
        $new_zone = new DateTimeZone($new_timezone);
        $today    = (new DateTime('now', $old_zone))->format('Y-m-d');
        $converted = 0;

        foreach ($this->schedules($id_bot) as $schedule) {
            $settings = !empty($schedule['settings_json']) ? json_decode($schedule['settings_json'], true) : null;
            if (!is_array($settings) || empty($settings['worktime_start']) || empty($settings['worktime_end'])) {
                continue;
            }

            $start = new DateTime($today . ' ' . $settings['worktime_start'], $old_zone);
            $end   = new DateTime($today . ' ' . $settings['worktime_end'], $old_zone);
            $start->setTimezone($new_zone);
            $end->setTimezone($new_zone);

            if ($start->format('Y-m-d') !== $end->format('Y-m-d') || $start >= $end) {
                $warnings[] = 'Расписание «' . $schedule['name'] . '»: рабочее время ' . $settings['worktime_start'] . '–'
                    . $settings['worktime_end'] . ' в новом поясе переходит через полночь (' . $start->format('H:i') . '–'
                    . $end->format('H:i') . '). Оно оставлено без изменений, поправьте вручную.';
                continue;
            }

            $settings['worktime_start'] = $start->format('H:i');
            $settings['worktime_end']   = $end->format('H:i');
            $this->objData->Query(
                'UPDATE schedules SET settings_json = :settings WHERE id = :id',
                ['settings' => json_encode($settings), 'id' => $schedule['id']], 0, 0
            );
            $converted++;
        }
        return $converted;
    }

    /** Fix: rewrite the stored booking variables of every user with a future booking from the (shifted) slots */
    private function resyncBookings($id_bot)
    {
        $synced = 0;
        foreach ($this->schedules($id_bot) as $schedule) {
            foreach ($this->objBookingService->bookedUsers($schedule['id'], true) as $user) {
                $this->objBookingService->syncFromDb($user['chat_id'], $user['id_scenario'], $user['tag'], $schedule['id']);
                $synced++;
            }
        }
        return $synced;
    }
}
