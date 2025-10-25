<?php
//	FSM.php
//
//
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
            // Создаем новую запись
            $createQuery = "
                INSERT INTO {$this->tableFSMsubscribers}
                    (chat_id, id_bot, current_state, module_key, date_last_visit) 
                VALUES 
                    (:chat_id, :id_bot, 'start', 'scenario', :date_last_visit)";
            $createParams = array('chat_id' => $chat_id, 'id_bot' => $id_bot, 'date_last_visit' => date('Y-m-d H:i:s'));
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
            // Обновляем запись
            $updateQuery = "
                UPDATE {$this->tableFSMsubscribers}
                SET current_state = :current_state, module_key = :module_key
                WHERE chat_id = :chat_id AND id_bot = :id_bot";
            $updateParams = array(
                'chat_id'       => $chat_id,
                'id_bot'        => $id_bot,
                'current_state' => 'start',
                'module_key'    => 'scenario'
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
			//echo 'chat_id '.$chat_id.'<br>';
			//echo 'id_bot '.$id_bot.'<br>';
			//echo 'current_state '.$current_state.'<br>';
			//echo 'module_key '.$module_key.'<br>';
			//echo 'next_module_id '.$next_module_id.'<br>';
			//echo 'tableFSMsubscribers '.$this->tableFSMsubscribers.'<br>';
		

			// запрос в бд 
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
											
			// массив с переменными
			$params = 	[   
							'current_state' => $current_state,
							'module_key' => $module_key,
							'id_scenario' => $id_scenario,
							'module_id' => $next_module_id,
                            'date_last_visit' => date('Y-m-d H:i:s'),
							'chat_id' => $chat_id,
							'id_bot' => $id_bot
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);	
		}	
    }
 
}
