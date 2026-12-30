<?php
//	FSM_states.php
//


class FSM_states extends Base
{ 
    private $tableFSMstates;

    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableFSMstates = $this->getFromConfig('tables.fsm_states');
		
		// определяем редирект на котроллер profile из конфига 
		// $this->URLbots = $this->getFromConfig('redirects.bots_controller_redirect_url');  
    } 

    /**
     * Получает данные шага по его ключу,
     * не обращая внимания на входящий module_key.
     * Это позволяет корректно находить шаги-модули.
     *
     * @param int $id_scenario ID сценария.
     * @param string $state_key Ключ искомого шага ('start', '31', и т.д.).
     * @param string $module_key (Игнорируется) Текущий модуль пользователя.
     * @param int|null $module_id (Игнорируется) Текущий ID модуля пользователя.
     * @return array|null Массив с данными шага или null.
     */
    public function getCurrentStep($id_scenario, $state_key)
    {
        // Проверяем наличие обязательных параметров
        if (empty($id_scenario) || $state_key === null || $state_key === '') {
            return null;
        }

        // Мы ищем шаг только по ID сценария и ключу шага.
        // Это самая надежная стратегия. Мы не зависим от того,
        // в каком состоянии (модуле) был пользователь до этого.
        $query = "
            SELECT * FROM {$this->tableFSMstates}
            WHERE
                id_scenario = :id_scenario AND
                state_key = :state_key
            LIMIT 1
        ";

        $params = [
            'id_scenario' => (int)$id_scenario,
            'state_key'   => $state_key
        ];
        
        // Выполняем запрос
        $result = $this->objDatabase->Query($query, $params, 1, 1);

        // Если результат не пустой, возвращаем его. Иначе, вернется пустой массив или null.
        if (!empty($result)) {
            return $result;
        }

        return null;
    }

    /**
     * Ищет информацию о шаге по его ключу, не зная заранее, в каком он модуле.
     * Сначала ищет в основной таблице сценариев, потом в таблице тестов.
     * @param int $id_scenario
     * @param string $state_key
     * @return array|null
     */
    public function getStepInfoByKey($id_scenario, $state_key)
    {
        // Сначала ищем в основной таблице fsm_states
        $query = "SELECT * FROM {$this->tableFSMstates} WHERE id_scenario = :id_scenario AND state_key = :state_key LIMIT 1";
        $params = array('id_scenario' => $id_scenario, 'state_key' => $state_key);
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        
        // Если нашли, сразу возвращаем результат
        if (!empty($res)) {
            return $res;
        }
        return null;
    }

    /**
     * The block a bot command leads to: the first one with a commandEntry action for it.
     *
     * @param int    $id_scenario
     * @param string $command Lower case, without the slash
     * @return array|null The block row
     */
    public function getCommandBlock($id_scenario, $command)
    {
        $rows = $this->objDatabase->Query(
            "SELECT * FROM {$this->tableFSMstates}
            WHERE id_scenario = :id_scenario AND actions_json LIKE '%commandEntry%'
            ORDER BY id_state",
            ['id_scenario' => (int)$id_scenario], 1, 1
        );
        foreach ($rows ?: [] as $row) {
            foreach (json_decode($row['actions_json'], true) ?: [] as $action) {
                // Typed by hand in the editor: "/Help" is the same command
                if (($action['function'] ?? '') === 'commandEntry'
                    && strtolower(ltrim(trim($action['params']['command'] ?? ''), '/')) === $command) {
                    return $row;
                }
            }
        }
        return null;
    }

    /**
     * Получает информацию о шаге по его уникальному ID строки.
     */
    public function getStepInfoById($id_state) {
        $query = "SELECT * FROM {$this->tableFSMstates} WHERE id_state = :id_state LIMIT 1";
        $result = $this->objDatabase->Query($query, ['id_state' => (int)$id_state], 1, 1);
        return !empty($result) ? $result[0] : null;
    }

    /**
     * The schedule block a calendar button belongs to.
     *
     * @param int         $id_scenario
     * @param string      $ref           Second part of the button's callback "Sch:{ref}:...": "k{state_key}". Calendars
     *                                   sent before this format hold the block's id_state, which every publish replaces:
     *                                   when it is gone, the schedule block the user is on now is taken
     * @param string|null $current_state The user's current state_key
     * @return array|null The block row, null when there is no such schedule block any more
     */
    public function getScheduleBlock($id_scenario, $ref, $current_state)
    {
        if (strpos((string)$ref, 'k') === 0) {
            $block = $this->getCurrentStep($id_scenario, substr($ref, 1))[0] ?? null;
        } else {
            $block = $this->getStepInfoById($ref) ?? $this->getCurrentStep($id_scenario, $current_state)[0] ?? null;
        }
        return ($block['module_key'] ?? null) === 'schedule' ? $block : null;
    }
}