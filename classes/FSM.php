<?php
//	FSM.php
//
//

class FSM extends Base
{ 
    protected $tableFSMsubscribers;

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
}