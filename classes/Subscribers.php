<?php
/*
classes/Subscribers.php
*/
 
class Subscribers extends Base
{
	protected $tableSubscribers;
	protected $tableFsmSubscribers;
	protected $tableFsmStatesHistory;
	protected $tableScheduleSlots;
	protected $tableScheduleBookings;
	protected $tableSchedules;
	protected $tableScenarios;
	protected $tableAiAssessments;
	protected $tableTriggerQueue;
	protected $urlSubscribers;

    private $paramCounter = 0;
    /** @var array id_user => [timezone => [id_bot, ...]], see getBotTimezoneGroups */
    private $botTimezoneGroups = [];
    /** @var int[]|null see setScenarioScope */
    private $scenarioScope = null;
	
	public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableSubscribers = $this->getFromConfig('tables.subscribers'); 
		$this->tableFsmSubscribers = $this->getFromConfig('tables.fsm_subscribers'); 
		$this->tableFsmStatesHistory = $this->getFromConfig('tables.fsm_states_history');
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

	/**
	 * Limits every list, count, export, card and mailing below to candidates of these scenarios (a manager with
	 * chosen scenarios). null = the whole account, which is what the crons use.
	 *
	 * @param int[]|null $scenario_ids Access::scenarioIds()
	 */
	public function setScenarioScope($scenario_ids): void
	{
		$this->scenarioScope = $scenario_ids;
	}

	// SQL: " AND <column> is one of the allowed scenarios", empty without a limit
	private function andScope(string $column): string
	{
		if ($this->scenarioScope === null) return '';
		return ' AND ' . $column . ' IN (' . (implode(',', array_map('intval', $this->scenarioScope)) ?: '0') . ')';
	}

	// SQL for the queries with subscribers s joined to the scenarios sc of the bot. The limit is on sc itself, so the
	// filters on answers, bookings and variables (joined through sc) can't look into the other scenarios either
	private function candidateScopeClauses(): array
	{
		if ($this->scenarioScope === null) return [];
		return [
			'EXISTS (SELECT 1 FROM ' . $this->tableFsmSubscribers . ' scope_f
				WHERE scope_f.chat_id = s.chat_id AND scope_f.id_scenario = sc.id_scenario)' . $this->andScope('sc.id_scenario'),
		];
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
					(id_user, id_bot, chat_id, first_name, last_name, user_name, date_time_created)
				VALUES
					(:id_user, :id_bot, :chat_id, :first_name, :last_name, :user_name, :date_time_created)
				ON DUPLICATE KEY UPDATE
					first_name = VALUES(first_name),
					last_name  = VALUES(last_name),
					user_name  = VALUES(user_name)
			";
			
			$stmt = $pdo->prepare($sql);
			
			// 3. ДОБАВЛЕН ПАРАМЕТР В МАССИВ
			$params = [
				'id_user' => $id_user,
				'id_bot' => $id_bot,
				'chat_id' => $chat_id,
				'first_name' => $first_name,
				'last_name' => $last_name,
				'user_name' => $user_name,
				'date_time_created' => date('Y-m-d H:i:s')
			];
			
			$stmt->execute($params);
			
			$pdo->commit();
			
			return true;

		} catch (PDOException $e) {
			log_to_file("[createSubscriber] DATABASE ERROR: " . $e->getMessage());
			if ($pdo->inTransaction()) $pdo->rollBack();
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
		$res = $this -> objDatabase -> Query($query, $params, 0, 1);	
    
		if (empty($res)) {
			if ($return_status) {
				return false;
			}
			$this->redirect($this->urlSubscribers);
			exit();
		}

		$is_banned = $res['is_banned'];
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
	
	/**
	 * Status of a subscriber for the list and the CSV. is_banned (our ban) and bot_blocked_at (the user left) are
	 * independent: both can be true.
	 */
	public static function statusText(array $row): string
	{
		$parts = [];
		if (!empty($row['is_banned'])) $parts[] = 'Заблокирован';
		if (!empty($row['bot_blocked_at'])) $parts[] = 'Отписался ' . date('d.m.Y', strtotime($row['bot_blocked_at']));
		return $parts ? implode(', ', $parts) : 'Активен';
	}

	/**
	 * Records that the user blocked the bot (or deleted their account), or that they are back.
	 * The row stays: such subscribers still count in the total. An already recorded date is kept.
	 *
	 * @param string $date 'Y-m-d H:i:s', server time
	 */
	public function setBotBlocked($id_bot, $chat_id, bool $blocked, string $date)
	{
		$params = ['id_bot' => $id_bot, 'chat_id' => $chat_id];
		if ($blocked) $params['date'] = $date;

		$result = $this->objDatabase->Query(
			'UPDATE ' . $this->tableSubscribers . '
			SET bot_blocked_at = ' . ($blocked ? ':date' : 'NULL') . '
			WHERE id_bot = :id_bot AND chat_id = :chat_id AND bot_blocked_at IS ' . ($blocked ? 'NULL' : 'NOT NULL'),
			$params, 0, 0
		);
		if ($result === false) {
			logEvent('[setBotBlocked] SQL error', ['error' => $this->objDatabase->getLastError()], 'ERROR');
		}
		return $result;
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
			$res = $this -> objDatabase -> Query($query, $params, 0, 1);	
			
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
		$id_scenario,		// сценарий 
		$chat_id		// chat_id подписчика 	
	)
	{
		$query = "
				DELETE FROM
					{$this->tableFsmSubscribers}    
				WHERE 
					id_scenario = :id_scenario 
				AND
					chat_id = :chat_id 
		";
					
		// массив с переменными
		$params = 	[ 
				'id_scenario' => $id_scenario,
				'chat_id' => $chat_id
		];
					
		// получаем данные 
		$this -> objDatabase -> Query($query, $params, 0, 0);
	}
		
	// УДАЛЯЕМ FSM_STATES_HISTORY ПОДПИСЧИКА ИЗ ТАБЛИЦЫ tableFsmStatesHistory fsm_states_history
	private function deleteFsmStatesHistorySubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_scenario,		// сценарий 
			$chat_id		// chat_id подписчика 	
	)
	{
				$query = "
						DELETE FROM
							{$this->tableFsmStatesHistory}    
						WHERE 
							id_scenario = :id_scenario 
						AND
							chat_id = :chat_id 
						AND
							id_user = :id_user 
								
						";
				// массив с переменными
				$params = 	[ 
						'id_scenario' => $id_scenario,
						'chat_id' => $chat_id,
						'id_user' => $id_user
				];
						 
				// получаем данные 
				$this -> objDatabase -> Query($query, $params, 0, 0);
	}
						
	private function deleteSubscriberBookings($id_scenario, $chat_id)
	{
		if (empty($chat_id) || empty($id_scenario)) return;

		// Free slots — decrement current_bookings for all affected slots
		$this->objDatabase->Query("
			UPDATE {$this->tableScheduleSlots} sl
			JOIN {$this->tableScheduleBookings} b ON b.id_slot = sl.id
			JOIN {$this->tableSchedules} sch ON sl.id_schedule = sch.id
			SET sl.current_bookings = GREATEST(0, sl.current_bookings - 1)
			WHERE b.chat_id = :chat_id AND sch.id_scenario = :id_scenario",
			['chat_id' => $chat_id, 'id_scenario' => $id_scenario], 0, 0
		);

		// Delete the bookings
		$this->objDatabase->Query("
			DELETE FROM {$this->tableScheduleBookings}
			WHERE chat_id = :chat_id
			AND id_slot IN (
				SELECT sl.id FROM {$this->tableScheduleSlots} AS sl
				JOIN {$this->tableSchedules} AS sch ON sl.id_schedule = sch.id
				WHERE sch.id_scenario = :id_scenario
			)",
			['chat_id' => $chat_id, 'id_scenario' => $id_scenario], 0, 0
		);
	}

	/**
	 *  метод для удаления оценки ИИ
	 */
	private function deleteAiAssessments(
			$id_scenario,		// ID сценария 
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
				id_scenario = :id_scenario
		";
						
		// массив с переменными
		$params = [
			'chat_id' => $chat_id,
			'id_scenario' => $id_scenario
		];
						 
		// выполняем запрос
		$this->objDatabase->Query($query, $params, 0, 0); 
	}

	// удаляем записи об абсолютных триггерах в $this->tableTriggerQueue по id_bot chat_id
	private function deleteTriggerQueue($id_scenario, $chat_id)
	{
		$this->objDatabase->Query(
			'DELETE FROM ' . $this->tableTriggerQueue . '
			WHERE chat_id = :chat_id AND id_scenario = :id_scenario',
			['chat_id' => $chat_id, 'id_scenario' => $id_scenario]
		);
	}

	// ОЧИСТИТЬ ИСТОРИЮ ВЗАМОДЕЙСТВИЯ ПОЛЬЗОВАТЕЛЯ С БОТОМ 
	/**
	 * Delete all active data for a subscriber in the context of a specific bot.
	 *
	 * Removes: subscribers row, fsm state, history, ai assessments, pending triggers.
	 * Preserves: schedule_bookings (real-world events).
	 *
	 * Only cleans data for the currently connected scenario — data from previously
	 * connected scenarios lingers until scenario rebind or deletion (see tech debt).
	 *
	 * TODO: replace hard deletes of fsm_states_history and ai_assessments with
	 * date_time_archived soft-archive once that column is added (see tech debt).
	 *
	 * @param int    $id_user  Site user ID (bot owner)
	 * @param int    $id_bot   Bot ID
	 * @param string $chat_id  Telegram chat ID
	 */
	public function deleteHistoryTGSubscriber($id_user, $id_bot, $chat_id)
	{
		if (empty($chat_id) || empty($id_bot) || empty($id_user)) return;

		// The FSM, booking and assessment rows below have no owner: the bot must belong to the user
		if (empty($this->objDatabase->Query(
			'SELECT id_bot FROM ' . $this->getFromConfig('tables.bots') . ' WHERE id_bot = :id_bot AND id_user = :id_user',
			['id_bot' => $id_bot, 'id_user' => $id_user], 0, 1
		))) return;

		log_to_file('[deleteHistoryTGSubscriber] id_bot=' . $id_bot . ' chat_id=' . $chat_id);

		// Resolve currently connected scenario.
		// Disconnected bots have id_bot = 'disconnect' in scenarios table —
		// in that case FSM/history cleanup is skipped (no active scenario to clean).
		$scenario_row = $this->objDatabase->Query(
			'SELECT id_scenario FROM ' . $this->tableScenarios .
			' WHERE id_bot = :id_bot',
			['id_bot' => $id_bot], 0, 1
		);
		$id_scenario = (!empty($scenario_row) && $scenario_row['id_scenario'] !== 'disconnect')
			? $scenario_row['id_scenario']
			: null;

		// 1. Remove bot-level subscriber identity
		$this->deleteSubscriber($id_user, $id_bot, $chat_id);

		if (!empty($id_scenario)) {
			// 2. Remove active FSM state
			$this->deleteFsmSubscriber($id_scenario, $chat_id);

			// 3. Remove history (hard delete until archiving is implemented)
			$this->deleteFsmStatesHistorySubscriber($id_user, $id_scenario, $chat_id);

			// 4. Remove AI assessments (hard delete until archiving is implemented)
			$this->deleteAiAssessments($id_scenario, $chat_id);

			// 5. Cancel pending triggers — stale triggers are actively harmful
			$this->deleteTriggerQueue($id_scenario, $chat_id);

			// 6. Remove schedule bookings (frees slots)
			$this->deleteSubscriberBookings($id_scenario, $chat_id);
		}

		// schedule_bookings intentionally preserved as real-world events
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
	 * Everything stored about one subscriber, for the card on the subscribers page.
	 *
	 * 'scenarios' has one entry per scenario of the owner this person has a state in (their other bots and
	 * previously connected scenarios too); the scenario connected to the subscriber's bot goes first.
	 *
	 * @param int $id_user       Site user ID (bot owner), scopes every query
	 * @param int $id            subscribers.id
	 * @param int $history_limit Max history rows per scenario, newest first
	 * @return array|null ['subscriber' => row, 'scenarios' => array[], 'mailings' => array[]], null when not found
	 */
	public function getSubscriberCard($id_user, $id, $history_limit = 200)
	{
		$subscriber = $this->objDatabase->Query(
			'SELECT s.*, b.bot_name_user, b.bot_name_tg, b.timezone
			FROM ' . $this->tableSubscribers . ' s
			LEFT JOIN ' . $this->getFromConfig('tables.bots') . ' b ON b.id_bot = s.id_bot
			WHERE s.id = :id AND s.id_user = :id_user',
			['id' => (int)$id, 'id_user' => $id_user], 0, 1
		);
		if (empty($subscriber) || empty($this->getFilteredSubscribers($id_user, ['included_ids' => [(int)$id]]))) return null;

		$chat_id = $subscriber['chat_id'];

		$scenarios = $this->objDatabase->Query(
			'SELECT f.*, sc.name AS scenario_name, sc.id_bot, b.bot_name_tg, b.timezone
			FROM ' . $this->tableFsmSubscribers . ' f
			JOIN ' . $this->tableScenarios . ' sc ON sc.id_scenario = f.id_scenario
			LEFT JOIN ' . $this->getFromConfig('tables.bots') . ' b ON b.id_bot = sc.id_bot
			WHERE f.chat_id = :chat_id AND sc.id_user = :id_user' . $this->andScope('sc.id_scenario') . '
			ORDER BY (sc.id_bot = :id_bot) DESC, f.date_last_visit DESC',
			['chat_id' => $chat_id, 'id_user' => $id_user, 'id_bot' => $subscriber['id_bot']], 1, 1
		) ?: [];

		foreach ($scenarios as &$scenario) {
			$params = ['chat_id' => $chat_id, 'id_scenario' => $scenario['id_scenario']];

			$scenario['current_block_text'] = $this->getBlockText($scenario['id_scenario'], $scenario['current_state']);
			$scenario['stuck_block_text'] = $this->getBlockText($scenario['id_scenario'], $scenario['stuck_on_step']);

			$scenario['bookings'] = $this->objDatabase->Query(
				'SELECT b.status, b.booking_time, b.primary_tag, sl.slot_time_start, sl.slot_time_end, sch.name AS schedule_name
				FROM ' . $this->tableScheduleBookings . ' b
				JOIN ' . $this->tableScheduleSlots . ' sl ON sl.id = b.id_slot
				JOIN ' . $this->tableSchedules . ' sch ON sch.id = sl.id_schedule
				WHERE b.chat_id = :chat_id AND sch.id_scenario = :id_scenario
				ORDER BY sl.slot_time_start DESC',
				$params, 1, 1
			) ?: [];

			$scenario['assessments'] = $this->objDatabase->Query(
				'SELECT * FROM ' . $this->tableAiAssessments . '
				WHERE chat_id = :chat_id AND id_scenario = :id_scenario
				ORDER BY created_at DESC',
				$params, 1, 1
			) ?: [];

			$scenario['history'] = $this->objDatabase->Query(
				'SELECT * FROM ' . $this->tableFsmStatesHistory . '
				WHERE chat_id = :chat_id AND id_scenario = :id_scenario
				ORDER BY id DESC LIMIT ' . (int)$history_limit,
				$params, 1, 1
			) ?: [];
		}
		unset($scenario);

		$mailings = $this->objDatabase->Query(
			'SELECT bm.name, r.status, r.sent_at, r.error_message, e.scheduled_datetime
			FROM ' . $this->getFromConfig('tables.bulk_messages_recipients') . ' r
			JOIN ' . $this->getFromConfig('tables.bulk_messages_executions') . ' e ON e.id = r.id_bulk_messages_execution
			JOIN ' . $this->getFromConfig('tables.bulk_messages') . ' bm ON bm.id = e.id_bulk_messages
			WHERE r.chat_id = :chat_id AND bm.id_user = :id_user AND e.id_bot = :id_bot' . $this->andScope('e.id_scenario') . '
			ORDER BY r.id DESC LIMIT 50',
			['chat_id' => $chat_id, 'id_user' => $id_user, 'id_bot' => $subscriber['id_bot']], 1, 1
		) ?: [];

		return ['subscriber' => $subscriber, 'scenarios' => $scenarios, 'mailings' => $mailings];
	}

	// Message text of a scenario block ('' for a module block, a deleted block or an empty key)
	private function getBlockText($id_scenario, $state_key)
	{
		if ($state_key === null || $state_key === '') return '';

		$row = $this->objDatabase->Query(
			'SELECT message_text FROM ' . $this->getFromConfig('tables.fsm_states') . '
			WHERE id_scenario = :id_scenario AND state_key = :state_key LIMIT 1',
			['id_scenario' => $id_scenario, 'state_key' => $state_key], 0, 1
		);
		return $row['message_text'] ?? '';
	}

	// ============================================
	// GROUP MANAGEMENT METHODS
	// ============================================

	/**
	 * Create a new subscriber group (saved filter preset)
	 */
	public function createGroup($id_user, $group_name, $description, $filter_criteria, $created_by = null)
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
			(id_user, group_name, description, filter_criteria, created_by)
			VALUES (:id_user, :group_name, :description, :filter_criteria, :created_by)
		';
		
		$params = [
			'id_user' => $id_user,
			'group_name' => $group_name,
			'description' => $description,
			'filter_criteria' => $criteria_json,
			'created_by' => $created_by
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
		if (empty($id_user)) return '';

		if ($filter_criteria === null && isset($_SESSION['subscribers_filter'])) {
			$filter_criteria = $_SESSION['subscribers_filter'];
		} elseif ($filter_criteria === null) {
			$filter_criteria = [];
		}

		$built = $this->buildAdvancedQuery($filter_criteria, $id_user);

		// sc join always present — required bridge for f, h, b joins via id_scenario
		$query = 'SELECT DISTINCT s.* FROM ' . $this->tableSubscribers . ' s
				LEFT JOIN ' . $this->tableScenarios . ' sc ON sc.id_bot = s.id_bot';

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

		$query = 'SELECT COUNT(DISTINCT s.id) as total FROM ' . $this->tableSubscribers . ' s
				LEFT JOIN ' . $this->tableScenarios . ' sc ON sc.id_bot = s.id_bot
				AND sc.id_bot != \'disconnect\'';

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

		$query = 'SELECT DISTINCT s.* FROM ' . $this->tableSubscribers . ' s
				LEFT JOIN ' . $this->tableScenarios . ' sc ON sc.id_bot = s.id_bot
				AND sc.id_bot != \'disconnect\'';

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
	 * Exposes the advanced filter query builder (joins/where_clauses/params) so other
	 * modules can run their own SELECT against the same filtered subscriber set
	 * (e.g. GamificationReporter scoring a subscriber group's members).
	 *
	 * @param  array $filter_criteria Parsed JSON filter (subscriber_groups.filter_criteria)
	 * @param  int   $id_user         User ID for security (scopes to owner's subscribers)
	 * @return array ['joins' => array, 'where_clauses' => array, 'params' => array]
	 */
	public function buildFilterQueryParts($filter_criteria, $id_user): array
	{
		return $this->buildAdvancedQuery($filter_criteria, $id_user);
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
				'where_clauses' => array_merge(['s.id_user = :id_user', 's.id IN (' . $placeholders . ')'], $this->candidateScopeClauses()),
				'params' => $params
			];
		}
		
		$where_clauses = array_merge(['s.id_user = :id_user'], $this->candidateScopeClauses());
		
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

			// "!field_name" negates that field's condition — e.g.
			// {"!var_exists": "booking_status"} for "variable was never set".
			$negate = false;
			if (is_string($field) && strpos($field, '!') === 0) {
				$negate = true;
				$field = substr($field, 1);
			}

			// Build individual field condition
			$field_condition = $this->buildFieldCondition($field, $value, $joins, $params, $context_tag);
			if (!empty($field_condition)) {
				// NOT COALESCE(..., 0) instead of a bare NOT(...): most field conditions
				// touch a LEFT JOINed table (f/b/h), so a subscriber with no matching row
				// at all evaluates the inner condition to SQL NULL. Plain NOT(NULL) is
				// NULL too — three-valued logic would silently drop that row from the
				// WHERE — but "no matching row" is exactly what a negation should include.
				// Coalescing to 0 (false) before negating makes "unknown" count as "didn't
				// match", so negating it correctly includes the row.
				$conditions[] = $negate
					? ('NOT COALESCE((' . $field_condition . '), 0)')
					: $field_condition;
			}
		}
		
		// Handle standalone tag (no tag-aware filters present anywhere in this criteria).
		// Gated on hasTagAwareFilters() (booking OR history OR variable) for all three —
		// not each one's own narrow field list — otherwise a tag paired with e.g. only
		// var_exists would still fire the booking/history standalone
		// searches too, silently ANDing in "...and also has a matching booking/history
		// row under this tag", which has nothing to do with the filter actually given.
		if (!empty($context_tag['booking']) && !$this->hasTagAwareFilters($criteria)) {
			$conditions[] = $this->buildStandaloneBookingTagFilter($context_tag['booking'], $joins, $params);
		}
		if (!empty($context_tag['history']) && !$this->hasTagAwareFilters($criteria)) {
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
	/**
	 * The user's bots grouped by timezone: timezone => [id_bot, ...]. Cached for the instance.
	 * A bot without a timezone counts as the server timezone.
	 *
	 * @param int|string|null $id_user
	 * @return array
	 */
	private function getBotTimezoneGroups($id_user): array
	{
		if (isset($this->botTimezoneGroups[$id_user])) {
			return $this->botTimezoneGroups[$id_user];
		}

		$groups = [];
		if (!empty($id_user)) {
			$bots = $this->objDatabase->Query('SELECT id_bot, timezone FROM bots WHERE id_user = :id_user', ['id_user' => $id_user], true, true);
			foreach ((array)$bots as $bot) {
				$timezone = !empty($bot['timezone']) ? $bot['timezone'] : TimezoneHelper::getServerTimezone();
				$groups[$timezone][] = (int)$bot['id_bot'];
			}
		}

		return $this->botTimezoneGroups[$id_user] = $groups;
	}

	/**
	 * SQL condition on b.slot_time_start for the local days from $from_date to $to_date (both inclusive,
	 * 'Y-m-d', null = open end). Slot times are UTC and "local" is the timezone of the bot of each subscriber,
	 * so the condition is built per timezone of the user's bots (no CONVERT_TZ: the tz tables may not be loaded).
	 *
	 * @param string|null $from_date
	 * @param string|null $to_date
	 * @param array       $params Named parameters, extended
	 * @param string      $suffix Unique suffix of the calling condition
	 * @return string SQL fragment; '1 = 0' when a date is not a valid 'Y-m-d'
	 */
	private function bookingLocalDateCondition($from_date, $to_date, array &$params, $suffix): string
	{
		foreach ([$from_date, $to_date] as $date) {
			if ($date !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date)) {
				return '1 = 0';
			}
		}

		$server = new DateTimeZone(TimezoneHelper::getServerTimezone());
		$groups = $this->getBotTimezoneGroups($params['id_user'] ?? null);
		if (empty($groups)) {
			$groups = [TimezoneHelper::getServerTimezone() => []]; // no bots known: server-time days, as before
		}

		$clauses = [];
		foreach ($groups as $timezone => $bot_ids) {
			$parts = [];
			if (!empty($bot_ids)) {
				$parts[] = 'sc.id_bot IN (' . implode(',', array_map('intval', $bot_ids)) . ')';
			}
			try {
				$zone = new DateTimeZone($timezone);
				if ($from_date !== null) {
					$key = 'bk_from_' . count($params) . $suffix;
					$params[$key] = (new DateTime($from_date . ' 00:00:00', $zone))->setTimezone($server)->format('Y-m-d H:i:s');
					$parts[] = 'b.slot_time_start >= :' . $key;
				}
				if ($to_date !== null) {
					$key = 'bk_to_' . count($params) . $suffix;
					$params[$key] = (new DateTime($to_date . ' 00:00:00', $zone))->modify('+1 day')->setTimezone($server)->format('Y-m-d H:i:s');
					$parts[] = 'b.slot_time_start < :' . $key;
				}
			} catch (Exception $e) {
				continue; // unknown timezone name: this group matches nothing
			}
			$clauses[] = '(' . (empty($parts) ? '1 = 1' : implode(' AND ', $parts)) . ')';
		}

		return empty($clauses) ? '1 = 0' : '(' . implode(' OR ', $clauses) . ')';
	}

	private function hasTagAwareFilters(array $criteria): bool
	{
		if ($this->hasBookingAwareFilters($criteria) || $this->hasHistoryAwareFilters($criteria)) return true;

		$variable_fields = [
			'var_equal', 'var_greater', 'var_less', 'var_contains', 'var_exists',
			'cancellation_count_min', 'cancellation_count_max', 'reschedule_count_min', 'reschedule_count_max'
		];
		foreach ($variable_fields as $field) {
			if ($this->criteriaHasField($criteria, $field)) return true;
		}

		return false;
	}

	/**
	 * Checks criteria for a field by name, or its negated "!field_name" form —
	 * a negated field is just as tag-aware/booking-aware/history-aware as the
	 * plain one, so the has*AwareFilters() gates below must recognize both.
	 */
	private function criteriaHasField(array $criteria, string $field): bool
	{
		return isset($criteria[$field]) || isset($criteria['!' . $field]);
	}

	/**
	 * Check if criteria contains any booking-aware filter fields.
	 */
	private function hasBookingAwareFilters(array $criteria): bool
	{
		$fields = ['has_active_booking', 'booking_date_from', 'booking_date', 'booking_date_to', 'booking_status', 'booking_id_slot'];
		foreach ($fields as $field) {
			if ($this->criteriaHasField($criteria, $field)) return true;
		}
		return false;
	}

	/**
	 * Check if criteria contains any history-aware filter fields.
	 */
	private function hasHistoryAwareFilters(array $criteria): bool
	{
		$fields = ['history_answer_contains', 'history_score_min', 'history_score_max', 'history_date_from', 'history_date_to', 'history_try_count_min'];
		foreach ($fields as $field) {
			if ($this->criteriaHasField($criteria, $field)) return true;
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
		$this->ensureJoin($joins, 'b',
			'LEFT JOIN ' . $this->tableScheduleBookings . ' b ON b.chat_id = s.chat_id' .
			' LEFT JOIN ' . $this->tableScheduleSlots . ' bsl ON bsl.id = b.id_slot' .
			' LEFT JOIN ' . $this->tableSchedules . ' bsch ON bsch.id = bsl.id_schedule AND bsch.id_scenario = sc.id_scenario'
		);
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
		$this->ensureJoin($joins, 'h',
			'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON h.chat_id = s.chat_id AND h.id_scenario = sc.id_scenario'
		);
		$suffix = '_' . $this->paramCounter++;
		$key = 'standalone_history_tag' . $suffix;
		$params[$key] = json_encode($tag);
		return 'JSON_CONTAINS(h.block_tags, :' . $key . ')';
	}

	/**
	 * Resolves a var_* filter's var_name into a full scenario_variables
	 * JSON path ('$.tag.var_name'). Supports an embedded 'tag:var_name' prefix on the
	 * var_name itself (same convention as ActionHandler::setVariables and the
	 * gamification module's variable field), falling back to the filter's own
	 * top-level 'tag' context, then 'default' when neither is present.
	 *
	 * TODO: the date variables (is_date in VariableRegistry: last_visit, booking_start_at/_end_at/_created_at)
	 * are stored in UTC and booking_date / booking_time_formatted are not stored at all, so a var_* filter on
	 * them compares against raw UTC / nothing. Hide them from the var_* picker, or convert the filter input
	 * from the bot timezone to UTC here (spec 13.4).
	 *
	 * @param string $var_name    Raw variable name, optionally 'tag:var_name'
	 * @param array  $context_tag Tag context built in buildWhereConditions()
	 * @return string JSON path, e.g. '$.default.score' or '$.quiz1.score'
	 */
	private function resolveScenarioVariablePath($var_name, $context_tag)
	{
		if (strpos($var_name, ':') !== false) {
			[$tag, $name] = explode(':', $var_name, 2);
			$tag = trim($tag);
			$name = trim($name);
		} else {
			$tag = $context_tag['variable'] ?: 'default';
			$name = $var_name;
		}
		return '$.' . $tag . '.' . $name;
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

			case 'bot_blocked':
				return 's.bot_blocked_at IS ' . ($value ? 'NOT NULL' : 'NULL');
	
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
				
			// Booking counters live in the scenario variables of the schedule's tag (a missing key counts as 0).
			// Tag: the filter's "tag", else its "booking_tag", else "default".
			case 'cancellation_count_min':
			case 'cancellation_count_max':
			case 'reschedule_count_min':
			case 'reschedule_count_max':
				$this->ensureFsmJoin($joins);
				$counter_name = (strpos($field, 'cancellation') === 0) ? 'booking_cancel_count' : 'booking_reschedule_count';
				$counter_operator = (substr($field, -3) === 'min') ? '>=' : '<=';
				$counter_booking_tag = is_array($context_tag['booking']) ? ($context_tag['booking'][0] ?? null) : $context_tag['booking'];
				$counter_tag = $context_tag['variable'] ?: ($counter_booking_tag ?: 'default');
				$path_key = 'counter_path_' . $field . $suffix;
				$key = 'counter_val_' . $field . $suffix;
				$params[$path_key] = '$.' . $counter_tag . '.' . $counter_name;
				$params[$key] = (int)$value;
				return 'COALESCE(CAST(JSON_UNQUOTE(JSON_EXTRACT(f.scenario_variables, :' . $path_key . ')) AS SIGNED), 0) ' . $counter_operator . ' :' . $key;

			// ============================================
			// FSM SUBSCRIBERS TABLE
			// ============================================
			
			case 'id_scenario':
				if (is_array($value)) {
					$placeholders = [];
					foreach ($value as $idx => $val) {
						$key = 'id_scenario_' . $idx . $suffix;
						$placeholders[] = ':' . $key;
						$params[$key] = (int)$val;
					}
					return 'sc.id_scenario IN (' . implode(',', $placeholders) . ')';
				} else {
					$key = 'id_scenario' . $suffix;
					$params[$key] = (int)$value;
					return 'sc.id_scenario = :' . $key;
				}
				
			case 'current_state':
				$this->ensureFsmJoin($joins);
				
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
				
			case 'module_key':
				$this->ensureFsmJoin($joins);
				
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
				$this->ensureFsmJoin($joins);
				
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
				$this->ensureFsmJoin($joins);
				
				$key = 'days_visit' . $suffix;
				$params[$key] = (int)$value;
				return 'f.date_last_visit <= DATE_SUB(NOW(), INTERVAL :' . $key . ' DAY)';
				
			case 'days_since_last_visit_max':
				$this->ensureFsmJoin($joins);
				
				$key = 'days_visit_max' . $suffix;
				$params[$key] = (int)$value;
				return 'f.date_last_visit >= DATE_SUB(NOW(), INTERVAL :' . $key . ' DAY)';
				
			case 'date_last_visit_from':
				$this->ensureFsmJoin($joins);
				
				$key = 'dlv_from' . $suffix;
				$params[$key] = $value;
				return 'f.date_last_visit >= :' . $key;
				
			case 'date_last_visit_to':
				$this->ensureFsmJoin($joins);
				
				$key = 'dlv_to' . $suffix;
				$params[$key] = $value . ' 23:59:59';
				return 'f.date_last_visit <= :' . $key;
				
			// ============================================
			// SCENARIO VARIABLES (tag-aware)
			// ============================================

			case 'var_exists':
				$this->ensureFsmJoin($joins);

				// var_name may itself be 'tag:var_name'; otherwise falls back to the
				// filter's own top-level 'tag' context, then 'default'.
				if (is_array($value)) {
					$path_clauses = [];
					foreach ($value as $idx => $var_name) {
						$path = $this->resolveScenarioVariablePath($var_name, $context_tag);
						$key = 'var_exists_path_' . $idx . $suffix;
						$path_clauses[] = 'JSON_CONTAINS_PATH(f.scenario_variables, \'one\', :' . $key . ')';
						$params[$key] = $path;
					}
					return '(' . implode(' OR ', $path_clauses) . ')';
				} else {
					$path = $this->resolveScenarioVariablePath($value, $context_tag);
					$key = 'var_exists_path' . $suffix;
					$params[$key] = $path;
					return 'JSON_CONTAINS_PATH(f.scenario_variables, \'one\', :' . $key . ')';
				}
				
			case 'var_equal':
			case 'var_greater':
			case 'var_less':
			case 'var_contains':
				$this->ensureFsmJoin($joins);

				// Expect object like {"var_name": value} or [{"var1": val1}, {"var2": val2}]
				$conditions_list = is_array($value) && !isset($value[0]) ? [$value] : $value;
				if (!is_array($conditions_list)) return '';

				$var_clauses = [];
				foreach ($conditions_list as $cond_idx => $condition) {
					if (!is_array($condition)) continue;

					foreach ($condition as $var_name => $var_value) {
						// var_name may itself be 'tag:var_name' — same as var_exists above.
						$path = $this->resolveScenarioVariablePath($var_name, $context_tag);
						$key_path = 'var_' . $field . '_path_' . $cond_idx . $suffix;
						$key_val = 'var_' . $field . '_val_' . $cond_idx . $suffix;

						switch ($field) {
							case 'var_equal':
								if (is_numeric($var_value)) {
									$var_clauses[] = 'JSON_EXTRACT(f.scenario_variables, :' . $key_path . ') = :' . $key_val;
									$params[$key_val] = $var_value;
								} else {
									$var_clauses[] = 'JSON_UNQUOTE(JSON_EXTRACT(f.scenario_variables, :' . $key_path . ')) = :' . $key_val;
									$params[$key_val] = $var_value;
								}
								break;
							case 'var_greater':
								$var_clauses[] = 'CAST(JSON_EXTRACT(f.scenario_variables, :' . $key_path . ') AS DECIMAL(10,2)) > :' . $key_val;
								$params[$key_val] = (float)$var_value;
								break;
							case 'var_less':
								$var_clauses[] = 'CAST(JSON_EXTRACT(f.scenario_variables, :' . $key_path . ') AS DECIMAL(10,2)) < :' . $key_val;
								$params[$key_val] = (float)$var_value;
								break;
							case 'var_contains':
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
				$booking_condition = 'b2.status = \'active\'';
				if (!empty($context_tag['booking'])) {
					$key = 'tag_booking' . $suffix;
					$booking_condition .= ' AND JSON_CONTAINS(b2.block_tags, :' . $key . ')';
					$params[$key] = json_encode($context_tag['booking']);
				}

				if ($value === "1") {
					return 's.chat_id IN (' . $this->buildActiveBookingSubquery($booking_condition) . ')';
				} elseif ($value === "0") {
					return 's.chat_id NOT IN (' . $this->buildActiveBookingSubquery($booking_condition) . ')';
				}
				return '';
				
			case 'booking_status':
				$this->ensureBookingJoin($joins);
				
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
				$this->ensureBookingJoin($joins);
				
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
				$this->ensureBookingJoin($joins);
				
				// The dates are the bot's local days; slot times are stored in UTC
				if ($field == 'booking_date_from') {
					$date_condition = $this->bookingLocalDateCondition($value, null, $params, $suffix);
				} else {
					$date_condition = $this->bookingLocalDateCondition(null, $value, $params, $suffix);
				}
				
				if (!empty($context_tag['booking'])) {
					$tag_key = 'tag_date' . $suffix;
					$params[$tag_key] = json_encode($context_tag['booking']);
					return $date_condition . ' AND JSON_CONTAINS(b.block_tags, :' . $tag_key . ')';
				}
				
				return $date_condition;

			case 'booking_date':
				$this->ensureBookingJoin($joins);
				// One or several local days (bot timezone); slot times are stored in UTC
				if (is_array($value)) {
					$date_clauses = [];
					foreach ($value as $val) {
						$date_clauses[] = $this->bookingLocalDateCondition($val, $val, $params, $suffix);
					}
					$date_condition = '(' . implode(' OR ', $date_clauses) . ')';
				} else {
					$date_condition = $this->bookingLocalDateCondition($value, $value, $params, $suffix);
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
				$this->ensureJoin($joins, 'h',
					'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON h.chat_id = s.chat_id AND h.id_scenario = sc.id_scenario'
				);
				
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
				$this->ensureJoin($joins, 'h',
					'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON h.chat_id = s.chat_id AND h.id_scenario = sc.id_scenario'
				);
				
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
				$this->ensureJoin($joins, 'h',
					'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON h.chat_id = s.chat_id AND h.id_scenario = sc.id_scenario'
				);
				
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
				$this->ensureJoin($joins, 'h',
					'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON h.chat_id = s.chat_id AND h.id_scenario = sc.id_scenario'
				);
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
				$this->ensureJoin($joins, 'h',
					'LEFT JOIN ' . $this->tableFsmStatesHistory . ' h ON h.chat_id = s.chat_id AND h.id_scenario = sc.id_scenario'
				);
				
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
	 * Ensures the fsm_subscribers join (alias 'f') is present — the tag-aware
	 * current_state/module_key/stuck_on_step/var_* filters all need the same one.
	 */
	private function ensureFsmJoin(&$joins): void
	{
		$this->ensureJoin($joins, 'f', 'LEFT JOIN ' . $this->tableFsmSubscribers . ' f ON s.chat_id = f.chat_id AND f.id_scenario = sc.id_scenario');
	}

	/**
	 * Ensures the schedule_bookings → schedule_slots → schedules join chain (aliases
	 * 'b'/'bsl'/'bsch') is present — every booking-aware filter except
	 * has_active_booking (which uses its own correlated subquery, not this shared
	 * join) needs the same three-table chain to reach a booking's scenario/tag.
	 */
	private function ensureBookingJoin(&$joins): void
	{
		$this->ensureJoin($joins, 'b',
			'LEFT JOIN ' . $this->tableScheduleBookings . ' b ON b.chat_id = s.chat_id' .
			' JOIN ' . $this->tableScheduleSlots . ' bsl ON bsl.id = b.id_slot' .
			' JOIN ' . $this->tableSchedules . ' bsch ON bsch.id = bsl.id_schedule AND bsch.id_scenario = sc.id_scenario'
		);
	}

	/**
	 * Builds the correlated "does this subscriber have a booking matching
	 * $booking_condition in the current scenario" subquery used by
	 * has_active_booking's IN/NOT IN forms (aliases 'b2'/'bsl2'/'bsch2' — a separate
	 * subquery scope, so these can't collide with ensureBookingJoin()'s 'b'/'bsl'/'bsch'
	 * if both a booking-aware field and has_active_booking are used in the same filter).
	 */
	private function buildActiveBookingSubquery(string $booking_condition): string
	{
		return 'SELECT DISTINCT b2.chat_id FROM ' . $this->tableScheduleBookings . ' b2
			JOIN ' . $this->tableScheduleSlots . ' bsl2 ON bsl2.id = b2.id_slot
			JOIN ' . $this->tableSchedules . ' bsch2 ON bsch2.id = bsl2.id_schedule
			WHERE bsch2.id_scenario = sc.id_scenario AND ' . $booking_condition;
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
			'ID бота',
			'Отписался'
		]);
		
		// Write data rows
		foreach ($subscribers as $sub) {
			fputcsv($output, [
				$sub['chat_id'],
				$sub['first_name'],
				$sub['last_name'],
				$sub['user_name'],
				$sub['date_time_created'],
				self::statusText($sub),
				$sub['id_bot'],
				$sub['bot_blocked_at'] ?? ''
			]);
		}
		
		fclose($output);
		exit; // This is correct - stops execution and sends the file
	}

	/**
	 * TODO: Migrate subscriber list bulk send (subscribersProc.php) to send through TelegramDispatcher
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
				
				if (empty($bot_info) || !isset($bot_info['token'])) {
					log_to_file('[sendBulkMessages] Бот не найден: id_bot=' . $bot_id);
					$failed_count++;
					continue;
				}
				
				$bot_tokens[$bot_id] = $bot_info['token'];
			}
			
			$token = $bot_tokens[$bot_id];
			$scenario_row = $this->objDatabase->Query(
				'SELECT id_scenario FROM ' . $this->tableScenarios . ' WHERE id_bot = :id_bot',
				['id_bot' => $bot_id], 0, 1
			);
			$id_scenario = $scenario_row['id_scenario'] ?? null;
			
			// Build context for variable replacement
			$context = [
				'chat_id' => $chat_id,
				'id_bot' => $bot_id,
				'id_scenario' => $id_scenario,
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
				$objHistory
			);
			
			// Send message using the same TGbot instance with different token
			try {
				$response = $objTGbot->sendMessage($token, $chat_id, $message);
				if (!empty($response['ok'])) {
					$success_count++;
				} else {
					$failed_count++;
					log_to_file('[sendBulkMessages] Telegram отклонил сообщение chat_id=' . $chat_id . ': ' . ($response['description'] ?? 'нет ответа'));
				}
			} catch (Exception $e) {
				$failed_count++;
				log_to_file('[sendBulkMessages] Ошибка отправки chat_id=' . $chat_id . ', id_scenario=' . $id_scenario . ': ' . $e->getMessage());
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
	