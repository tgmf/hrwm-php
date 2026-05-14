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

    private $paramCounter = 0;
	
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
			$chat_id,		// chat_id подписчика
			$return_status = false // true для вызова функции по API
	)
	{
		// проверяем переменные id_user id_bot chat_id
		if( $id_user == '' || $id_bot == '' || $chat_id == '' ) {
			if ($return_status) {
				return false;
			}
			$this->redirect($this->urlSubscribers);
			exit();
		}
			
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
    
		if (empty($res)) {
			if ($return_status) {
				return false;
			}
			$this->redirect($this->urlSubscribers);
			exit();
		}

		$is_banned = $res[0]['is_banned'];
    	$new_status = ($is_banned == 1) ? 0 : 1;
		
		$update_query = "
			UPDATE {$this->tableSubscribers}
			SET is_banned = :is_banned   
			WHERE 
				id_user = :id_user 
			AND
				id_bot = :id_bot 
			AND
				chat_id = :chat_id 
		";
		
		$update_params = [ 
			'id_user' => $id_user,
			'id_bot' => $id_bot,
			'chat_id' => $chat_id,
			'is_banned' => $new_status
		];
		
		$this->objDatabase->Query($update_query, $update_params, 0, 0);
		
		if ($return_status) {
			return $new_status;
		}
		
		// Only redirect if not in API mode
		$this->redirect($this->urlSubscribers);
		exit();
	} 
	
	// внести в черный список 
	public function addToBlacklist(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бот
			$chat_id		// chat_id подписчика 	
	)
	{
		// проверяем переменные id_user id_bot chat_id
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
	
		}		
	}  
	
	// внести в стоп лист 
	public function addToStoplist(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бот
			$chat_id		// chat_id подписчика 	
	)
	{
		// проверяем переменные id_user id_bot chat_id
		if( $id_user != '' AND $id_bot != '' AND $chat_id != '' )
		{		
	
		}  		
	}  
	
	// проверить подписчика 
	public function checkSubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бот
			$chat_id		// chat_id подписчика 	
	)
	{
		// проверяем переменные id_user id_bot chat_id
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

	public function getSelectedSubscribers($id_user)
	{
		$filter_criteria = isset($_SESSION['subscribers_filter']) ? $_SESSION['subscribers_filter'] : [];

		if (!empty($_SESSION['deselected_subscribers'])) {
			$filter_criteria['excluded_ids'] = $_SESSION['deselected_subscribers'];
		} elseif (!empty($_SESSION['selected_subscribers'])) {
			$filter_criteria['included_ids'] = $_SESSION['selected_subscribers'];
		}

		return $this->getFilteredSubscribers($id_user, $filter_criteria);
	}

	public function getFilteredSubscribers($id_user, $filter_criteria = null)
	{
		if (empty($id_user)) {
			return '';
		}
		
		if ($filter_criteria === null && isset($_SESSION['subscribers_filter'])) {
			$filter_criteria = $_SESSION['subscribers_filter'];
		} elseif ($filter_criteria === null) {
			$filter_criteria = [];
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

	public function countFilteredSubscribers($id_user, $filter_criteria = null)
	{
		if (empty($id_user)) return 0;

		if ($filter_criteria === null && isset($_SESSION['subscribers_filter'])) {
			$filter_criteria = $_SESSION['subscribers_filter'];
		} elseif ($filter_criteria === null) {
			$filter_criteria = [];
		}

		$built = $this->buildAdvancedQuery($filter_criteria, $id_user);

		$query = 'SELECT COUNT(DISTINCT s.id) as total FROM ' . $this->tableSubscribers . ' s';

		if (!empty($built['joins'])) {
			$query .= ' ' . implode(' ', $built['joins']);
		}

		$query .= ' WHERE ' . implode(' AND ', $built['where_clauses']);

		$res = $this->objDatabase->Query($query, $built['params'], 1, 1);
		return !empty($res[0]['total']) ? (int)$res[0]['total'] : 0;
	}

	public function getFilteredSubscribersPage($id_user, $page = 1, $per_page = 50, $filter_criteria = null)
	{
		if (empty($id_user)) return '';

		if ($filter_criteria === null && isset($_SESSION['subscribers_filter'])) {
			$filter_criteria = $_SESSION['subscribers_filter'];
		} elseif ($filter_criteria === null) {
			$filter_criteria = [];
		}

		$built = $this->buildAdvancedQuery($filter_criteria, $id_user);

		$query = 'SELECT DISTINCT s.* FROM ' . $this->tableSubscribers . ' s';

		if (!empty($built['joins'])) {
			$query .= ' ' . implode(' ', $built['joins']);
		}

		$query .= ' WHERE ' . implode(' AND ', $built['where_clauses']);

		$offset = ((int)$page - 1) * (int)$per_page;
		$query .= ' ORDER BY s.date_time_created DESC';
		$query .= ' LIMIT ' . (int)$per_page . ' OFFSET ' . $offset;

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
	 * Build advanced query from JSON criteria with $or operator support
	 * 
	 * Supports:
	 * - Array OR within single field: {"id_bot": [5, 7]}
	 * - $or operator between conditions: {"$or": [{...}, {...}]}
	 * - Nested $or operators (up to 5 levels deep)
	 * - Tag-aware filtering with context
	 * 
	 * @param array $filter_criteria Parsed JSON filter
	 * @param int $id_user User ID for security
	 * @return array ['joins' => array, 'where_clauses' => array, 'params' => array]
	 */
	private function buildAdvancedQuery($filter_criteria, $id_user)
	{
		$joins = [];
		$params = ['id_user' => $id_user];
		$this->paramCounter = 0; // Reset counter for unique param names

		// Short-circuit: if included_ids set, skip all other criteria
		if (!empty($filter_criteria['included_ids'])) {
			$placeholders = implode(',', array_map('intval', $filter_criteria['included_ids']));
			return [
				'joins' => [],
				'where_clauses' => ['s.id_user = :id_user', 's.id IN (' . $placeholders . ')'],
				'params' => $params
			];
		}
		
		$where_clauses = ['s.id_user = :id_user'];
		
		// Only build WHERE conditions if we have filter criteria
		if (!empty($filter_criteria)) {
			$where_condition = $this->buildWhereConditions($filter_criteria, $joins, $params);
			if (!empty($where_condition)) {
				$where_clauses[] = $where_condition;
			}
		}
		
		return [
			'joins' => $joins,
			'where_clauses' => $where_clauses,
			'params' => $params
		];
	}

	/**
	 * Recursively build WHERE conditions supporting $or operator
	 *
	 * Standalone tag behavior (no table-specific fields present):
	 * - booking_tag alone → filters schedule_bookings only
	 * - history_tag alone → filters fsm_states_history only
	 * - tag alone         → searches across all tables (bookings + history + scenario_variables)
	 *
	 * @param array $criteria Filter criteria (can contain $or)
	 * @param array &$joins Reference to joins array
	 * @param array &$params Reference to params array
	 * @param int $depth Current recursion depth (prevents infinite loops)
	 * @return string SQL WHERE clause fragment
	 */
	private function buildWhereConditions($criteria, &$joins, &$params, $depth = 0)
	{
		// Prevent excessive recursion
		if ($depth > 5) {
			log_to_file('[buildWhereConditions] Max recursion depth reached');
			return '';
		}
		
		// Detect context tag from current criteria
		// booking_tag/history_tag override global tag for their respective tables
		$context_tag = [
			'booking'  => $criteria['booking_tag'] ?? $criteria['tag'] ?? null,
			'history'  => $criteria['history_tag'] ?? $criteria['tag'] ?? null,
			'variable' => $criteria['tag'] ?? null,
		];

		$conditions = [];
		
		foreach ($criteria as $field => $value) {
			// Handle $or operator specially
			if ($field === '$or') {
				if (!is_array($value) || empty($value)) continue;
				$or_groups = [];
				foreach ($value as $or_group) {
					if (!is_array($or_group)) continue;
					
					// Recursively build each OR group (fresh context_tag)
					$group_condition = $this->buildWhereConditions($or_group, $joins, $params, $depth + 1);
					if (!empty($group_condition)) {
						$or_groups[] = '(' . $group_condition . ')';
					}
				}
				
				if (!empty($or_groups)) {
					$conditions[] = '(' . implode(' OR ', $or_groups) . ')';
				}
				continue;
			}
			
			// Skip special fields and empty values
			if (in_array($field, ['tag', 'booking_tag', 'history_tag']) || $value === '' || $value === null) {
				continue;
			}
			
			// Build individual field condition
			$field_condition = $this->buildFieldCondition($field, $value, $joins, $params, $context_tag);
			if (!empty($field_condition)) {
				$conditions[] = $field_condition;
			}
		}
		
		// Handle standalone tag (no tag-aware filters present)
		if (!empty($context_tag['booking']) && !$this->hasBookingAwareFilters($criteria)) {
			$conditions[] = $this->buildStandaloneBookingTagFilter($context_tag['booking'], $joins, $params);
		}
		if (!empty($context_tag['history']) && !$this->hasHistoryAwareFilters($criteria)) {
			$conditions[] = $this->buildStandaloneHistoryTagFilter($context_tag['history'], $joins, $params);
		}
		if (!empty($context_tag['variable']) && !$this->hasTagAwareFilters($criteria)) {
			$standalone_condition = $this->buildStandaloneTagFilter($context_tag['variable'], $joins, $params);
			if (!empty($standalone_condition)) {
				$conditions[] = $standalone_condition;
			}
		}
		
		// Join all conditions with AND
		return implode(' AND ', $conditions);
	}

	/**
	 * Check if criteria contains any tag-aware filters
	 * 
	 * @param array $criteria Filter criteria
	 * @return bool True if tag-aware filters present
	 */
	private function hasTagAwareFilters(array $criteria)
	{
		if ($this->hasBookingAwareFilters($criteria) || $this->hasHistoryAwareFilters($criteria)) return true;

		$variable_fields = [
			'scenario_variable_eq', 'scenario_variable_gt', 'scenario_variable_lt',
			'scenario_variable_contains', 'scenario_variable_exists'
		];
		foreach ($variable_fields as $field) {
			if (isset($criteria[$field])) return true;
		}

		if (isset($criteria['$or']) && is_array($criteria['$or'])) {
			foreach ($criteria['$or'] as $or_group) {
				if (is_array($or_group) && $this->hasTagAwareFilters($or_group)) return true;
			}
		}

		return false;
	}

	/**
	 * Check if criteria contains any booking-aware filter fields.
	 * Checks recursively into $or groups.
	 */
	private function hasBookingAwareFilters(array $criteria)
	{
		$fields = ['has_active_booking', 'booking_date_from', 'booking_date', 'booking_date_to', 'booking_status', 'booking_id_slot'];
		foreach ($fields as $field) {
			if (isset($criteria[$field])) return true;
		}
		if (isset($criteria['$or']) && is_array($criteria['$or'])) {
			foreach ($criteria['$or'] as $or_group) {
				if (is_array($or_group) && $this->hasBookingAwareFilters($or_group)) return true;
			}
		}
		return false;
	}

	/**
	 * Check if criteria contains any history-aware filter fields.
	 * Checks recursively into $or groups.
	 */
	private function hasHistoryAwareFilters(array $criteria)
	{
		$fields = ['history_answer_contains', 'history_score_min', 'history_score_max', 'history_date_from', 'history_date_to', 'history_try_count_min'];
		foreach ($fields as $field) {
			if (isset($criteria[$field])) return true;
		}
		if (isset($criteria['$or']) && is_array($criteria['$or'])) {
			foreach ($criteria['$or'] as $or_group) {
				if (is_array($or_group) && $this->hasHistoryAwareFilters($or_group)) return true;
			}
		}
		return false;
	}

	/**
	 * Build standalone tag filter (searches tag everywhere)
	 * 
	 * @param string|array $tags Tag(s) to search for
	 * @param array &$joins Reference to joins array
	 * @param array &$params Reference to params array
	 * @return string SQL WHERE clause fragment
	 */
	private function buildStandaloneTagFilter($tags, &$joins, &$params)
	{
		$tags_to_search = is_array($tags) ? $tags : [$tags];
		$tag_subqueries = [];
		
		foreach ($tags_to_search as $tag_idx => $tag) {
			$suffix = '_' . $this->paramCounter++;
			$tag_json_key1 = 'tag_json1' . $suffix;
			$tag_json_key2 = 'tag_json2' . $suffix;
			$tag_path_key = 'tag_path' . $suffix;
			
			$params[$tag_json_key1] = json_encode($tag);
			$params[$tag_json_key2] = json_encode($tag);
			$params[$tag_path_key] = '$.' . $tag;
			
			$tag_subqueries[] = '
				SELECT DISTINCT chat_id FROM (
					SELECT chat_id FROM ' . $this->tableScheduleBookings . ' 
					WHERE JSON_CONTAINS(block_tags, :' . $tag_json_key1 . ')
					
					UNION
					
					SELECT chat_id FROM ' . $this->tableFsmStatesHistory . ' 
					WHERE JSON_CONTAINS(block_tags, :' . $tag_json_key2 . ')
					
					UNION
					
					SELECT chat_id FROM ' . $this->tableFsmSubscribers . '
					WHERE scenario_variables IS NOT NULL 
					AND JSON_CONTAINS_PATH(scenario_variables, \'one\', :' . $tag_path_key . ')
				) AS tag_matches_' . $tag_idx;
		}
		
		return 's.chat_id IN (' . implode(' UNION ', $tag_subqueries) . ')';
	}

	/**
	 * Build standalone booking tag filter.
	 * Used when booking_tag is present with no other booking-aware fields.
	 * Filters schedule_bookings only.
	 *
	 * @param string $tag Tag to search for in block_tags
	 * @param array &$joins Reference to joins array
	 * @param array &$params Reference to params array
	 * @return string SQL WHERE clause fragment
	 */
	private function buildStandaloneBookingTagFilter($tag, &$joins, &$params)
	{
		$this->ensureJoin($joins, 'b', 'LEFT JOIN ' . $this->tableScheduleBookings . ' b ON s.chat_id = b.chat_id');
		$suffix = '_' . $this->paramCounter++;
		$key = 'standalone_booking_tag' . $suffix;
		$params[$key] = json_encode($tag);
		return 'JSON_CONTAINS(b.block_tags, :' . $key . ')';
	}

	/**
	 * Build standalone history tag filter.
	 * Used when history_tag is present with no other history-aware fields.
	 * Filters fsm_states_history only.
	 *
	 * @param string $tag Tag to search for in block_tags
	 * @param array &$joins Reference to joins array
	 * @param array &$params Reference to params array
	 * @return string SQL WHERE clause fragment
	 */
	private function buildStandaloneHistoryTagFilter($tag, &$joins, &$params)
	{
		$this->ensureJoin($joins, 'h', 'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot');
		$suffix = '_' . $this->paramCounter++;
		$key = 'standalone_history_tag' . $suffix;
		$params[$key] = json_encode($tag);
		return 'JSON_CONTAINS(h.block_tags, :' . $key . ')';
	}

	/**
	 * Build condition for a single field (handles array OR within field)
	 * 
	 * @param string $field Field name
	 * @param mixed $value Field value (can be array for implicit OR)
	 * @param array &$joins Reference to joins array
	 * @param array &$params Reference to params array
	 * @param array $context_tag Tags in context
	 * @return string SQL condition fragment
	 */
	private function buildFieldCondition($field, $value, &$joins, &$params, $context_tag = [])
	{
		$suffix = '_' . $this->paramCounter++;
		
		switch ($field) {
			// ============================================
			// SUBSCRIBERS TABLE
			// ============================================

			case 'excluded_ids':
				if (empty($value) || !is_array($value)) return '';
				$placeholders = implode(',', array_map('intval', $value));
				return 's.id NOT IN (' . $placeholders . ')';
			
			case 'id_bot':
				if (is_array($value)) {
					$placeholders = [];
					foreach ($value as $idx => $val) {
						$key = 'id_bot_' . $idx . $suffix;
						$placeholders[] = ':' . $key;
						$params[$key] = (int)$val;
					}
					return 's.id_bot IN (' . implode(',', $placeholders) . ')';
				} else {
					$key = 'id_bot' . $suffix;
					$params[$key] = (int)$value;
					return 's.id_bot = :' . $key;
				}
				
			case 'chat_id':
				if (is_array($value)) {
					$placeholders = [];
					foreach ($value as $idx => $val) {
						$key = 'chat_id_' . $idx . $suffix;
						$placeholders[] = ':' . $key;
						$params[$key] = $val;
					}
					return 's.chat_id IN (' . implode(',', $placeholders) . ')';
				} else {
					$key = 'chat_id' . $suffix;
					$params[$key] = $value;
					return 's.chat_id = :' . $key;
				}
				
			case 'first_name':
			case 'last_name':
			case 'user_name':
				if (is_array($value)) {
					$like_clauses = [];
					foreach ($value as $idx => $val) {
						$key = $field . '_' . $idx . $suffix;
						$like_clauses[] = 's.' . $field . ' LIKE :' . $key;
						$params[$key] = '%' . $val . '%';
					}
					return '(' . implode(' OR ', $like_clauses) . ')';
				} else {
					$key = $field . $suffix;
					$params[$key] = '%' . $value . '%';
					return 's.' . $field . ' LIKE :' . $key;
				}
				
			case 'is_banned':
				$key = 'is_banned' . $suffix;
				$params[$key] = $value;
				return 's.is_banned = :' . $key;
				
			case 'date_time_created':
				$key = 'dtc_exact' . $suffix;
				$params[$key] = $value;
				return 'DATE(s.date_time_created) = :' . $key;
				
			case 'date_time_created_from':
				$key = 'dtc_from' . $suffix;
				$params[$key] = $value;
				return 's.date_time_created >= :' . $key;
				
			case 'date_time_created_to':
				$key = 'dtc_to' . $suffix;
				$params[$key] = $value . ' 23:59:59';
				return 's.date_time_created <= :' . $key;
				
			case 'days_since_created':
				$key = 'days_created' . $suffix;
				$params[$key] = (int)$value;
				return 's.date_time_created >= DATE_SUB(NOW(), INTERVAL :' . $key . ' DAY)';
				
			case 'cancellation_count_min':
				$key = 'cancel_min' . $suffix;
				$params[$key] = (int)$value;
				return 's.cancellation_count >= :' . $key;
				
			case 'cancellation_count_max':
				$key = 'cancel_max' . $suffix;
				$params[$key] = (int)$value;
				return 's.cancellation_count <= :' . $key;
				
			case 'reschedule_count_min':
				$key = 'reschedule_min' . $suffix;
				$params[$key] = (int)$value;
				return 's.reschedule_count >= :' . $key;
				
			case 'reschedule_count_max':
				$key = 'reschedule_max' . $suffix;
				$params[$key] = (int)$value;
				return 's.reschedule_count <= :' . $key;
				
			// ============================================
			// FSM SUBSCRIBERS TABLE
			// ============================================
			
			case 'id_scenario':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				if (is_array($value)) {
					$placeholders = [];
					foreach ($value as $idx => $val) {
						$key = 'id_scenario_' . $idx . $suffix;
						$placeholders[] = ':' . $key;
						$params[$key] = (int)$val;
					}
					return 'f.id_scenario IN (' . implode(',', $placeholders) . ')';
				} else {
					$key = 'id_scenario' . $suffix;
					$params[$key] = (int)$value;
					return 'f.id_scenario = :' . $key;
				}
				
			case 'current_state':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				if (is_array($value)) {
					$placeholders = [];
					foreach ($value as $idx => $val) {
						$key = 'current_state_' . $idx . $suffix;
						$placeholders[] = ':' . $key;
						$params[$key] = $val;
					}
					return 'f.current_state IN (' . implode(',', $placeholders) . ')';
				} else {
					$key = 'current_state' . $suffix;
					$params[$key] = $value;
					return 'f.current_state = :' . $key;
				}
				
			case 'current_state_like':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				if (is_array($value)) {
					$like_clauses = [];
					foreach ($value as $idx => $val) {
						$key = 'state_like_' . $idx . $suffix;
						$like_clauses[] = 'f.current_state LIKE :' . $key;
						$params[$key] = '%' . $val . '%';
					}
					return '(' . implode(' OR ', $like_clauses) . ')';
				} else {
					$key = 'state_like' . $suffix;
					$params[$key] = '%' . $value . '%';
					return 'f.current_state LIKE :' . $key;
				}
				
			case 'module_key':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				if (is_array($value)) {
					$placeholders = [];
					foreach ($value as $idx => $val) {
						$key = 'module_key_' . $idx . $suffix;
						$placeholders[] = ':' . $key;
						$params[$key] = $val;
					}
					return 'f.module_key IN (' . implode(',', $placeholders) . ')';
				} else {
					$key = 'module_key' . $suffix;
					$params[$key] = $value;
					return 'f.module_key = :' . $key;
				}
				
			case 'stuck_on_step':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				if (is_array($value)) {
					// Array of specific step IDs
					$placeholders = [];
					foreach ($value as $idx => $val) {
						$key = 'stuck_on_step_' . $idx . $suffix;
						$placeholders[] = ':' . $key;
						$params[$key] = $val;
					}
					return 'f.stuck_on_step IN (' . implode(',', $placeholders) . ')';
				} elseif ($value === 'any') {
					// Any stuck user (stuck_on_step IS NOT NULL)
					return 'f.stuck_on_step IS NOT NULL';
				} elseif ($value === 'none') {
					// Not stuck (stuck_on_step IS NULL)
					return 'f.stuck_on_step IS NULL';
				} else {
					// Specific step ID (including "1", "144", "step_final", etc.)
					$key = 'stuck_on_step' . $suffix;
					$params[$key] = $value;
					return 'f.stuck_on_step = :' . $key;
				}
				
			case 'days_since_last_visit':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				$key = 'days_visit' . $suffix;
				$params[$key] = (int)$value;
				return 'f.date_last_visit <= DATE_SUB(NOW(), INTERVAL :' . $key . ' DAY)';
				
			case 'days_since_last_visit_max':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				$key = 'days_visit_max' . $suffix;
				$params[$key] = (int)$value;
				return 'f.date_last_visit >= DATE_SUB(NOW(), INTERVAL :' . $key . ' DAY)';
				
			case 'date_last_visit_from':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				$key = 'dlv_from' . $suffix;
				$params[$key] = $value;
				return 'f.date_last_visit >= :' . $key;
				
			case 'date_last_visit_to':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				$key = 'dlv_to' . $suffix;
				$params[$key] = $value . ' 23:59:59';
				return 'f.date_last_visit <= :' . $key;
				
			// ============================================
			// SCENARIO VARIABLES (tag-aware)
			// ============================================
			
			case 'scenario_variable_exists':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				if (is_array($value)) {
					$path_clauses = [];
					foreach ($value as $idx => $var_name) {
						$path = !empty($context_tag['variable']) ? ('$.' . $context_tag["variable"] . '.' . $var_name) : ('$.' . $var_name);
						$key = 'var_exists_path_' . $idx . $suffix;
						$path_clauses[] = 'JSON_CONTAINS_PATH(f.scenario_variables, \'one\', :' . $key . ')';
						$params[$key] = $path;
					}
					return '(' . implode(' OR ', $path_clauses) . ')';
				} else {
					$path = !empty($context_tag['variable']) ? ('$.' . $context_tag["variable"] . '.' . $value) : ('$.' . $value);
					$key = 'var_exists_path' . $suffix;
					$params[$key] = $path;
					return 'JSON_CONTAINS_PATH(f.scenario_variables, \'one\', :' . $key . ')';
				}
				
			case 'scenario_variable_eq':
			case 'scenario_variable_gt':
			case 'scenario_variable_lt':
			case 'scenario_variable_contains':
				$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND s.id_bot = f.id_bot');
				
				// Expect object like {"var_name": value} or [{"var1": val1}, {"var2": val2}]
				$conditions_list = is_array($value) && !isset($value[0]) ? [$value] : $value;
				if (!is_array($conditions_list)) return '';
				
				$var_clauses = [];
				foreach ($conditions_list as $cond_idx => $condition) {
					if (!is_array($condition)) continue;
					
					foreach ($condition as $var_name => $var_value) {
						$path = !empty($context_tag['variable']) ? ('$.' . $context_tag["variable"] . '.' . $var_name) : ('$.' . $var_name);
						$key_path = 'var_' . $field . '_path_' . $cond_idx . $suffix;
						$key_val = 'var_' . $field . '_val_' . $cond_idx . $suffix;
						
						switch ($field) {
							case 'scenario_variable_eq':
								if (is_numeric($var_value)) {
									$var_clauses[] = 'JSON_EXTRACT(f.scenario_variables, :' . $key_path . ') = :' . $key_val;
									$params[$key_val] = $var_value;
								} else {
									$var_clauses[] = 'JSON_UNQUOTE(JSON_EXTRACT(f.scenario_variables, :' . $key_path . ')) = :' . $key_val;
									$params[$key_val] = $var_value;
								}
								break;
							case 'scenario_variable_gt':
								$var_clauses[] = 'CAST(JSON_EXTRACT(f.scenario_variables, :' . $key_path . ') AS DECIMAL(10,2)) > :' . $key_val;
								$params[$key_val] = (float)$var_value;
								break;
							case 'scenario_variable_lt':
								$var_clauses[] = 'CAST(JSON_EXTRACT(f.scenario_variables, :' . $key_path . ') AS DECIMAL(10,2)) < :' . $key_val;
								$params[$key_val] = (float)$var_value;
								break;
							case 'scenario_variable_contains':
								$var_clauses[] = 'JSON_UNQUOTE(JSON_EXTRACT(f.scenario_variables, :' . $key_path . ')) LIKE :' . $key_val;
								$params[$key_val] = '%' . $var_value . '%';
								break;
						}
						$params[$key_path] = $path;
					}
				}
				
				return !empty($var_clauses) ? ('(' . implode(' OR ', $var_clauses) . ')') : '';
				
			// ============================================
			// SCHEDULE BOOKINGS (tag-aware)
			// ============================================
			
			case 'has_active_booking':
				$this->ensureJoin($joins, 'b', 'LEFT JOIN ' . $this->tableScheduleBookings . ' b ON s.chat_id = b.chat_id');
				
				$booking_condition = 'b.status = \'active\'';
				if (!empty($context_tag['booking'])) {
					$key = 'tag_booking' . $suffix;
					$booking_condition .= ' AND JSON_CONTAINS(b.block_tags, :' . $key . ')';
					$params[$key] = json_encode($context_tag['booking']);
				}

				if ($value === "1") {
					return 's.chat_id IN (SELECT DISTINCT chat_id FROM ' . $this->tableScheduleBookings . ' WHERE ' . $booking_condition . ')';
				} elseif ($value === "0") {
					return 's.chat_id NOT IN (SELECT DISTINCT chat_id FROM ' . $this->tableScheduleBookings . ' WHERE ' . $booking_condition . ')';
				}
				return '';
				
			case 'booking_status':
				$this->ensureJoin($joins, 'b', 'LEFT JOIN ' . $this->tableScheduleBookings . ' b ON s.chat_id = b.chat_id');
				
				$status_clauses = [];
				if (is_array($value)) {
					foreach ($value as $idx => $val) {
						$key = 'booking_status_' . $idx . $suffix;
						$status_clauses[] = 'b.status = :' . $key;
						$params[$key] = $val;
					}
					$base_condition = '(' . implode(' OR ', $status_clauses) . ')';
				} else {
					$key = 'booking_status' . $suffix;
					$params[$key] = $value;
					$base_condition = 'b.status = :' . $key;
				}
				
				if (!empty($context_tag['booking'])) {
					$tag_key = 'tag_status' . $suffix;
					$params[$tag_key] = json_encode($context_tag['booking']);
					return $base_condition . ' AND JSON_CONTAINS(b.block_tags, :' . $tag_key . ')';
				}
				
				return $base_condition;
				
			case 'booking_id_slot':
				$this->ensureJoin($joins, 'b', 'LEFT JOIN ' . $this->tableScheduleBookings . ' b ON s.chat_id = b.chat_id');
				
				$key = 'booking_slot' . $suffix;
				$params[$key] = (int)$value;
				$base_condition = 'b.id_slot = :' . $key;
				
				if (!empty($context_tag['booking'])) {
					$tag_key = 'tag_slot' . $suffix;
					$params[$tag_key] = json_encode($context_tag['booking']);
					return $base_condition . ' AND JSON_CONTAINS(b.block_tags, :' . $tag_key . ')';
				}
				
				return $base_condition;
				
			case 'booking_date_from':
			case 'booking_date_to':
				$this->ensureJoin($joins, 'b', 'LEFT JOIN ' . $this->tableScheduleBookings . ' b ON s.chat_id = b.chat_id');
				
				if ($field == 'booking_date_from') {
					$key = 'booking_date_from' . $suffix;
					$params[$key] = $value;
					$date_condition = 'b.slot_time_start >= :' . $key;
				} else {
					$key = 'booking_date_to' . $suffix;
					$params[$key] = $value . ' 23:59:59';
					$date_condition = 'b.slot_time_start <= :' . $key;
				}
				
				if (!empty($context_tag['booking'])) {
					$tag_key = 'tag_date' . $suffix;
					$params[$tag_key] = json_encode($context_tag['booking']);
					return $date_condition . ' AND JSON_CONTAINS(b.block_tags, :' . $tag_key . ')';
				}
				
				return $date_condition;

			case 'booking_date':
				$this->ensureJoin($joins, 'b', 'LEFT JOIN ' . $this->tableScheduleBookings . ' b ON s.chat_id = b.chat_id');
				if (is_array($value)) {
					$date_clauses = [];
					foreach ($value as $idx => $val) {
						$key = 'booking_date_' . $idx . $suffix;
						$date_clauses[] = 'DATE(b.slot_time_start) = :' . $key;
						$params[$key] = $val;
					}
					$date_condition = '(' . implode(' OR ', $date_clauses) . ')';
				} else {
					$key = 'booking_date' . $suffix;
					$params[$key] = $value;
					$date_condition = 'DATE(b.slot_time_start) = :' . $key;
				}
				if (!empty($context_tag['booking'])) {
					$tag_key = 'tag_date' . $suffix;
					$params[$tag_key] = json_encode($context_tag['booking']);
					return $date_condition . ' AND JSON_CONTAINS(b.block_tags, :' . $tag_key . ')';
				}
				return $date_condition;
				
			// ============================================
			// FSM STATES HISTORY (partially tag-aware)
			// ============================================
			
			case 'history_state_key':
				$this->ensureJoin($joins, 'h', 'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot');
				
				if (is_array($value)) {
					$placeholders = [];
					foreach ($value as $idx => $val) {
						$key = 'history_state_key_' . $idx . $suffix;
						$placeholders[] = ':' . $key;
						$params[$key] = $val;
					}
					return 'h.state_key IN (' . implode(',', $placeholders) . ')';
				} else {
					$key = 'history_state_key' . $suffix;
					$params[$key] = $value;
					return 'h.state_key = :' . $key;
				}
				
			case 'history_answer_contains':
				$this->ensureJoin($joins, 'h', 'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot');
				
				if (is_array($value)) {
					$like_clauses = [];
					foreach ($value as $idx => $val) {
						$key = 'history_answer_' . $idx . $suffix;
						$like_clauses[] = 'h.user_answer LIKE :' . $key;
						$params[$key] = '%' . $val . '%';
					}
					$answer_condition = '(' . implode(' OR ', $like_clauses) . ')';
				} else {
					$key = 'history_answer' . $suffix;
					$params[$key] = '%' . $value . '%';
					$answer_condition = 'h.user_answer LIKE :' . $key;
				}
				
				if (!empty($context_tag['history'])) {
					$tag_key = 'tag_answer' . $suffix;
					$params[$tag_key] = json_encode($context_tag['history']);
					return $answer_condition . ' AND JSON_CONTAINS(h.block_tags, :' . $tag_key . ')';
				}
				
				return $answer_condition;
				
			case 'history_score_min':
			case 'history_score_max':
				$this->ensureJoin($joins, 'h', 'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot');
				
				if ($field == 'history_score_min') {
					$key = 'history_score_min' . $suffix;
					$params[$key] = (int)$value;
					$score_condition = 'h.score >= :' . $key;
				} else {
					$key = 'history_score_max' . $suffix;
					$params[$key] = (int)$value;
					$score_condition = 'h.score <= :' . $key;
				}
				
				if (!empty($context_tag['history'])) {
					$tag_key = 'tag_score' . $suffix;
					$params[$tag_key] = json_encode($context_tag['history']);
					return $score_condition . ' AND JSON_CONTAINS(h.block_tags, :' . $tag_key . ')';
				}
				
				return $score_condition;
				
			case 'history_try_count_min':
				$this->ensureJoin($joins, 'h', 'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot');
				$key = 'history_try_min' . $suffix;
				$params[$key] = (int)$value;
				$try_condition = 'h.try_count >= :' . $key;
				if (!empty($context_tag['history'])) {
					$tag_key = 'tag_try' . $suffix;
					$params[$tag_key] = json_encode($context_tag['history']);
					return $try_condition . ' AND JSON_CONTAINS(h.block_tags, :' . $tag_key . ')';
				}
				return $try_condition;
				
			case 'history_date_from':
			case 'history_date_to':
				$this->ensureJoin($joins, 'h', 'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON s.chat_id = h.chat_id AND s.id_bot = h.id_bot');
				
				if ($field == 'history_date_from') {
					$key = 'history_date_from' . $suffix;
					$params[$key] = $value;
					$date_condition = 'h.date_time_created >= :' . $key;
				} else {
					$key = 'history_date_to' . $suffix;
					$params[$key] = $value . ' 23:59:59';
					$date_condition = 'h.date_time_created <= :' . $key;
				}
				
				if (!empty($context_tag['history'])) {
					$tag_key = 'tag_history_date' . $suffix;
					$params[$tag_key] = json_encode($context_tag['history']);
					return $date_condition . ' AND JSON_CONTAINS(h.block_tags, :' . $tag_key . ')';
				}
				
				return $date_condition;
				
			default:
				return '';
		}
	}

	/**
	 * Ensure a JOIN exists (avoid duplicates in nested OR groups)
	 * 
	 * @param array &$joins Reference to joins array
	 * @param string $alias Join alias (e.g., 'f', 'b', 'h')
	 * @param string $join_sql JOIN SQL statement
	 */
	private function ensureJoin(&$joins, $alias, $join_sql)
	{
		if (!isset($joins[$alias])) {
			$joins[$alias] = $join_sql;
		}
	}

	/**
	 * Export filtered subscribers to CSV
	 * 
	 * @param int $id_user User ID
	 * @param string $filename CSV filename
	 * @return bool|void Exits after sending file
	 */
	public function exportToCSV($id_user, $filename = 'subscribers.csv')
	{
		// Get filtered subscribers
    	$subscribers = $this->getSelectedSubscribers($id_user);

		// Check if we have any subscribers
		if (empty($subscribers)) {
			log_to_file('[exportToCSV] Нет подписчиков для экспорта');
			return false;
		}

		log_to_file('[exportToCSV] Экспортируем ' . count($subscribers) . ' подписчиков');
		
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
	 * TODO: Migrate subscriber list bulk send (subscribersProc.php) to use MessageSender
	 * Send bulk message to filtered subscribers
	 * 
	 * @param int $id_user User ID (required when called from web interface)
	 * @param string $message_template Message template with variables
	 * @param object $objTGbot TGbot instance (reused for all bots)
	 * @param object $objVariableManager Variable manager instance
	 * @param object $objBots Bots instance
	 * @return array ['success' => int, 'failed' => int, 'total' => int]
	 */
	public function sendBulkMessages($id_user, $message_template, $objTGbot, $objVariableManager, $objBots)
	{
		$subscribers = $this->getSelectedSubscribers($id_user);

		if (empty($subscribers)) {
			log_to_file('[sendBulkMessages] Нет подписчиков для рассылки');
			return ['success' => 0, 'failed' => 0, 'total' => 0];
		}

		$success_count = 0;
		$failed_count = 0;
		$total_count = count($subscribers);
		$bot_tokens = [];

		$objHistory = new History($this->config);
		$objHistory->getObjDatabase($this->objDatabase);

		log_to_file('[sendBulkMessages] Начало рассылки для ' . $total_count . ' подписчиков');
		
		// Send to each subscriber
		foreach ($subscribers as $sub) {
			$chat_id = $sub['chat_id'];
			$bot_id = $sub['id_bot'];
			
			// Get bot token (with caching)
			if (!isset($bot_tokens[$bot_id])) {
				$bot_info = $objBots->getAllAboutBot($bot_id);
				
				if (empty($bot_info) || !isset($bot_info[0]['token'])) {
					log_to_file('[sendBulkMessages] Бот не найден: id_bot=' . $bot_id);
					$failed_count++;
					continue;
				}
				
				$bot_tokens[$bot_id] = $bot_info[0]['token'];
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
				$objHistory,
				$bot_id
			);
			
			// Send message using the same TGbot instance with different token
			try {
				$objTGbot->sendMessage($token, $chat_id, $message);
				$success_count++;
			} catch (Exception $e) {
				$failed_count++;
				log_to_file('[sendBulkMessages] Ошибка отправки chat_id=' . $chat_id . ', id_bot=' . $bot_id . ': ' . $e->getMessage());
			}
			
			// Rate limiting (avoid Telegram spam filters)
			usleep(50000); // 50ms delay between messages
		}
		
		log_to_file('[sendBulkMessages] Завершено. Success: ' . $success_count . ', Failed: ' . $failed_count);
		
		return [
			'success' => $success_count,
			'failed' => $failed_count,
			'total' => $total_count
		];
	}
}	
	