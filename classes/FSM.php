<?php
/**
 * FSM.php — Finite State Machine subscriber state manager.
 *
 * Manages per-subscriber FSM rows in fsm_subscribers, keyed on (chat_id, id_scenario).
 * Responsible for reading, creating, and updating subscriber state within a scenario.
 *
 *
 * Key methods:
 *   getFsmSubscriber()  — fetch (or create) the FSM row for a subscriber in a scenario
 *   setFsmSubscriber()  — update state after a step is processed
 */

class FSM extends Base
{ 
    protected string $tableFSMsubscribers;

    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableFSMsubscribers = $this->getFromConfig('tables.fsm_subscribers'); 
    } 

    /**
     * Returns current FSM state row for a subscriber in a specific scenario.
     * Creates a fresh row if none exists (first /start in this scenario).
     *
     * Keyed on (chat_id, id_scenario) — not id_bot.
     * id_bot is derived via scenarios table where needed by callers.
     *
     * @param string|int $chat_id  Telegram chat ID
     * @param int        $id_scenario  Scenario ID
     * @return array  Array with single row, or empty array on missing input
     */
    public function getFsmSubscriber($chat_id, $id_scenario)
    {
        // [DEBUG] Log every call during transition to catch callers still passing id_bot
        log_to_file('[FSM::getFsmSubscriber] chat_id=' . $chat_id . ' id_scenario=' . $id_scenario);

        // Проверяем, что входные данные корректны
        if (empty($chat_id) || empty($id_scenario)) {
            logEvent('[FSM::getFsmSubscriber] Empty input', ['chat_id' => $chat_id, 'id_scenario' => $id_scenario], 'WARNING');
            return array();
        }

        // --- Шаг 1: Ищем пользователя в базе ---
        $query = "
            SELECT * FROM {$this->tableFSMsubscribers}  
            WHERE chat_id = :chat_id AND id_scenario = :id_scenario";
        $params = array('chat_id' => $chat_id, 'id_scenario' => $id_scenario);
        $fsmSubscriber = $this->objDatabase->Query($query, $params, 0, 1);

        // --- Шаг 2: Если пользователь НЕ НАЙДЕН, создаем его ---
        if (empty($fsmSubscriber)) {
            // [DEBUG]
            log_to_file('[FSM::getFsmSubscriber] Creating new row — chat_id=' . $chat_id . ' id_scenario=' . $id_scenario);
            
            // Создаем новую запись с инициализацией счетчиков попыток
            $default_try_with_tag = json_encode(array('default' => 0), JSON_UNESCAPED_UNICODE);
 
            $createQuery = "
                INSERT INTO {$this->tableFSMsubscribers}
                    (chat_id, id_scenario, current_state, module_key, date_last_visit, current_try, current_try_with_tag)
                VALUES
                    (:chat_id, :id_scenario, 'start', 'scenario', :date_last_visit, 0, :current_try_with_tag)";
            $createParams = array(
                'chat_id' => $chat_id,
                'id_scenario' => $id_scenario,
                'date_last_visit' => date('Y-m-d H:i:s'),
                'current_try_with_tag' => $default_try_with_tag
            );
            $this->objDatabase->Query($createQuery, $createParams, 0, 0);

            // После создания, снова делаем SELECT, чтобы вернуть свежие данные
            return $this->objDatabase->Query($query, $params, 0, 1);
        }

        // --- Шаг 3: Если пользователь НАЙДЕН, проверяем его состояние ---
        
        // Безопасно получаем переменные
        $current_state = $fsmSubscriber['current_state'] ?? null;
        $module_key = $fsmSubscriber['module_key'] ?? null;

        // Если состояние "сломано" (есть запись, но поля пустые), исправляем
        if ($current_state == '' && $module_key == '') {
            // Обновляем запись и инициализируем счетчики если они NULL
            $default_try_with_tag = json_encode(array('default' => 0), JSON_UNESCAPED_UNICODE);
 
            $updateQuery = "
                UPDATE {$this->tableFSMsubscribers}
                SET current_state = :current_state,
                    module_key = :module_key,
                    current_try = COALESCE(current_try, 0),
                    current_try_with_tag = COALESCE(current_try_with_tag, :current_try_with_tag)
                WHERE chat_id = :chat_id AND id_scenario = :id_scenario";
            $updateParams = array(
                'chat_id'       => $chat_id,
                'id_scenario'   => $id_scenario,
                'current_state' => 'start',
                'module_key'    => 'scenario',
                'current_try_with_tag' => $default_try_with_tag
            );
            $this->objDatabase->Query($updateQuery, $updateParams, 0, 0);

            // После обновления, снова делаем SELECT, чтобы вернуть свежие данные
            return $this->objDatabase->Query($query, $params, 0, 1);
        }

        // --- Шаг 4: Если все в порядке, просто возвращаем найденные данные ---
        return $fsmSubscriber;
    }

    /**
     * Updates the subscriber's FSM state after a step is processed.
     *
     * Keyed on (chat_id, id_scenario).
     *
     * @param string|int $chat_id       ID пользователя в ТГ 
     * @param int        $id_scenario   ID сценария (нужен для ключа и для записи в строку)
     * @param string     $current_state Next state key
     * @param string     $module_key    Current module ('scenario', 'bulkMessages', etc.)
     * @param int|null   $module_id     Module ID if applicable
     */
    public function setFsmSubscriber(
			$chat_id, 
			$id_scenario,
			$current_state,
            $module_key,
            $module_id
	)
	{
		// проверим есть ли вообще chat_id и id_scenario
		if( !empty($chat_id) && !empty($id_scenario) )
		{
			$query = "
						UPDATE 
							{$this->tableFSMsubscribers}
						SET 		 
							current_state = :current_state,
							module_key = :module_key,
							module_id = :module_id,
							date_last_visit = :date_last_visit 
						WHERE
							chat_id  = :chat_id AND
                            id_scenario = :id_scenario
					";

			$params = 	[   
							'current_state' => $current_state,
							'module_key' => $module_key,
							'module_id' => $module_id,
                            'date_last_visit' => date('Y-m-d H:i:s'),
							'chat_id' => $chat_id,
							'id_scenario' => $id_scenario,
						];
											 
			$this -> objDatabase -> Query($query, $params, 0, 0);	
		}	
    }
}