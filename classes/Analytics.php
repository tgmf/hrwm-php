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
    protected $tableUserScheduleStats;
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
        $this->tableUserScheduleStats = $this->getFromConfig('tables.user_schedule_stats');
        $this->tableFsmSubscribers    = $this->getFromConfig('tables.fsm_subscribers');
    }

    // ------------------------------------------------------------------
    // EXISTING METHODS — kept as-is
    // ------------------------------------------------------------------

    /**
     * Count unique subscribers (ever started the bot).
     */
    public function getSubscribersCount($id_user, $id_bot): int
    {
        if (empty($id_user) || empty($id_bot)) return 0;
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as total FROM ' . $this->tableSubscribers . '
             WHERE id_bot = :id_bot AND id_user = :id_user',
            [':id_bot' => $id_bot, ':id_user' => $id_user], false, true
        );
        return (int)($r['total'] ?? 0);
    }

    /**
     * Count banned subscribers.
     */
    public function getBannedUsersCount($id_user, $id_bot): int
    {
        if (empty($id_user) || empty($id_bot)) return 0;
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as total FROM ' . $this->tableSubscribers . '
             WHERE id_bot = :id_bot AND id_user = :id_user AND is_banned = 1',
            [':id_bot' => $id_bot, ':id_user' => $id_user], false, true
        );
        return (int)($r['total'] ?? 0);
    }

    /**
     * Count users who started the questionnaire (have any history record).
     */
    public function getQuestionnaireStartersCount($id_bot, $id_scenario): int
    {
        if (empty($id_bot) || empty($id_scenario)) return 0;
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as total FROM ' . $this->tableFsmHistory . '
             WHERE id_bot = :id_bot AND id_scenario = :id_scenario',
            [':id_bot' => $id_bot, ':id_scenario' => $id_scenario], false, true
        );
        return (int)($r['total'] ?? 0);
    }

    /**
     * Count users with at least one active booking for this bot.
     */
    public function getActiveBookingsCount($id_bot): int
    {
        if (empty($id_bot)) return 0;
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT b.chat_id) as total
             FROM ' . $this->tableScheduleBookings . ' b
             JOIN ' . $this->tableScheduleSlots . ' sl ON b.id_slot = sl.id
             JOIN ' . $this->tableSchedules . ' s ON sl.id_schedule = s.id
             JOIN ' . $this->tableScenarios . ' sc ON s.id_scenario = sc.id_scenario
             WHERE sc.id_bot = :id_bot AND b.status = :status',
            [':id_bot' => $id_bot, ':status' => 'active'], false, true
        );
        return (int)($r['total'] ?? 0);
    }

    /**
     * Count users who cancelled at least once.
     */
    public function getCancellationUsersCount($id_bot): int
    {
        if (empty($id_bot)) return 0;
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as total FROM ' . $this->tableUserScheduleStats . '
             WHERE id_bot = :id_bot AND cancellation_count > 0',
            [':id_bot' => $id_bot], false, true
        );
        return (int)($r['total'] ?? 0);
    }

    /**
     * Count users who rescheduled at least once.
     */
    public function getRescheduleUsersCount($id_bot): int
    {
        if (empty($id_bot)) return 0;
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as total FROM ' . $this->tableUserScheduleStats . '
             WHERE id_bot = :id_bot AND reschedule_count > 0',
            [':id_bot' => $id_bot], false, true
        );
        return (int)($r['total'] ?? 0);
    }

    // ------------------------------------------------------------------
    // FUNNEL METRICS — moved from AnalyticsModule
    // ------------------------------------------------------------------

    /**
     * Funnel: total subscribers (clicked /start).
     */
    public function getFunnelStarted(int $id_bot): int
    {
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as cnt FROM ' . $this->tableSubscribers . '
             WHERE id_bot = :id_bot',
            [':id_bot' => $id_bot], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users who started a questionnaire (attempt_count > 0 for tag).
     */
    public function getFunnelApplied(int $id_bot, string $tag = 'default'): int
    {
        $path = '$.' . $tag . '.attempt_count';
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as cnt FROM ' . $this->tableFsmSubscribers . '
             WHERE id_bot = :id_bot
             AND CAST(JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :path)) AS UNSIGNED) > 0',
            [':id_bot' => $id_bot, ':path' => $path], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users who were screened out / dropped
     * application_passed = false
     */
    public function getFunnelDropped(int $id_bot, string $tag = 'default'): int
    {
        $passed_path  = '$.' . $tag . '.application_passed';
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as cnt FROM ' . $this->tableFsmSubscribers . '
             WHERE id_bot = :id_bot
             AND JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :passed_path)) = :false',
            [
                ':id_bot'      => $id_bot,
                ':passed_path' => $passed_path,
                ':false'       => 'false',
            ], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users who booked at least once (any status) for this tag.
     */
    public function getFunnelBooked(int $id_bot, string $tag = 'default'): int
    {
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT sb.chat_id) as cnt
             FROM ' . $this->tableScheduleBookings . ' sb
             JOIN ' . $this->tableScheduleSlots . ' ss ON sb.id_slot = ss.id
             JOIN ' . $this->tableSchedules . ' s ON ss.id_schedule = s.id
             JOIN ' . $this->tableScenarios . ' sc ON s.id_scenario = sc.id_scenario
             WHERE sc.id_bot = :id_bot AND sb.primary_tag = :tag',
            [':id_bot' => $id_bot, ':tag' => $tag], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users who cancelled and never re-booked for this tag.
     */
    public function getFunnelCancelled(int $id_bot, string $tag = 'default'): int
    {
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT sb.chat_id) as cnt
             FROM ' . $this->tableScheduleBookings . ' sb
             JOIN ' . $this->tableScheduleSlots . ' ss ON sb.id_slot = ss.id
             JOIN ' . $this->tableSchedules . ' s ON ss.id_schedule = s.id
             JOIN ' . $this->tableScenarios . ' sc ON s.id_scenario = sc.id_scenario
             WHERE sc.id_bot = :id_bot AND sb.primary_tag = :tag AND sb.status = :cancelled
             AND sb.chat_id NOT IN (
                 SELECT DISTINCT sb2.chat_id
                 FROM ' . $this->tableScheduleBookings . ' sb2
                 JOIN ' . $this->tableScheduleSlots . ' ss2 ON sb2.id_slot = ss2.id
                 JOIN ' . $this->tableSchedules . ' s2 ON ss2.id_schedule = s2.id
                 JOIN ' . $this->tableScenarios . ' sc2 ON s2.id_scenario = sc2.id_scenario
                 WHERE sc2.id_bot = :id_bot2 AND sb2.primary_tag = :tag2 AND sb2.status = :active
             )',
            [
                ':id_bot'    => $id_bot, ':tag'       => $tag, ':cancelled' => 'cancelled',
                ':id_bot2'   => $id_bot, ':tag2'      => $tag, ':active'    => 'active',
            ], false, true
        );
        return (int)($r['cnt'] ?? 0);
    }

    /**
     * Funnel: users with no active booking (applied but not currently booked).
     */
    public function getFunnelStuck(int $id_bot, string $tag = 'default'): int
    {
        $attempt_path = '$.' . $tag . '.attempt_count';
        $r = $this->objDatabase->Query(
            'SELECT COUNT(DISTINCT chat_id) as cnt FROM ' . $this->tableFsmSubscribers . '
             WHERE id_bot = :id_bot
             AND CAST(JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :attempt_path)) AS UNSIGNED) > 0
             AND chat_id NOT IN (
                 SELECT DISTINCT sb.chat_id
                 FROM ' . $this->tableScheduleBookings . ' sb
                 JOIN ' . $this->tableScheduleSlots . ' ss ON sb.id_slot = ss.id
                 JOIN ' . $this->tableSchedules . ' s ON ss.id_schedule = s.id
                 JOIN ' . $this->tableScenarios . ' sc ON s.id_scenario = sc.id_scenario
                 WHERE sc.id_bot = :id_bot2 AND sb.primary_tag = :tag AND sb.status = :active
             )',
            [
                ':id_bot'       => $id_bot,
                ':attempt_path' => $attempt_path,
                ':id_bot2'      => $id_bot,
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
     *
     * @param string $func     Aggregation function: avg|sum|count|min|max
     * @param string $var_name Variable name as stored under the tag key, e.g. 'total_score'
     * @param string $tag      Tag scope, e.g. 'default', 'interview'
     * @param int    $id_bot   Bot ID — aggregation is bot-wide across all scenarios
     * @return string          Numeric result as string, or '' for unknown func / no rows
     */
    public function getDynamicAgg(string $func, string $var_name, string $tag, int $id_bot): string
    {
        // JSON path: $.tag.var_name — matches how VariableManager stores user vars
        $path = '$.' . $tag . '.' . $var_name;

        if ($func === 'count') {
            // Count users where var exists AND is not falsy
            // JSON_EXTRACT returns NULL if path missing; NOT IN filters false/0/empty string
            $r = $this->objDatabase->Query(
                'SELECT COUNT(*) as result FROM ' . $this->tableFsmSubscribers . '
                WHERE id_bot = :id_bot
                AND JSON_EXTRACT(scenario_variables, :path) IS NOT NULL
                AND JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :path2)) NOT IN (\'false\', \'0\', \'\')',
                [':id_bot' => $id_bot, ':path' => $path, ':path2' => $path],
                false, true
            );
            return (string)(int)($r['result'] ?? 0);
        }

        // Map func name to SQL aggregate — null means unsupported
        $sql_func_map = ['avg' => 'AVG', 'sum' => 'SUM', 'min' => 'MIN', 'max' => 'MAX'];
        $sql_func = $sql_func_map[$func] ?? null;

        if (!$sql_func) return '';

        // Cast to DECIMAL for numeric aggregation; NULLs (missing var) are excluded by AVG/SUM/MIN/MAX automatically
        $r = $this->objDatabase->Query(
            'SELECT ' . $sql_func . '(CAST(JSON_UNQUOTE(JSON_EXTRACT(scenario_variables, :path)) AS DECIMAL(10,2))) as result
            FROM ' . $this->tableFsmSubscribers . '
            WHERE id_bot = :id_bot
            AND JSON_EXTRACT(scenario_variables, :path2) IS NOT NULL',
            [':id_bot' => $id_bot, ':path' => $path, ':path2' => $path],
            false, true
        );

        $val = $r['result'] ?? null;
        if ($val === null) return '';
        return $func === 'avg' ? (string)round((float)$val, 1) : (string)(float)$val;
    }
}
