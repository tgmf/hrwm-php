<?php
/**
 * AbsoluteTriggerEvaluator - when does each absolute condition of a trigger block fire for one user.
 *
 * Pure computation with injected dependencies (anchor resolver, bot timezone, clock), so it is testable
 * without a database. Used by trigger_checker.php only.
 *
 * An absolute condition fires at (anchor +/- offset). The anchor is any variable (a booking date, {last_visit},
 * {deadline}, an expression), resolved the same way as everything else a scenario reads, i.e. as the bot's local
 * date in the bot's date format. A condition fires at most once per anchor moment: its key "uuid@anchor_unix_ts"
 * goes to the fired memory.
 */

class AbsoluteTriggerEvaluator
{
    /** A condition that became due more than this long ago is skipped, not sent (cron was down) */
    const TOLERANCE_SECONDS = 600;
    /** Memory entries older than this are forgotten: their moment is long past the tolerance */
    const MEMORY_DAYS = 90;

    const DEFAULT_ANCHOR = '{booking_start_at}';

    /**
     * @param array    $conditions The block's conditions (non-absolute ones are ignored)
     * @param array    $memory     Fired memory of the row: ["uuid@anchor_ts", ...]
     * @param callable $resolve    function (string $date_variable): string, the anchor as the scenario sees it
     * @param string   $bot_tz     Bot timezone
     * @param int      $now        Unix time
     * @return array [
     *   'due'          => [['condition' => array, 'key' => string, 'fire_at' => int], ...] in time order,
     *   'next_fire_at' => int|null, earliest future fire time (unix), null = nothing to wait for
     *   'memory'       => array, pruned, with the stale conditions added
     * ]
     */
    public static function evaluate(array $conditions, array $memory, callable $resolve, $bot_tz, $now)
    {
        $tz = new DateTimeZone($bot_tz ?: 'UTC');
        $date_format = TimezoneHelper::getDateFormat($bot_tz ?: 'UTC');

        $uuids = [];
        foreach ($conditions as $condition) {
            if (is_array($condition) && isset($condition['uuid'])) {
                $uuids[] = $condition['uuid'];
            }
        }

        // Forget old entries and entries of conditions that no longer exist
        $kept = [];
        foreach ($memory as $entry) {
            $at = strrpos((string)$entry, '@');
            if ($at === false) continue; // bare uuids belong to the old once-per-task format
            if (!in_array(substr($entry, 0, $at), $uuids, true)) continue;
            if ((int)substr($entry, $at + 1) < $now - self::MEMORY_DAYS * 86400) continue;
            $kept[] = $entry;
        }

        $due = [];
        $next = null;
        foreach ($conditions as $condition) {
            if (!is_array($condition) || ($condition['rule_type'] ?? null) !== 'absolute' || !isset($condition['uuid'])) {
                continue;
            }

            $anchor_text = $resolve($condition['date_variable'] ?? self::DEFAULT_ANCHOR);
            $anchor_date = DateValue::parse($anchor_text, $date_format);
            if ($anchor_date === null) {
                continue; // not a date (yet): nothing to wait for until the variable changes
            }

            // The parsed wall-clock is the bot's local time
            $anchor_ts = (new DateTime(gmdate('Y-m-d H:i:s', $anchor_date->timestamp), $tz))->getTimestamp();

            $offset_value = (int)($condition['offset_value'] ?? 0);
            switch ($condition['offset_unit'] ?? 'minutes') {
                case 'hours': $offset_seconds = $offset_value * 3600; break;
                case 'days':  $offset_seconds = $offset_value * 86400; break;
                default:      $offset_seconds = $offset_value * 60;
            }
            $fire_at = (($condition['offset_direction'] ?? 'after') === 'before') ? $anchor_ts - $offset_seconds : $anchor_ts + $offset_seconds;

            $key = $condition['uuid'] . '@' . $anchor_ts;
            if (in_array($key, $kept, true)) {
                continue; // already handled for this anchor moment
            }

            if ($fire_at > $now) {
                $next = ($next === null || $fire_at < $next) ? $fire_at : $next;
            } elseif ($now - $fire_at <= self::TOLERANCE_SECONDS) {
                $due[] = ['condition' => $condition, 'key' => $key, 'fire_at' => $fire_at];
            } else {
                $kept[] = $key; // too late to send: remember it so it is not looked at again
            }
        }

        usort($due, function ($a, $b) {
            return $a['fire_at'] <=> $b['fire_at'];
        });

        return ['due' => $due, 'next_fire_at' => $next, 'memory' => array_values(array_unique($kept))];
    }
}
