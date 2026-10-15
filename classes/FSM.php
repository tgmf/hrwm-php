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
    /** @var BookingService|null Supplies the booking variables a new row starts with */
    private $objBookingService = null;

    public function setBookingService($objBookingService)
    {
        $this->objBookingService = $objBookingService;
    }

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
     * Keyed on (chat_id, id_scenario)
     * id_bot is derived via scenarios table where needed by callers.
     *
     * @param string|int $chat_id  Telegram chat ID
     * @param int        $id_scenario  Scenario ID
     * @return array  Array with single row, or empty array on missing input
     */
    public function getFsmSubscriber($chat_id, $id_scenario)
    {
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
            // Создаем новую запись с инициализацией счетчиков попыток
            $default_try_with_tag = json_encode(array('default' => 0), JSON_UNESCAPED_UNICODE);

            // Booking variables (empty / 0) for every tag that has a schedule block, so filters, analytics and
            // aggregates see them from the start
            $initial_variables = $this->objBookingService ? $this->objBookingService->initialVariables($id_scenario) : array();

            $createQuery = "
                INSERT INTO {$this->tableFSMsubscribers}
                    (chat_id, id_scenario, current_state, module_key, date_last_visit, current_try, current_try_with_tag, scenario_variables)
                VALUES
                    (:chat_id, :id_scenario, 'start', 'scenario', :date_last_visit, 0, :current_try_with_tag, :scenario_variables)";
            $createParams = array(
                'chat_id' => $chat_id,
                'id_scenario' => $id_scenario,
                'date_last_visit' => date('Y-m-d H:i:s'),
                'current_try_with_tag' => $default_try_with_tag,
                'scenario_variables' => !empty($initial_variables) ? json_encode($initial_variables, JSON_UNESCAPED_UNICODE) : null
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
     * Returns the current state key of the subscriber, or null if there is no row.
     * Read-only (does not create the row, unlike getFsmSubscriber()).
     */
    public function readState($chat_id, $id_scenario)
    {
        $row = $this->objDatabase->Query(
            "SELECT current_state FROM {$this->tableFSMsubscribers} WHERE chat_id = :chat_id AND id_scenario = :id_scenario",
            ['chat_id' => $chat_id, 'id_scenario' => $id_scenario],
            0, 1
        );
        return (is_array($row) && isset($row['current_state'])) ? $row['current_state'] : null;
    }

    /**
     * Moves the subscriber to a block: state, module and visit time in one UPDATE, plus
     * the reminder (activity) columns:
     *   - no $relative_progress: stuck_on_step, sent_relative_triggers and the reconnect
     *     immunity are cleared (the user acted or was moved by something other than a reminder);
     *   - with $relative_progress (a relative trigger's chain): stuck_on_step keeps the
     *     original waiting block (COALESCE), sent_relative_triggers is replaced by the given
     *     list, immunity is cleared.
     * date_last_visit is always refreshed: it is the clock relative triggers count from.
     *
     * @param array|null $relative_progress ['stuck_on_step' => string, 'sent_relative_triggers' => string[]]
     */
    public function moveTo($chat_id, $id_scenario, $state_key, $module_key, $module_id, $relative_progress = null)
    {
        $params = [
            'current_state'   => $state_key,
            'module_key'      => $module_key,
            'module_id'       => $module_id,
            'date_last_visit' => date('Y-m-d H:i:s'),
            'chat_id'         => $chat_id,
            'id_scenario'     => $id_scenario,
        ];

        if ($relative_progress === null) {
            $activity = 'stuck_on_step = NULL, sent_relative_triggers = NULL, trigger_immunity_until = NULL';
        } else {
            $activity = 'stuck_on_step = COALESCE(stuck_on_step, :stuck_on_step), sent_relative_triggers = :sent_relative_triggers, trigger_immunity_until = NULL';
            $params['stuck_on_step']          = $relative_progress['stuck_on_step'];
            $params['sent_relative_triggers'] = json_encode(array_values($relative_progress['sent_relative_triggers']));
        }

        $this->objDatabase->Query(
            "UPDATE {$this->tableFSMsubscribers}
             SET current_state = :current_state,
                 module_key = :module_key,
                 module_id = :module_id,
                 date_last_visit = :date_last_visit,
                 {$activity}
             WHERE chat_id = :chat_id AND id_scenario = :id_scenario",
            $params,
            0, 0
        );
    }

    /**
     * Any webhook update, even without a state change: restart the reminder clock.
     * stuck_on_step, sent_relative_triggers and date_last_visit always change together
     * (a fresh stuck_on_step with a stale date_last_visit would fire every condition at once).
     * trigger_immunity_until is NOT touched: it is lifted only by a state change (moveTo()).
     */
    public function resetActivity($chat_id, $id_scenario)
    {
        $this->objDatabase->Query(
            "UPDATE {$this->tableFSMsubscribers}
             SET stuck_on_step = NULL, sent_relative_triggers = NULL, date_last_visit = :date_last_visit
             WHERE chat_id = :chat_id AND id_scenario = :id_scenario",
            ['date_last_visit' => date('Y-m-d H:i:s'), 'chat_id' => $chat_id, 'id_scenario' => $id_scenario],
            0, 0
        );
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