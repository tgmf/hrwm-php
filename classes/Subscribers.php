<?
/*
classes/Subscribers.php
*/
 
class Subscribers extends Base
{
	protected $tableSubscribers;
	protected $tableFsmSubscribers;
	protected $tableFsmStatesHistory;
	protected $tableUserScheduleStats;
	protected $tableScheduleSlots;
	protected $tableScheduleBookings;
	protected $tableSchedules;
	protected $tableScenarios;
	protected $tableAiAssessments;
	protected $tableTriggerQueue;
	protected $urlSubscribers;
	
	public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableSubscribers = $this->getFromConfig('tables.subscribers'); 
		$this->tableFsmSubscribers = $this->getFromConfig('tables.fsm_subscribers'); 
		$this->tableFsmStatesHistory = $this->getFromConfig('tables.fsm_states_history'); 
		$this->tableUserScheduleStats = $this->getFromConfig('tables.user_schedule_stats'); 
		$this->tableScheduleSlots = $this->getFromConfig('tables.schedule_slots'); 
		$this->tableScheduleBookings = $this->getFromConfig('tables.schedule_bookings'); 
		
		$this->tableSchedules = $this->getFromConfig('tables.schedules'); 
		$this->tableScenarios = $this->getFromConfig('tables.scenarios'); 
		$this->tableAiAssessments = $this->getFromConfig('tables.ai_assessments'); 
		$this->tableTriggerQueue = $this->getFromConfig('tables.trigger_queue'); 
		
		// определяем редирект на котроллер profile из конфига 
		$this->urlSubscribers = $this->getFromConfig('redirects.subscribers_controller_redirect_url');  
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
			$this->objBots = $objBots;
		}
	}

	// редирект на страницу subscribers
	public function redirectToSubscribers()
	{
		$this->redirect($this->urlSubscribers);
	}

 /**
 * Создает подписчика или обновляет существующего (если есть UNIQUE constraint).
 * Без UNIQUE constraint будет создаваться новая запись при каждом /start.
 */
public function createSubscriber(
        $id_user,
        $id_bot,
        $id_scenario,
        $chat_id,
        $first_name,
        $last_name,
        $user_name
) {
    // Проверка входных данных
    if (empty($id_user) || empty($id_bot) || empty($chat_id)) {
        log_to_file("[createSubscriber] ERROR: Missing required IDs.");
        return false;
    }
    
    // Получаем объект PDO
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

        // NOTE: ON DUPLICATE KEY UPDATE works only if there's a UNIQUE constraint
        // Without it, this creates a NEW entry each time user types /start
        $sql = "
            INSERT INTO {$this->tableSubscribers}
                (id_user, id_bot, id_scenario, chat_id, first_name, last_name, user_name, date_time_created, date_last_visit, is_banned)
            VALUES
                (:id_user, :id_bot, :id_scenario, :chat_id, :first_name, :last_name, :user_name, :date_time_created, :date_last_visit, 0)
            ON DUPLICATE KEY UPDATE
                first_name = VALUES(first_name),
                last_name = VALUES(last_name),
                user_name = VALUES(user_name),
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
			echo 'tableSubscribers: '.$this->tableSubscribers.'<br>'; 	
			
			var_dump($this -> objDatabase);

				$query = "
						DELETE FROM
							{$this->tableSubscribers}    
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
		echo 'user_name: '.$this->tableSubscribers.'<br>';
		
		// проверяем переменные id_user id_bot chat_id, если они пустые, то мы не можем создать пользователя 
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
			// ПРОВЕРЯЕМ текущий статус 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableSubscribers}  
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
							{$this->tableSubscribers}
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
				$this->redirect($this->urlSubscribers); 
				exit();
			}
			
			// если не 1 то 1 
			if( $is_banned != 1 )
			{

				// запрос в бд
				$query = "
						UPDATE 
							{$this->tableSubscribers}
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
				$this->redirect($this->urlSubscribers); 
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
		// проверяем переменные id_user id_bot chat_id, если они пустые, то мы не можем создать пользователя 
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableSubscribers}  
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

	// УДАЛЯЕМ FSM ПОДПИСЧИКА ИЗ ТАБЛИЦЫ tableFsmSubscribers
	private function deleteFsmSubscriber(
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
			$query = "
						DELETE FROM
							{$this->tableFsmSubscribers}    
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
		
	// УДАЛЯЕМ FSM_STATES_HISTORY ПОДПИСЧИКА ИЗ ТАБЛИЦЫ tableFsmStatesHistory fsm_states_history
	private function deleteFsmStatesHistorySubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
				$query = "
						DELETE FROM
							{$this->tableFsmStatesHistory}    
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
						
	// УДАЛЯЕМ USERSCHEDULESTATS ПОДПИСЧИКА ИЗ ТАБЛИЦЫ tableUserScheduleStats user_schedule_stats
	private function deleteScheduleStatsSubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
				$query = "
						DELETE FROM
							{$this->tableUserScheduleStats}    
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
		// Этот сложный запрос объединяет все таблицы, чтобы найти нужные брони
		$query = "
			SELECT
				b.id_slot
			FROM
				{$this->tableScheduleBookings} AS b
			JOIN
				{$this->tableScheduleSlots} AS sl ON b.id_slot = sl.id
			JOIN
				{$this->tableSchedules} AS sch ON sl.id_schedule = sch.id
			JOIN
				{$this->tableScenarios} AS sc ON sch.id_scenario = sc.id_scenario
			WHERE
				b.chat_id = :chat_id AND sc.id_bot = :id_bot
		";

		$params = [
			'chat_id' => $chat_id,
			'id_bot' => $id_bot
		];
				 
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
				{$this->tableScheduleBookings}
			WHERE 
				chat_id = :chat_id 
			AND
				id_slot IN (
					SELECT sl.id FROM {$this->tableScheduleSlots} AS sl
					JOIN {$this->tableSchedules} AS sch ON sl.id_schedule = sch.id
					JOIN {$this->tableScenarios} AS sc ON sch.id_scenario = sc.id_scenario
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
				{$this->tableScheduleSlots}    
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
				{$this->tableAiAssessments}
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

	// удаляем записи об абсолютных триггерах в $this->tableTriggerQueue по id_bot chat_id
	private function deleteTriggerQueue(
		$id_bot,			// ID бота 
		$chat_id			// chat_id подписчика 	 
	)
	{
		// Используем подзапрос, чтобы выбрать ID слотов, которые нужно удалить
		$query = "
			DELETE FROM
				{$this->tableTriggerQueue}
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
		// проверяем переменные id_user id_bot chat_id, если они пусты, то мы не можем получить всех подписчиков 
		if( $chat_id != '' && $id_bot != '' && $id_user != '')
		{	
			/*
				УДАЛИТЬ ИСТОРИЮ ВСЕХ ОТВЕТОВ ПОПЫТОК В ТАБЛИЦАХ 
				$this->tableSubscribers = $this->getFromConfig('tables.subscribers'); 
				$this->tableFsmSubscribers = $this->getFromConfig('tables.fsm_subscribers'); 
				$this->tableFsmStatesHistory = $this->getFromConfig('tables.fsm_states_history'); 
				$this->tableUserScheduleStats = $this->getFromConfig('tables.user_schedule_stats'); 
				$this->tablescheduleslots = $this->getFromConfig('tables.schedule_slots'); 
				$this->tableschedulebookings = $this->getFromConfig('tables.schedule_bookings');  
			*/
			
			// УДАЛЯЕМ ПОДПИСЧИКА ИЗ ТАБЛИЦЫ ПОДПИСЧИКОВ tableSubscribers
			$this -> deleteSubscriber(
				$id_user,		// пользователя сайта (админ бота) 
				$id_bot,		// бота 
				$chat_id		// chat_id подписчика 	
			);
			
			// удаляем fsm подписчика из таблицы tableFsmSubscribers
			$this -> deleteFsmSubscriber(
				$id_bot,		// бота 
				$chat_id		// chat_id подписчика 	
			);
			
			// удаляем fsm_states_history подписчика из таблицы tableFsmStatesHistory fsm_states_history
			$this -> deleteFsmStatesHistorySubscriber(
					$id_user,		// пользователя сайта (админ бота) 
					$id_bot,		// бота 
					$chat_id		// chat_id подписчика 	
			);	 
			
			// удаляем userschedulestats подписчика из таблицы tableUserScheduleStats user_schedule_stats
			$this ->  deleteScheduleStatsSubscriber(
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

			// удаляем записи об абсолютных триггерах в $this->tableTriggerQueue по id_scenario	id_bot chat_id
			$this->deleteTriggerQueue(
								$id_bot,			// ID бота 
								$chat_id			// chat_id подписчика 		
						);				
	 
		}  	
	} 

    /**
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
                {$this->tableSubscribers}  
            WHERE 
                chat_id = :chat_id AND 
                id_bot = :id_bot
            LIMIT 1
        ";
        
        $params = [
            'chat_id' => $chat_id,
            'id_bot' => $id_bot
        ];
        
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
                {$this->tableSubscribers}  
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
                {$this->tableSubscribers}   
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

	// ============================================
	// GROUP MANAGEMENT METHODS
	// ============================================

	/**
	 * Create a new subscriber group (saved filter preset)
	 */
	public function createGroup($id_user, $group_name, $description, $filter_criteria)
	{
		if (empty($id_user) || empty($group_name) || empty($filter_criteria)) {
			return false;
		}
		
		// Encode criteria as JSON if it's an array
		$criteria_json = is_array($filter_criteria) 
			? json_encode($filter_criteria, JSON_UNESCAPED_UNICODE) 
			: $filter_criteria;
		
		$query = '
			INSERT INTO subscriber_groups 
			(id_user, group_name, description, filter_criteria)
			VALUES (:id_user, :group_name, :description, :filter_criteria)
		';
		
		$params = [
			'id_user' => $id_user,
			'group_name' => $group_name,
			'description' => $description,
			'filter_criteria' => $criteria_json
		];
		
		return $this->objDatabase->Query($query, $params, 0, 0);
	}

	/**
	 * Get all groups for a user
	 */
	public function getGroups($id_user)
	{
		if (empty($id_user)) {
			return '';
		}
		
		// Query to get both system groups (id_user IS NULL) and user's own groups
		$query = '
			SELECT * FROM subscriber_groups
			WHERE id_user IS NULL OR id_user = :id_user
			ORDER BY id_user IS NULL DESC, date_created DESC
		';
		
		$params = ['id_user' => $id_user];
		$res = $this->objDatabase->Query($query, $params, 1, 1);
		
		return empty($res) ? '' : $res;
	}

	/**
	 * Get a specific group by ID
	 */
	public function getGroup($id_user, $group_id)
	{
		if (empty($id_user) || empty($group_id)) {
			return '';
		}
		
		$query = '
			SELECT * FROM subscriber_groups
			WHERE id = :group_id AND (id_user IS NULL OR id_user = :id_user)
			LIMIT 1
		';
		
		$params = ['id_user' => $id_user, 'group_id' => $group_id];
		$res = $this->objDatabase->Query($query, $params, 1, 1);
		
		return empty($res) ? '' : $res[0];
	}

	/**
	 * Delete a group
	 */
	public function deleteGroup($id_user, $group_id)
	{
		if (empty($id_user) || empty($group_id)) {
			return false;
		}
		
		$query = '
			DELETE FROM subscriber_groups
			WHERE id_user = :id_user AND id = :group_id
		';
		
		$params = ['id_user' => $id_user, 'group_id' => $group_id];
		return $this->objDatabase->Query($query, $params, 0, 0);
	}

	public function getFilteredSubscribers($id_user, $filter_criteria = null)
	{
		if (empty($id_user)) {
			return '';
		}
		
		if ($filter_criteria === null && isset($_SESSION['subscribers_filter'])) {
			$filter_criteria = $_SESSION['subscribers_filter'];
		}
		
		// Use advanced query builder
		$built = $this->buildAdvancedQuery($filter_criteria, $id_user);
		
		$query = 'SELECT DISTINCT s.* FROM ' . $this->tableSubscribers . ' s';
		
		if (!empty($built['joins'])) {
			$query .= ' ' . implode(' ', $built['joins']);
		}
		
		$query .= ' WHERE ' . implode(' AND ', $built['where_clauses']);
		$query .= ' ORDER BY s.date_time_created DESC';
		
		$res = $this->objDatabase->Query($query, $built['params'], 1, 1);
		return empty($res) ? '' : $res;
	}

	/**
	 * Get subscribers by group ID (loads group, applies its filters)
	 */
	public function getSubscribersByGroup($id_user, $group_id)
	{
		$group = $this->getGroup($id_user, $group_id);
		
		if (empty($group)) {
			return '';
		}
		
		$criteria = json_decode($group['filter_criteria'], true);
		return $this->getFilteredSubscribers($id_user, $criteria);
	}

	/**
	 * Build advanced query from JSON criteria
	 * Supports ALL database fields with operators
	 * 
	 * @param array $filter_criteria Parsed JSON filter
	 * @param int $id_user User ID for security
	 * @return array ['query' => string, 'params' => array, 'joins' => array]
	 */
	private function buildAdvancedQuery($filter_criteria, $id_user)
	{
		$joins = [];
		$where_clauses = ['s.id_user = :id_user'];
		$params = ['id_user' => $id_user];
		$context_tag = $filter_criteria['filter_tag'] ?? null;

		// Detect if any tag-aware filters are present
		$has_tag_filters = false;
		$tag_aware_fields = [
			'has_active_booking', 'booking_date_from', 'booking_date_to', 'booking_status',
			'history_answer_contains', 'total_score_min', 'total_score_max',
			'scenario_variable_eq', 'scenario_variable_gt', 'scenario_variable_lt', 'scenario_variable_contains'
		];
		foreach ($tag_aware_fields as $field) {
			if (isset($filter_criteria[$field])) {
				$has_tag_filters = true;
				break;
			}
		}

		
		foreach ($filter_criteria as $field => $value) {
			// Skip empty values
			if ($value === '' || $value === null) {
				continue;
			}
			
			// === SUBSCRIBERS TABLE FILTERS ===
			
			switch ($field) {
				case 'chat_id':
					$where_clauses[] = 's.chat_id = :chat_id';
					$params['chat_id'] = $value;
					break;
					
				case 'first_name':
				case 'last_name':
				case 'user_name':
					$where_clauses[] = "s.{$field} LIKE :field_{$field}";
					$params["field_{$field}"] = '%' . $value . '%';
					break;
					
				case 'is_banned':
					if (is_array($value)) {
						// OR logic: ["0", "1"]
						$placeholders = [];
						foreach ($value as $idx => $val) {
							$key = "banned_{$idx}";
							$placeholders[] = ":{$key}";
							$params[$key] = $val;
						}
						$where_clauses[] = 's.is_banned IN (' . implode(',', $placeholders) . ')';
					} else {
						$where_clauses[] = 's.is_banned = :is_banned';
						$params['is_banned'] = $value;
					}
					break;
					
				case 'date_time_created':
					$where_clauses[] = 'DATE(s.date_time_created) = :dtc_exact';
					$params['dtc_exact'] = $value;
					break;
					
				case 'date_time_created_from':
					$where_clauses[] = 's.date_time_created >= :dtc_from';
					$params['dtc_from'] = $value;
					break;
					
				case 'date_time_created_to':
					$where_clauses[] = 's.date_time_created <= :dtc_to';
					$params['dtc_to'] = $value . ' 23:59:59';
					break;
					
				case 'days_since_created':
					$days = (int)$value;
					$where_clauses[] = 's.date_time_created >= DATE_SUB(NOW(), INTERVAL ' . $days . ' DAY)';
					break;
					
				case 'cancellation_count':
					$where_clauses[] = 's.cancellation_count = :cancel_exact';
					$params['cancel_exact'] = (int)$value;
					break;
					
				case 'cancellation_count_min':
					$where_clauses[] = 's.cancellation_count >= :cancel_min';
					$params['cancel_min'] = (int)$value;
					break;
					
				case 'cancellation_count_max':
					$where_clauses[] = 's.cancellation_count <= :cancel_max';
					$params['cancel_max'] = (int)$value;
					break;
					
				case 'reschedule_count':
					$where_clauses[] = 's.reschedule_count = :resched_exact';
					$params['resched_exact'] = (int)$value;
					break;
					
				case 'reschedule_count_min':
					$where_clauses[] = 's.reschedule_count >= :resched_min';
					$params['resched_min'] = (int)$value;
					break;
					
				case 'reschedule_count_max':
					$where_clauses[] = 's.reschedule_count <= :resched_max';
					$params['resched_max'] = (int)$value;
					break;
					
				// === FSM_SUBSCRIBERS TABLE FILTERS ===
				
				case 'id_scenario':
				case 'current_state':
				case 'module_key':
				case 'module_id':
				case 'last_bot_message_id':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					$where_clauses[] = "fsm.{$field} = :fsm_{$field}";
					$params["fsm_{$field}"] = $value;
					break;
					
				case 'current_state_like':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					$where_clauses[] = 'fsm.current_state LIKE :state_like';
					$params['state_like'] = '%' . $value . '%';
					break;
					
				case 'stuck_on_step':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					if ($value == '1') {
						$where_clauses[] = 'fsm.stuck_on_step IS NOT NULL';
					} else {
						$where_clauses[] = 'fsm.stuck_on_step IS NULL';
					}
					break;
					
				case 'trigger_immunity':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					if ($value == '1') {
						$where_clauses[] = 'fsm.trigger_immunity_until IS NOT NULL AND fsm.trigger_immunity_until > NOW()';
					} else {
						$where_clauses[] = '(fsm.trigger_immunity_until IS NULL OR fsm.trigger_immunity_until <= NOW())';
					}
					break;
					
				case 'date_last_visit_from':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					$where_clauses[] = 'fsm.date_last_visit >= :dlv_from';
					$params['dlv_from'] = $value;
					break;
					
				case 'date_last_visit_to':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					$where_clauses[] = 'fsm.date_last_visit <= :dlv_to';
					$params['dlv_to'] = $value . ' 23:59:59';
					break;
					
				case 'days_since_last_visit':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					$days = (int)$value;
					$where_clauses[] = 'fsm.date_last_visit < DATE_SUB(NOW(), INTERVAL ' . $days . ' DAY)';
					break;
					
				case 'days_since_last_visit_max':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					$days = (int)$value;
					$where_clauses[] = 'fsm.date_last_visit >= DATE_SUB(NOW(), INTERVAL ' . $days . ' DAY)';
					break;
					
				// === SCENARIO VARIABLES FILTERS ===
				
				case 'scenario_variable_exists':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					// Parse tag:var format
					if (strpos($value, ':') !== false) {
						list($var_tag, $var_key) = explode(':', $value, 2);
						$json_path = '$.' . $var_tag . '.' . $var_key;
					} else {
						$json_path = '$.' . $value;
					}
					$where_clauses[] = 'JSON_CONTAINS_PATH(fsm.scenario_variables, \'one\', :var_exists_path)';
					$params['var_exists_path'] = $json_path;
					break;
					
				case 'scenario_variable_eq':
				case 'scenario_variable_gt':
				case 'scenario_variable_lt':
				case 'scenario_variable_contains':
					if (!isset($joins['fsm'])) {
						$joins['fsm'] = 'LEFT JOIN fsm_subscribers fsm ON s.chat_id = fsm.chat_id AND s.id_bot = fsm.id_bot';
					}
					// Value should be associative array: {"tag:var": "value"}
					if (is_array($value)) {
						foreach ($value as $var_path => $var_value) {
							if (strpos($var_path, ':') !== false) {
								list($var_tag, $var_key) = explode(':', $var_path, 2);
								$json_path = '$.' . $var_tag . '.' . $var_key;
							} else {
								$json_path = '$.' . $var_path;
							}
							
							$param_key = 'var_' . md5($field . $var_path);
							
							switch ($field) {
								case 'scenario_variable_eq':
									$where_clauses[] = "JSON_UNQUOTE(JSON_EXTRACT(fsm.scenario_variables, '{$json_path}')) = :{$param_key}";
									$params[$param_key] = $var_value;
									break;
								case 'scenario_variable_gt':
									$where_clauses[] = "CAST(JSON_UNQUOTE(JSON_EXTRACT(fsm.scenario_variables, '{$json_path}')) AS DECIMAL) > :{$param_key}";
									$params[$param_key] = $var_value;
									break;
								case 'scenario_variable_lt':
									$where_clauses[] = "CAST(JSON_UNQUOTE(JSON_EXTRACT(fsm.scenario_variables, '{$json_path}')) AS DECIMAL) < :{$param_key}";
									$params[$param_key] = $var_value;
									break;
								case 'scenario_variable_contains':
									$where_clauses[] = "JSON_UNQUOTE(JSON_EXTRACT(fsm.scenario_variables, '{$json_path}')) LIKE :{$param_key}";
									$params[$param_key] = '%' . $var_value . '%';
									break;
							}
						}
					}
					break;
					
				// === SCHEDULE_BOOKINGS TABLE FILTERS ===
				
				case 'has_active_booking':
					if (!isset($joins['sb'])) {
						$joins['sb'] = 'LEFT JOIN schedule_bookings sb ON s.chat_id = sb.chat_id AND sb.status = \'active\'';
					}
					if ($value == '1') {
						if ($context_tag) {
							// With specific tag context
							$where_clauses[] = 'JSON_CONTAINS(sb.block_tags, :booking_context_tag)';
							$params['booking_context_tag'] = json_encode($context_tag);
						} else {
							// Any booking
							$where_clauses[] = 'sb.id IS NOT NULL';
						}
					} else {
						if ($context_tag) {
							// No booking with this tag
							$where_clauses[] = '(sb.id IS NULL OR NOT JSON_CONTAINS(sb.block_tags, :booking_context_tag))';
							$params['booking_context_tag'] = json_encode($context_tag);
						} else {
							// No booking at all
							$where_clauses[] = 'sb.id IS NULL';
						}
					}
					break;
					
				case 'booking_status':
					if (!isset($joins['sb'])) {
						$join_condition = 's.chat_id = sb.chat_id';
						if ($context_tag) {
							$join_condition .= ' AND JSON_CONTAINS(sb.block_tags, :booking_context_tag)';
							$params['booking_context_tag'] = json_encode($context_tag);
						}
						$joins['sb'] = 'LEFT JOIN schedule_bookings sb ON ' . $join_condition;
					}
					$where_clauses[] = 'sb.status = :booking_status';
					$params['booking_status'] = $value;
					break;
					
				case 'booking_tag':
					if (!isset($joins['sb'])) {
						$joins['sb'] = 'LEFT JOIN schedule_bookings sb ON s.chat_id = sb.chat_id AND sb.status = \'active\'';
					}
					$where_clauses[] = 'JSON_CONTAINS(sb.block_tags, :booking_tag_json)';
					$params['booking_tag_json'] = json_encode($value);
					break;
					
				case 'booking_tag_exact':
					if (!isset($joins['sb'])) {
						$joins['sb'] = 'LEFT JOIN schedule_bookings sb ON s.chat_id = sb.chat_id AND sb.status = \'active\'';
					}
					$where_clauses[] = 'sb.primary_tag = :booking_tag_exact';
					$params['booking_tag_exact'] = $value;
					break;
                
				case 'booking_id_slot':
					if (!isset($joins['sb'])) {
						$join_condition = 's.chat_id = sb.chat_id';
						if ($context_tag) {
							$join_condition .= ' AND JSON_CONTAINS(sb.block_tags, :booking_context_tag)';
							$params['booking_context_tag'] = json_encode($context_tag);
						}
						$joins['sb'] = 'LEFT JOIN schedule_bookings sb ON ' . $join_condition;
					}
					$where_clauses[] = 'sb.id_slot = :booking_slot';
					$params['booking_slot'] = (int)$value;
					break;
					
				case 'booking_date_from':
				case 'booking_date_to':
					if (!isset($joins['sb'])) {
						$join_condition = 's.chat_id = sb.chat_id';
						if ($context_tag) {
							$join_condition .= ' AND JSON_CONTAINS(sb.block_tags, :booking_context_tag)';
							$params['booking_context_tag'] = json_encode($context_tag);
						}
						$joins['sb'] = 'LEFT JOIN schedule_bookings sb ON ' . $join_condition;
					}
					if (!isset($joins['sl'])) {
						$joins['sl'] = 'LEFT JOIN schedule_slots sl ON sb.id_slot = sl.id';
					}
					
					if ($field == 'booking_date_from') {
						$where_clauses[] = 'sl.slot_time_start >= :booking_date_from';
						$params['booking_date_from'] = $value;
					} else {
						$where_clauses[] = 'sl.slot_time_start <= :booking_date_to';
						$params['booking_date_to'] = $value . ' 23:59:59';
					}
					break;
					
				// === FSM_STATES_HISTORY TABLE FILTERS ===
				
				case 'history_tag':
				case 'history_state_key':
				case 'history_answer_contains':
					if (!isset($joins['h'])) {
						$joins['h'] = 'LEFT JOIN fsm_states_history h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot';
					}
					
					if ($field == 'history_tag') {
						$where_clauses[] = 'JSON_CONTAINS(h.block_tags, :history_tag_json)';
						$params['history_tag_json'] = json_encode($value);
					} elseif ($field == 'history_state_key') {
						$where_clauses[] = 'h.state_key = :history_state';
						$params['history_state'] = $value;
					} elseif ($field == 'history_answer_contains') {
						$where_clauses[] = 'h.text_answer LIKE :history_answer';
						$params['history_answer'] = '%' . $value . '%';
					}
					break;
					
				case 'total_score_min':
				case 'total_score_max':
					if (!isset($joins['h'])) {
						$joins['h'] = 'LEFT JOIN fsm_states_history h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot';
					}
					if ($field == 'total_score_min') {
						$where_clauses[] = 'h.score >= :total_score_min';
						$params['total_score_min'] = (int)$value;
					} else {
						$where_clauses[] = 'h.score <= :total_score_max';
						$params['total_score_max'] = (int)$value;
					}
					break;
					
				case 'history_try_count_min':
					// Subquery to find users with minimum attempt count
					$subquery = '
						SELECT chat_id FROM fsm_states_history
						WHERE id_bot = s.id_bot
						GROUP BY chat_id
						HAVING MAX(num_try) >= :history_try_min
					';
					$where_clauses[] = 's.chat_id IN (' . $subquery . ')';
					$params['history_try_min'] = (int)$value;
					break;
					
				case 'history_date_from':
				case 'history_date_to':
					if (!isset($joins['h'])) {
						$joins['h'] = 'LEFT JOIN fsm_states_history h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot';
					}
					if ($field == 'history_date_from') {
						$where_clauses[] = 'h.date_time_created >= :history_date_from';
						$params['history_date_from'] = $value;
					} else {
						$where_clauses[] = 'h.date_time_created <= :history_date_to';
						$params['history_date_to'] = $value . ' 23:59:59';
					}
					break;
					
				// === SPECIAL UNIFIED TAG FILTER ===
				
				case 'filter_tag':						
					if (!$has_tag_filters) {
						// Standalone: find users with this tag anywhere
						$tag_json = json_encode($value);
						$tag_subquery = '
							SELECT DISTINCT chat_id FROM (
								SELECT chat_id FROM schedule_bookings 
								WHERE JSON_CONTAINS(block_tags, :tag_json1)
								
								UNION
								
								SELECT chat_id FROM fsm_states_history 
								WHERE JSON_CONTAINS(block_tags, :tag_json2)
								
								UNION
								
								SELECT chat_id FROM fsm_subscribers
								WHERE scenario_variables IS NOT NULL 
								AND JSON_CONTAINS_PATH(scenario_variables, \'one\', :tag_path)
							) AS tag_matches
						';
						$where_clauses[] = 's.chat_id IN (' . $tag_subquery . ')';
						$params['tag_json1'] = $tag_json;
						$params['tag_json2'] = $tag_json;
						$params['tag_path'] = '$.' . $value;
					}
					// If has_tag_filters is true, filter_tag already applied as context
					break;
					
				// === BOT FILTER (important for security) ===
				
				case 'id_bot':
					$where_clauses[] = 's.id_bot = :filter_id_bot';
					$params['filter_id_bot'] = (int)$value;
					break;
			}
		}
		
		return [
			'joins' => $joins,
			'where_clauses' => $where_clauses,
			'params' => $params
		];
	}

	public function exportToCSV($id_user, $filename = 'subscribers.csv')
	{
		$subscribers = $this->getFilteredSubscribers($id_user);
		
		if (empty($subscribers)) {
			log_to_file('[exportToCSV] Нет подписчиков для экспорта');
			// DON'T exit here - redirect instead
			return false;
		}
		
		// Clear any output buffers
		if (ob_get_length()) {
			ob_end_clean();
		}
		
		// Set headers for download
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="' . $filename . '"');
		header('Pragma: no-cache');
		header('Expires: 0');
		
		$output = fopen('php://output', 'w');
		
		// Write BOM for Excel UTF-8 support
		fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
		
		// Write header row
		fputcsv($output, [
			'chat_id',
			'Имя',
			'Фамилия',
			'Никнейм',
			'Дата подписки',
			'Статус',
			'ID бота'
		]);
		
		// Write data rows
		foreach ($subscribers as $sub) {
			fputcsv($output, [
				$sub['chat_id'],
				$sub['first_name'],
				$sub['last_name'],
				$sub['user_name'],
				$sub['date_time_created'],
				$sub['is_banned'] == 1 ? 'Заблокирован' : 'Активен',
				$sub['id_bot']
			]);
		}
		
		fclose($output);
		exit; // This is correct - stops execution and sends the file
	}

	/**
	 * Send bulk message to filtered subscribers
	 * 
	 * @param int $id_user User ID (required when called from web interface)
	 * @param string $message_template Message template with variables
	 * @param object $objTGbot TGbot instance (reused for all bots)
	 * @param object $objVariableManager Variable manager instance
	 * @param object $objBots Bots instance
	 * @param int|null $group_id Optional: saved group ID to use instead of session filter
	 * @param int|null $id_bot Optional: bot ID (used to derive id_user if not provided)
	 * @return array ['success' => int, 'failed' => int, 'total' => int]
	 */
	public function sendBulkMessage($id_user, $message_template, $objTGbot, $objVariableManager, $objBots, $group_id = null, $id_bot = null)
	{
		// If id_user is empty but id_bot is provided, derive id_user from bot
		if (empty($id_user) && !empty($id_bot)) {
			$bot_info = $objBots->getAllAboutBot($id_bot);
			if (!empty($bot_info) && isset($bot_info[0]['id_user'])) {
				$id_user = $bot_info[0]['id_user'];
				log_to_file('[sendBulkMessage] Derived id_user=' . $id_user . ' from id_bot=' . $id_bot);
			} else {
				log_to_file('[sendBulkMessage] Не удалось получить id_user из id_bot=' . $id_bot);
				return ['success' => 0, 'failed' => 0, 'total' => 0];
			}
		}
		
		// Determine filter criteria: use group if provided, otherwise use session
		$filter_criteria = null;
		
		if (!empty($group_id)) {
			// Load filter from saved group
			$group = $this->getGroup($id_user, $group_id);
			if (!empty($group)) {
				$filter_criteria = json_decode($group['filter_criteria'], true);
				log_to_file('[sendBulkMessage] Используется группа: ' . $group['group_name'] . ' (id=' . $group_id . ')');
			} else {
				log_to_file('[sendBulkMessage] Группа не найдена: id=' . $group_id);
				return ['success' => 0, 'failed' => 0, 'total' => 0];
			}
		}
		
		// Get filtered subscribers (uses session filter if $filter_criteria is null)
		$subscribers = $this->getFilteredSubscribers($id_user, $filter_criteria);
		
		if (empty($subscribers)) {
			log_to_file('[sendBulkMessage] Нет подписчиков для рассылки');
			return ['success' => 0, 'failed' => 0, 'total' => 0];
		}
		
		$success_count = 0;
		$failed_count = 0;
		$total_count = count($subscribers);
		
		// Cache bot tokens to avoid repeated DB queries
		$bot_tokens = [];
		
		// Create History object for variable replacement with tag support
		$objHistory = new History($this->config);
		$objHistory->getObjDatabase($this->objDatabase);
		
		log_to_file('[sendBulkMessage] Начало рассылки для ' . $total_count . ' подписчиков');
		
		// Send to each subscriber
		foreach ($subscribers as $sub) {
			$chat_id = $sub['chat_id'];
			$bot_id = $sub['id_bot'];
			
			// Get bot token (with caching)
			if (!isset($bot_tokens[$bot_id])) {
				$bot_info = $objBots->getAllAboutBot($bot_id);
				
				if (empty($bot_info) || !isset($bot_info[0]['token'])) {
					log_to_file('[sendBulkMessage] Бот не найден: id_bot=' . $bot_id);
					$failed_count++;
					continue;
				}
				
				$bot_tokens[$bot_id] = $bot_info[0]['token'];
				log_to_file('[sendBulkMessage] Загружен токен для бота id=' . $bot_id);
			}
			
			$token = $bot_tokens[$bot_id];
			
			// Build context for variable replacement
			$context = [
				'chat_id' => $chat_id,
				'id_bot' => $bot_id,
				'first_name' => $sub['first_name'],
				'last_name' => $sub['last_name'],
				'username' => $sub['user_name']
			];
			
			// Replace variables in message (including tag-based variables like {tag:var})
			$stepData = ['message_text' => $message_template];
			$message = $objVariableManager->replaceVarsInText(
				$stepData,
				$chat_id,
				$context,
				$this,
				$objHistory, // Now we pass History for tag support
				$bot_id
			);
			
			// Send message using the same TGbot instance with different token
			try {
				$objTGbot->sendMessage($token, $chat_id, $message);
				$success_count++;
			} catch (Exception $e) {
				$failed_count++;
				log_to_file('[sendBulkMessage] Ошибка отправки chat_id=' . $chat_id . ', id_bot=' . $bot_id . ': ' . $e->getMessage());
			}
			
			// Rate limiting (avoid Telegram spam filters)
			usleep(50000); // 50ms delay between messages
		}
		
		log_to_file('[sendBulkMessage] Завершено. Success: ' . $success_count . ', Failed: ' . $failed_count);
		
		return [
			'success' => $success_count,
			'failed' => $failed_count,
			'total' => $total_count
		];
	}
}	
	