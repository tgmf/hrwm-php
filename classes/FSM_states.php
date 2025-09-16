<?php
//	FSM_states.php
//
//
//
//

class FSM_states extends Base
{ 

    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableFSMstates = $this->getFromConfig('tables.fsm_states'); 
		$this->tableTest = $this->getFromConfig('tables.test'); 
		
		// определяем редирект на котроллер profile из конфига 
		// $this->URLbots = $this->getFromConfig('redirects.bots_controller_redirect_url');  
		 
    } 



/*     // ПОЛУЧИТЬ ТЕКУЩИЙ ШАГ fsm_states
public function getCurrentStep(
        $id_scenario,
        $state_key,
        $module_key,
        $module_id
) 
{
    if ($id_scenario != '' && $state_key != '' && $module_key != '')
    {
        if ($module_key === 'scenario')
        {
            $query = "
                    SELECT * FROM {$this->tableFSMstates}  
                    WHERE 
                        id_scenario = :id_scenario AND
                        state_key = :state_key 
                    ";
            $params = [ 
                            'id_scenario' => (int)$id_scenario,
                            // state_key может быть строкой 'start', поэтому приводим к числу, только если это возможно
                            'state_key' => is_numeric($state_key) ? (int)$state_key : $state_key
                        ];
            $res = $this->objDatabase->Query($query, $params, 1, 1);	

            if (!empty($res)) { return $res; }				
        }

        if ($module_key === 'test')
        {
            if (empty($module_id)) { return array(); }

            $query = "
                    SELECT * FROM {$this->tableTest}  
                    WHERE  
                        state_key = :state_key AND	
                        module_key = :module_key AND
                        id_test = :id_test 
                    ";
            $params = [  
                            // <<< ИЗМЕНЕНИЕ ЗДЕСЬ >>>
                            'state_key' 	=> (int)$state_key,
                            'module_key' 	=> $module_key,
                            'id_test' 		=> (int)$module_id
                        ];
            $res = $this->objDatabase->Query($query, $params, 1, 1);

            if (!empty($res)) { return $res; }				
        }
    }
    return null;
} */


// classes/FSM_states.php

/**
 * [ИСПРАВЛЕННАЯ ВЕРСИЯ] Получает данные шага по его ключу,
 * не обращая внимания на входящий module_key.
 * Это позволяет корректно находить шаги-модули.
 *
 * @param int $id_scenario ID сценария.
 * @param string $state_key Ключ искомого шага ('start', '31', и т.д.).
 * @param string $module_key (Игнорируется) Текущий модуль пользователя.
 * @param int|null $module_id (Игнорируется) Текущий ID модуля пользователя.
 * @return array|null Массив с данными шага или null.
 */
public function getCurrentStep($id_scenario, $state_key, $module_key, $module_id)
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
    
    // Можно добавить поиск по другим таблицам (например, тесты), если нужно
    // if ($module_key === 'test') { ... }

    return null;
}
 

    // classes/FSM_states.php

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
        
        // Если в основной таблице не нашли, ищем в таблице тестов
        // (здесь используется $this->tableTest, который вы определили в конструкторе)
        $query = "SELECT *, 'test' as module_key FROM {$this->tableTest} WHERE id_scenario = :id_scenario AND state_key = :state_key LIMIT 1";
        $res_test = $this->objDatabase->Query($query, $params, 1, 1);

        // Возвращаем результат поиска по таблице тестов (даже если он пустой)
        return $res_test;
    }


/**
     * Получает информацию о шаге по его уникальному ID строки.
     */
    public function getStepInfoById($id_state) {
        $query = "SELECT * FROM {$this->tableFSMstates} WHERE id_state = :id_state LIMIT 1";
        $result = $this->objDatabase->Query($query, ['id_state' => (int)$id_state], 1, 1);
        return !empty($result) ? $result[0] : null;
    }























 
}
