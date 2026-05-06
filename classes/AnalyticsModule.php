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

    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->tableFsmStates  = $this->getFromConfig('tables.fsm_states');
        $this->tableScenarios  = $this->getFromConfig('tables.scenarios');
        $this->tableAnalyticsTemplates = $this->getFromConfig('tables.analytics_templates');
        $this->tableAnalyticsBlocksIndex = $this->getFromConfig('tables.analytics_blocks_index');
    }

    public function setObjAnalytics(Analytics $objAnalytics): void
    {
        $this->objAnalytics = $objAnalytics;
    }

    // ------------------------------------------------------------------
    // VARIABLE REGISTRY — merged into VariableRegistry by scenario controller
    // ------------------------------------------------------------------

    public static function getRegisteredAggVars(): array
    {
        return [
            '{agg.funnel.started}'   => ['label' => 'Воронка: запустили бота',          'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.applied}'   => ['label' => 'Воронка: начали анкету',            'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.dropped}'   => ['label' => 'Воронка: отсеяны / ушли',           'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.booked}'    => ['label' => 'Воронка: записались хотя бы раз',   'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.cancelled}' => ['label' => 'Воронка: отменили и не вернулись',  'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.funnel.stuck}'     => ['label' => 'Воронка: нет активной записи',      'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.score.avg}'        => ['label' => 'Средний балл (валидные попытки)',    'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
            '{agg.score.ai_avg}'     => ['label' => 'Средний AI-балл',                   'type' => 'number', 'source' => 'Аналитика', 'count' => 1, 'group' => 'Агрегированные переменные'],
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
     * @param string $var_key  e.g. 'agg.funnel.started'
     * @param string $tag      Tag scope for the query (e.g. 'default', 'interview')
     * @param int    $id_bot
     * @param int    $id_scenario
     */
    public function resolveAggVar(string $var_key, string $tag, int $id_bot, int $id_scenario)
    {
        if (!$this->objAnalytics) {
            logEvent('[AnalyticsModule] resolveAggVar called without objAnalytics', ['var_key' => $var_key], 'WARNING');
            return '';
        }

        switch ($var_key) {
            case 'agg.funnel.started':   return $this->objAnalytics->getFunnelStarted($id_bot);
            case 'agg.funnel.applied':   return $this->objAnalytics->getFunnelApplied($id_bot, $tag);
            case 'agg.funnel.dropped':   return $this->objAnalytics->getFunnelDropped($id_bot, $tag);
            case 'agg.funnel.booked':    return $this->objAnalytics->getFunnelBooked($id_bot, $tag);
            case 'agg.funnel.cancelled': return $this->objAnalytics->getFunnelCancelled($id_bot, $tag);
            case 'agg.funnel.stuck':     return $this->objAnalytics->getFunnelStuck($id_bot, $tag);
            case 'agg.score.avg':        return $this->objAnalytics->getAvgScore($id_bot, $tag);
            case 'agg.score.ai_avg':     return $this->objAnalytics->getAvgAiScore($id_bot, $tag);
            default:
                logEvent('[AnalyticsModule] Unknown agg var', ['var_key' => $var_key, 'id_bot' => $id_bot], 'WARNING');
                return '';
        }
    }

    // ------------------------------------------------------------------
    // TEMPLATE CRUD
    // ------------------------------------------------------------------

    public function getTemplate(int $id): ?array
    {
        $sql = 'SELECT * FROM ' . $this->tableAnalyticsTemplates . ' WHERE id = :id LIMIT 1';
        $result = $this->objDatabase->Query($sql, [':id' => $id], true, false);
        return $result ?: null;
    }

    public function getTemplatesForUser(int $id_user): array
    {
        $sql = 'SELECT * FROM ' . $this->tableAnalyticsTemplates . '
            WHERE id_user = :id_user OR id_user IS NULL
            ORDER BY id_user IS NOT NULL ASC, name ASC';
        return $this->objDatabase->Query($sql, [':id_user' => $id_user], true, true) ?: [];
    }

    public function saveTemplate(int $id_user, string $name, string $template_text, int $id = 0): int
    {
        if ($id) {
            $sql = 'UPDATE ' . $this->tableAnalyticsTemplates . '
                SET name = :name, template_text = :template_text
                WHERE id = :id AND id_user = :id_user AND id_user IS NOT NULL';
            $this->objDatabase->Query($sql, [
                ':name' => $name, ':template_text' => $template_text,
                ':id'   => $id,   ':id_user'       => $id_user,
            ], false, false);
            return $id;
        }
        $sql = 'INSERT INTO ' . $this->tableAnalyticsTemplates . '
                (id_user, name, template_text) VALUES (:id_user, :name, :template_text)';
        $this->objDatabase->Query($sql, [
            ':id_user' => $id_user, ':name' => $name, ':template_text' => $template_text,
        ], false, false);
        return (int)$this->objDatabase->getPDO()->lastInsertId();
    }

    public function deleteTemplate(int $id, int $id_user): bool
    {
        $sql = 'DELETE FROM ' . $this->tableAnalyticsTemplates . '
            WHERE id = :id AND id_user = :id_user AND id_user IS NOT NULL';
        return (bool)$this->objDatabase->Query($sql, [':id' => $id, ':id_user' => $id_user], false, false);
    }

    public function cloneTemplate(int $id, int $id_user): int
    {
        $tpl = $this->getTemplate($id);
        if (!$tpl) return 0;
        return $this->saveTemplate($id_user, $tpl['name'] . ' (копия)', $tpl['template_text']);
    }

    // ------------------------------------------------------------------
    // BLOCK RESOLUTION — called by AnalyticsReporter
    // ------------------------------------------------------------------

    /**
     * Returns all analytics blocks for a bot's scenario with resolved template text.
     * Each entry: state_key, id_scenario, id_template, template_text, thread_id.
     */
    public function getBlocksForBot(int $id_bot): array
    {
        $sql = 'SELECT fs.state_key, fs.next_module_id, fs.params_json, sc.id_scenario
                FROM ' . $this->tableFsmStates . ' fs
                JOIN ' . $this->tableScenarios . ' sc ON fs.id_scenario = sc.id_scenario
                WHERE sc.id_bot = :id_bot AND fs.module_key = :module_key';
        $blocks = $this->objDatabase->Query($sql, [':id_bot' => $id_bot, ':module_key' => 'analytics'], true, true);

        if (empty($blocks)) return [];

        $result = [];
        foreach ($blocks as $block) {
            $params      = !empty($block['params_json']) ? json_decode($block['params_json'], true) : [];
            $id_template = !empty($block['next_module_id']) ? (int)$block['next_module_id'] : null;
            $thread_id   = $params['thread_id'] ?? null;

            if ($id_template) {
                $tpl           = $this->getTemplate($id_template);
                $template_text = $tpl['template_text'] ?? null;
            } else {
                $template_text = $params['template_text'] ?? null;
            }

            if (empty($template_text)) continue;

            $result[] = [
                'state_key'     => $block['state_key'],
                'id_scenario'   => (int)$block['id_scenario'],
                'id_template'   => $id_template,
                'template_text' => $template_text,
                'thread_id'     => $thread_id,
            ];
        }
        return $result;
    }

    // ------------------------------------------------------------------
    // ANALYTICS BLOCKS INDEX — maintained on publish / bot connect-disconnect
    // ------------------------------------------------------------------

    public function rebuildIndexForScenario(int $id_scenario): void
    {
        $this->objDatabase->Query(
            'DELETE FROM ' . $this->tableAnalyticsBlocksIndex . ' WHERE id_scenario = :id_scenario',
            [':id_scenario' => $id_scenario],
            false, false
        );

        $this->objDatabase->Query(
            'INSERT INTO ' . $this->tableAnalyticsBlocksIndex . '
                (id_bot, id_scenario, state_key, id_template, destination)
            SELECT sc.id_bot, fs.id_scenario, fs.state_key, fs.next_module_id,
                    JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.thread_id\'))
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

    public function getBotsWithAnalyticsBlocks(): array
    {
        $rows = $this->objDatabase->Query(
            'SELECT DISTINCT id_bot FROM ' . $this->tableAnalyticsBlocksIndex,
            [], true, true
        );
        return $rows ? array_column($rows, 'id_bot') : [];
    }
}
