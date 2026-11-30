<?php
// classes/DestinationPruner.php
//
// Removes a dead report destination (bot blocked / chat gone) from everywhere a scenario
// stores it, so the reporters stop trying it and a later publish does not bring it back:
//   scenarios.settings         $.destinations                       (scenario-wide default)
//                              $.forward_user_messages_destinations (user messages no block accepted)
//   scenarios.json_scenario    module blocks' params.destinations   (editor draft)
//   fsm_states.params_json     $.destinations                       (published copy)
// plus the schedules' own destinations setting (schedules.destinations), then re-syncs the
// analytics/gamification block indexes derived from fsm_states.

class DestinationPruner extends Base
{
    const REPORT_MODULES = ['schedule', 'analytics', 'gamification'];

    private $objSchedules;
    private $objAnalyticsModule;
    private $objGamificationModule;

    public function __construct(array $config, $objData, $objSchedules, $objAnalyticsModule, $objGamificationModule)
    {
        parent::__construct($config);
        $this->objDatabase           = $objData;
        $this->objSchedules          = $objSchedules;
        $this->objAnalyticsModule    = $objAnalyticsModule;
        $this->objGamificationModule = $objGamificationModule;
    }

    public function prune(int $id_scenario, $chat_id): void
    {
        $scenarios  = $this->getFromConfig('tables.scenarios');
        $fsm_states = $this->getFromConfig('tables.fsm_states');

        $row = $this->objDatabase->Query(
            "SELECT settings, json_scenario FROM {$scenarios} WHERE id_scenario = :id LIMIT 1",
            ['id' => $id_scenario], false, true
        );
        if (!is_array($row)) {
            return;
        }

        // 1. Scenario settings
        $settings = json_decode((string)$row['settings'], true);
        if (is_array($settings)) {
            $changed = false;
            foreach (['destinations', 'forward_user_messages_destinations'] as $key) {
                if (isset($settings[$key]) && is_string($settings[$key])) {
                    $clean = ReportingHelper::removeChat($settings[$key], $chat_id);
                    if ($clean !== $settings[$key]) {
                        $settings[$key] = $clean;
                        $changed = true;
                    }
                }
            }
            if ($changed) {
                $this->objDatabase->Query(
                    "UPDATE {$scenarios} SET settings = :s WHERE id_scenario = :id",
                    ['s' => json_encode($settings, JSON_UNESCAPED_UNICODE), 'id' => $id_scenario], 0, 0
                );
            }
        }

        // 2. Editor draft
        $draft = json_decode((string)$row['json_scenario'], true);
        if (is_array($draft) && !empty($draft['blocks']) && is_array($draft['blocks'])) {
            $changed = false;
            foreach ($draft['blocks'] as &$block) {
                if (($block['type'] ?? '') === 'module'
                    && in_array($block['moduleType'] ?? '', self::REPORT_MODULES, true)
                    && isset($block['params']['destinations']) && is_string($block['params']['destinations'])
                ) {
                    $clean = ReportingHelper::removeChat($block['params']['destinations'], $chat_id);
                    if ($clean !== $block['params']['destinations']) {
                        $block['params']['destinations'] = $clean;
                        $changed = true;
                    }
                }
            }
            unset($block);
            if ($changed) {
                $this->objDatabase->Query(
                    "UPDATE {$scenarios} SET json_scenario = :j WHERE id_scenario = :id",
                    ['j' => json_encode($draft, JSON_UNESCAPED_UNICODE), 'id' => $id_scenario], 0, 0
                );
            }
        }

        // 3. Published blocks (the draft may hold unpublished edits, so no republish here)
        $states = $this->objDatabase->Query(
            "SELECT id, params_json FROM {$fsm_states}
             WHERE id_scenario = :id AND module_key IN ('schedule','analytics','gamification') AND params_json IS NOT NULL",
            ['id' => $id_scenario], true, true
        );
        foreach ((array)$states as $state) {
            $params = json_decode((string)$state['params_json'], true);
            if (!is_array($params) || !isset($params['destinations']) || !is_string($params['destinations'])) {
                continue;
            }
            $clean = ReportingHelper::removeChat($params['destinations'], $chat_id);
            if ($clean !== $params['destinations']) {
                $params['destinations'] = $clean;
                $this->objDatabase->Query(
                    "UPDATE {$fsm_states} SET params_json = :p WHERE id = :sid",
                    ['p' => json_encode($params, JSON_UNESCAPED_UNICODE), 'sid' => $state['id']], 0, 0
                );
            }
        }

        // 4. The schedules' own destinations setting, and the copies derived from fsm_states
        $this->objSchedules->getObjDatabase($this->objDatabase);
        $this->objAnalyticsModule->getObjDatabase($this->objDatabase);
        $this->objGamificationModule->getObjDatabase($this->objDatabase);
        $this->objSchedules->removeDestinationChat($id_scenario, $chat_id);
        $this->objAnalyticsModule->rebuildIndexForScenario($id_scenario);
        $this->objGamificationModule->rebuildIndexForScenario($id_scenario);

        logEvent('[DestinationPruner] Dead destination removed from scenario', [
            'id_scenario' => $id_scenario,
            'chat_id'     => $chat_id,
        ], 'WARNING');
    }
}
