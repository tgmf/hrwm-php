<?
/*
Subscribers.php

*/
 
class Subscribers extends Base
{
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tablesubscribers = $this->getFromConfig('tables.subscribers'); 
		$this->tablefsmsubscribers = $this->getFromConfig('tables.fsm_subscribers'); 
		$this->tablefsmstateshistory = $this->getFromConfig('tables.fsm_states_history'); 
		$this->tableuserschedulestats = $this->getFromConfig('tables.user_schedule_stats'); 
		$this->tablescheduleslots = $this->getFromConfig('tables.schedule_slots'); 
		$this->tableschedulebookings = $this->getFromConfig('tables.schedule_bookings'); 
		
		$this->tableschedules = $this->getFromConfig('tables.schedules'); 
		$this->tablescenarios = $this->getFromConfig('tables.scenarios'); 
		$this->tablesaiassessments = $this->getFromConfig('tables.ai_assessments'); 
		$this->tabletriggerqueue = $this->getFromConfig('tables.trigger_queue'); 
		
		
		// определяем редирект на котроллер profile из конфига 
		$this->URLSubscribers = $this->getFromConfig('redirects.subscribers_controller_redirect_url');  
		 
    } 


	// получаем доступ к объекту objBots класса Bots
	public function getObjBots(Bots $objBots)
	{
		// если объект класса Bots пуст
		if (!$objBots) 
		{
			// выводим ошибку 
			echo 'Объекту класса Subscribers передан пустой объект objBots класса Bots!';
		} 
		else 
		{
			// если нет, то определяем объект 
			//echo 'Передан объект Bots в Subscribers<br>'; // для отладки
			$this->objBots = $objBots;
		}
	}


 /**
 * [ФИНАЛЬНАЯ РАБОЧАЯ ВЕРСИЯ v3] Создает/обновляет подписчика, включая id_scenario.
 */
public function createSubscriber(
        $id_user,
        $id_bot,
        $id_scenario, // <<<< 1. ДОБАВЛЕН ПАРАМЕТР
        $chat_id,
        $first_name,
        $last_name,
        $user_name
) {
    // 1. Проверка входных данных
    if (empty($id_user) || empty($id_bot) || empty($chat_id)) {
        log_to_file("[createSubscriber] ERROR: Missing required IDs.");
        return false;
    }
    
    // 2. Получаем объект PDO
    $pdo = null;
    if (isset($this->objDatabase) && method_exists($this->objDatabase, 'getPDO')) {
        $pdo = $this->objDatabase->getPDO();
    }
    if (!$pdo) {
        log_to_file("[createSubscriber] ERROR: PDO object is not available.");
        return false;
    }

    try {
        $pdo->beginTransaction();

        // 2. ИЗМЕНЕН SQL-ЗАПРОС
        $sql = "
            INSERT INTO {$this->tablesubscribers}
                (id_user, id_bot, id_scenario, chat_id, first_name, last_name, user_name, date_time_created, date_last_visit, is_banned)
            VALUES
                (:id_user, :id_bot, :id_scenario, :chat_id, :first_name, :last_name, :user_name, :date_time_created, :date_last_visit, 0)
            ON DUPLICATE KEY UPDATE
                first_name = VALUES(first_name),
                last_name = VALUES(last_name),
                user_name = VALUES(user_name),
                id_scenario = VALUES(id_scenario), -- Обновляем id_scenario, если пользователь запустил бота по новой ссылке
                date_last_visit = VALUES(date_last_visit)
        ";
        
        $stmt = $pdo->prepare($sql);
        
        // 3. ДОБАВЛЕН ПАРАМЕТР В МАССИВ
        $params = [
            'id_user' => $id_user,
            'id_bot' => $id_bot,
            'id_scenario' => $id_scenario,
            'chat_id' => $chat_id,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'user_name' => $user_name,
            'date_time_created' => date('Y-m-d H:i:s'),
            'date_last_visit' => date('Y-m-d H:i:s')
        ];
        
        $stmt->execute($params);
        
        $pdo->commit();
        
        return true;

    } catch (PDOException $e) {
        log_to_file("[createSubscriber] DATABASE ERROR: " . $e->getMessage());
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}
	
	// удалить подписчика 
	public function deleteSubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
		 
		// проверяем переменные id_user id_bot chat_id, если они пустые, то мы не можем создать пользователя 
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{	
			echo 'id_user: '.$id_user.'<br>'; 
			echo 'id_bot: '.$id_bot.'<br>'; 
			echo 'chat_id: '.$chat_id.'<br>'; 	
			echo 'tablesubscribers: '.$this->tablesubscribers.'<br>'; 	
			
			var_dump($this -> objDatabase);


				$query = "
						DELETE FROM
							{$this->tablesubscribers}    
						WHERE 
							id_bot = :id_bot 
						AND
							chat_id = :chat_id 
						AND
							id_user = :id_user 
								
						";
				// массив с переменными
				$params = 	[ 
						'id_bot' => $id_bot,
						'chat_id' => $chat_id,
						'id_user' => $id_user
				];
						 
				// получаем данные 
				$this -> objDatabase -> Query($query, $params, 0, 0);	
		}		
	}  
	
	// изменить подписчика 
	public function editSubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
/* 		echo '<br><br>';
		echo 'id_user: '.$id_user.'<br>';
		echo 'id_bot: '.$id_bot.'<br>';
		echo 'chat_id: '.$chat_id.'<br>';
		echo 'first_name: '.$first_name.'<br>';
		echo 'last_name: '.$last_name.'<br>';
		echo 'user_name: '.$user_name.'<br>';
		
		echo 'user_name: '.$this->tablesubscribers.'<br>'; */
		
		
		// проверяем переменные id_user id_bot chat_id, если они пустые, то мы не можем создать пользователя 
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
	
		}		
	}  
	
	// БЛОКИРОВАТЬ ИЛИ РАЗБЛОКИРОВАТЬ КАНДИДАТА В БОТЕ ВООБЩЕ ТОТАЛЬНО НА СТАРТЕ 
	public function blockSubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
		echo '<br><br>';
		echo 'id_user: '.$id_user.'<br>';
		echo 'id_bot: '.$id_bot.'<br>';
		echo 'chat_id: '.$chat_id.'<br>';
		
		echo 'user_name: '.$this->tablesubscribers.'<br>';
		
		// проверяем переменные id_user id_bot chat_id, если они пустые, то мы не можем создать пользователя 
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
			// ПРОВЕРЯЕМ текущий статус 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablesubscribers}  
					WHERE 
						id_user = :id_user 
					AND
						id_bot = :id_bot 
					AND
						chat_id = :chat_id 
					";
					
			// массив с переменными
			$params = 	[ 
					'id_user' => $id_user,
					'id_bot' => $id_bot,
					'chat_id' => $chat_id
			];
					 
			// получаем данные 
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
			$is_banned = $res[0]['is_banned'];
			
			echo 'Статус блокировки '.$is_banned.'<br>';
			
			// если 1 то 0
			if( $is_banned == 1 )
			{
				// запрос в бд
				$query = "
						UPDATE 
							{$this->tablesubscribers}
						SET 
							is_banned = :is_banned   
						WHERE 
							id_user = :id_user 
						AND
							id_bot = :id_bot 
						AND
							chat_id = :chat_id 
						";
						
				// массив с переменными
				$params = 	[ 
						'id_user' => $id_user,
						'id_bot' => $id_bot,
						'chat_id' => $chat_id,
						'is_banned' => 0
				];
						 
				// получаем данные 
				$this -> objDatabase -> Query($query, $params, 0, 0); 
				$this->redirect($this->URLSubscribers); 
				exit();
			}
			
			// если не 1 то 1 
			if( $is_banned != 1 )
			{

				// запрос в бд
				$query = "
						UPDATE 
							{$this->tablesubscribers}
						SET 
							is_banned = :is_banned   
						WHERE 
							id_user = :id_user 
						AND
							id_bot = :id_bot 
						AND
							chat_id = :chat_id 
						";
						
				// массив с переменными
				$params = 	[ 
						'id_user' => $id_user,
						'id_bot' => $id_bot,
						'chat_id' => $chat_id,
						'is_banned' => 1
				];
						 
				// получаем данные 
				$this -> objDatabase -> Query($query, $params, 0, 0); 
				$this->redirect($this->URLSubscribers); 
				exit();
			}
			
			//print_r($res);			
			
		}		
	} 
	
	// внести в черный список 
	public function addToBlacklist(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
/* 		echo '<br><br>';
		echo 'id_user: '.$id_user.'<br>';
		echo 'id_bot: '.$id_bot.'<br>';
		echo 'chat_id: '.$chat_id.'<br>';
		echo 'first_name: '.$first_name.'<br>';
		echo 'last_name: '.$last_name.'<br>';
		echo 'user_name: '.$user_name.'<br>';
		
		echo 'user_name: '.$this->tablesubscribers.'<br>'; */
		
		
		// проверяем переменные id_user id_bot chat_id, если они пустые, то мы не можем создать пользователя 
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
	
		}		
	}  
	
	// внести в стоп лист 
	public function addToStoplist(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
/* 		echo '<br><br>';
		echo 'id_user: '.$id_user.'<br>';
		echo 'id_bot: '.$id_bot.'<br>';
		echo 'chat_id: '.$chat_id.'<br>';
		echo 'first_name: '.$first_name.'<br>';
		echo 'last_name: '.$last_name.'<br>';
		echo 'user_name: '.$user_name.'<br>';
		
		echo 'user_name: '.$this->tablesubscribers.'<br>'; */
		
		
		// проверяем переменные id_user id_bot chat_id, если они пустые, то мы не можем создать пользователя 
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
	
		}  		
	}  
	
	// проверить подписчика 
	public function checkSubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
		/* 		
		echo '<br><br>';
		echo 'id_user: '.$id_user.'<br>';
		echo 'id_bot: '.$id_bot.'<br>';
		echo 'chat_id: '.$chat_id.'<br>';
		*/
		
		// проверяем переменные id_user id_bot chat_id, если они пустые, то мы не можем создать пользователя 
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablesubscribers}  
					WHERE 
						id_user = :id_user 
					AND
						id_bot = :id_bot 
					AND
						chat_id = :chat_id 
					";
					
			// массив с переменными
			$params = 	[ 
					'id_user' => $id_user,
					'id_bot' => $id_bot,
					'chat_id' => $chat_id,
			];
					 
			// получаем данные 
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
			
			//print_r($res);
			
			// если массив пустой то пользователя нет, значит создаем 
			if( empty($res) )
			{
				return '';
			}
			else
			{
				return $res;
			}
		}  	
	} 
	 
	
	
	// получить подписчиков бота по фильтру Active у выбранного бота  
	public function getAllIdUserIdFilterSubscribers(
			$id_user,	// пользователя сайта (админ бота)
			$filt_status	// Active чтобы показать после фильтра 
	)
	{
		 		
		//echo '<br><br>';
		//echo 'id_user: '.$id_user.'<br>'; 
		
		// проверяем переменные id_user filt_status, если они пусты, то мы не можем получить всех подписчиков 
		if( $id_user != '' and $filt_status === 'Active')
		{		
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablesubscribers}  
					WHERE 
						id_user = :id_user 
					AND 
						filt_status = :filt_status 
					ORDER BY 
						{$this->tablesubscribers}.date_time_created
					DESC	
					";
					
			// массив с переменными
			$params = 	[ 
					'id_user' => $id_user,
					'filt_status' => $filt_status
			];
					 
			// получаем данные 
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
			
			//print_r($res);
			
			// если массив пустой  
			if( empty($res) )
			{
				return '';
			}
			else
			{
				return $res;
			}
		}  	
	} 

	
	// УДАЛЯЕМ FSM ПОДПИСЧИКА ИЗ ТАБЛИЦЫ tablefsmsubscribers
	private function deleteFsmSubscriber(
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
			$query = "
						DELETE FROM
							{$this->tablefsmsubscribers}    
						WHERE 
							id_bot = :id_bot 
						AND
							chat_id = :chat_id 
								
						";
						
				// массив с переменными
				$params = 	[ 
						'id_bot' => $id_bot,
						'chat_id' => $chat_id
				];
						 
				// получаем данные 
				$this -> objDatabase -> Query($query, $params, 0, 0);
	}
		
	
	// УДАЛЯЕМ FSM_STATES_HISTORY ПОДПИСЧИКА ИЗ ТАБЛИЦЫ tablefsmstateshistory fsm_states_history
	private function deleteFsmStatesHistorySubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
				$query = "
						DELETE FROM
							{$this->tablefsmstateshistory}    
						WHERE 
							id_bot = :id_bot 
						AND
							chat_id = :chat_id 
						AND
							id_user = :id_user 
								
						";
				// массив с переменными
				$params = 	[ 
						'id_bot' => $id_bot,
						'chat_id' => $chat_id,
						'id_user' => $id_user
				];
						 
				// получаем данные 
				$this -> objDatabase -> Query($query, $params, 0, 0);
	}
						
		
	
	// УДАЛЯЕМ USERSCHEDULESTATS ПОДПИСЧИКА ИЗ ТАБЛИЦЫ tableuserschedulestats user_schedule_stats
	private function deleteScheduleStatsSubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
				$query = "
						DELETE FROM
							{$this->tableuserschedulestats}    
						WHERE 
							id_bot = :id_bot 
						AND
							chat_id = :chat_id 
						AND
							id_user = :id_user 
								
						";
				// массив с переменными
				$params = 	[ 
						'id_bot' => $id_bot,
						'chat_id' => $chat_id,
						'id_user' => $id_user
				];
						 
				// получаем данные 
				$this -> objDatabase -> Query($query, $params, 0, 0);
	}



	/**
	 * Находит все бронирования для указанного chat_id, которые связаны с конкретным id_bot.
	 * @return array Массив с записями бронирований (нам нужен только id_slot).
	 */
	private function findSubscriberBookingsByBot($id_bot, $chat_id)
	{
		
/* 	
			echo 'id_bot: '.$id_bot.'<br>'; 
			echo 'chat_id: '.$chat_id.'<br>'; 
		
			echo 'tablesubscribers: '.$this->tablesubscribers.'<br>'; 
			echo 'tablefsmsubscribers: '.$this->tablefsmsubscribers.'<br>'; 
			echo 'tablefsmstateshistory: '.$this->tablefsmstateshistory.'<br>'; 
			echo 'tableuserschedulestats: '.$this->tableuserschedulestats.'<br>'; 
			echo 'tableschedules: '.$this->tableschedules.'<br>';
			echo 'tablescenarios: '.$this->tablescenarios.'<br>'; 	
			echo 'tablescheduleslots: '.$this->tablescheduleslots.'<br>'; 
			echo 'tableschedulebookings: '.$this->tableschedulebookings.'<br>';  */	
		
		
		// Этот сложный запрос объединяет все таблицы, чтобы найти нужные брони
		$query = "
			SELECT
				b.id_slot
			FROM
				{$this->tableschedulebookings} AS b
			JOIN
				{$this->tablescheduleslots} AS sl ON b.id_slot = sl.id
			JOIN
				{$this->tableschedules} AS sch ON sl.id_schedule = sch.id
			JOIN
				{$this->tablescenarios} AS sc ON sch.id_scenario = sc.id_scenario
			WHERE
				b.chat_id = :chat_id AND sc.id_bot = :id_bot
		";
		
		// массив с переменными
		$params = [
			'chat_id' => $chat_id,
			'id_bot' => $id_bot
		];
				 
		// получаем данные и возвращаем все найденные строки
		return $this->objDatabase->Query($query, $params, 1, 1);
	}


	/**
	 * Удаляет все записи о бронированиях для указанного chat_id, связанные с id_bot.
	 */
	private function deleteSubscriberBookingsByBot($id_bot, $chat_id)
	{
		// Используем подзапрос, чтобы выбрать ID слотов, которые нужно удалить
		$query = "
			DELETE FROM
				{$this->tableschedulebookings}
			WHERE 
				chat_id = :chat_id 
			AND
				id_slot IN (
					SELECT sl.id FROM {$this->tablescheduleslots} AS sl
					JOIN {$this->tableschedules} AS sch ON sl.id_schedule = sch.id
					JOIN {$this->tablescenarios} AS sc ON sch.id_scenario = sc.id_scenario
					WHERE sc.id_bot = :id_bot
				)
		";
						
		// массив с переменными
		$params = [
			'chat_id' => $chat_id,
			'id_bot' => $id_bot
		];
						 
		// выполняем запрос
		$this->objDatabase->Query($query, $params, 0, 0);
	}

	/**
	 * Главный метод для удаления бронирований пользователя, связанных с конкретным ботом.
	 */
	public function deleteScheduleBookingsByBotSubscriber(
			$id_bot,		// ID бота 
			$chat_id		// chat_id подписчика 	
	)
	{
		// Проверяем, что ID не пустые
		if( $chat_id != '' && $id_bot != '' )
		{	
			// 1. Находим все бронирования этого подписчика, связанные с этим ботом через цепочку таблиц
			$bookings = $this->findSubscriberBookingsByBot($id_bot, $chat_id);
			
			if (!empty($bookings)) {
				// 2. Для каждого бронирования освобождаем слот (уменьшаем счетчик)
				foreach ($bookings as $booking) {
					if (isset($booking['id_slot'])) {
						$this->freeBookedSlot($booking['id_slot']);
					}
				}
			}
			
			// 3. Удаляем все записи о бронированиях подписчика, связанные с этим ботом
			$this->deleteSubscriberBookingsByBot($id_bot, $chat_id);
		}
	}


	/**
	 * Уменьшает счетчик current_bookings и ОБНОВЛЯЕТ СТАТУС слота.
	 * Этот метод теперь полностью корректен для вашей структуры БД.
	 */
	private function freeBookedSlot($id_slot)
	{
		/*
		 * Логика этого запроса:
		 * 1. Уменьшаем 'current_bookings' на 1.
		 * 2. Сразу же устанавливаем статус 'available', потому что если мы удаляем бронь,
		 *    слот по определению больше не может быть полностью забронирован ('booked').
		 *    Он либо становится доступным для новой брони, либо остается доступным, если в нем были еще места.
		 * 3. Условия WHERE гарантируют, что мы не трогаем слоты с 0 броней и работаем только с нужным id.
		 */
		$query = "
			UPDATE
				{$this->tablescheduleslots}    
			SET
				current_bookings = current_bookings - 1,
				-- TODO: remove available
				status = 'available' 
			WHERE 
				id = :id_slot
			AND
			    current_bookings > 0 
		";
						
		// массив с переменными
		$params = ['id_slot' => $id_slot];
						 
		// выполняем запрос
		$this->objDatabase->Query($query, $params, 0, 0);
	}



	/**
	 *  метод для удаления оценки ИИ
	 */
	private function deleteAiAssessments(
			$id_bot,		// ID бота 
			$chat_id		// chat_id подписчика 	
	)
	{
		// Используем подзапрос, чтобы выбрать ID слотов, которые нужно удалить
		$query = "
			DELETE FROM
				{$this->tablesaiassessments}
			WHERE 
				chat_id = :chat_id 
			AND
				id_bot = :id_bot
		";
						
		// массив с переменными
		$params = [
			'chat_id' => $chat_id,
			'id_bot' => $id_bot
		];
						 
		// выполняем запрос
		$this->objDatabase->Query($query, $params, 0, 0); 
	}


	// удаляем записи об абсолютных триггерах в $this->tabletriggerqueue по id_bot chat_id
	private function deleteTriggerQueue(
		$id_bot,			// ID бота 
		$chat_id			// chat_id подписчика 	 
	)
	{
		// Используем подзапрос, чтобы выбрать ID слотов, которые нужно удалить
		$query = "
			DELETE FROM
				{$this->tabletriggerqueue}
			WHERE 
				chat_id = :chat_id 
			AND
				id_bot = :id_bot
		";
						
		// массив с переменными
		$params = [
			'chat_id' => $chat_id,
			'id_bot' => $id_bot
		];
						 
		// выполняем запрос
		$this->objDatabase->Query($query, $params, 0, 0); 
	}





						
	
	// ОЧИСТИТЬ ИСТОРИЮ ВЗАМОДЕЙСТВИЯ ПОЛЬЗОВАТЕЛЯ С БОТОМ 
	public function deleteHistoryTGSubscriber(
			$id_user,		// id_user 
			$id_bot,		// бот 
			$chat_id		// chat_id подписчика 	
	)
	{
		 		
		//echo '<br><br>';
		
		// проверяем переменные id_user id_bot chat_id, если они пусты, то мы не можем получить всех подписчиков 
		if( $chat_id != '' && $id_bot != '' && $id_user != '')
		{	
	
/* 			echo 'id_user: '.$id_user.'<br>'; 
			echo 'id_bot: '.$id_bot.'<br>'; 
			echo 'chat_id: '.$chat_id.'<br>';  */
			
/* 			echo 'tablesubscribers: '.$this->tablesubscribers.'<br>'; 
			echo 'tablefsmsubscribers: '.$this->tablefsmsubscribers.'<br>'; 
			echo 'tablefsmstateshistory: '.$this->tablefsmstateshistory.'<br>'; 
			echo 'tableuserschedulestats: '.$this->tableuserschedulestats.'<br>';   

			echo 'tabletriggerqueue: '.$this->tabletriggerqueue.'<br>'; 	 
			*/
			/*
				УДАЛИТЬ ИСТОРИЮ ВСЕХ ОТВЕТОВ ПОПЫТОК В ТАБЛИЦАХ 
				
				$this->tablesubscribers = $this->getFromConfig('tables.subscribers'); 
				$this->tablefsmsubscribers = $this->getFromConfig('tables.fsm_subscribers'); 
				$this->tablefsmstateshistory = $this->getFromConfig('tables.fsm_states_history'); 
				$this->tableuserschedulestats = $this->getFromConfig('tables.user_schedule_stats'); 
				$this->tablescheduleslots = $this->getFromConfig('tables.schedule_slots'); 
				$this->tableschedulebookings = $this->getFromConfig('tables.schedule_bookings');  
				
			*/
			
			// УДАЛЯЕМ ПОДПИСЧИКА ИЗ ТАБЛИЦЫ ПОДПИСЧИКОВ tablesubscribers
			$this -> deleteSubscriber(
				$id_user,		// пользователя сайта (админ бота) 
				$id_bot,		// бота 
				$chat_id		// chat_id подписчика 	
			);
			
			// удаляем fsm подписчика из таблицы tablefsmsubscribers
			$this -> deletefsmsubscriber(
				$id_bot,		// бота 
				$chat_id		// chat_id подписчика 	
			);
			
			// удаляем fsm_states_history подписчика из таблицы tablefsmstateshistory fsm_states_history
			$this -> deletefsmstateshistorysubscriber(
					$id_user,		// пользователя сайта (админ бота) 
					$id_bot,		// бота 
					$chat_id		// chat_id подписчика 	
			);	 
			
			// удаляем userschedulestats подписчика из таблицы tableuserschedulestats user_schedule_stats
			$this ->  deleteschedulestatssubscriber(
					$id_user,		// пользователя сайта (админ бота) 
					$id_bot,		// бота 
					$chat_id		// chat_id подписчика 	
			);
			
			// удаляем бронирования и освобождаем слоты только для этого бота
			$this->deleteScheduleBookingsByBotSubscriber(
					$id_bot,
					$chat_id
			);
			
			// удаляем оценку ИИ
			$this->deleteAiAssessments(
					$id_bot,		// ID бота 
					$chat_id		// chat_id подписчика 	
			);		

			// удаляем записи об абсолютных триггерах в $this->tabletriggerqueue по id_scenario	id_bot chat_id
			$this->deleteTriggerQueue(
								$id_bot,			// ID бота 
								$chat_id			// chat_id подписчика 		
						);				
	 
		}  	
	} 		
	
	
	
	
	// установить статус подписчиков бота по фильтру Active  
	public function setAtatusIdUserIdFilterSubscribers(
			$id_user,	// пользователя сайта (админ бота)
			$filt_status,	// Active чтобы показать после фильтра
			$id_bot		// id_bot
	)
	{
		 		
		//echo '<br><br>';
		//echo 'id_user: '.$id_user.'<br>'; 
		
		// проверяем переменные id_user filt_status, если они пусты, то мы не можем получить всех подписчиков 
		if( $id_user != '' and $filt_status != '' and $id_bot != '')
		{	
			// запрос в бд
			$query = "
					UPDATE 
						{$this->tablesubscribers}   
					SET 
						filt_status = :filt_status 
					WHERE 
						id_user = :id_user 
					";
					
			// массив с переменными
			$params = 	[ 
					'filt_status' => '',
					'id_user' => $id_user
			];
					 
			// получаем данные 
			$this -> objDatabase -> Query($query, $params, 0, 0);

	
			// запрос в бд
			$query = "
					UPDATE 
						{$this->tablesubscribers}   
					SET 
						filt_status = :filt_status 
					WHERE 
						id_user = :id_user 
					AND 
						id_bot = :id_bot 
					";
					
			// массив с переменными
			$params = 	[ 
					'filt_status' => $filt_status,
					'id_user' => $id_user,
					'id_bot' => $id_bot
			];
					 
			// получаем данные 
			$this -> objDatabase -> Query($query, $params, 0, 0);
		}  	
	} 	
	
// Внутри класса Subscribers

    /**
     * [НОВЫЙ, ПРАВИЛЬНЫЙ МЕТОД]
     * Получает всю информацию о подписчике для конкретного бота.
     *
     * @param int $chat_id ID чата пользователя.
     * @param int $id_bot ID бота, в контексте которого мы ищем.
     * @return array|string Массив с данными пользователя или пустая строка.
     */
    public function getSubscriberByChatAndBotId($chat_id, $id_bot)
    {
        if (empty($chat_id) || empty($id_bot)) {
            return '';
        }

        // Запрос теперь ищет по ДВУМ полям
        $query = "
            SELECT 
                * 
            FROM 
                {$this->tablesubscribers}  
            WHERE 
                chat_id = :chat_id AND 
                id_bot = :id_bot
            LIMIT 1
        ";
        
        $params = [
            'chat_id' => $chat_id,
            'id_bot' => $id_bot
        ];
        
        // Ваш метод Query, судя по всему, умеет работать с именованными плейсхолдерами
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        
        return empty($res) ? '' : $res;
    }	
	 
    /**
     * Получает всю информацию о подписчике по его chat_id.
     * Этот метод нужен для функции замены переменных.
     *
     * @param int $chat_id ID чата пользователя.
     * @return array|string Массив с данными пользователя или пустая строка.
     */
    public function getSubscriberByChatId($chat_id)
    {
        if (empty($chat_id)) {
            return '';
        }

        $query = "
            SELECT 
                * 
            FROM 
                {$this->tablesubscribers}  
            WHERE 
                chat_id = :chat_id 
            LIMIT 1
        ";
        
        $params = ['chat_id' => $chat_id];
        $res = $this->objDatabase->Query($query, $params, 1, 1);
        
        return empty($res) ? '' : $res;
    }

    /**
     * Сохраняет или обновляет кастомную переменную для подписчика.
     * Этот метод понадобится для действий типа "Сохранить ответ в переменную {city}".
     *
     * @param int $chat_id ID чата пользователя.
     * @param string $variable_name Имя переменной (например, 'city').
     * @param mixed $value Значение переменной.
     */
    public function saveCustomVariable($chat_id, $variable_name, $value)
    {
        if (empty($chat_id) || empty($variable_name)) {
            return;
        }

        // 1. Получаем текущие переменные
        $subscriber = $this->getSubscriberByChatId($chat_id);
        if (empty($subscriber)) {
            return; // Подписчик не найден
        }
        
        $custom_vars = !empty($subscriber[0]['custom_variables']) 
            ? json_decode($subscriber[0]['custom_variables'], true) 
            : array();
            
        if (!is_array($custom_vars)) {
            $custom_vars = array(); // Если в БД был некорректный JSON, начинаем с нуля
        }

        // 2. Добавляем или обновляем нашу переменную
        $custom_vars[$variable_name] = $value;

        // 3. Кодируем обратно в JSON и сохраняем в БД
        $json_to_save = json_encode($custom_vars, JSON_UNESCAPED_UNICODE);

        $query = "
            UPDATE 
                {$this->tablesubscribers}   
            SET 
                custom_variables = :custom_variables 
            WHERE 
                chat_id = :chat_id 
        ";
        
        $params = [
            'custom_variables' => $json_to_save,
            'chat_id' => $chat_id
        ];

        $this->objDatabase->Query($query, $params, 0, 0);
    }


    /**
     * Получает количество подписчиков у бота 
     *
     */
    public function getCountAllSubscribersByFiltStatus(
		$Status,
		$id_user
	)
    {
        if ( empty($Status) || empty($id_user) ) 
		{
            return '';
        }

        $query = "
            SELECT 
                COUNT(*) as Count
            FROM 
                {$this->tablesubscribers}  
            WHERE 
                filt_status = :filt_status 
			AND
                id_user = :id_user 
				
					
        ";
        
        $params = [
			'filt_status' => $Status,
			'id_user' => $id_user
		];
        $res = $this->objDatabase->Query($query, $params, 1, 1);
		$Count =  $res[0]['Count']; 
        
        return empty($Count) ? '' : $Count;
    }






	
}	
	