<?php
/*
    classes/Analytics.php

    Data layer for all bot analytics metrics.
    Used by AnalyticsModule for agg var resolution and by AnalyticsReporter for reporting.
*/

class Analytics extends Base
{
    protected $tableUsers;
    protected $tableBots;
    protected $tableSubscribers;
    protected $tableScenarios;
    protected $tableFsmHistory;
    protected $tableSchedules;
    protected $tableScheduleSlots;
    protected $tableScheduleBookings;
    protected $tableFsmSubscribers;

    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->tableUsers             = $this->getFromConfig('tables.users');
        $this->tableBots              = $this->getFromConfig('tables.bots');
        $this->tableSubscribers       = $this->getFromConfig('tables.subscribers');
        $this->tableScenarios         = $this->getFromConfig('tables.scenarios');
        $this->tableFsmHistory        = $this->getFromConfig('tables.fsm_states_history');
        $this->tableSchedules         = $this->getFromConfig('tables.schedules');
        $this->tableScheduleSlots     = $this->getFromConfig('tables.schedule_slots');
        $this->tableScheduleBookings  = $this->getFromConfig('tables.schedule_bookings');
        $this->tableFsmSubscribers    = $this->getFromConfig('tables.fsm_subscribers');
    }

    // ------------------------------------------------------------------
    // EXISTING METHODS — kept as-is
    // ------------------------------------------------------------------

    /**
     * Count unique subscribers (ever started the bot).
     */
    public function getSubscribersCount(int $id_scenario, string $tag = ''): int
    {
        if (empty($id_scenario)) return 0;

        $tagCondition = !empty($tag)
            ? ' AND JSON_CONTAINS_PATH(scenario_variables, \'one\', :path)'
            : '';

        $params = [':id_scenario' => $id_scenario];
        if (!empty($tag)) $params[':path'] = '$.' . $tag;

        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as total
            FROM ' . $this->tableFsmSubscribers . '
            WHERE id_scenario = :id_scenario' . $tagCondition,
            $params, false, true
        );
        return (int)($r['total'] ?? 0);
    }

    /**
     * Count banned subscribers.
     */
    public function getBannedUsersCount(int $id_scenario): int
    {
        if (empty($id_scenario)) return 0;
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT s.chat_id) as total
            FROM ' . $this->tableSubscribers . ' s
            JOIN ' . $this->tableScenarios . ' sc ON sc.id_bot = s.id_bot
            WHERE sc.id_scenario = :id_scenario AND s.is_banned = 1',
            [':id_scenario' => $id_scenario], false, true
        );
        return (int)($r['total'] ?? 0);
    }

    /**
     * Count subscribers who blocked the bot or deleted their account: a part of getSubscribersCount().
     */
    public function getBotBlockedCount(int $id_scenario, string $tag = ''): int
    {
        if (empty($id_scenario)) return 0;

        $tagCondition = !empty($tag)
            ? ' AND JSON_CONTAINS_PATH(f.scenario_variables, \'one\', :path)'
            : '';

        $params = [':id_scenario' => $id_scenario];
        if (!empty($tag)) $params[':path'] = '$.' . $tag;

        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT f.chat_id) as total
            FROM ' . $this->tableFsmSubscribers . ' f
            JOIN ' . $this->tableScenarios . ' sc ON sc.id_scenario = f.id_scenario
            JOIN ' . $this->tableSubscribers . ' s ON s.id_bot = sc.id_bot AND s.chat_id = f.chat_id
            WHERE f.id_scenario = :id_scenario AND s.bot_blocked_at IS NOT NULL' . $tagCondition,
            $params, false, true
        );
        return (int)($r['total'] ?? 0);
    }

    /**
     * Count users with at least one active booking for this scenario.
     */
    public function getActiveBookingsCount(int $id_scenario, string $tag = 'default'): int
    {
        if (empty($id_scenario)) return 0;
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT sb.chat_id) as total
            FROM ' . $this->tableScheduleBookings . ' sb
            JOIN ' . $this->tableScheduleSlots . ' ss ON sb.id_slot = ss.id
            JOIN ' . $this->tableSchedules . ' s ON ss.id_schedule = s.id
            WHERE s.id_scenario = :id_scenario
            AND sb.primary_tag = :tag
            AND sb.status = :status',
            [':id_scenario' => $id_scenario, ':tag' => $tag, ':status' => 'active'], false, true
        );
        return (int)($r['total'] ?? 0);
    }

    // ------------------------------------------------------------------
    // FUNNEL METRICS — moved from AnalyticsModule
    // ------------------------------------------------------------------

    /**
     * Funnel: users who started a questionnaire (attempt_count > 0 for tag).
     */
    public function getFunnelApplied(int $id_scenario, string $tag = 'default'): int
    {
        $path = '$.' . $tag . '.attempt_count';
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as cnt FROM ' . $this->tableFsmSubscribers . '
             WHERE id_scenario = :id_scenario
             AND CAST(JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :path)) AS UNSIGNED) > 0',
            [':id_scenario' => $id_scenario, ':path' => $path], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users who were screened out / dropped
     * application_passed = false
     */
    public function getFunnelDropped(int $id_scenario, string $tag = 'default'): int
    {
        $passed_path  = '$.' . $tag . '.application_passed';
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as cnt FROM ' . $this->tableFsmSubscribers . '
             WHERE id_scenario = :id_scenario
             AND JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :passed_path)) = :false',
            [
                ':id_scenario' => $id_scenario,
                ':passed_path' => $passed_path,
                ':false'       => 'false',
            ], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users who booked at least once (any status) for this tag.
     */
    public function getFunnelBooked(int $id_scenario, string $tag = 'default'): int
    {
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT sb.chat_id) as cnt
             FROM ' . $this->tableScheduleBookings . ' sb
             JOIN ' . $this->tableScheduleSlots . ' ss ON sb.id_slot = ss.id
             JOIN ' . $this->tableSchedules . ' s ON ss.id_schedule = s.id
             WHERE s.id_scenario = :id_scenario AND sb.primary_tag = :tag',
            [':id_scenario' => $id_scenario, ':tag' => $tag], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users who cancelled and never re-booked for this tag.
     */
    public function getFunnelCancelled(int $id_scenario, string $tag = 'default'): int
    {
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT sb.chat_id) as cnt
             FROM ' . $this->tableScheduleBookings . ' sb
             JOIN ' . $this->tableScheduleSlots . ' ss ON sb.id_slot = ss.id
             JOIN ' . $this->tableSchedules . ' s ON ss.id_schedule = s.id
             WHERE s.id_scenario = :id_scenario AND sb.primary_tag = :tag AND sb.status = :cancelled
             AND sb.chat_id NOT IN (
                SELECT DISTINCT sb2.chat_id
                FROM ' . $this->tableScheduleBookings . ' sb2
                JOIN ' . $this->tableScheduleSlots . ' ss2 ON sb2.id_slot = ss2.id
                JOIN ' . $this->tableSchedules . ' s2 ON ss2.id_schedule = s2.id
                WHERE s2.id_scenario = :id_scenario2 AND sb2.primary_tag = :tag2 AND sb2.status = :active
            )',
            [
                ':id_scenario'    => $id_scenario, ':tag'       => $tag, ':cancelled' => 'cancelled',
                ':id_scenario2'   => $id_scenario, ':tag2'      => $tag, ':active'    => 'active',
            ], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users with no active booking (applied but not currently booked).
     */
    public function getFunnelStuck(int $id_scenario, string $tag = 'default'): int
    {
        $attempt_path = '$.' . $tag . '.attempt_count';
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as cnt FROM ' . $this->tableFsmSubscribers . '
             WHERE id_scenario = :id_scenario
             AND CAST(JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :attempt_path)) AS UNSIGNED) > 0
             AND chat_id NOT IN (
                 SELECT DISTINCT sb.chat_id
                 FROM ' . $this->tableScheduleBookings . ' sb
                 JOIN ' . $this->tableScheduleSlots . ' ss ON sb.id_slot = ss.id
                 JOIN ' . $this->tableSchedules . ' s ON ss.id_schedule = s.id
                 WHERE s.id_scenario = :id_scenario2 AND sb.primary_tag = :tag AND sb.status = :active
             )',
            [
                ':id_scenario'       => $id_scenario,
                ':attempt_path' => $attempt_path,
                ':id_scenario2'      => $id_scenario,
                ':tag'          => $tag,
                ':active'       => 'active',
            ], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    // ------------------------------------------------------------------
    // SCORE METRICS — moved from AnalyticsModule
    // ------------------------------------------------------------------

    /**
     * Generic aggregation over scenario_variables for any user-defined variable.
     * Called by AnalyticsModule::resolveAggVar() for dynamic agg.* vars.
     *
     * Supported functions:
     *   count — users where var exists and is not falsy (false/0/"false"/"0"/"")
     *   avg   — average numeric value (1 decimal), NULLs excluded
     *   sum   — sum of numeric values, NULLs excluded
     *   min   — minimum numeric value, NULLs excluded
     *   max   — maximum numeric value, NULLs excluded
     *   median — median numeric value (1 decimal), NULLs excluded
     *
     * @param string $func     Aggregation function: avg|sum|count|min|max|median
     * @param string $var_name Variable name as stored under the tag key, e.g. 'total_score'
     * @param int    $id_scenario   Scenario ID — aggregation is scenario-wide across all users
     * @param string $tag      Tag scope, e.g. 'default', 'interview'
     * @return string          Numeric result as string, or '' for unknown func / no rows
     */
    public function getDynamicAgg(string $func, string $var_name, int $id_scenario, string $tag): string
    {
        // JSON path: $.tag.var_name — matches how VariableManager stores user vars
        $path = '$.' . $tag . '.' . $var_name;

        if ($func === 'count') {
            // Count users where var exists AND is not falsy
            // JSON_EXTRACT returns NULL if path missing; NOT IN filters false/0/empty string
            $r = $this->objDatabase->Query(
                'SELECT COUNT(*) as result FROM ' . $this->tableFsmSubscribers . '
                WHERE id_scenario = :id_scenario
                AND JSON_EXTRACT(scenario_variables, :path) IS NOT NULL
                AND JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :path2)) NOT IN (\'false\', \'0\', \'\')',
                [':id_scenario' => $id_scenario, ':path' => $path, ':path2' => $path],
                false, true
            );
            return (string)(int)($r['result'] ?? 0);
        }

        if ($func === 'median') {
            // No portable SQL aggregate for median — fetch sorted values and pick the middle in PHP
            $rows = $this->objDatabase->Query(
                'SELECT CAST(JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :path)) AS DECIMAL(15,2)) as val
                FROM ' . $this->tableFsmSubscribers . '
                WHERE id_scenario = :id_scenario
                AND JSON_EXTRACT(scenario_variables, :path2) IS NOT NULL
                ORDER BY val',
                [':id_scenario' => $id_scenario, ':path' => $path, ':path2' => $path]
            );
            $vals = array_map(fn($row) => (float)$row['val'], $rows ?: []);
            $n = count($vals);
            if ($n === 0) return '';
            $mid = intdiv($n, 2);
            $median = $n % 2 ? $vals[$mid] : ($vals[$mid - 1] + $vals[$mid]) / 2;
            return (string)round($median, 1);
        }

        // Map func name to SQL aggregate — null means unsupported
        $sql_func_map = ['avg' => 'AVG', 'sum' => 'SUM', 'min' => 'MIN', 'max' => 'MAX'];
        $sql_func = $sql_func_map[$func] ?? null;

        if (!$sql_func) return '';

        // Cast to DECIMAL for numeric aggregation; NULLs (missing var) are excluded by AVG/SUM/MIN/MAX automatically
        $r = $this->objDatabase->Query(
            'SELECT ' . $sql_func . '(CAST(JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :path)) AS DECIMAL(15,2))) as result
            FROM ' . $this->tableFsmSubscribers . '
            WHERE id_scenario = :id_scenario
            AND JSON_EXTRACT(scenario_variables, :path2) IS NOT NULL',
            [':id_scenario' => $id_scenario, ':path' => $path, ':path2' => $path],
            false, true
        );

        $val = $r['result'] ?? null;
        if ($val === null) return '';
        return $func === 'avg' ? (string)round((float)$val, 1) : (string)(float)$val;
    }
}
