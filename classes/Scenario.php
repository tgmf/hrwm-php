<?php
/*
/classes/Scenario.php

*/

class Scenario extends Base
{

    protected $tableScenarios;
    protected $fsmStates;

    public function __construct(array $config)
    {
        // Вызов конструктора родительского класса
        parent::__construct($config);

        // определяем таблицы из конфига 
        $this->tableScenarios = $this->getFromConfig('tables.scenarios');
        $this->fsmStates = $this->getFromConfig('tables.fsm_states');
    }

    // получаем доступ к объекту objBots класса Bots
    public function getObjBots(Bots $objBots)
    {
        // если объект класса Bots пуст
        if (!$objBots) {
            // выводим ошибку 
            echo 'Объекту класса Scenarios передан пустой объект objBots класса Bots!';
        } else {
            // если нет, то определяем объект 
            //echo 'Передан объект Bots в Scenarios<br>'; // для отладки
            $this->objBots = $objBots;
        }
    }

    /**
     * Сохраняет JSON-структуру и возвращает результат операции.
     *
     * @param int $id_user
     * @param string $json_scenario
     * @param int $id_scenario
     * @return int Количество обновленных строк (1 в случае успеха, 0 в случае неудачи).
     */
    function saveScenario($id_user, $json_scenario, $id_scenario)
    {
        if (empty($id_user) || empty($id_scenario)) {
            return 0; // Возвращаем 0, если нет данных
        }

        try {
            // Получаем "чистый" объект PDO из вашего класса Data
            $pdo = $this->objDatabase->getPDO();

            $query = "
                    UPDATE 
                        {$this->tableScenarios}
                    SET  		 
                        json_scenario = :json_scenario
                    WHERE
                        id_user = :id_user  	
                    AND 
                        id_scenario = :id_scenario
                ";

            $params =     [
                'json_scenario' => $json_scenario,
                'id_scenario'   => $id_scenario,
                'id_user'       => $id_user
            ];

            $statement = $pdo->prepare($query);
            $statement->execute($params);

            return $statement->rowCount();
        } catch (PDOException $e) {
            return 0; // В случае ошибки возвращаем 0
        }
    }

    /**
     * Module blocks name a schedule, template or campaign by its number. The bot, reports and mailings trust
     * the published number, so it must belong to the scenario's account (or be a system one, id_user IS NULL).
     * An item that no longer exists becomes 0, "not chosen": its number must not start working if somebody gets it later.
     * A rating's subscriber group is checked when the report is built (GamificationReporter).
     *
     * @throws Exception The block names an item of another account
     */
    private function checkModuleItems(array $blocks, int $id_account): array
    {
        $tables = [
            'schedule'     => $this->getFromConfig('tables.schedules'),
            'analytics'    => $this->getFromConfig('tables.analytics_templates'),
            'gamification' => $this->getFromConfig('tables.gamification_configs'),
            'bulkMessages' => $this->getFromConfig('tables.bulk_messages'),
        ];

        foreach ($blocks as &$block) {
            if (($block['type'] ?? '') !== 'module') continue;

            $table = $tables[$block['moduleType'] ?? ''] ?? null;
            if ($table !== null && !empty($block['moduleId'])) {
                $block['moduleId'] = $this->checkItem($table, $block['moduleId'], $id_account, $block['id']);
            }
        }
        unset($block);
        return $blocks;
    }

    /**
     * A block's file must belong to the scenario's account (media_accounts). The bot sends whatever number is
     * published. A file that no longer exists is dropped: the bot would send only the text anyway.
     *
     * @throws Exception The block uses a file of another account
     */
    private function checkMedia(array $blocks, int $id_account): array
    {
        foreach ($blocks as &$block) {
            if (empty($block['media_id'])) continue;

            $id = is_scalar($block['media_id']) ? (int)$block['media_id'] : 0;
            $row = $this->objDatabase->Query(
                'SELECT a.id_account FROM media_library m
                LEFT JOIN media_accounts a ON a.id_media = m.id AND a.id_account = :id_account
                WHERE m.id = :id',
                ['id' => $id, 'id_account' => $id_account], 1, 1
            );
            if ($row === false) {
                throw new Exception('Не удалось проверить файлы сценария. Повторите позже.');
            }
            if ($row && $row[0]['id_account'] === null) {
                $block_id = preg_replace('/[^\w-]/u', '', (string)$block['id']); // the editor shows the message as HTML
                throw new Exception("Блок {$block_id}: файл принадлежит другому аккаунту. Загрузите его заново и опубликуйте снова.");
            }
            $block['media_id'] = $row ? $id : null;
            if (!$row) $block['media_url'] = null;
        }
        unset($block);
        return $blocks;
    }

    private function checkItem(string $table, $id, int $id_account, $block_id): int
    {
        $id = is_scalar($id) ? (int)$id : 0;
        $row = $this->objDatabase->Query("SELECT id_user FROM {$table} WHERE id = :id", ['id' => $id], 1, 1);
        if ($row === false) {
            throw new Exception('Не удалось проверить модули сценария. Повторите позже.');
        }
        if (!$row) return 0;
        if ($row[0]['id_user'] !== null && (int)$row[0]['id_user'] !== $id_account) {
            $block_id = preg_replace('/[^\w-]/u', '', (string)$block_id); // the editor shows the message as HTML
            throw new Exception("Блок {$block_id}: выбранный элемент модуля принадлежит другому аккаунту. Выберите свой и опубликуйте снова.");
        }
        return $id;
    }

    /**
     * Refreshes scenario data in the database
     *
     * @param mixed $DataScenario The scenario data to be refreshed/updated in the database
     * 
     * @return mixed Returns the result of the database refresh operation
     * 
     * @throws Exception May throw an exception if database operation fails
     */
    public function refreshScenarioInDB($DataScenario)
    {
        // Validation
        if (empty($DataScenario[0]['id_scenario'])) {
            return;
        }
        
        $id_scenario = $DataScenario[0]['id_scenario'];
        $json_scenario = $DataScenario[0]['json_scenario'];
        
        $data = json_decode($json_scenario, true);
        if (empty($data['blocks']) || !is_array($data['blocks'])) {
            return;
        }
        $data['blocks'] = $this->checkModuleItems($data['blocks'], (int)$DataScenario[0]['id_user']);
        $data['blocks'] = $this->checkMedia($data['blocks'], (int)$DataScenario[0]['id_user']);
        
        // Get PDO for transaction
        $pdo = $this->objDatabase->getPDO();
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // DELETE existing states (now inside transaction)
            $this->objDatabase->Query(
                "DELETE FROM {$this->fsmStates} WHERE id_scenario = :id_scenario", 
                ['id_scenario' => $id_scenario]
            );

            $stateKeyToDbIdMap = [];

            // FIRST PASS: Insert all blocks
            $query_insert = "
                INSERT INTO {$this->fsmStates}
                (id_scenario, state_key, message_text, media_id, media_url, next_state, actions_json, params_json, type_text, conditions_json, module_key, next_module_id, block_tags)
                VALUES
                (:id_scenario, :state_key, :message_text, :media_id, :media_url, :next_state, :actions_json, :params_json, :type_text, :conditions_json, :module_key, :next_module_id, :block_tags)";

            foreach ($data['blocks'] as $block) {
                if ($block['type'] === 'comment') continue;

                $params = [
                    'id_scenario'     => $id_scenario,
                    'state_key'       => $block['id'],
                    'message_text'    => null,
                    'media_id'        => null,
                    'media_url'       => null,
                    'next_state'      => null,
                    'actions_json'    => null,
                    'params_json'     => null,
                    'type_text'       => null,
                    'conditions_json' => null,
                    'module_key'      => null,
                    'next_module_id'  => null,
                    'block_tags'      => isset($block['block_tags']) && !empty($block['block_tags']) 
                        ? json_encode($block['block_tags'], JSON_UNESCAPED_UNICODE) 
                        : '["default"]'
                ];

                switch ($block['type']) {
                    case 'router':
                        $params['type_text'] = 'router';
                        $params['next_state'] = isset($block['target_else']) ? $block['target_else'] : null;
                        $params['conditions_json'] = isset($block['conditions']) 
                            ? json_encode($block['conditions'], JSON_UNESCAPED_UNICODE) 
                            : null;
                        
                        $actions_array = isset($block['actions']) && is_array($block['actions']) 
                            ? $block['actions'] 
                            : [];
                        
                        // Convert empty params arrays to objects for JSON encoding
                        foreach ($actions_array as &$action) {
                            if (isset($action['params']) && is_array($action['params']) && empty($action['params'])) {
                                $action['params'] = new stdClass();
                            }
                        }
                        unset($action);
                        
                        $params['actions_json'] = !empty($actions_array) 
                            ? json_encode($actions_array, JSON_UNESCAPED_UNICODE) 
                            : null;
                        break;

                    case 'trigger':
                        $params['type_text'] = 'trigger';
                        $params['next_state'] = isset($block['target_else']) ? $block['target_else'] : null;
                        $params['conditions_json'] = isset($block['conditions']) 
                            ? json_encode($block['conditions'], JSON_UNESCAPED_UNICODE) 
                            : null;
                        
                        $actions_array = isset($block['actions']) && is_array($block['actions']) 
                            ? $block['actions'] 
                            : [];
                        
                        foreach ($actions_array as &$action) {
                            if (isset($action['params']) && is_array($action['params']) && empty($action['params'])) {
                                $action['params'] = new stdClass();
                            }
                        }
                        unset($action);
                        
                        $params['actions_json'] = !empty($actions_array) 
                            ? json_encode($actions_array, JSON_UNESCAPED_UNICODE) 
                            : null;
                        break;

                    case 'module':
                        $params['type_text'] = 'module';
                        $params['module_key'] = isset($block['moduleType']) ? $block['moduleType'] : null;
                        $params['next_module_id'] = isset($block['moduleId']) ? $block['moduleId'] : null;
                        $params['next_state'] = isset($block['target']) ? $block['target'] : null;

                        $module_params = isset($block['params']) && is_array($block['params']) ? $block['params'] : [];
                        if (isset($block['no_slots_target']) && $block['no_slots_target'] !== null) {
                            $module_params['no_slots_target'] = $block['no_slots_target'];
                        }
                        if (isset($block['error_target']) && $block['error_target'] !== null) {
                            $module_params['error_target'] = $block['error_target'];
                        }
                        if (isset($block['back_target']) && $block['back_target'] !== null) {
                            $module_params['back_target'] = $block['back_target'];
                        }
                        $params['params_json'] = !empty($module_params)
                            ? json_encode($module_params, JSON_UNESCAPED_UNICODE)
                            : null;
                        break;

                    case 'scenario':
                    default:
                        $params['type_text'] = 'scenario';
                        $params['message_text'] = isset($block['text']) ? $block['text'] : '';
                        $params['media_id'] = isset($block['media_id']) && !empty($block['media_id']) 
                            ? $block['media_id'] 
                            : null;
                        $params['media_url'] = isset($block['media_url']) && !empty($block['media_url']) 
                            ? $block['media_url'] 
                            : null;
                        
                        // Set next_state only if no buttons defined
                        if (empty($block['buttons']) && isset($block['target'])) {
                            $params['next_state'] = $block['target'];
                        }
                        
                        $actions_array = isset($block['actions']) && is_array($block['actions']) 
                            ? $block['actions'] 
                            : [];
                        
                        foreach ($actions_array as &$action) {
                            if (isset($action['params']) && is_array($action['params']) && empty($action['params'])) {
                                $action['params'] = new stdClass();
                            }
                        }
                        unset($action);
                        
                        $params['actions_json'] = !empty($actions_array) 
                            ? json_encode($actions_array, JSON_UNESCAPED_UNICODE) 
                            : null;
                        break;
                }

                $this->objDatabase->Query($query_insert, $params, 0, 0);
                $newDbId = $pdo->lastInsertId();
                $stateKeyToDbIdMap[$block['id']] = $newDbId;
            }

            // SECOND PASS: Generate keyboards (only for scenario blocks with buttons)
            foreach ($data['blocks'] as $block) {
                // Skip if no buttons, or if router/trigger/module
                if (empty($block['buttons']) || !is_array($block['buttons']) || $block['type'] !== 'scenario') {
                    continue;
                }

                $inline_keyboard = [];
                $state_key_source = $block['id'];

                foreach ($block['buttons'] as $button_row_data) {
                    $button_row = [];
                    
                    foreach ($button_row_data as $button_data) {
                        $button_callback_data = isset($button_data['callback_data']) ? $button_data['callback_data'] : '';
                        $event_part = "Sc:{$id_scenario}:{$state_key_source}:{$button_callback_data}";

                        // Points with variables ({var}) are kept on the button and resolved at click time;
                        // plain numbers go into callback_data as before
                        $raw_points = isset($button_data['points']) ? (string)$button_data['points'] : '0';
                        $points_expr = strpos($raw_points, '{') !== false ? $raw_points : null;
                        $points = $points_expr === null ? (int)$raw_points : 0;
                        $db_id = isset($stateKeyToDbIdMap[$state_key_source]) ? $stateKeyToDbIdMap[$state_key_source] : 0;
                        $params_part = http_build_query(['b' => $db_id, 's' => $points]);
                        
                        // Targets with variables ({var}) are kept on the button and resolved at click time
                        // (callback_data is limited to 64 bytes)
                        $navigation_part = '';
                        $target_id = isset($button_data['target']) ? $button_data['target'] : null;
                        $target_expr = null;
                        if ($target_id !== null && strpos((string)$target_id, '{') !== false) {
                            $target_expr = $target_id;
                        } elseif ($target_id !== null) {
                            $navigation_part = "Sc:{$id_scenario}:{$target_id}";
                        }

                        $final_callback_data = "{$event_part}|{$params_part}|{$navigation_part}";

                        $clean_button = [
                            'text' => isset($button_data['text']) ? $button_data['text'] : '',
                            'callback_data' => $final_callback_data
                        ];
                        if ($points_expr !== null) {
                            $clean_button['points'] = $points_expr;
                        }
                        if ($target_expr !== null) {
                            $clean_button['target'] = $target_expr;
                        }
                        $button_row[] = $clean_button;
                    }
                    
                    if (!empty($button_row)) {
                        $inline_keyboard[] = $button_row;
                    }
                }

                $keyboard_json = json_encode(['inline_keyboard' => $inline_keyboard], JSON_UNESCAPED_UNICODE);

                $db_id_to_update = isset($stateKeyToDbIdMap[$state_key_source]) 
                    ? $stateKeyToDbIdMap[$state_key_source] 
                    : 0;
                    
                if ($db_id_to_update) {
                    $this->objDatabase->Query(
                        "UPDATE {$this->fsmStates} SET keyboard_json = :keyboard_json WHERE id_state = :id_state",
                        [
                            'keyboard_json' => $keyboard_json,
                            'id_state' => $db_id_to_update
                        ]
                    );
                }
            }
            
            // Commit transaction
            $pdo->commit();
            
        } catch (Exception $e) {
            // Rollback on any error
            $pdo->rollBack();
            throw $e;
        }
    }

    // получить данные сценария по его id
    public function getDataScenario(
        $id_scenario    // id сценария 
    ) {
        // проверка id_scenario
        if ($id_scenario != '') {

            // запрос в бд
            $query = "
						SELECT 
							* 
						FROM 
							{$this->fsmStates}  
						WHERE 
							id_scenario = :id_scenario
						ORDER BY 
							{$this->fsmStates}.id_state 
						ASC	
						";
            // массив с переменными
            $params =     [
                'id_scenario' => $id_scenario
            ];

            // получаем данные 
            $res = $this->objDatabase->Query($query, $params, 1, 1);

            return ($res);
        }
    }

    // получить id активно выбранного сценария в редакторе на странице сценариев 
    public function getActiveScenario(
        $id_user        // пользователя сайта (админ бота) 
    ) {
        // проверка id_user
        if ($id_user != '') {

            // запрос в бд
            $query = "
						SELECT 
							* 
						FROM 
							{$this->tableScenarios}  
						WHERE 
							id_user = :id_user
						AND
							choice_status = :choice_status
						";
            // массив с переменными
            $params =     [
                'id_user' => $id_user,
                'choice_status' => 'Active'
            ];

            // получаем данные о Tests
            $res = $this->objDatabase->Query($query, $params, 1, 1);
            $id_scenario = $res[0]['id_scenario'];

            return ($id_scenario);
        }
    }
}

// TODO: Undo/Redo (history of changes for scenarios, ability to revert to previous versions, etc.) 