<?php
/**
 * TriggerQueue - the queue of absolute (date-anchored) triggers.
 *
 * One row per (chat_id, id_scenario, trigger_block_key), reused forever. A row holds the fired memory
 * (processed_conditions: "uuid@anchor_unix_ts") and next_fire_at, the UTC moment the cron has to look at the row
 * again (NULL = nothing to wait for). Change events only mark rows dirty (next_fire_at = now); trigger_checker.php
 * is the only place that computes the real time (AbsoluteTriggerEvaluator). Everything here is cheap SQL.
 */

class TriggerQueue
{
    private $objData;

    /** @var array id_scenario => [['state_key' => ..., 'tag' => ...], ...], cached per request */
    private $blocksCache = [];

    public function __construct($objData)
    {
        $this->objData = $objData;
    }

    /**
     * The scenario's trigger blocks that have an absolute rule.
     *
     * @return array [['state_key' => string, 'tag' => string], ...]
     */
    public function absoluteTriggerBlocks($id_scenario)
    {
        if (isset($this->blocksCache[$id_scenario])) {
            return $this->blocksCache[$id_scenario];
        }

        $rows = $this->objData->Query(
            "SELECT state_key, block_tags FROM fsm_states
            WHERE id_scenario = :id_scenario AND type_text = 'trigger'
            AND JSON_CONTAINS(conditions_json, '{\"rule_type\": \"absolute\"}')",
            ['id_scenario' => $id_scenario], true, true
        );

        $blocks = [];
        foreach ((array)$rows as $row) {
            $blocks[] = ['state_key' => $row['state_key'], 'tag' => BookingService::tagOf($row)];
        }

        return $this->blocksCache[$id_scenario] = $blocks;
    }

    /**
     * The user's variables changed: create the queue rows that are missing and mark all of them dirty.
     * Nothing happens (no query beyond the cached block list) in a scenario without absolute triggers.
     */
    public function touch($chat_id, $id_scenario)
    {
        $blocks = $this->absoluteTriggerBlocks($id_scenario);
        if (empty($blocks)) {
            return;
        }

        $values = [];
        $params = ['chat_id' => $chat_id, 'id_scenario' => $id_scenario];
        foreach ($blocks as $i => $block) {
            $values[] = "(:chat_id, :id_scenario, :key{$i}, :tag{$i}, 'pending', UTC_TIMESTAMP())";
            $params['key' . $i] = $block['state_key'];
            $params['tag' . $i] = $block['tag'];
        }

        $this->objData->Query(
            'INSERT INTO trigger_queue (chat_id, id_scenario, trigger_block_key, trigger_block_tag, status, next_fire_at)
            VALUES ' . implode(', ', $values) . '
            ON DUPLICATE KEY UPDATE next_fire_at = IF(status = \'pending\', UTC_TIMESTAMP(), next_fire_at)',
            $params, 0, 0
        );
    }

    /**
     * Mark the scenario's rows dirty (settings or trigger conditions changed).
     *
     * @param string[]|null $only_keys Only these trigger blocks
     */
    public function markScenarioDirty($id_scenario, ?array $only_keys = null)
    {
        $params = ['id_scenario' => $id_scenario];
        $sql = 'UPDATE trigger_queue SET next_fire_at = UTC_TIMESTAMP() WHERE id_scenario = :id_scenario AND status = \'pending\'';

        if ($only_keys !== null) {
            if (empty($only_keys)) return;
            $placeholders = [];
            foreach (array_values($only_keys) as $i => $key) {
                $placeholders[] = ':k' . $i;
                $params['k' . $i] = $key;
            }
            $sql .= ' AND trigger_block_key IN (' . implode(', ', $placeholders) . ')';
        }

        $this->objData->Query($sql, $params, 0, 0);
    }

    /** Mark the rows of every scenario of the bot dirty (the bot's timezone changed). */
    public function markBotDirty($id_bot)
    {
        $this->objData->Query(
            'UPDATE trigger_queue tq JOIN scenarios sc ON sc.id_scenario = tq.id_scenario
            SET tq.next_fire_at = UTC_TIMESTAMP()
            WHERE sc.id_bot = :id_bot AND tq.status = \'pending\'',
            ['id_bot' => $id_bot], 0, 0
        );
    }

    /**
     * The scenario was published: drop the rows of trigger blocks that no longer exist, give every subscriber a row
     * for every absolute trigger block (a reminder added later applies to existing bookings and deadlines), and
     * mark them dirty (conditions may have changed). A connected scenario also gets its cancelled rows back.
     */
    public function syncScenarioTriggers($id_scenario)
    {
        $this->blocksCache = []; // the blocks were just rebuilt
        $blocks = $this->absoluteTriggerBlocks($id_scenario);

        // Rows of blocks that are gone
        $params = ['id_scenario' => $id_scenario];
        $sql = 'DELETE FROM trigger_queue WHERE id_scenario = :id_scenario';
        if (!empty($blocks)) {
            $placeholders = [];
            foreach ($blocks as $i => $block) {
                $placeholders[] = ':k' . $i;
                $params['k' . $i] = $block['state_key'];
            }
            $sql .= ' AND trigger_block_key NOT IN (' . implode(', ', $placeholders) . ')';
        }
        $this->objData->Query($sql, $params, 0, 0);

        // A row for every subscriber and block, dirty
        foreach ($blocks as $block) {
            $this->objData->Query(
                'INSERT INTO trigger_queue (chat_id, id_scenario, trigger_block_key, trigger_block_tag, status, next_fire_at)
                SELECT f.chat_id, f.id_scenario, :key, :tag, \'pending\', UTC_TIMESTAMP()
                FROM fsm_subscribers f WHERE f.id_scenario = :id_scenario
                ON DUPLICATE KEY UPDATE
                    trigger_block_tag = VALUES(trigger_block_tag),
                    next_fire_at = IF(status = \'pending\', UTC_TIMESTAMP(), next_fire_at)',
                ['key' => $block['state_key'], 'tag' => $block['tag'], 'id_scenario' => $id_scenario], 0, 0
            );
        }

        $scenario = $this->objData->Query('SELECT id_bot FROM scenarios WHERE id_scenario = :id_scenario', ['id_scenario' => $id_scenario], false, true);
        if (!empty($scenario['id_bot']) && $scenario['id_bot'] !== 'disconnect') {
            $this->reactivate($id_scenario);
        }
    }

    /** The scenario is connected to a running bot again: its cancelled rows wake up (fired memory is kept). */
    public function reactivate($id_scenario)
    {
        $this->objData->Query(
            'UPDATE trigger_queue SET status = \'pending\', next_fire_at = UTC_TIMESTAMP()
            WHERE id_scenario = :id_scenario AND status = \'cancelled\'',
            ['id_scenario' => $id_scenario], 0, 0
        );
    }

    /** The scenario was deleted. */
    public function deleteForScenario($id_scenario)
    {
        $this->objData->Query('DELETE FROM trigger_queue WHERE id_scenario = :id_scenario', ['id_scenario' => $id_scenario], 0, 0);
    }
}
