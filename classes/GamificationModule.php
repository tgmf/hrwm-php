<?php
// classes/GamificationModule.php

class GamificationModule extends Base
{
    private $tableGamificationConfigs = 'gamification_configs';
    private $tableFsmStates;
    private $tableScenarios;
    private $tableGamificationBlocksIndex;

    /**
     * @param array $config Shared application config array passed down from the entry point.
     */
    public function __construct(array $config)
    {
        parent::__construct($config);
        $this->tableFsmStates  = $this->getFromConfig('tables.fsm_states');
        $this->tableScenarios  = $this->getFromConfig('tables.scenarios');
        $this->tableGamificationConfigs = $this->getFromConfig('tables.gamification_configs');
        $this->tableGamificationBlocksIndex = $this->getFromConfig('tables.gamification_blocks_index');
    }

    // ------------------------------------------------------------------
    // CONFIG CRUD
    // ------------------------------------------------------------------

    /**
     * Fetches a single gamification config row by its primary key.
     *
     * @param  int        $id Config ID.
     * @return array|null     Associative row, or null when not found.
     */
    public function getConfig(int $id): ?array
    {
        $sql = 'SELECT * FROM ' . $this->tableGamificationConfigs . ' WHERE id = :id LIMIT 1';
        $result = $this->objDatabase->Query($sql, [':id' => $id], false, true);
        return $result ?: null;
    }

    /**
     * Returns all configs visible to the given user: their own configs
     * plus global (id_user IS NULL) configs, ordered globals-first then by name.
     *
     * @param  int   $id_user
     * @return array List of associative config rows.
     */
    public function getConfigsForUser(int $id_user): array
    {
        $sql = 'SELECT * FROM ' . $this->tableGamificationConfigs . '
            WHERE id_user = :id_user OR id_user IS NULL
            ORDER BY id_user IS NOT NULL ASC, name ASC';
        return $this->objDatabase->Query($sql, [':id_user' => $id_user], true, true) ?: [];
    }

    /**
     * Inserts a new config or updates an existing one.
     * When $id > 0 an UPDATE is issued (ownership is enforced — only the owner may update).
     * When $id == 0 an INSERT is issued and the new row's ID is returned.
     *
     * @param  int    $id_user
     * @param  string $name
     * @param  string $description
     * @param  string $order_direction 'asc' or 'desc'
     * @param  string $period_type     'full','static','last_week','last_month','start_of_year','last_year'
     * @param  string|null $period_start Date string, only used when period_type='static'
     * @param  string|null $period_end   Date string, only used when period_type='static'
     * @param  int    $result_limit
     * @param  int    $id             Existing config ID for update; 0 to create.
     * @return int                    Saved config ID.
     */
    public function saveConfig(
        int $id_user,
        string $name,
        string $description = '',
        string $order_direction = 'desc',
        string $period_type = 'full',
        ?string $period_start = null,
        ?string $period_end = null,
        int $result_limit = 10,
        int $id = 0,
        ?int $created_by = null
    ): int {
        $params = [
            ':name'             => $name,
            ':description'      => $description,
            ':order_direction'  => $order_direction,
            ':period_type'      => $period_type,
            ':period_start'     => $period_start ?: null,
            ':period_end'       => $period_end ?: null,
            ':result_limit'     => $result_limit,
        ];

        if ($id) {
            $sql = 'UPDATE ' . $this->tableGamificationConfigs . '
                SET name = :name, description = :description, order_direction = :order_direction,
                    period_type = :period_type, period_start = :period_start, period_end = :period_end,
                    result_limit = :result_limit
                WHERE id = :id AND id_user = :id_user AND id_user IS NOT NULL';
            $params[':id'] = $id;
            $params[':id_user'] = $id_user;
            $this->objDatabase->Query($sql, $params, false, false);
            return $id;
        }

        $sql = 'INSERT INTO ' . $this->tableGamificationConfigs . '
                (id_user, name, description, order_direction, period_type, period_start, period_end, result_limit, created_by, created_at, updated_at)
                VALUES (:id_user, :name, :description, :order_direction, :period_type, :period_start, :period_end, :result_limit, :created_by, NOW(), NOW())';
        $params[':id_user'] = $id_user;
        $params[':created_by'] = $created_by;
        $this->objDatabase->Query($sql, $params, false, false);
        return (int)$this->objDatabase->getPDO()->lastInsertId();
    }

    /**
     * Deletes a user-owned config. Global configs (id_user IS NULL) are protected.
     *
     * @param  int  $id      Config ID to delete.
     * @param  int  $id_user Must match the config owner.
     * @return bool          True when a row was actually deleted.
     */
    public function deleteConfig(int $id, int $id_user): bool
    {
        $sql = 'DELETE FROM ' . $this->tableGamificationConfigs . '
            WHERE id = :id AND id_user = :id_user AND id_user IS NOT NULL';
        return (bool)$this->objDatabase->Query($sql, [':id' => $id, ':id_user' => $id_user], false, false);
    }

    /**
     * Creates a copy of an own or global config; another account's config counts as not found.
     * The copy name gets a ' (копия)' suffix.
     *
     * @param  int $id      Source config ID.
     * @param  int $id_user Owner of the new clone.
     * @return int          New config ID, or 0 when the source was not found.
     */
    public function cloneConfig(int $id, int $id_user, ?int $created_by = null): int
    {
        $cfg = $this->getConfig($id);
        if (!$cfg || ($cfg['id_user'] !== null && (int)$cfg['id_user'] !== $id_user)) return 0;
        return $this->saveConfig(
            $id_user,
            $cfg['name'] . ' (копия)',
            $cfg['description'] ?? '',
            $cfg['order_direction'],
            $cfg['period_type'],
            $cfg['period_start'],
            $cfg['period_end'],
            (int)$cfg['result_limit'],
            0,
            $created_by
        );
    }

    // ------------------------------------------------------------------
    // BLOCK RESOLUTION — called by GamificationReporter
    // ------------------------------------------------------------------

    /**
     * Returns all gamification blocks for a bot with resolved config settings.
     * Reads from gamification_blocks_index joined with gamification_configs.
     * Blocks without a matching config are silently skipped (not yet configured).
     *
     * @param  int   $id_bot
     * @return array List of entries with keys: state_key, block_name, id_scenario,
     *               id_config, config_name, variable_name, variable_tag, destinations,
     *               order_direction, period_type, period_start, period_end, result_limit.
     */
    public function getGamificationBlocksForBot(int $id_bot): array
    {
        $sql = 'SELECT idx.state_key, idx.block_name, idx.id_scenario, idx.id_config, idx.id_group, idx.variable_name, idx.variable_tag, idx.destinations,
                    cfg.name AS config_name, cfg.order_direction, cfg.period_type, cfg.period_start, cfg.period_end, cfg.result_limit
                FROM ' . $this->tableGamificationBlocksIndex . ' idx
                JOIN ' . $this->tableGamificationConfigs . ' cfg ON cfg.id = idx.id_config
                WHERE idx.id_bot = :id_bot';

        $blocks = $this->objDatabase->Query($sql, [':id_bot' => $id_bot], true, true);

        if (empty($blocks)) return [];

        $result = [];
        foreach ($blocks as $block) {
            if (empty($block['variable_name'])) continue;

            $result[] = [
                'state_key'       => $block['state_key'],
                'block_name'      => $block['block_name'],
                'id_scenario'     => (int)$block['id_scenario'],
                'id_config'       => (int)$block['id_config'],
                'id_group'        => $block['id_group'] ? (int)$block['id_group'] : null,
                'variable_name'   => $block['variable_name'],
                'variable_tag'    => $block['variable_tag'] ?: 'default',
                'destinations'    => $block['destinations'],
                'config_name'     => $block['config_name'],
                'order_direction' => $block['order_direction'],
                'period_type'     => $block['period_type'],
                'period_start'    => $block['period_start'],
                'period_end'      => $block['period_end'],
                'result_limit'    => (int)$block['result_limit'],
            ];
        }
        return $result;
    }

    // ------------------------------------------------------------------
    // GAMIFICATION BLOCKS INDEX — maintained on publish / bot connect-disconnect
    // ------------------------------------------------------------------

    /**
     * Rebuilds the gamification_blocks_index for a single scenario.
     * Deletes existing rows for the scenario, then re-inserts from FSM states
     * where module_key = 'gamification' and the scenario is attached to a real bot.
     *
     * The block's 'variable' param is stored by the sidebar autocomplete as
     * '{tag:var_name}' or '{var_name}' (braces included) — parsed here into
     * variable_tag / variable_name. When no ':' is present, the tag defaults to the
     * block's own first block_tags entry (same resolution as History::resolveTag(),
     * which is how the variable actually got its tag scope when it was set), falling
     * back to 'default' only when the block has no tags at all.
     *
     * @param int $id_scenario
     */
    public function rebuildIndexForScenario(int $id_scenario): void
    {
        $this->objDatabase->Query(
            'DELETE FROM ' . $this->tableGamificationBlocksIndex . ' WHERE id_scenario = :id_scenario',
            [':id_scenario' => $id_scenario],
            false, false
        );

        // NOTE: MySQL's TRIM(BOTH '{}' FROM str) strips the literal 2-char substring '{}'
        // from each end, not a character set (unlike PHP's trim()) — a value like
        // '{tag:var}' starts with just '{', so that never matched and braces were left
        // in place. REPLACE() strips each brace character individually instead.
        $this->objDatabase->Query(
            'INSERT INTO ' . $this->tableGamificationBlocksIndex . '
                (id_bot, id_scenario, state_key, block_name, id_config, id_group, variable_name, variable_tag, destinations)
            SELECT sc.id_bot, fs.id_scenario, fs.state_key,
                    NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.name\')), \'null\'), \'\'),
                    fs.next_module_id,
                    NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.group_id\')), \'0\'), \'\'),
                    CASE WHEN INSTR(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.variable\')), \'{\', \'\'), \'}\', \'\'), \':\') > 0
                         THEN SUBSTRING_INDEX(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.variable\')), \'{\', \'\'), \'}\', \'\'), \':\', -1)
                         ELSE REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.variable\')), \'{\', \'\'), \'}\', \'\')
                    END,
                    CASE WHEN INSTR(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.variable\')), \'{\', \'\'), \'}\', \'\'), \':\') > 0
                         THEN SUBSTRING_INDEX(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.variable\')), \'{\', \'\'), \'}\', \'\'), \':\', 1)
                         ELSE COALESCE(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(fs.block_tags, \'$[0]\')), \'\'), \'default\')
                    END,
                    NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(fs.params_json, \'$.destinations\')), \'null\'), \'\')
            FROM ' . $this->tableFsmStates . ' fs
            JOIN ' . $this->tableScenarios . ' sc ON sc.id_scenario = fs.id_scenario
            WHERE fs.id_scenario = :id_scenario
            AND fs.module_key = :module_key
            AND sc.id_bot IS NOT NULL
            AND sc.id_bot != :disconnect',
            [':id_scenario' => $id_scenario, ':module_key' => 'gamification', ':disconnect' => 'disconnect'],
            false, false
        );
    }

    /**
     * Returns a list of distinct bot IDs that have at least one gamification block in the index.
     * Used by the reporting cron to know which bots to process.
     * Disabled/deleted bots are skipped (reporting paused until the bot is connected again).
     *
     * @return int[] List of id_bot values.
     */
    public function getBotsWithGamificationBlocks(): array
    {
        $rows = $this->objDatabase->Query(
            'SELECT DISTINCT idx.id_bot FROM ' . $this->tableGamificationBlocksIndex . ' idx
            JOIN ' . $this->getFromConfig('tables.bots') . ' b ON b.id_bot = idx.id_bot
            WHERE ' . Bots::ACTIVE_SQL,
            [], true, true
        );
        return $rows ? array_column($rows, 'id_bot') : [];
    }
}
