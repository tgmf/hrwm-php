<?php
/*
Scenarios.php
Note: This class requires Base.php, which is loaded via requireClasses.php
*/

/**
 * @extends Base
 * @property Data $objDatabase
 * @property Bots $objBots
 * @property TGbot $objTGbot
 * @property History $objHistory
 * @property VariableManager $objVariableManager
 * @property ScheduleModule $objScheduleModule
 * @property Toasts $objToasts
 * @property array $config
 * @method void redirect(string $url)
 * @method mixed getFromConfig(string $key)
 */
class Scenarios extends Base
{
	// Иммунитет к относительным триггерам после отвязки/отключения/удаления бота
	const TRIGGER_IMMUNITY_UNTIL = '2099-12-31 23:59:59';

	// Settings that are not variables of the scenario (the same list as scenarioController / botIndex /set)
	const SYSTEM_SETTING_KEYS = ['administrators', 'destinations', 'google_credentials', 'google_location', 'save_all_steps_to_history', 'forward_user_messages', 'forward_user_messages_destinations', '_var_meta'];

	protected $tableScenarios;
	protected $URLScenarios;
	protected $tableTabs;
	/** @var TriggerQueue|null Marks absolute-trigger rows dirty when settings change, wakes them on reconnect */
	protected $objTriggerQueue = null;

	public function setTriggerQueue($objTriggerQueue)
	{
		$this->objTriggerQueue = $objTriggerQueue;
	}
	// Публичный геттер для URLScenarios
	public function getURLScenarios() {
		return $this->URLScenarios;
	}

	public function __construct(array $config)
	{
		// Вызов конструктора родительского класса
		parent::__construct($config); 
		// определяем таблицы из конфига 
		$this->tableScenarios = $this->getFromConfig('tables.scenarios'); 
		// определяем редирект на контроллер сценариев из конфига
		$this->URLScenarios = $this->getFromConfig('redirects.scenarios_controller_redirect_url');
		// вкладки сценариев; без getFromConfig, чтобы старый config.php без этого ключа не ломал все страницы
		$this->tableTabs = $this->config['tables']['scenario_tabs'] ?? 'scenario_tabs';
	} 

	// получаем доступ к объекту objBots класса Bots
	public function getObjBots(Bots $objBots)
	{
		// если объект класса Bots пуст
		if (!$objBots) 
		{
			// выводим ошибку 
			echo 'Объекту класса Scenarios передан пустой объект objBots класса Bots!';
		} 
		else 
		{
			// если нет, то определяем объект 
			//echo 'Передан объект Bots в Scenarios<br>'; // для отладки
			$this->objBots = $objBots;
		}
	}
/**
 * Получает данные ОДНОГО сценария по его ID.
 * Дополнительно проверяет, что он принадлежит указанному пользователю.
 * @param int $id_scenario - ID сценария для поиска.
 * @param int $id_user - ID пользователя для проверки прав.
 * @return array - Возвращает массив, содержащий одну строку с данными сценария, или пустой массив.
 */
function getScenarioById($id_scenario, $id_user) {
    
    // Проверяем, что все ID на месте
    if (empty($id_scenario) || empty($id_user)) {
        return [];
    }

    // Запрос ищет сценарий по ID и проверяет, что он принадлежит текущему пользователю
    $query = "SELECT * FROM {$this->tableScenarios} WHERE id_scenario = :id_scenario AND id_user = :id_user LIMIT 1";
    
    $params = [
        'id_scenario' => (int)$id_scenario,
        'id_user' => (int)$id_user
    ];
    
    // >>>>> ГЛАВНОЕ ИСПРАВЛЕНИЕ <<<<<
    // Используем тот же режим вызова Query, что и в вашем примере.
    // Это гарантированно вернет массив всех найденных строк.
    // Так как у нас LIMIT 1, это будет либо массив с одним элементом, либо пустой.
    $result = $this->objDatabase->Query($query, $params, 1, 1);

    // Возвращаем результат. Это именно та структура, которую ожидает ваш код в load.php
    return $result;
}


	// ПОЛУЧИМ массив из таблицы всех сценариев активно выбранного сценария по пользователю 
	public function getAllScenarioByIdUserByActiveScenario(
			$id_user	// id_user
	)
	{
		// проверяем
		if(  $id_user!= '' )
		{
			//echo 'id_user '.$id_user.'<br>';  
			
			// получим res по id_user 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableScenarios}  
					WHERE 
						id_user = :id_user
					AND 
						choice_status = :choice_status
					
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user,
								'choice_status' => 'Active'
							];
					 
			// получаем данные 
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	
  
			return $res;
		}
	}

// Файл: classes/Scenarios.php

/**
 * Получает все сценарии для конкретного пользователя.
 * Используется для построения выпадающих списков.
 * @param int $id_user ID пользователя, чьи сценарии нужно получить.
 * @return array Массив со сценариями или пустой массив.
 */
public function getAllScenariosForUser($id_user)
{
    // Проверяем, что ID пользователя передан
    if (empty($id_user)) {
        return [];
    }

    // Формируем запрос для получения сценариев пользователя
    $query = "
        SELECT 
            id_scenario as id,
            name 
        FROM 
            {$this->tableScenarios}
        WHERE 
            id_user = :id_user 
        ORDER BY 
            name ASC
    ";
    
    $params = ['id_user' => (int)$id_user];
             
    return $this->objDatabase->Query($query, $params, 1, 1);
}

	// УСТАНОВИТЬ СТАТУС АКТИВНО ВЫБРАННОГО СЦЕНАРИЯ 
	public function setActiveScenarioInScenarios(
			$id_scenario, 
			$id_user
	)
	{
		// проверка 
		if( $id_scenario !='' || $id_user != '' )
		{  
		// сначала установим по всем сценариям DeActive статус по пользователю 
		$query = "
								UPDATE 
									{$this->tableScenarios}
								SET  		 
									choice_status = :choice_status  
								WHERE  
									id_user = :id_user 
							";
													
		// массив с переменными
		$params = 	[    
									'choice_status' => 'DeActive', 
									'id_user' => $id_user
								];
													 
		// Выполняем
		$this -> objDatabase -> Query($query, $params, 0, 0);		
		
		// далее установим статус Active по id сценария и user_id 
		$query = "
								UPDATE 
									{$this->tableScenarios}
								SET  		 
									choice_status = :choice_status  
								WHERE
									id_scenario  = :id_scenario 
								AND 
									id_user = :id_user 
							";
													
		// массив с переменными
		$params = 	[    
									'choice_status' => 'Active',
									'id_scenario' => $id_scenario,
									'id_user' => $id_user
								];
													 
		// Выполняем
		$this -> objDatabase -> Query($query, $params, 0, 0);	
		}	
	}  
 	
	// создать сценарий  
	public function createScenario(
			$id_user,					// пользователя сайта (админ бота)
			$status,					// Создан 
			$name				// имя сценария  
	)
	{
		// проверяем переменные id_user id_bot status name, если они пустые, то мы не можем создать сценарий 
		if( $id_user != '' AND $status != '' AND $name != '' )
		{ 
			 
				// создаем новую запись в БД 
				$query = "
						INSERT INTO 
							{$this->tableScenarios}
								(  
									id_user, 
									status, 
									name,
									id_bot,
									date_time_created
								) 
						VALUES 
								( 
									:id_user, 
									:status, 
									:name,  
									:id_bot, 
									:date_time_created
								) 			 
						";
												
				// массив с переменными
				$params = 	[ 
								'id_user' => $id_user,
								'status' => $status,
								'name' => $name,
								'id_bot' => 'disconnect',
								'date_time_created' => date('Y-m-d H:i:s')
							];
			 
				// Выполняем
				$this -> objDatabase -> Query($query, $params, 0, 0);	 
		}		
	} 

	//КЛОНИРОВАТЬ СЦЕНАРИЙ 
	public function cloneScenario(
			$id_user,	//  id_user
			$status,	// статус
			$id_scenario			// id_scenario 
	)
	{ 
		// проверяем переменные id_user id_scenario , если они пустые, то мы не можем создать сценарий 
		if( $id_user != '' AND $id_scenario )
		{
		/*
			создать клон это значит 
				получить по id клонируемого сценария массив самого сценария 
				создать новый сценарий
				положить в его массив скопированный массив из клонируемого сценария 
		*/
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableScenarios}  
					WHERE 
						id_user = :id_user
					AND 
						id_scenario = :id_scenario
					
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user,
								'id_scenario' => $id_scenario
							];
					 
			// получаем данные 
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);
			
			// print_r($res);
			$json_scenario = $res[0]['json_scenario'];
			$name = $res[0]['name'];
			//echo 'json_scenario: '.$json_scenario.'<br>';
			//echo 'name: '.$name.'<br>';
			$name = 'Клон '.$name;

				// создаем новую запись в БД 
				$query = "
						INSERT INTO 
							{$this->tableScenarios}
								(  
									id_user, 
									status, 
									name,
									id_bot,
									json_scenario,
									id_tab,
									date_time_created
								) 
						VALUES 
								( 
									:id_user, 
									:status, 
									:name,  
									:id_bot,  
									:json_scenario,
									:id_tab,
									:date_time_created
								) 			 
						";
												
				// массив с переменными
				$params = 	[ 
								'id_user' => $id_user,
								'status' => $status,
								'name' => $name,
								'id_bot' => 'disconnect',
								'json_scenario' => $json_scenario,
								'id_tab' => $res[0]['id_tab'] ?? null,	// клон остается во вкладке оригинала
								'date_time_created' => date('Y-m-d H:i:s')
							];
												 
				// Выполняем
				$this -> objDatabase -> Query($query, $params, 0, 0);	 
		}		
	} 

	// удалить сценарий  
	public function deleteScenario(
			$id_scenario	//  id сценария	  
	)
	{ 
		// проверка 
		if( $id_scenario !='' )
		{
			// запрос в бд
			$query = "
						DELETE FROM 
							{$this->tableScenarios} 
						WHERE
							id_scenario  = :id_scenario  	
					";

			// массив с переменными
			$params = 	[    
							'id_scenario' => $id_scenario 
						];
			$this -> objDatabase -> Query($query, $params, 0, 0);

			// the scenario's absolute-trigger queue goes with it
			if( $this->objTriggerQueue ) $this->objTriggerQueue->deleteForScenario((int)$id_scenario);
		}
	}

	// получим список всех сценариев у пользователя
	public function getAllScenarios(
			$id_user	// пользователя сайта (админ бота) 
	)
	{
		// проверка id_user 
		if( $id_user != '' )
		{ 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableScenarios}  
					WHERE 
						id_user = :id_user 
					ORDER BY 
						{$this->tableScenarios}.date_time_created 
					DESC	
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user 
							];
			// получаем данные о bots
			$AllScenarios = $this -> objDatabase -> Query($query, $params, 1, 1);

			return 	$AllScenarios;
		} 			
	} 	
	
	// связать сценарий с ботом 
	public function linkScenariotoBot(
			$id_bot,		// id_bot
			$id_scenario	// id_scenario
	)
	{
		// сценарий уходит от бота (отвязка или перепривязка к другому боту) — останавливаем его триггеры.
		// Репортеры на паузе: индексы пересобираются при привязке, закрепленные сообщения сохраняются.
		if( $id_scenario != '' )
		{
			$previous = $this -> objDatabase -> Query(
				"SELECT id_bot FROM {$this->tableScenarios} WHERE id_scenario = :id_scenario",
				['id_scenario' => $id_scenario], 0, 1
			);
			$previous_bot = $previous['id_bot'] ?? null;
			if( !empty($previous_bot) && $previous_bot !== 'disconnect' && (string)$previous_bot !== (string)$id_bot )
			{
				$this->stopTriggers((int)$id_scenario);
			}
		}

		// проверка 
		if( $id_bot !='' && $id_scenario !='' )
		{ 
			// запрос в бд
			$query = "
						UPDATE 
							{$this->tableScenarios}
						SET 
											 
							id_bot = :id_bot, 
							status = :status 
						WHERE
							id_scenario  = :id_scenario  	
					";
											
			$params = 	[
							'id_bot' => $id_bot,
							'status' => 'Подключен',
							'id_scenario' => $id_scenario
						];
			$this -> objDatabase -> Query($query, $params, 0, 0);

			// connected to a running bot again: the reminders cancelled when it left wake up (fired memory is kept)
			if( $this->objTriggerQueue && $id_bot !== 'disconnect' )
			{
				$bot = $this -> objDatabase -> Query("SELECT status FROM bots WHERE id_bot = :id_bot", ['id_bot' => $id_bot], 0, 1);
				if( !empty($bot['status']) && $bot['status'] === 'Подключен' )
				{
					$this->objTriggerQueue->reactivate((int)$id_scenario);
				}
			}
		}

		// проверка 
		if( $id_bot === 'disconnect' && $id_scenario !='' )
		{ 
			$query = "
						UPDATE 
							{$this->tableScenarios}
						SET 
											 
							id_bot = :id_bot, 
							status = :status 
						WHERE
							id_scenario  = :id_scenario  	
					";
			$params = 	[   
							'id_bot' => $id_bot,
							'status' => 'Не связан',
							'id_scenario' => $id_scenario 
						];
			$this -> objDatabase -> Query($query, $params, 0, 0);			
		}
	}

	// Отменяет отложенные абсолютные триггеры и дает подписчикам иммунитет к относительным,
	// чтобы после переподключения не ушли устаревшие "дожимы".
	// Иммунитет снимается в botIndex processStep() при смене шага.
	public function stopTriggers(int $id_scenario): void
	{
		$this -> objDatabase -> Query(
			'UPDATE ' . $this->getFromConfig('tables.trigger_queue') . "
			SET status = 'cancelled' WHERE status = 'pending' AND id_scenario = :id_scenario",
			['id_scenario' => $id_scenario], 0, 0
		);
		$this -> objDatabase -> Query(
			'UPDATE ' . $this->getFromConfig('tables.fsm_subscribers') . '
			SET trigger_immunity_until = :until WHERE id_scenario = :id_scenario',
			['until' => self::TRIGGER_IMMUNITY_UNTIL, 'id_scenario' => $id_scenario], 0, 0
		);
	}

	// Удаляет записи закрепленных отчетов и индексы блоков сценария (сообщения в группах не трогаем).
	// Форматы message_type — как в ScheduleReporter / AnalyticsReporter / GamificationReporter.
	public function purgeReports(int $id_scenario): void
	{
		$params = ['id_scenario' => $id_scenario];
		$analytics_index = $this->getFromConfig('tables.analytics_blocks_index');
		$gamification_index = $this->getFromConfig('tables.gamification_blocks_index');

		$this -> objDatabase -> Query(
			"DELETE FROM bot_pinned_messages WHERE message_type IN (
				SELECT CONCAT('schedule_report_', id) FROM " . $this->getFromConfig('tables.schedules') . " WHERE id_scenario = :id_scenario
			)",
			$params, 0, 0
		);
		$this -> objDatabase -> Query(
			"DELETE FROM bot_pinned_messages WHERE message_type IN (
				SELECT IF(id_template IS NOT NULL AND id_template != '',
						  CONCAT('analytics_', id_template, '_', id_scenario),
						  CONCAT('analytics_anon_', state_key))
				FROM {$analytics_index} WHERE id_scenario = :id_scenario
			)",
			$params, 0, 0
		);
		$this -> objDatabase -> Query(
			"DELETE FROM bot_pinned_messages WHERE message_type IN (
				SELECT CONCAT('gamification_', id_scenario, '_', state_key)
				FROM {$gamification_index} WHERE id_scenario = :id_scenario
			)",
			$params, 0, 0
		);

		$this -> objDatabase -> Query("DELETE FROM {$analytics_index} WHERE id_scenario = :id_scenario", $params, 0, 0);
		$this -> objDatabase -> Query("DELETE FROM {$gamification_index} WHERE id_scenario = :id_scenario", $params, 0, 0);
	}

	// отредактировать имя и коммент сценария 
	public function redactNameCommentScenario(
			$name,			// scenario_name
			$id_scenario,			// id_scenario
			$comment				// comment
	)
	{
		// проверка 
		if( $name !='' && $id_scenario !='' )
		{ 
			$query = "
						UPDATE 
							{$this->tableScenarios}
						SET  			 
							name = :name, 
							comment = :comment 
						WHERE
							id_scenario  = :id_scenario  	
					";
			$params = 	[   
							'name' => $name,
							'comment' => $comment,
							'id_scenario' => $id_scenario 
						];
			$this -> objDatabase -> Query($query, $params, 0, 0);	
		}	
	}

	// New settings methods using JSON storage
	/**
	 * Get all scenario settings (system + custom variables)
	 * 
	 * @param int $id_scenario Scenario ID
	 * @return array Settings array or empty array if not found
	 */
	public function getSettings($id_scenario)
	{
		if (empty($id_scenario)) {
			return [];
		}
		
		$query = 'SELECT settings FROM ' . $this->tableScenarios . ' 
				WHERE id_scenario = :id_scenario LIMIT 1';
		
		$result = $this->objDatabase->Query($query, ['id_scenario' => $id_scenario], false, true);
		
		if (empty($result['settings'])) {
			return [];
		}
		
		$settings = json_decode($result['settings'], true);
		
		return is_array($settings) ? $settings : [];
	}

	/**
	 * Save all scenario settings (system + custom variables)
	 * 
	 * @param int $id_scenario Scenario ID
	 * @param array $settings_array Complete settings array
	 * @return bool Success
	 */
	public function setSettings($id_scenario, $settings_array)
	{
		if (empty($id_scenario) || !is_array($settings_array)) {
			return false;
		}
		
		$settings_json = json_encode($settings_array, JSON_UNESCAPED_UNICODE);

		// Settings are the scenario's variables: when one that is not a system setting changes, reminders that
		// are anchored on it must be recalculated
		$old_settings = $this->objTriggerQueue ? $this->getSettings($id_scenario) : [];

		$query = 'UPDATE ' . $this->tableScenarios . '
				SET settings = :settings
				WHERE id_scenario = :id_scenario';

		$this->objDatabase->Query($query, [
			'settings' => $settings_json,
			'id_scenario' => $id_scenario
		], 0, 0);

		if ($this->objTriggerQueue) {
			foreach (array_unique(array_merge(array_keys($old_settings), array_keys($settings_array))) as $key) {
				if (in_array($key, self::SYSTEM_SETTING_KEYS, true)) continue;
				if (json_encode($old_settings[$key] ?? null) !== json_encode($settings_array[$key] ?? null)) {
					$this->objTriggerQueue->markScenarioDirty((int)$id_scenario);
					break;
				}
			}
		}

		return true;
	}

	/**
	 * Get single setting value by key
	 * 
	 * @param int $id_scenario Scenario ID
	 * @param string $key Setting key
	 * @param mixed $default Default value if not found
	 * @return mixed Setting value or default
	 */
	public function getSetting($id_scenario, $key, $default = null)
	{
		$settings = $this->getSettings($id_scenario);

		return isset($settings[$key]) ? $settings[$key] : $default;
	}

	/**
	 * Set single setting value by key
	 * 
	 * @param int $id_scenario Scenario ID
	 * @param string $key Setting key
	 * @param mixed $value Setting value
	 * @return bool Success
	 */
	public function setSetting($id_scenario, $key, $value)
	{
		$settings = $this->getSettings($id_scenario);
		$settings[$key] = $value;
		
		return $this->setSettings($id_scenario, $settings);
	}

	// получаем какой сценарий связан с ботом, по id_bot для ботиндекса, например
	public function getIdScenarioByIdBot(
		$id_bot 
	)
	{
		// проверка id_user 
		if( $id_bot != '' )
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableScenarios}  
					WHERE 
						id_bot = :id_bot 
					";
			// массив с переменными
			$params = 	[ 
								'id_bot' => $id_bot 
							];
					 
			// получаем данные о bots
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);

			// получим  
			$id_scenario = !empty($res[0]['id_scenario']) ? $res[0]['id_scenario'] : null;
			
			// вернем 
			return 	$id_scenario;
		} 			
	}

	// ids of ALL scenarios linked to a bot (getIdScenarioByIdBot returns only the first one)
	public function getIdsScenarioByIdBot(
		$id_bot
	)
	{
		if( $id_bot == '' )
		{
			return [];
		}

		$res = $this -> objDatabase -> Query(
			"SELECT id_scenario FROM {$this->tableScenarios} WHERE id_bot = :id_bot",
			['id_bot' => $id_bot], 1, 1
		);

		return is_array($res) ? array_map('intval', array_column($res, 'id_scenario')) : [];
	}

	/*
	 * ВКЛАДКИ СЦЕНАРИЕВ: у пользователя свой набор вкладок, сценарий лежит в одной вкладке
	 * (scenarios.id_tab) или ни в одной (NULL). Все методы проверяют, что вкладка и сценарий принадлежат id_user.
	 * Системные вкладки (system_key не NULL) есть у каждого пользователя, их нельзя удалить или переименовать.
	 */

	// system_key => название; создаются автоматически в getTabs
	const SYSTEM_TABS = ['templates' => 'Шаблоны'];

	// вкладки пользователя: сначала системные, потом остальные в порядке создания
	public function getTabs($id_user)
	{
		$query = "SELECT id_tab, name, system_key FROM {$this->tableTabs} WHERE id_user = :id_user ORDER BY system_key IS NULL, id_tab";
		$params = ['id_user' => (int)$id_user];
		$res = $this->objDatabase->Query($query, $params, 1, 1);
		if (!is_array($res)) {
			return [];
		}

		// создаем недостающие системные вкладки (уникальный ключ id_user + system_key не даст задвоить)
		$missing = array_diff_key(self::SYSTEM_TABS, array_flip(array_filter(array_column($res, 'system_key'))));
		if ($missing) {
			foreach ($missing as $system_key => $name) {
				$this->objDatabase->Query(
					"INSERT IGNORE INTO {$this->tableTabs} (id_user, name, system_key) VALUES (:id_user, :name, :system_key)",
					['id_user' => (int)$id_user, 'name' => $name, 'system_key' => $system_key], 0, 0
				);
			}
			$res = $this->objDatabase->Query($query, $params, 1, 1);
		}
		return is_array($res) ? $res : [];
	}

	// сценарии системной вкладки «Шаблоны» (id_scenario, name): выбор шаблона для вставки в редакторе
	public function getTemplates($id_user)
	{
		$res = $this->objDatabase->Query(
			"SELECT s.id_scenario, s.name FROM {$this->tableScenarios} s
				JOIN {$this->tableTabs} t ON t.id_tab = s.id_tab AND t.id_user = s.id_user
				WHERE s.id_user = :id_user AND t.system_key = 'templates'
				ORDER BY s.name",
			['id_user' => (int)$id_user], 1, 1
		);
		return is_array($res) ? $res : [];
	}

	// true, если вкладка системная (удалять и переименовывать нельзя)
	public function isSystemTab($id_user, $id_tab)
	{
		$res = $this->objDatabase->Query(
			"SELECT system_key FROM {$this->tableTabs} WHERE id_tab = :id_tab AND id_user = :id_user",
			['id_tab' => (int)$id_tab, 'id_user' => (int)$id_user], 0, 1
		);
		return !empty($res['system_key']);
	}

	// true, если вкладка принадлежит пользователю
	public function tabBelongsToUser($id_user, $id_tab)
	{
		$res = $this->objDatabase->Query(
			"SELECT id_tab FROM {$this->tableTabs} WHERE id_tab = :id_tab AND id_user = :id_user",
			['id_tab' => (int)$id_tab, 'id_user' => (int)$id_user], 0, 1
		);
		return !empty($res);
	}

	// создать вкладку, вернуть её id (0 при ошибке)
	public function createTab($id_user, $name)
	{
		$ok = $this->objDatabase->Query(
			"INSERT INTO {$this->tableTabs} (id_user, name) VALUES (:id_user, :name)",
			['id_user' => (int)$id_user, 'name' => $name], 0, 0
		);
		return $ok ? $this->objDatabase->lastInsertId() : 0;
	}

	public function renameTab($id_user, $id_tab, $name)
	{
		if ($this->isSystemTab($id_user, $id_tab)) {
			return false;
		}
		return $this->objDatabase->Query(
			"UPDATE {$this->tableTabs} SET name = :name WHERE id_tab = :id_tab AND id_user = :id_user",
			['name' => $name, 'id_tab' => (int)$id_tab, 'id_user' => (int)$id_user], 0, 0
		) !== false;
	}

	// удалить вкладку; её сценарии остаются, но без вкладки
	public function deleteTab($id_user, $id_tab)
	{
		if ($this->isSystemTab($id_user, $id_tab)) {
			return false;
		}
		$params = ['id_tab' => (int)$id_tab, 'id_user' => (int)$id_user];
		$this->objDatabase->Query(
			"UPDATE {$this->tableScenarios} SET id_tab = NULL WHERE id_tab = :id_tab AND id_user = :id_user",
			$params, 0, 0
		);
		return $this->objDatabase->Query(
			"DELETE FROM {$this->tableTabs} WHERE id_tab = :id_tab AND id_user = :id_user",
			$params, 0, 0
		) !== false;
	}

	// переместить сценарий во вкладку; $id_tab пустой — убрать из вкладки
	public function moveScenarioToTab($id_user, $id_scenario, $id_tab)
	{
		if (!empty($id_tab) && !$this->tabBelongsToUser($id_user, $id_tab)) {
			return false;
		}
		return $this->objDatabase->Query(
			"UPDATE {$this->tableScenarios} SET id_tab = :id_tab WHERE id_scenario = :id_scenario AND id_user = :id_user",
			['id_tab' => empty($id_tab) ? null : (int)$id_tab, 'id_scenario' => (int)$id_scenario, 'id_user' => (int)$id_user], 0, 0
		) !== false;
	}

	// редирект на страницу subscribers
	public function redirectToScenarios()
	{
		$this->redirect($this->URLScenarios);
	}

// TODO: Save/Load for scenarios (json to file? db backup, what else?)
}