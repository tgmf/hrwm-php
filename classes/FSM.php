<?php
//	FSM.php
//
//

class FSM extends Base
{ 
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableFSMsubscribers = $this->getFromConfig('tables.fsm_subscribers'); 
		
		// определяем редирект на котроллер profile из конфига 
		// $this->URLbots = $this->getFromConfig('redirects.bots_controller_redirect_url');  
    } 

     // ВОЗВРАЩАЕТ МАССИВ ТЕКУЩЕГО СОСТОЯНИЯ из users_fsm по chat_id и id_bot
    public function getCurrentState($chat_id, $id_bot)
    {
        // Проверяем, что входные данные корректны
        if (empty($chat_id) || empty($id_bot)) {
            return array(); // Возвращаем пустой массив, если нет данных
        }

        // --- Шаг 1: Ищем пользователя в базе ---
        $query = "
            SELECT * FROM {$this->tableFSMsubscribers}  
            WHERE chat_id = :chat_id AND id_bot = :id_bot";
        $params = array('chat_id' => $chat_id, 'id_bot' => $id_bot);
        $resFSM = $this->objDatabase->Query($query, $params, 1, 1);

        // --- Шаг 2: Если пользователь НЕ НАЙДЕН, создаем его ---
        if (empty($resFSM)) {
             // Создаем новую запись с инициализацией счетчиков попыток
            $default_try_with_tag = json_encode(array('default' => 0), JSON_UNESCAPED_UNICODE);
 
            $createQuery = "
                INSERT INTO {$this->tableFSMsubscribers}
                    (chat_id, id_bot, current_state, module_key, date_last_visit, current_try, current_try_with_tag)
                VALUES
                    (:chat_id, :id_bot, 'start', 'scenario', :date_last_visit, 0, :current_try_with_tag)";
            $createParams = array(
                'chat_id' => $chat_id,
                'id_bot' => $id_bot,
                'date_last_visit' => date('Y-m-d H:i:s'),
                'current_try_with_tag' => $default_try_with_tag
            );
            $this->objDatabase->Query($createQuery, $createParams, 0, 0);

            // После создания, снова делаем SELECT, чтобы вернуть свежие данные
            return $this->objDatabase->Query($query, $params, 1, 1);
        }

        // --- Шаг 3: Если пользователь НАЙДЕН, проверяем его состояние ---
        
        // Безопасно получаем переменные
        $userState = $resFSM[0]; // Берем первую строку результата
        $current_state = isset($userState['current_state']) ? $userState['current_state'] : null;
        $module_key = isset($userState['module_key']) ? $userState['module_key'] : null;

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
                WHERE chat_id = :chat_id AND id_bot = :id_bot";
            $updateParams = array(
                'chat_id'       => $chat_id,
                'id_bot'        => $id_bot,
                'current_state' => 'start',
                'module_key'    => 'scenario',
                'current_try_with_tag' => $default_try_with_tag
            );
            $this->objDatabase->Query($updateQuery, $updateParams, 0, 0);

            // После обновления, снова делаем SELECT, чтобы вернуть свежие данные
            return $this->objDatabase->Query($query, $params, 1, 1);
        }

        // --- Шаг 4: Если все в порядке, просто возвращаем найденные данные ---
        return $resFSM;
    }

    // ОБНОВИТЬ СОСТОЯНИЕ пользователя
    public function setCurrentState(
			$chat_id, 				// id пользователя в ТГ 
			$id_bot,				// id_bot 
			$current_state,         // next_state следующее состояние (ключ следующего шага) 
            $module_key,       		// module_key  
            $next_module_id,   		// next_module_id  
			$next_m, 
			$id_scenario
			
	) 
	{
		// проверим есть ли вообще chat_id и id_bot
		if( $chat_id != '' && $id_bot != '')
		{

			$query = "
						UPDATE 
							{$this->tableFSMsubscribers}
						SET 		 
							current_state = :current_state,
							module_key = :module_key,
							id_scenario = :id_scenario,
							module_id = :module_id,
							date_last_visit = :date_last_visit 
						WHERE
							chat_id  = :chat_id
						AND	
							id_bot  = :id_bot  	
					";

			$params = 	[   
							'current_state' => $current_state,
							'module_key' => $module_key,
							'id_scenario' => $id_scenario,
							'module_id' => $next_module_id,
                            'date_last_visit' => date('Y-m-d H:i:s'),
							'chat_id' => $chat_id,
							'id_bot' => $id_bot
						];
											 
			$this -> objDatabase -> Query($query, $params, 0, 0);	
		}	
    }

    /**
     * Сохраняет одну или несколько переменных сценария для пользователя с соответсвующими тегами
     * Безопасно мержит с существующими переменными (не затирает другие)
     * 
     * @param string $chat_id ID чата пользователя
     * @param int $id_bot ID бота
     * @param string|array $variable_name Имя переменной или массив ['var1' => value1, 'var2' => value2]
     * @param mixed $value Значение переменной (если передано имя)
     * @param string $tag Тег для группировки переменных (default, interview_round_1, etc.)
     * @return bool Успех операции
     */
    public function saveScenarioVariable($chat_id, $id_bot, $variable_name, $value = null, $tag = 'default')
    {
        if (empty($chat_id) || empty($id_bot)) {
            logEvent("saveScenarioVariable failed: empty chat_id or id_bot", array(
                'chat_id' => $chat_id,
                'id_bot' => $id_bot
            ), 'WARNING');
            return false;
        }

        // Получаем текущее состояние пользователя
        $current_state = $this->getCurrentState($chat_id, $id_bot);
        if (empty($current_state)) {
            logEvent("saveScenarioVariable failed: user state not found", array(
                'chat_id' => $chat_id,
                'id_bot' => $id_bot
            ), 'WARNING');
            return false;
        }

        // Получаем существующие переменные (структура: {"tag1": {...}, "tag2": {...}})
        $existing_vars = !empty($current_state[0]['scenario_variables']) 
            ? json_decode($current_state[0]['scenario_variables'], true) 
            : array();
        
        if (!is_array($existing_vars)) {
            $existing_vars = array();
        }

        // Инициализируем тег если не существует
        if (!isset($existing_vars[$tag])) {
            $existing_vars[$tag] = array();
        }

        // Поддержка двух режимов: одна переменная или массив
        if (is_array($variable_name)) {
            // Режим массива: ['var1' => val1, 'var2' => val2]
            foreach ($variable_name as $key => $val) {
                $existing_vars[$tag][$key] = $val;
            }
            logEvent("Saving scenario variables (batch)", array(
                'tag' => $tag,
                'variables' => $variable_name
            ));
        } else {
            // Режим одной переменной
            $existing_vars[$tag][$variable_name] = $value;
            logEvent("Saving scenario variable", array(
                'tag' => $tag,
                'variable' => $variable_name,
                'value' => $value
            ));
        }

        // Сохраняем обновленный JSON
        $json_to_save = json_encode($existing_vars, JSON_UNESCAPED_UNICODE);

        $query = "
            UPDATE {$this->tableFSMsubscribers}
            SET scenario_variables = :scenario_variables
            WHERE chat_id = :chat_id AND id_bot = :id_bot
        ";

        $params = array(
            'scenario_variables' => $json_to_save,
            'chat_id' => $chat_id,
            'id_bot' => $id_bot
        );

        $this->objDatabase->Query($query, $params, 0, 0);
        return true;
    }

    /**
     * Получает переменные сценария для пользователя с поддержкой тегов
     * 
     * @param string $chat_id ID чата пользователя
     * @param int $id_bot ID бота
     * @param string|null $variable_name Имя конкретной переменной (если null - вернет все для тега)
     * @param string|null $tag Тег для фильтрации (если null - вернет всю структуру тегов)
     * @return mixed Переменные по тегу (array) или конкретная переменная или null
     */
    public function getScenarioVariables($chat_id, $id_bot, $variable_name = null, $tag = null)
    {
        if (empty($chat_id) || empty($id_bot)) {
            logEvent("getScenarioVariables failed: empty chat_id or id_bot", array(
                'chat_id' => $chat_id,
                'id_bot' => $id_bot
            ), 'WARNING');
            return null;
        }

        $current_state = $this->getCurrentState($chat_id, $id_bot);
        if (empty($current_state)) {
            logEvent("getScenarioVariables failed: user state not found", array(
                'chat_id' => $chat_id,
                'id_bot' => $id_bot
            ), 'WARNING');
            return null;
        }

        $all_vars = !empty($current_state[0]['scenario_variables']) 
            ? json_decode($current_state[0]['scenario_variables'], true) 
            : array();

        if (!is_array($all_vars)) {
            $all_vars = array();
        }

        // Если тег не указан, вернуть всю структуру
        if ($tag === null) {
            logEvent("Getting all scenario variables (all tags)", array(
                'tags_count' => count($all_vars)
            ));
            return $all_vars;
        }

        // Получить переменные для конкретного тега
        $tag_vars = isset($all_vars[$tag]) ? $all_vars[$tag] : array();

        // Вернуть конкретную переменную из тега или все переменные тега
        if ($variable_name !== null) {
            $result = isset($tag_vars[$variable_name]) ? $tag_vars[$variable_name] : null;
            logEvent("Getting scenario variable", array(
                'tag' => $tag,
                'variable' => $variable_name,
                'found' => $result !== null,
                'value' => $result
            ));
            return $result;
        }

        logEvent("Getting scenario variables (tag)", array(
            'tag' => $tag,
            'variables_count' => count($tag_vars)
        ));
        return $tag_vars;
    }
}