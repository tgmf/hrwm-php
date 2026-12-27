<?php
// classes/AnalyticsModule.php

class AnalyticsModule extends Base
{
    private $tableAnalyticsTemplates = 'analytics_templates';
    private $tableFsmStates;
    private $tableScenarios;
    private $tableAnalyticsBlocksIndex;

    // Analytics data layer — injected via getObjAnalytics()
    // TODO: Refactor dependency injection pattern across the codebase.
    // Current 'getObj*' naming is misleading (these are setters, not getters) and
    // wiring is scattered across every entry point instead of being centralised.
    // Consider a DI container or at minimum rename to 'setObj*' and wire in requireClasses.php.
    private $objAnalytics = null;

    /**
     * @param array $config Shared application config array passed down from the entry point.
     */
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->tableFsmStates  = $this->getFromConfig('tables.fsm_states');
        $this->tableScenarios  = $this->getFromConfig('tables.scenarios');
        $this->tableAnalyticsTemplates = $this->getFromConfig('tables.analytics_templates');
        $this->tableAnalyticsBlocksIndex = $this->getFromConfig('tables.analytics_blocks_index');
    }

    /**
     * Injects the Analytics data-layer dependency.
     *
     * @param Analytics $objAnalytics
     */
    public function setObjAnalytics(Analytics $objAnalytics): void
    {
        $this->objAnalytics = $objAnalytics;
    }

    // ------------------------------------------------------------------
    // VARIABLE REGISTRY — merged into VariableRegistry by scenario controller
    // ------------------------------------------------------------------

    /**
     * Returns the full map of aggregated variable tokens recognised by this module.
     * Merged into the global VariableRegistry by the scenario controller on boot.
     *
     * @return array<string, array{label: string, type: string, source: string, count: int, group: string}>
     */
    public static function getRegisteredAggVars(): array
    {
        return [
            '{agg.funnel.started}'   => ['label' => 'Воронка: запустили бота',          'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.applied}'   => ['label' => 'Воронка: начали анкету',            'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.dropped}'   => ['label' => 'Воронка: отсеяны / ушли',           'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.passed}'    => ['label' => 'Воронка: прошли все фильтры',       'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.booked}'    => ['label' => 'Воронка: записались хотя бы раз',   'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.cancelled}' => ['label' => 'Воронка: отменили и не вернулись',  'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.stuck}'     => ['label' => 'Воронка: нет активной записи',      'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.blocked}'   => ['label' => 'Воронка: отписались от бота',       'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.func.var_name}'    => ['label' => 'Динамическая агрегированная переменная', 'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
        ];
    }

    // ------------------------------------------------------------------
    // AGG VAR RESOLUTION — called by VariableManager on 'agg.' prefix
    // ------------------------------------------------------------------

    /**
     * Resolves an aggregated variable value by delegating to Analytics data layer.
     * Called by VariableManager when it detects the 'agg.' prefix in {tag:agg.metric.key}.
     * Returns empty string if Analytics is not injected or key is unknown.
     *
     * @param string $var_key  Hardcoded key (e.g. 'agg.funnel.started') or dynamic pattern
     *                         'agg.{func}.{var_name}' (e.g. 'agg.avg.total_score').
     *                         Dynamic vars aggregate scenario_variables across all bot subscribers.
     * @param string $tag      Tag scope for the query (e.g. 'default', 'interview')
     * @param int    $id_scenario Scenario ID for context (some metrics may require scenario-specific queries).
     * @return string
     */
    public function resolveAggVar(string $var_key, string $tag, int $id_scenario)
    {
        if (!$this->objAnalytics) {
            logEvent('[AnalyticsModule] resolveAggVar called without objAnalytics', ['var_key' => $var_key], 'WARNING');
            return '';
        }

        switch ($var_key) {
            case 'agg.funnel.started': case 'agg.count.subscribers': case 'agg.count':
                                         return $this->objAnalytics->getSubscribersCount($id_scenario, $tag);
            case 'agg.funnel.applied':   return $this->objAnalytics->getFunnelApplied($id_scenario, $tag);
            case 'agg.funnel.passed':    return $this->objAnalytics->getDynamicAgg('count', 'application_passed', $id_scenario, $tag);
            case 'agg.funnel.dropped':   return $this->objAnalytics->getFunnelDropped($id_scenario, $tag);
            case 'agg.funnel.booked':    return $this->objAnalytics->getFunnelBooked($id_scenario, $tag);
            case 'agg.funnel.active_bookings': return $this->objAnalytics->getActiveBookingsCount($id_scenario, $tag);
            case 'agg.funnel.cancelled': return $this->objAnalytics->getFunnelCancelled($id_scenario, $tag);
            case 'agg.funnel.stuck':     return $this->objAnalytics->getFunnelStuck($id_scenario, $tag);
            case 'agg.funnel.banned':     return $this->objAnalytics->getBannedUsersCount($id_scenario);
            case 'agg.funnel.blocked':   return $this->objAnalytics->getBotBlockedCount($id_scenario, $tag);
            default:
                // Dynamic agg vars: agg.{func}.{var_name}
                $parts = explode('.', $var_key, 3); // ['agg', 'avg', 'total_score']
                if (count($parts) === 3 && in_array($parts[1], ['avg', 'sum', 'count', 'min', 'max', 'median'])) {
                    return (string)$this->objAnalytics->getDynamicAgg($parts[1], $parts[2], $id_scenario, $tag);
                }
                logEvent('[AnalyticsModule] Unknown agg var', ['var_key' => $var_key, 'id_scenario' => $id_scenario, 'tag' => $tag], 'WARNING');
                return '';
        }
    }

    // ------------------------------------------------------------------
    // TEMPLATE CRUD
    // ------------------------------------------------------------------

    /**
     * Fetches a single analytics template row by its primary key.
     *
     * @param  int        $id Template ID.
     * @return array|null     Associative row, or null when not found.
     */
    public function getTemplate(int $id): ?array
    {
        $sql = 'SELECT * FROM ' . $this->tableAnalyticsTemplates . ' WHERE id = :id LIMIT 1';
        $result = $this->objDatabase->Query($sql, [':id' => $id], false, true);
        return $result ?: null;
    }

    /**
     * Returns all templates visible to the given user: their own templates
     * plus global (id_user IS NULL) templates, ordered globals-first then by name.
     *
     * @param  int   $id_user
     * @return array List of associative template rows.
     */
    public function getTemplatesForUser(int $id_user): array
    {
        $sql = 'SELECT * FROM ' . $this->tableAnalyticsTemplates . '
            WHERE id_user = :id_user OR id_user IS NULL
            ORDER BY id_user IS NOT NULL ASC, name ASC';
        return $this->objDatabase->Query($sql, [':id_user' => $id_user], true, true) ?: [];
    }

    /**
     * Inserts a new template or updates an existing one.
     * When $id > 0 an UPDATE is issued (ownership is enforced — only the owner may update).
     * When $id == 0 an INSERT is issued and the new row's ID is returned.
     *
     * @param  int    $id_user
     * @param  string $name
     * @param  string $template_text  Raw template body (may contain {variables}).
     * @param  string $description
     * @param  int    $id             Existing template ID for update; 0 to create.
     * @param  int|null $created_by   Person who creates it (new rows only).
     * @return int                    Saved template ID.
     */
    public function saveTemplate(int $id_user, string $name, string $template_text, string $description = '', int $id = 0, ?int $created_by = null): int
    {
        if ($id) {
            $sql = 'UPDATE ' . $this->tableAnalyticsTemplates . '
                SET name = :name, description = :description, template_text = :template_text
                WHERE id = :id AND id_user = :id_user AND id_user IS NOT NULL';
            $this->objDatabase->Query($sql, [
                ':name' => $name, ':description' => $description, ':template_text' => $template_text,
                ':id'   => $id,   ':id_user'       => $id_user,
            ], false, false);
            return $id;
        }
        $sql = 'INSERT INTO ' . $this->tableAnalyticsTemplates . '
                (id_user, name, description, template_text, created_by) VALUES (:id_user, :name, :description, :template_text, :created_by)';
        $this->objDatabase->Query($sql, [
            ':id_user' => $id_user, ':name' => $name, ':description' => $description, ':template_text' => $template_text,
            ':created_by' => $created_by,
        ], false, false);
        return (int)$this->objDatabase->getPDO()->lastInsertId();
    }

    /**
     * Deletes a user-owned template. Global templates (id_user IS NULL) are protected.
     *
     * @param  int  $id      Template ID to delete.
     * @param  int  $id_user Must match the template owner.
     * @return bool          True when a row was actually deleted.
     */
    public function deleteTemplate(int $id, int $id_user): bool
    {
        $sql = 'DELETE FROM ' . $this->tableAnalyticsTemplates . '
            WHERE id = :id AND id_user = :id_user AND id_user IS NOT NULL';
        return (bool)$this->objDatabase->Query($sql, [':id' => $id, ':id_user' => $id_user], false, false);
    }

    /**
     * Creates a copy of an own or global template; another account's template counts as not found.
     * The copy name gets a ' (копия)' suffix.
     *
     * @param  int $id      Source template ID.
     * @param  int $id_user Owner of the new clone.
     * @return int          New template ID, or 0 when the source was not found.
     */
    public function cloneTemplate(int $id, int $id_user, ?int $created_by = null): int
    {
        $tpl = $this->getTemplate($id);
        if (!$tpl || ($tpl['id_user'] !== null && (int)$tpl['id_user'] !== $id_user)) return 0;
        return $this->saveTemplate($id_user, $tpl['name'] . ' (копия)', $tpl['template_text'], (string)$tpl['description'], 0, $created_by);
    }

    // ------------------------------------------------------------------
    // BLOCK RESOLUTION — called by AnalyticsReporter
    // ------------------------------------------------------------------

    /**
     * Returns all analytics blocks for a bot with resolved template text.
     * Reads from analytics_blocks_index joined with analytics_templates.
     * When a block has no curated template assigned (id_template empty), falls back
     * to the inline template text stored in the FSM state's params_json.
     * Blocks without a template_text are silently skipped.
     *
     * @param  int   $id_bot
     * @return array List of entries with keys: state_key, id_scenario, id_template, template_text, destinations.
     */
    public function getAnalyticsBlocksForBot(int $id_bot): array
    {
        $sql = 'SELECT idx.state_key, idx.id_scenario, idx.id_template, idx.destinations,
                    COALESCE(
                        tpl.template_text,
                        NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.template_text\')), \'null\'), \'\')
                    ) AS template_text,
                    tpl.custom_metrics
                FROM ' . $this->tableAnalyticsBlocksIndex . ' idx
                LEFT JOIN ' . $this->tableAnalyticsTemplates . ' tpl ON tpl.id = idx.id_template
                LEFT JOIN ' . $this->tableFsmStates . ' fs
                    ON fs.id_scenario = idx.id_scenario AND fs.state_key = idx.state_key AND fs.module_key = \'analytics\'
                WHERE idx.id_bot = :id_bot';

        $blocks = $this->objDatabase->Query($sql, [':id_bot' => $id_bot], true, true);

        if (empty($blocks)) return [];

        $result = [];
        foreach ($blocks as $block) {
            if (empty($block['template_text'])) continue;

            $result[] = [
                'state_key'     => $block['state_key'],
                'id_scenario'   => (int)$block['id_scenario'],
                'id_template'   => $block['id_template'] ? (int)$block['id_template'] : null,
                'template_text' => $block['template_text'],
                'custom_metrics' => $block['custom_metrics'],
                'destinations'     => $block['destinations'],
            ];
        }
        return $result;
    }

    // ------------------------------------------------------------------
    // ANALYTICS BLOCKS INDEX — maintained on publish / bot connect-disconnect
    // ------------------------------------------------------------------

    /**
     * Rebuilds the analytics_blocks_index for a single scenario.
     * Deletes existing rows for the scenario, then re-inserts from FSM states
     * where module_key = 'analytics' and the scenario is attached to a real bot.
     *
     * @param int $id_scenario
     */
    public function rebuildIndexForScenario(int $id_scenario): void
    {
        $this->objDatabase->Query(
            'DELETE FROM ' . $this->tableAnalyticsBlocksIndex . ' WHERE id_scenario = :id_scenario',
            [':id_scenario' => $id_scenario],
            false, false
        );

        $this->objDatabase->Query(
            'INSERT INTO ' . $this->tableAnalyticsBlocksIndex . '
                (id_bot, id_scenario, state_key, id_template, destinations)
            SELECT sc.id_bot, fs.id_scenario, fs.state_key, fs.next_module_id,
                    NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.destinations\')), \'null\'), \'\')
            FROM ' . $this->tableFsmStates . ' fs
            JOIN ' . $this->tableScenarios . ' sc ON sc.id_scenario = fs.id_scenario
            WHERE fs.id_scenario = :id_scenario
            AND fs.module_key = :module_key
            AND sc.id_bot IS NOT NULL
            AND sc.id_bot != :disconnect',
            [':id_scenario' => $id_scenario, ':module_key' => 'analytics', ':disconnect' => 'disconnect'],
            false, false
        );
    }

    /**
     * Returns a list of distinct bot IDs that have at least one analytics block in the index.
     * Used by the reporting cron to know which bots to process.
     * Disabled/deleted bots are skipped (reporting paused until the bot is connected again).
     *
     * @return int[] List of id_bot values.
     */
    public function getBotsWithAnalyticsBlocks(): array
    {
        $rows = $this->objDatabase->Query(
            'SELECT DISTINCT idx.id_bot FROM ' . $this->tableAnalyticsBlocksIndex . ' idx
            JOIN ' . $this->getFromConfig('tables.bots') . ' b ON b.id_bot = idx.id_bot
            WHERE ' . Bots::ACTIVE_SQL,
            [], true, true
        );
        return $rows ? array_column($rows, 'id_bot') : [];
    }
}
