<?php
/*
Bots.php
*/

class Bots extends Base
{
	// Условие "активный бот" для SQL — таблица bots должна быть с алиасом b.
	// Кроны пропускают неактивных ботов: триггеры и репортеры на паузе, пока бот не подключен снова.
	const ACTIVE_SQL = "b.status = 'Подключен' AND b.status_delete = 0";

	public $tableBots; // таблица ботов из конфига
	public $URLbots; // URL для редиректа на контроллер ботов
	protected $objScenarios;
	/** @var TriggerQueue|null Wakes the scenario's absolute-trigger rows when the bot is started, marks them dirty on a timezone change */
	protected $objTriggerQueue = null;

	public function setTriggerQueue($objTriggerQueue)
	{
		$this->objTriggerQueue = $objTriggerQueue;
	}

	public function __construct(array $config)
	{
		// Вызов конструктора родительского класса
		parent::__construct($config);

		// определяем таблицы из конфига 
		$this->tableBots = $this->getFromConfig('tables.bots');

		// определяем редирект на котроллер profile из конфига 
		$this->URLbots = $this->getFromConfig('redirects.bots_controller_redirect_url');
	}

	// получаем доступ к объекту objToasts класса Toasts
	public function getobjToasts(Toasts $objToasts)
	{
		// если объект класса Toasts пуст
		if (!$objToasts) {
			// выводим ошибку 
			echo 'Объекту класса Bots передан пустой объект objToasts класса Toasts!';
		} else {
			// если нет, то определяем объект 
			//echo 'Передан объект Toasts в Bots<br>'; // для отладки
			$this->objToasts = $objToasts;
		}
	}

	// получаем доступ к объекту objTGbot класса TGbot
	public function getobjTGbot(TGbot $objTGbot)
	{
		// если объект класса Toasts пуст
		if (!$objTGbot) {
			// выводим ошибку 
			echo 'Объекту класса Bots передан пустой объект objTGbot класса TGbot!';
		} else {
			// если нет, то определяем объект 
			//echo 'Передан объект TGbot в Bots<br>'; // для отладки
			$this->objTGbot = $objTGbot;
		}
	}

	// получаем доступ к объекту objScenarios класса Scenarios (нужен при отключении/удалении бота)
	public function getobjScenarios(Scenarios $objScenarios)
	{
		$this->objScenarios = $objScenarios;
	}

	// получить масиив с данными о пользователе (клиенте сайта) по id_user 
	public function getBots(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		$status_delete,		// статус 1 - бот в корзине, статус 0 бот в списке ботов 
		$ViewAll		// 1 показать, 0 не показывать
	) {
		// проверка id_user 
		if ($id_user != '') {

			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tableBots}  
					WHERE 
						id_user = :id_user
					AND	
						status_delete = :status_delete
					ORDER BY 
						{$this->tableBots}.id_bot 
					DESC	
					";
			// массив с переменными
			$params = 	[
				'id_user' => $id_user,
				'status_delete' => $status_delete
			];

			// получаем данные о bots
			$resbots = $this->objDatabase->Query($query, $params, 1, 1);

			// проверяем есть ли что в массиве вообще 
			if (!empty($resbots)) {
				// Отладка если надо показать 
				if ($ViewAll == 1) {
					print_r($resbots);
					echo '<br><br>';
				}

				foreach ($resbots as &$row) {
					$row['token'] = $this->decryptToken($row['token']);
				}
				return $resbots;
			} else {
				// Отладка если надо показать 
				if ($ViewAll == 1) {
					echo '<b>Ошибка! Массив пуст! (Bots, getBots)</b><br><br>';
				}

				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Тут ничего еще нет. Создайте бот!",			// текст самого сообщение
					'warning'			// 	тип (предупреждение, объявление и т.п.)	
				);

				// возвращаем ошибку 
				return false;
			}
		} else {
			// Отладка если надо показать 
			if ($ViewAll == 1) {
				echo '<b>Ошибка! id_user пуст! (в сессии нет данных)</b><br><br>';
			}

			// возвращаем ошибку 
			return false;
		}
	}

	// получить масиив с данными по id_bot
	public function getAllAboutBot($id_bot)
	{
		if ($id_bot == '') return false;

		$res = $this->objDatabase->Query(
			"SELECT * FROM {$this->tableBots} WHERE id_bot = :id_bot",
			['id_bot' => $id_bot], 0, 1
		);

		if (empty($res)) return false;

		// Decrypt token transparently so all callers get plaintext
		$res['token'] = $this->decryptToken($res['token']);
		return $res;
	}

	// Метод проверяет, существует ли уже бот с таким же токеном у конкретного пользователя среди действующих ботов 
	/*
		Логика: 
		1. Метод получает id_user, token, status_delete и проверяет их 
			если ошибка, то выводит сообщение 
			если проверка пройдена успешно, то 
			2. 
	*/
	public function checkBot(
		$id_user,		// id пользователя на сайте 
		$token,     	// token Токен бота, должен быть уникальным
		$status_delete,	// status_delete состояние бота (удаленные боты = 1, действующие = 0) 
		$ViewAll    	// ViewAll Параметр для отладки: 1 — показать отладку, 0 — скрыть
	) {
		// проверяем id_user 
		if ($id_user != '' && isset($id_user)) {
			// проверяем token 
			if (preg_match('/^\d{6,10}:[A-Za-z0-9_-]{35,}$/', $token)) {
				//echo 'Токен корректный!<br>';

				// Если все параметры переданы корректно — переходим к проверке в базе данных
				// SQL-запрос: ищем бота с такими же данными (id_user, token и bot_name_tg)

				// сначала проверяем есть ли такой бот по токену 
				$query = "
					SELECT *
					FROM {$this->tableBots}
					WHERE token_hash = :token_hash
					AND status_delete = :status_delete
				";

				$params = [
					'token_hash'    => hash('sha256', $token),
					'status_delete' => $status_delete
				];
				// Выполняем запрос к базе данных и получаем результат
				$checkBottoken = $this->objDatabase->Query($query, $params, 0, 1);

				//если нужно показать массив 
				if ($ViewAll == 1) {
					echo '<pre>';
					print_r($checkBottoken);
					echo '<pre>';
				}

				// 

				// если по token не нашлось бота, то 
				if (empty($checkBottoken)) {
					// Возвращаем результат (либо false, либо массив с данными о боте)
					return false;
				}
				// если же checkBot не пустой, значит уже есть бот, есть с таким токеном, значит нужно вернуть ошибку создания бота 
				else {
					// получим название бота с таким же токеном 
					$bot_name_tg = $checkBottoken['bot_name_tg'];

					// фиксируем состояние 	
					$this->objToasts->insertToast(
						$id_user,		// id пользователя на сайте 
						"Бот $bot_name_tg с таким токеном уже есть!",			// текст самого сообщение
						'warning'		// 	тип (предупреждение, объявление и т.п.)	
					);

					return $checkBottoken;
				}
			} else {
				// фиксируем ошибку 
				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Ошибка подключения: неверный формат токена Telegram-бота!",			// текст самого сообщение
					'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);
				return false;
			}
		} else {
			echo 'Критическая ошибка сайта, у пользователя нет id!<br>';
			return false;
		}
	}

	/**
	 * Create advance record to reserve autoincrement id_bot.
	 * Encrypts token and stores SHA-256 hash for uniqueness checks.
	 *
	 * @param int    $id_user
	 * @param string $token   Plaintext token
	 * @return int            New id_bot (lastInsertId)
	 */
	private function setAdvanceRecord(int $id_user, string $token): int
	{
		$this->objDatabase->Query(
			"INSERT INTO {$this->tableBots} (id_user, token, token_hash, date_time_created)
			VALUES (:id_user, :token, :token_hash, :date_time_created)",
			[
				'id_user'           => $id_user,
				'token'             => $this->encryptToken($token),
				'token_hash'        => hash('sha256', $token),
				'date_time_created' => date('Y-m-d H:i:s'),
			],
			0, 0
		);

		return $this->objDatabase->lastInsertId();
	}

	// создаем предварительную запись для получения id_bot (автоинкремент)
	private function deleteBotRecord(
		$id_bot
	) {
		$query = "
				DELETE
				FROM {$this->tableBots}
				WHERE id_bot = :id_bot 
		";

		// массив с переменными
		$params = 	[
			'id_bot' => $id_bot
		];

		// Выполняем
		$this->objDatabase->Query($query, $params, 0, 0);
	}

	// обновляем запись 
	private function UpdateIdBotRecord(
		$id_bot,			// id_bot
		$bot_name_user,		// bot_name_user
		$bot_name_tg, 		// bot_name_tg
		$webhook_link,		// webhook_link ссылка на вебхук 
		$webhook_Info,		// webhook_Info информация о вебхуке 
		$bot_info			// bot_info информация о боте
	) {
		// Преобразуем в JSON
		$webhook_Info = json_encode($webhook_Info, JSON_UNESCAPED_UNICODE);
		// Преобразуем в JSON
		$bot_info = json_encode($bot_info, JSON_UNESCAPED_UNICODE);

		// запрос в бд
		$query = "
					UPDATE 
						{$this->tableBots}
					SET 
										 
						bot_name_tg = :bot_name_tg,
						bot_name_user = :bot_name_user,
						status = :status, 
						status_delete = :status_delete, 
						webhook_link = :webhook_link, 
						webhook_Info = :webhook_Info, 
						bot_info = :bot_info   
					WHERE
						id_bot  = :id_bot  	
				";

		// массив с переменными
		$params = 	[
			'bot_name_tg' => $bot_name_tg,
			'bot_name_user' => $bot_name_user,
			'status' => 'Подключен',
			'status_delete' => 0,
			'id_bot'  => $id_bot,
			'webhook_link'  => $webhook_link,
			'webhook_Info'  => $webhook_Info,
			'bot_info'  => $bot_info
		];

		// Выполняем
		$this->objDatabase->Query($query, $params, 0, 0);
	}

	/**
	 * Create a new bot: validate, check uniqueness, register webhook, persist metadata.
	 *
	 * @param int    $id_user
	 * @param string $token   Plaintext token from user input
	 */
	public function CreateBot(int $id_user, string $token): void
	{
		if (empty($id_user)) {
			echo 'Критическая ошибка сайта, у пользователя нет id!<br>';
			return;
		}

		// Validates format + checks uniqueness + fires toast on failure
		if ($this->checkBot($id_user, $token, 0, 0)) {
			return;
		}

		$id_bot = $this->setAdvanceRecord($id_user, $token);

		if (!$id_bot) {
			$this->objToasts->insertToast($id_user, 'Ошибка при создании записи бота.', 'danger');
			return;
		}

		$response = $this->objTGbot->setWebhook($token, $id_bot, $this->getWebhookSecret($id_bot));

		if ($response === true) {
			$webhook_Info = $this->objTGbot->getWebhookInfo($token);
			$bot_info     = $this->objTGbot->getMe($token);

			if (!empty($bot_info)) {
				$this->UpdateIdBotRecord(
					$id_bot,
					$bot_info['first_name'],
					$bot_info['username'],
					'https://api.telegram.org/bot' . $token . '/setWebhook?url=' . $this->objTGbot->indexUrl . '?id=' . $id_bot,
					$webhook_Info,
					$bot_info
				);
				$this->objToasts->insertToast($id_user, "Бот {$bot_info['username']} успешно подключен!", 'success');
			} else {
				$this->deleteBotRecord($id_bot);
				$this->objTGbot->deleteWebhook($token);
				$this->objToasts->insertToast($id_user, 'Ошибка: не удалось получить информацию о боте. Токен может быть недействителен.', 'warning');
			}
		} else {
			$this->deleteBotRecord($id_bot);
			$this->objToasts->insertToast($id_user, 'Критическая ошибка: не удалось подключить бота. Проверьте токен.', 'danger');
		}
	}

	// УДАЛИТЬ ИЛИ ВОССТАНОВИТЬ Bot пользователя на сайте
	public function DeleteOrRestoreBot(
		$id_user,				// id пользователя на сайте
		$id_bot,				// id_bot
		$bot_name_tg,			// bot_name_tg
		$status_delete,			// status_delete статус удаления бота (если 1, то бот отключается и перемещается в корзину)	
		$status					// status статус 'Удален' 'Восстановлен'	
	) {
		// a bot of another account: nothing is read or changed
		if (!$this->botBelongsToUser($id_user, $id_bot)) return;

		// сначала получим токен по id_bot
		// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
		$token = $this->getTokenByIdBot(
			$id_bot,	//id бота в бд 
			0			// 0 те которые действующие
		);

		// проверим, не пустой ли ркзультат запроса 
		// если он yt пустой, то значит бот с таким же токеном есть, идем дальше 
		if (!empty($token)) {
			// определяем удалять нужно бот или восстанавливать 
			// удалять 
			if ($status_delete == 1) {
				// прежде чем удалить бот нужно отключить вебхук 
				// выполнить удаление вебхука 
				$response = $this->objTGbot->deleteWebhook($token);

				// обновляем статусы 
				// запрос в бд
				$query = "
							UPDATE 
								{$this->tableBots}
							SET
								status_delete = :status_delete,
								status = :status
							WHERE
								id_user = :id_user
							AND
								id_bot = :id_bot 
							";

				// массив с переменными
				$params = 	[
					'id_user' => $id_user,
					'id_bot' => $id_bot,
					'status_delete' => $status_delete,
					'status' => $status
				];

				// Выполняем
				$this->objDatabase->Query($query, $params, 0, 0);

				// бот в корзине: отвязываем от него ВСЕ его сценарии (статус «Не связан»), останавливаем триггеры
				// (это делает linkScenariotoBot) и удаляем данные репортеров. После восстановления бота
				// сценарий нужно подключить заново — индексы репортеров пересоберутся при привязке.
				foreach ($this->objScenarios->getIdsScenarioByIdBot($id_bot) as $id_scenario) {
					$this->objScenarios->linkScenariotoBot('disconnect', $id_scenario);
					$this->objScenarios->purgeReports($id_scenario);
				}

				// проверяем информацию о вебхуке 
				$getWebhookInfo = $this->objTGbot->getWebhookInfo($token);

				// если вебхук удален, то выводим сообщение 
				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Бот $bot_name_tg успешно перемещен в корзину!",			// текст самого сообщение
					'success'		// 	тип (предупреждение, объявление и т.п.)	
				);
			}
		} else {
			// бот с таким токеном не найден 
			$this->objToasts->insertToast(
				$id_user,		// id пользователя на сайте 
				"Бот $bot_name_tg не найден!",			// текст самого сообщение
				'warning'		// 	тип (предупреждение, объявление и т.п.)	
			);
		}

		// восстанавливать 
		if ($status_delete == 0) {

			// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
			$token = $this->getTokenByIdBot(
				$id_bot,	//id бота в бд 
				0			// 0 те которые действующие
			);

			// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
			$checkBot = $this->checkBot(
				$id_user,		// id_user id пользователя на сайте
				$token,     	// token Токен бота, должен быть уникальным
				0,				// status_delete состояние бота (удаленные боты = 1, действующие = 0) 
				false    	// ViewAll Параметр для отладки: 1 — показать отладку, 0 — скрыть		
			);

			// проверим, не пустой ли результат запроса checkBot
			// если он пустой, то значит бота с таким token среди списка действующих ботов нет, значит можно попробовать восстановить бот 
			if (!$checkBot) {
				// если нет, то восстанавливаем бот, но не подключаем	
				// запрос в бд
				$query = "
								UPDATE 
									{$this->tableBots}
								SET
									status_delete = :status_delete,
									status = :status
								WHERE
									id_user = :id_user
								AND
									id_bot = :id_bot 
								";

				// массив с переменными
				$params = 	[
					'id_user' => $id_user,
					'id_bot' => $id_bot,
					'status_delete' => $status_delete,
					'status' => $status
				];

				// Выполняем
				$this->objDatabase->Query($query, $params, 0, 0);

				// выводим 
				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Бот $bot_name_tg успешно восстановлен!",			// текст самого сообщение
					'success'		// 	тип (предупреждение, объявление и т.п.)	
				);
			} else {

				// если есть, то не восстанавливаем а говорим о том, что бот с таким токеном уже есть в списке ботов // фиксируем состояние 	
				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Бот $bot_name_tg с таким токеном уже есть!",			// текст самого сообщение
					'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);
			}
		}
	}

	// проверить есть ли вообще удаленные боты 
	public function checkDeleteBots(
		$id_user,			// id пользователя на сайте 
		$status_delete		// status_delete статус удаления бота (если 1, то бот отключается и перемещается в корзину)	
	) {
		// запрос в бд
		$query = "
					SELECT 
						* 
					FROM 
						{$this->tableBots}  
					WHERE 
						id_user = :id_user
					AND	
						status_delete = :status_delete 
					";
		// массив с переменными
		$params = 	[
			'id_user' => $id_user,
			'status_delete' => $status_delete
		];

		// получаем данные о bots
		$resbots = $this->objDatabase->Query($query, $params, 1, 1);

		return $resbots;
	}

	// ПОДКЛЮЧИТЬ бот 
	public function playBot(
		$id_user,		// id пользователя на сайте
		$id_bot,		// id_bot
		$bot_name_tg	// bot_name_tg 
	) {
		// a bot of another account: nothing is read or changed
		if (!$this->botBelongsToUser($id_user, $id_bot)) return;

		// получить token по id_bot
		// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
		$token = $this->getTokenByIdBot(
			$id_bot,	//id бота в бд 
			0			// 0 те которые действующие
		);

		// проверим, не пустой ли ркзультат запроса 
		// если он пустой, то значит бота с таким же токеном нет 
		if (!empty($token)) {
			// подключаем бот 
			$response = $this->objTGbot->setWebhook(
				$token, 	// токен
				$id_bot, 		// id_bot в БД
				$this->getWebhookSecret($id_bot)	// secret_token, checked by botIndex.php
			);

			// проверяем информацию о вебхуке 
			$getWebhookInfo = $this->objTGbot->getWebhookInfo($token);

			// делаем проверку 
			if ($response) {
				// обновляем статус бота в бд 
				// запрос в бд
				$query = "
							UPDATE 
								{$this->tableBots}
							SET 
								status = :status
							WHERE 
								id_bot = :id_bot 
							";

				// массив с переменными
				$params = 	[
					'id_bot' => $id_bot,
					'status' => 'Подключен'
				];

				// Выполняем
				$this->objDatabase->Query($query, $params, 0, 0);

				// the bot runs again: reminders cancelled when it was stopped wake up (fired memory is kept)
				if ($this->objTriggerQueue && $this->objScenarios) {
					foreach ((array)$this->objScenarios->getIdsScenarioByIdBot($id_bot) as $id_scenario) {
						$this->objTriggerQueue->reactivate((int)$id_scenario);
					}
				}

				// фиксируем состояние
				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте
					"Бот $bot_name_tg успешно подключен!",			// текст самого сообщение
					'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);
			} else {
				// Не удалось подключить бот
				// фиксируем состояние 	
				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Не удалось подключить бот $bot_name_tg!",			// текст самого сообщение
					'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);
			}
		} else {
			// фиксируем состояние 	
			$this->objToasts->insertToast(
				$id_user,		// id пользователя на сайте 
				"Бот с таким токеном не найден!",			// текст самого сообщение
				'warning'		// 	тип (предупреждение, объявление и т.п.)	
			);

			// Возвращаем false — дальше выполнять нечего
			return false;
		}
	}

	// УСТАНОВИТЬ ЧАСОВОЙ ПОЯС БОТА 
	public function setTimeZoneIntoBotsTable(
		$id_user,		// id пользователя на сайте
		$id_bot,		// id_bot 
		$timezones_bot 	// timezones_bot 					 
	) {
		// проверим переменные
		if ($id_user != '' && $id_bot != '' && $timezones_bot != '') {

			// запрос в бд
			$query = "
						UPDATE 
							{$this->tableBots}
						SET 
							timezone = :timezone
						WHERE 
							id_bot = :id_bot 
						AND
							id_user = :id_user  
							
			";

			// массив с переменными
			$params = 	[
				'id_bot' => $id_bot,
				'timezone' => $timezones_bot,
				'id_user' => $id_user
			];

			// Выполняем
			$this->objDatabase->Query($query, $params, 0, 0);

			// absolute-trigger anchors are shown in the bot's timezone: recalculate the bot's reminders
			TimezoneHelper::forgetBotTimezone($id_bot);
			if ($this->objTriggerQueue) {
				$this->objTriggerQueue->markBotDirty($id_bot);
			}
		}
	}

	/**
	 * Per-bot webhook secret, derived (not stored): HMAC-SHA256 of id_bot with tokens.webhookSecretKey.
	 * 64 hex chars, within Telegram's secret_token limits (1-256, A-Z a-z 0-9 _ -).
	 * Returns '' when the key is not configured (read without getFromConfig(), which would throw).
	 *
	 * @param int $id_bot
	 * @return string
	 */
	public function getWebhookSecret($id_bot)
	{
		$key = (string)($this->config['tokens']['webhookSecretKey'] ?? '');
		if ($key === '') return '';

		return hash_hmac('sha256', (string)(int)$id_bot, $key);
	}

	// принадлежит ли бот пользователю (id_bot приходит из формы, поэтому проверяется перед любым действием)
	public function botBelongsToUser($id_user, $id_bot): bool
	{
		if (empty($id_user) || empty($id_bot)) return false;

		return !empty($this->objDatabase->Query(
			"SELECT id_bot FROM {$this->tableBots} WHERE id_bot = :id_bot AND id_user = :id_user",
			['id_bot' => $id_bot, 'id_user' => $id_user],
			0, 1
		));
	}

	// получить токен по id_bot
	public function getTokenByIdBot($id_bot, $status_delete)
	{
		$res = $this->objDatabase->Query(
			"SELECT token FROM {$this->tableBots}
			WHERE id_bot = :id_bot AND status_delete = :status_delete",
			['id_bot' => $id_bot, 'status_delete' => $status_delete],
			0, 1
		);

		if (empty($res['token'])) return '';

		return $this->decryptToken($res['token']);
	}

	// ОТКЛЮЧИТЬ бот 
	public function stopBot(
		$id_user,					// id пользователя на сайте
		$id_bot,					// id_bot 
		$bot_name_tg
	) {
		// a bot of another account: nothing is read or changed
		if (!$this->botBelongsToUser($id_user, $id_bot)) return;

		// получить token по id_bot
		// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
		$token = $this->getTokenByIdBot(
			$id_bot,	//id бота в бд 
			0			// 0 те которые действующие
		);

		// если токен есть 
		if ($token != '') {
			// выполнить удаление вебхука 
			$response = $this->objTGbot->deleteWebhook($token);

			// если бот успешно отключен 
			if ($response) {
				// обновляем статус бота в бд 
				// запрос в бд
				$query = "
							UPDATE 
								{$this->tableBots}
							SET 
								status = :status
							WHERE 
								id_bot = :id_bot 
				";

				// массив с переменными
				$params = 	[
					'id_bot' => $id_bot,
					'status' => 'Отключен'
				];

				// Выполняем
				$this->objDatabase->Query($query, $params, 0, 0);

				// останавливаем триггеры сценариев бота (репортеры на паузе — кроны пропускают неактивных ботов)
				$id_scenario = $this->objScenarios->getIdScenarioByIdBot($id_bot);
				if ($id_scenario) {
					$this->objScenarios->stopTriggers((int)$id_scenario);
				}

				// возвращаем сообщение что бот успешно отключен  			 	
				$this->objToasts->insertToast(
					$id_user,					// id пользователя на сайте 
					"Бот $bot_name_tg успешно отключен!",			// текст самого сообщение
					'success'					// 	тип (предупреждение, объявление и т.п.)	
				);

				$response = $this->objTGbot->getWebhookInfo($token);
			} else {
				// Не удалось отключить бот!
				// возвращаем сообщение что е удалось отключить бот			 	
				$this->objToasts->insertToast(
					$id_user,					// id пользователя на сайте 
					"Не удалось отключить бот $bot_name_tg!",			// текст самого сообщение
					'warning'					// 	тип (предупреждение, объявление и т.п.)	
				);
			}
		} else {
			// возвращаем ошибку что токен в бд не найден 			 	
			$this->objToasts->insertToast(
				$id_user,					// id пользователя на сайте 
				"Токен в бд не найден!",			// текст самого сообщение
				'warning'					// 	тип (предупреждение, объявление и т.п.)	
			);
		}
	}

	// ОБНОВИТЬ ИМЯ И НАЗВАНИЕ Bot пользователя на сайте 
	public function refreshBot(
		$id_user,				// id_user id пользователя на сайте
		$id_bot,				// id_bot 
		$bot_name_tg, 			// bot_name_tg 
		$updateNameBot,			// 1 обновлять, 0 не надо обновлять (важно при удалении бота)
		$ViewToast				// 1 показывать, 0 нет (показывать уведомление об успешном обновлении или нет), важно при подключении, создании  
	) {
		// a bot of another account: nothing is read or changed
		if (!$this->botBelongsToUser($id_user, $id_bot)) return;

		// получить token по id_bot
		$token = $this->getTokenByIdBot(
			$id_bot,	//id бота в бд 
			0			// 0 те которые действующие
		);

		// если подключился, то тогда сразу получаем имя бота в ТГ
		$bot_info = $this->objTGbot->getMe($token);

		// сделаем проверку есть ли массив bot_info вообще 
		// если имя бота удалось получить, то создаем новую запись о боте в БД 
		if (!empty($bot_info)) {
			// если нужно обновить имя и название бота 
			if ($updateNameBot == 1) {
				// получаем название бота (его заголовок)
				$bot_name_user = $bot_info['first_name'];
				// получаем имя самого бота в ТГ 
				$bot_name_tg   = $bot_info['username'];
				// получим информацию о вебхуке webhook_Info
				$webhook_Info = $this->objTGbot->getWebhookInfo($token);

				// Преобразуем в JSON
				$webhook_Info = json_encode($webhook_Info, JSON_UNESCAPED_UNICODE);
				// Преобразуем в JSON
				$bot_info = json_encode($bot_info, JSON_UNESCAPED_UNICODE);

				// запрос в бд
				$query = "
							UPDATE  
								{$this->tableBots}
							SET	
								bot_name_tg = :bot_name_tg,
								bot_name_user = :bot_name_user,
								bot_info = :bot_info,
								webhook_Info = :webhook_Info  
							WHERE 
								id_bot = :id_bot 			 
				";

				// массив с переменными
				$params = 	[
					'id_bot' => $id_bot,
					'bot_name_tg' => $bot_name_tg,
					'bot_name_user' => $bot_name_user,
					'bot_info' => $bot_info,
					'webhook_Info' => $webhook_Info
				];

				// Выполняем
				$this->objDatabase->Query($query, $params, 0, 0);
			}

			// если нужно обновить имя и название бота 
			if ($updateNameBot == 0) {
				// получим информацию о вебхуке webhook_Info
				$webhook_Info = $this->objTGbot->getWebhookInfo($token);
				// Преобразуем в JSON
				$webhook_Info = json_encode($webhook_Info, JSON_UNESCAPED_UNICODE);
				// Преобразуем в JSON
				$bot_info = json_encode($bot_info, JSON_UNESCAPED_UNICODE);

				// запрос в бд
				$query = "
							UPDATE  
								{$this->tableBots}
							SET	 
								bot_info = :bot_info,
								webhook_Info = :webhook_Info  
							WHERE 
								id_bot = :id_bot 			 
				";

				// массив с переменными
				$params = 	[
					'id_bot' => $id_bot,
					'bot_info' => $bot_info,
					'webhook_Info' => $webhook_Info
				];

				// Выполняем
				$this->objDatabase->Query($query, $params, 0, 0);
			}

			// есди надо выводить $ViewToast ==1 
			if ($ViewToast == 1) {
				// выводим сообщение об обновлении  
				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Бот $bot_name_tg успешно обновлен!",			// текст самого сообщение
					'success'		// 	тип (предупреждение, объявление и т.п.)	
				);
			}
		} else {
			// если имя бота не удалось получить, то возвращаем ошибку 
			// массив botInfo вообще пустой 
			// фиксируем ошибку 
			// есди надо выводить $ViewToast ==1 
			if ($ViewToast == 1) {
				$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Не удалось обновить имя бота!",			// текст самого сообщение
					'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);
			}

			// Возвращаем false — дальше выполнять нечего
			return false;
		}
	}

	/**
	 * Encrypt a plaintext bot token using AES-256-CBC.
	 * Stores random IV prepended to ciphertext, base64-encoded.
	 * Format: enc::<base64(iv.ciphertext)>
	 *
	 * @param string $token Plaintext token
	 * @return string Encrypted token string
	 */
	public function encryptToken(string $token): string
	{
		$key = hex2bin($this->getFromConfig('tokens.botTokenEncryptionKey'));
		$iv  = random_bytes(16); // Random IV — different every call
		$ciphertext = openssl_encrypt($token, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
		return 'enc::' . base64_encode($iv . $ciphertext);
	}

	/**
	 * Decrypt a stored token. Handles three formats transparently:
	 *   enc::<base64>  — encrypted (new format)
	 *   env::<name>    — read from environment variable (dev/test scaffolding)
	 *   plain string   — legacy unencrypted (backward compat, migration not yet run)
	 *
	 * @param string $stored Value from DB token column
	 * @return string Plaintext token
	 */
	private function decryptToken(string $stored): string
	{
		if (strpos($stored, 'enc::') === 0) {
			$key     = hex2bin($this->getFromConfig('tokens.botTokenEncryptionKey'));
			$decoded = base64_decode(substr($stored, 5));
			$iv      = substr($decoded, 0, 16);
			$ciphertext = substr($decoded, 16);
			return openssl_decrypt($ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
		}

		if (strpos($stored, 'env::') === 0) {
			return getenv(substr($stored, 5)) ?: '';
		}

		// Legacy plaintext — backward compat until migration runs
		return $stored;
	}

	/**
	 * Mask a plaintext token for display.
	 * Shows numeric ID and first 3 + last 3 chars of the secret part.
	 * e.g. 7821696011:AAEXpbXAOBhgNVtXWReLYRt3lAW8ak4xEdc → 7821696011:AAE***Edc
	 *
	 * @param string $token Plaintext token
	 * @return string Masked token safe for display
	 */
	public function maskToken(string $token): string
	{
		$parts = explode(':', $token, 2);
		if (count($parts) !== 2 || strlen($parts[1]) < 7) {
			return '***'; // Malformed — show nothing useful
		}
		$secret = $parts[1];
		return $parts[0] . ':' . substr($secret, 0, 3) . '***' . substr($secret, -3);
	}

}
