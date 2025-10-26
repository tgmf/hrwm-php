<?
/*
Bots.php

*/
 
class Bots extends Base
{
	public $objToasts; // объект для уведомлений
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tablebots = $this->getFromConfig('tables.bots'); 
		
		// определяем редирект на котроллер profile из конфига 
		$this->URLbots = $this->getFromConfig('redirects.bots_controller_redirect_url');  
		 
    } 

	// получаем доступ к объекту objToasts класса Toasts
	public function getobjToasts(Toasts $objToasts)
	{
		// если объект класса Toasts пуст
		if (!$objToasts) 
		{
			// выводим ошибку 
			echo 'Объекту класса Bots передан пустой объект objToasts класса Toasts!';
		} 
		else 
		{
			// если нет, то определяем объект 
			//echo 'Передан объект Toasts в Bots<br>'; // для отладки
			$this->objToasts = $objToasts;
		}
	}
 

	// получаем доступ к объекту objTGbot класса TGbot
	public function getobjTGbot(TGbot $objTGbot)
	{
		// если объект класса Toasts пуст
		if (!$objTGbot) 
		{
			// выводим ошибку 
			echo 'Объекту класса Bots передан пустой объект objTGbot класса TGbot!';
		} 
		else 
		{
			// если нет, то определяем объект 
			//echo 'Передан объект TGbot в Bots<br>'; // для отладки
			$this->objTGbot = $objTGbot;
		}
	}
  
		// получить масиив с данными о пользователе (клиенте сайта) по id_user 
	public function getBots(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		$status_delete,		// статус 1 - бот в корзине, статус 0 бот в списке ботов 
		$ViewAll		// 1 показать, 0 не показывать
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
						{$this->tablebots}  
					WHERE 
						id_user = :id_user
					AND	
						status_delete = :status_delete
					ORDER BY 
						{$this->tablebots}.id_bot 
					DESC	
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user,
								'status_delete' => $status_delete
							];
					 
			// получаем данные о bots
			$resbots = $this -> objDatabase -> Query($query, $params, 1, 1);	

			// проверяем есть ли что в массиве вообще 
			if( !empty($resbots) )
			{
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					print_r($resbots); 
					echo '<br><br>'; 
				}
	
				// возвращаем ошибку
				return $resbots;				
			}
			else
			{	
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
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
		}
		else
		{	
			// Отладка если надо показать 
			if( $ViewAll == 1 )
			{
				echo '<b>Ошибка! id_user пуст! (в сессии нет данных)</b><br><br>';
			}
			
			// возвращаем ошибку 
			return false;
		} 
	}	



		// получить масиив с данными по id_bot
	public function getAllAboutBot(
		$id_bot		// id_bot на сайте   
	)
	{ 
		// проверка id_bot 
		if( $id_bot != '' )
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablebots}  
					WHERE 
						id_bot = :id_bot 
					";
			// массив с переменными
			$params = 	[ 'id_bot' => $id_bot];
					 
			// получаем данные о bots
			$resbots = $this -> objDatabase -> Query($query, $params, 1, 1);	

			// проверяем есть ли что в массиве вообще 
			if( !empty($resbots) )
			{  
				// возвращаем ошибку
				return $resbots;				
			}
			else
			{	  
				// возвращаем ошибку 
				return false; 
			}						
		}
		else
		{	  
			// возвращаем ошибку 
			return false;
		} 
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
	)
	{
		// проверяем id_user 
		if( $id_user !='' && isset($id_user) )
		{
			// проверяем token 
			if(preg_match('/^\d{6,10}:[A-Za-z0-9_-]{35,}$/', $token))
			{
				//echo 'Токен корректный!<br>';
				
					// Если все параметры переданы корректно — переходим к проверке в базе данных
					// SQL-запрос: ищем бота с такими же данными (id_user, token и bot_name_tg)
					
					// сначала проверяем есть ли такой бот по токену 
					$query = "
						SELECT 
							* 
						FROM 
							{$this->tablebots}  -- подставляем имя таблицы с ботами
						WHERE 
							token = :token             -- фильтр по токену бота
						AND 
							status_delete = :status_delete
					";

					// Параметры для подстановки в SQL-запрос (вместо :token и т.д.)
					$params = [ 
						'token' => $token,
						'status_delete' => $status_delete
					];

					// Выполняем запрос к базе данных и получаем результат
					$checkBottoken = $this->objDatabase->Query($query, $params, 1, 1);        
					
					//если нужно показать массив 
					if($ViewAll == 1)
					{
						echo '<pre>';
						print_r($checkBottoken);
						echo '<pre>';
					}
					
					// 
					
					// если по token не нашлось бота, то 
					if( empty($checkBottoken) )
					{
						// Возвращаем результат (либо false, либо массив с данными о боте)
						return false; 			
					}
					// если же checkBot не пустой, значит уже есть бот, есть с таким токеном, значит нужно вернуть ошибку создания бота 
					else
					{
						// получим название бота с таким же токеном 
						$bot_name_tg = $checkBottoken[0]['bot_name_tg'];
						
						// фиксируем состояние 	
						$this->objToasts->insertToast(
							$id_user,		// id пользователя на сайте 
							"Бот $bot_name_tg с таким токеном уже есть!",			// текст самого сообщение
							'warning'		// 	тип (предупреждение, объявление и т.п.)	
						);
						
						return $checkBottoken;
						  				
					} 
					
			}
			else 
			{
				// фиксируем ошибку 
				$this->objToasts->insertToast(
								$id_user,		// id пользователя на сайте 
								"Ошибка подключения: неверный формат токена Telegram-бота!",			// текст самого сообщение
								'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);		
				return false;			
			}
		}
		else
		{
			echo 'Критическая ошибка сайта, у пользователя нет id!<br>'; 
			return false;
		}
	}


	// создаем предварительную запись для получения id_bot (автоинкремент)
	private function setAdvanceRecord(
			$id_user,				// id_user id пользователя на сайте
			$token					// token токен бота  	 
	)
	{
		
		// сначала создаем новую пустую запись в БД чтобы получить Id_bot который автоинкремент.  
		$query = "
				INSERT INTO 
					{$this->tablebots}
												(  
												id_user, 
												token, 
												date_time_created
												) 
								VALUES 
												( 
												:id_user, 
												:token,  
												:date_time_created
												) 			 
										";
										
		// массив с переменными
		$params = 	[ 
						'id_user' => $id_user,
						'token' => $token,
						'date_time_created' => date('Y-m-d H:i:s')
					];
										 
		// Выполняем
		$this -> objDatabase -> Query($query, $params , 0, 0);			
	}	
	
	// создаем предварительную запись для получения id_bot (автоинкремент)
	private function getMaxIdBotRecord()
	{
		
		// сначала создаем новую пустую запись в БД чтобы получить Id_bot который автоинкремент.  
		$query = "
						SELECT *
						FROM {$this->tablebots}
						WHERE id_bot = (
							SELECT MAX(id_bot) FROM {$this->tablebots}
						)
		";

													
		// массив с переменными
		$params = 	[];
													 
		// Выполняем
		$res = $this -> objDatabase -> Query($query, $params , 1, 1);				
	
/* 		ECHO '<br>';
		print_r($res);
		ECHO '<br>'; */
	
		// получаем id_bot 
		$id_bot = $res[0]['id_bot'];
		
		// возвращаем id_bot
		return $id_bot;
	}		
	
	// создаем предварительную запись для получения id_bot (автоинкремент)
	private function deleteMaxIdBotRecord(
			$id_bot
	)
	{
		
		// сначала создаем новую пустую запись в БД чтобы получить Id_bot который автоинкремент.  
		$query = "
						DELETE
						FROM {$this->tablebots}
						WHERE id_bot = :id_bot 
		";

													
		// массив с переменными
		$params = 	[ 
						'id_bot' => $id_bot
					];
													 
		// Выполняем
		$this -> objDatabase -> Query($query, $params , 0, 0);	
	}		
	
	
	// обновляем запись 
	private function UpdateIdBotRecord(
			$id_bot,			// id_bot
			$bot_name_user,		// bot_name_user
			$bot_name_tg, 		// bot_name_tg
			$webhook_link,		// webhook_link ссылка на вебхук 
			$webhook_Info,		// webhook_Info информация о вебхуке 
			$bot_info			// bot_info информация о боте
	)
	{ 
			// Преобразуем в JSON
		$webhook_Info = json_encode($webhook_Info, JSON_UNESCAPED_UNICODE);
			// Преобразуем в JSON
		$bot_info = json_encode($bot_info, JSON_UNESCAPED_UNICODE);
	
		// запрос в бд
		$query = "
					UPDATE 
						{$this->tablebots}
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
		$this -> objDatabase -> Query($query, $params, 0, 0);	
	}		

	// создать Bot пользователя на сайте 
	/*
		ЛОГИКА МЕТОДА:
		1. ПОЛЬЗОВАТЕЛЬ ВВОДИТ ТОКЕН И НАЖИМЕТ ПОДКЛЮЧИТЬ. 
		2. МЕТОД ПОЛУЧАЕТ ОТ КЛИЕНТА ЕГО ID_USER, ТОКЕН ОТ БОТА И ПРОВЕРЯЕТ ИХ.
			ЕСЛИ ПЕРЕМЕННЫЕ НЕ ПРОШЛИ ПРОВЕРКУ, ТО ВЫВОДИМ СООБЩЕНИЕ И ВЫХОДИМ 
			ЕСЛИ ПРОВЕРКА ПРОЙДЕНА, ИДЕМ ДАЛЬШЕ 
			3. ЕСТЬ ЛИ УЖЕ У ЭТОГО ПОЛЬЗОВАТЕЛЯ БОТ С ТАКИМ ЖЕ ТОКЕНОМ В ДЕЙСТВУЮЩИХ БОТАХ? 
				ЕСЛИ ТАКОЙ ТОКЕН УЖЕ ЕСТЬ, ТО ВЫВОДИМ СООБЩЕНИЕ И ВЫХОДИМ, ТАК КАК ТОКЕН ДОЛЖЕН БЫТЬ УНИКАЛЬНЫМ И ОН УЖЕ ЕСТЬ 
				ЕСЛИ ТАКОГО ТОКЕНА НЕТ, ТО ИДЕМ ДАЛЬШЕ 
				4. СОЗДАЕМ ЗАПИСЬ С ТОКЕНОМ И ID_USER И ПОЛУЧАЕМ ID ЭТОЙ ЗАПИСИ - ЭТО И ЕСТЬ ID_BOT, КОТОРЫЙ ДАЛЕЕ БУДЕТ ИСПОЛЬЗОВАН ДЛЯ ФОРМИРОВАНИЯ ВЕБХУКА.
				5. СОЗДАЕМ ССЫЛКУ ВЕБХУКА И ДЕЛАЕМ ЗАПРОС НА ПОДКЛЮЧЕНИЯ. 
				6. ПОЛУЧАЕМ ОТВЕТ И ПРОВЕРЯЕМ ЕГО 
					ЕСЛИ ПОДКЛЮЧЕНИЕ НЕ УДАЛОСЬ УСТАНОВИТЬ, ТО 
						УДАЛЯЕМ ЗАПИСЬ ИЗ БД ПО ID_BOT, ТАК КАК ОНА УЖЕ НЕ НУЖНА ИЗ-ЗА НЕУДАЧНОЙ ПОПЫТКИ ПОДКЛЮЧЕНИЯ 
						ВОЗВРАЩАЕМ СООБЩЕНИЕ ОБ ОШИБКЕ И ВЫХОДИМ 
					ЕСЛИ ПОДКЛЮЧЕНИЕ УДАЛОСЬ УСТАНОВИТЬ, ТО 
						ДЕЛАЕМ ЗАПРОС ЧТОБЫ ПОЛУЧИТЬ ИНФОРМАЦИЮ О БОТЕ, ПОЛУЧАЕМ ЕГО ИМЯ И НАЗВАНИЕ 
							ЕСЛИ ЗАПРОС ВОЗВРАЩАЕТ ОШИБКУ, 
								ТО ФИКСИРУЕМ ЕЕ ЧТОБЫ ДАЛЕЕ ВЫВЕСТИ, НО НЕ ВЫХОДИМ 
								ВЫВОДИМ СООБЩЕНИЕ ОБ УСПЕШНОМ СОЕДИНЕНИИ НО С ОШИБКАМИ ПОЛУЧЕНИЯ ИМЕНИ И НАЗВАНИЯ БОТА 
							ЕСЛИ ЗАПРОС ВОЗВРАЩАЕТ ДАННЫЕ, ТО 
								ОБНОВЛЯЕМ ЭТИ ДАННЫЕ В ЗАПИСИ 
								ВЫВОДИМ СООБЩЕНИЕ ОБ УСПЕШНОМ СОЕДИНЕНИИ 

	*/
	public function CreateBot(
			$id_user,				// id_user id пользователя на сайте
			$token					// token токен бота  	
	)
	{
		
		// 2. МЕТОД ПОЛУЧАЕТ ОТ КЛИЕНТА ЕГО ID_USER, ТОКЕН ОТ БОТА И ПРОВЕРЯЕТ ИХ.
			// проверяем id_user 
		if( $id_user != '')
		{ 
			// проверяем токен 
			if(preg_match('/^\d{6,10}:[A-Za-z0-9_-]{35,}$/', $token))
			{
				// 3. ЕСТЬ ЛИ УЖЕ У ЭТОГО ПОЛЬЗОВАТЕЛЯ БОТ С ТАКИМ ЖЕ ТОКЕНОМ В ДЕЙСТВУЮЩИХ БОТАХ? 
					// проверим есть ли уже точно такой же бот у id_user по $token среди 
				$checkBot = $this -> checkBot(
						$id_user,		// id_user id пользователя на сайте
						$token,     	// token Токен бота, должен быть уникальным
						0,				// status_delete состояние бота (удаленные боты = 1, действующие = 0) 
						1    	// ViewAll Параметр для отладки: 1 — показать отладку, 0 — скрыть		
				); 
				
				ECHO $checkBot.'<br>';
				
				// ЕСЛИ ТАКОГО ТОКЕНА НЕТ, ТО ИДЕМ ДАЛЬШЕ 
					// если пусто, то значит бота с таким token нет, значит можно попробовать выполнить подключение 
				if( $checkBot == '' )
				{
					//echo '$checkBot === false<br>';
					
					// 4. СОЗДАЕМ ЗАПИСЬ С ТОКЕНОМ И ID_USER И ПОЛУЧАЕМ ID ЭТОЙ ЗАПИСИ - ЭТО И ЕСТЬ ID_BOT, КОТОРЫЙ ДАЛЕЕ БУДЕТ ИСПОЛЬЗОВАН ДЛЯ ФОРМИРОВАНИЯ ВЕБХУКА.
						// создаем предварительную запись для получения id_bot (автоинкремент)
					$this-> setAdvanceRecord(
							$id_user,				// id_user id пользователя на сайте
							$token					// token токен бота  	 
					);
					
					// далее мы получаем этот новый id_bot как самое наибольшее значение 
					$id_bot = $this-> getMaxIdBotRecord(); 
					echo 'Максимальное значение id_bot: '.$id_bot.'<br>';

					// 5. СОЗДАЕМ ССЫЛКУ ВЕБХУКА И ДЕЛАЕМ ЗАПРОС НА ПОДКЛЮЧЕНИЯ. 				  
						// далее мы его передаем объекту objTGbot методу setWebhook, чтобы он установил соедние по вебхуку и вернул ответ 
					$response = $this->objTGbot->setWebhook(
							$token, 	// токен 
							$id_bot 		// id_bot в БД
					);

					// 6. ПОЛУЧАЕМ ОТВЕТ И ПРОВЕРЯЕМ ЕГО 
					// ЕСЛИ ПОДКЛЮЧЕНИЕ НЕ УДАЛОСЬ УСТАНОВИТЬ, ТО 						
						// если не подключился, возвращаем ошибку подключения и выходим 
					// НОВАЯ, ИСПРАВЛЕННАЯ ВЕРСИЯ
					if ($response === true) {
						// УСПЕХ! Вебхук установлен. Получаем информацию о боте.
						
						// получим информацию о вебхуке webhook_Info
						$webhook_Info = $this->objTGbot->getWebhookInfo($token);
						
						// Получаем информацию о самом боте (имя, username)
						$bot_info = $this->objTGbot->getMe($token);
						
						if (!empty($bot_info)) {
							// Если информация о боте получена успешно
							$bot_name_user = $bot_info['first_name'];
							$bot_name_tg   = $bot_info['username'];
							$webhook_link = "https://api.telegram.org/bot$token/setWebhook?url=" . $this->objTGbot->indexUrl . "?id=$id_bot";

							// Обновляем нашу предварительную запись в БД всеми данными
							$this->UpdateIdBotRecord(
								$id_bot,
								$bot_name_user,
								$bot_name_tg,
								$webhook_link,
								$webhook_Info,
								$bot_info
							);

							$this->objToasts->insertToast(
								$id_user,
								"Бот $bot_name_tg успешно подключен!",
								'success'
							);
						} else {
							// Если вебхук установился, но getMe не сработал (редкая ошибка, но возможна)
							// Удаляем предварительную запись, чтобы не было "мусора"
							$this->deleteMaxIdBotRecord($id_bot);
							// И удаляем вебхук, раз уж пошло не так
							$this->objTGbot->deleteWebhook($token);
							
							$this->objToasts->insertToast(
								$id_user,
								"Ошибка: Не удалось получить информацию о боте после установки вебхука. Токен может быть недействителен.",
								'warning'
							);
						}
					} else {
						// ОШИБКА! Вебхук не установился.
						
						// Удаляем предварительную запись, которую мы создали
						$this->deleteMaxIdBotRecord($id_bot); 
						
						// Фиксируем ошибку для пользователя
						$this->objToasts->insertToast(
							$id_user,
							"Критическая ошибка: не удалось подключить бота. Проверьте правильность токена или свяжитесь с поддержкой.",
							'danger'
						);
					} 	 
				} 
			}
			else
			{
				// фиксируем ошибку 
				$this->objToasts->insertToast(
								$id_user,		// id пользователя на сайте 
								"Ошибка подключения: неверный формат токена Telegram-бота!",			// текст самого сообщение
								'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);					
			}
		}
		else
		{
			echo 'Критическая ошибка сайта, у пользователя нет id!<br>';
		}
	} 
	

	// УДАЛИТЬ ИЛИ ВОССТАНОВИТЬ Bot пользователя на сайте
	public function DeleteOrRestoreBot(
				$id_user,				// id пользователя на сайте
				$id_bot,				// id_bot
				$bot_name_tg,			// bot_name_tg
				$status_delete,			// status_delete статус удаления бота (если 1, то бот отключается и перемещается в корзину)	
				$status					// status статус 'Удален' 'Восстановлен'	
	)
	{
		// сначала получим токен по id_bot
		// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
		$token = $this -> getTokenByIdBot(
			$id_bot,	//id бота в бд 
			0			// 0 те которые действующие
		);
		
		echo $token;
		
		// проверим, не пустой ли ркзультат запроса 
		// если он yt пустой, то значит бот с таким же токеном есть, идем дальше 
		if( !empty($token) )
		{	
				// определяем удалять нужно бот или восстанавливать 
			// удалять 
			if( $status_delete == 1)
			{ 
				// прежде чем удалить бот нужно отключить вебхук 
				// выполнить удаление вебхука 
				$response = $this->objTGbot->deleteWebhook($token); 
				echo '<pre>';
				print_r($response);
				echo '<pre>';
				 
				// обновляем статусы 
				// запрос в бд
				$query = "
							UPDATE 
								{$this->tablebots}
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
				$this -> objDatabase -> Query($query, $params , 0, 0);

				// проверяем информацию о вебхуке 
				$getWebhookInfo = $this->objTGbot->getWebhookInfo($token);
				echo '<pre>';
				print_r($getWebhookInfo);
				echo '<pre>'; 
				
				// если вебхук удален, то выводим сообщение 
				$this->objToasts->insertToast(
								$id_user,		// id пользователя на сайте 
								"Бот $bot_name_tg успешно перемещен в корзину!",			// текст самого сообщение
								'success'		// 	тип (предупреждение, объявление и т.п.)	
				);	 
			}
			 
		}
		else
		{
			// бот с таким токеном не найден 
			$this->objToasts->insertToast(
					$id_user,		// id пользователя на сайте 
					"Бот $bot_name_tg не найден!",			// текст самого сообщение
					'warning'		// 	тип (предупреждение, объявление и т.п.)	
			);				
		}
		
		// восстанавливать 
		if( $status_delete == 0)
		{
				
				
				// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
				$token = $this -> getTokenByIdBot(
					$id_bot,	//id бота в бд 
					0			// 0 те которые действующие
				);	
				
				// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
				$checkBot = $this -> checkBot( 
						$token,     	// token Токен бота, должен быть уникальным
						0,				// status_delete состояние бота (удаленные боты = 1, действующие = 0) 
						$ViewAll    	// ViewAll Параметр для отладки: 1 — показать отладку, 0 — скрыть		
				);
				
				// echo $checkBot;
				
				// проверим, не пустой ли результат запроса checkBot
				// если он пустой, то значит бота с таким token среди списка действующих ботов нет, значит можно попробовать восстановить бот 
				if( $checkBot === 'false' || empty($checkBot) )
				{				
					// если нет, то восстанавливаем бот, но не подключаем	
					// запрос в бд
					$query = "
								UPDATE 
									{$this->tablebots}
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
					$this -> objDatabase -> Query($query, $params , 0, 0);	
					
					// выводим 
					$this->objToasts->insertToast(
									$id_user,		// id пользователя на сайте 
									"Бот $bot_name_tg успешно восстановлен!",			// текст самого сообщение
									'success'		// 	тип (предупреждение, объявление и т.п.)	
					);	
					
				}
				else
				{
					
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
	)
	{
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tablebots}  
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
			$resbots = $this -> objDatabase -> Query($query, $params, 1, 1);	

			return $resbots;	
	}

	// ПОДКЛЮЧИТЬ бот 
	public function playBot(
				$id_user,		// id пользователя на сайте
				$id_bot,		// id_bot
				$bot_name_tg,	// bot_name_tg 
				$indexUrl		// ссылка на обработчик 
	)
	{
				// получить token по id_bot
		// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
		$token = $this -> getTokenByIdBot(
			$id_bot,	//id бота в бд 
			0			// 0 те которые действующие
		);
		
		//echo $token;
		
		// проверим, не пустой ли ркзультат запроса 
		// если он пустой, то значит бота с таким же токеном нет 
		if( !empty($token) )
		{		 
				// подключаем бот 
			$response = $this->objTGbot->setWebhook(
					$token, 	// токен 
					$id_bot 		// id_bot в БД 
			);
			echo '<pre>';
			print_r($response);
			echo '<pre>'; 
			
			// проверяем информацию о вебхуке 
			$getWebhookInfo = $this->objTGbot->getWebhookInfo($token);
			echo '<pre>';
			print_r($getWebhookInfo);
			echo '<pre>'; 
			
			// делаем проверку 
			if($response)
			{
				// обновляем статус бота в бд 
				// запрос в бд
				$query = "
							UPDATE 
								{$this->tablebots}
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
				$this -> objDatabase -> Query($query, $params , 0, 0);	
				
				// фиксируем состояние 	
				$this->objToasts->insertToast(
						$id_user,		// id пользователя на сайте 
						"Бот $bot_name_tg успешно подключен!",			// текст самого сообщение
						'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);
				
			}
			else
			{
				// Не удалось подключить бот
				// фиксируем состояние 	
				$this->objToasts->insertToast(
						$id_user,		// id пользователя на сайте 
						"Не удалось подключить бот $bot_name_tg!",			// текст самого сообщение
						'warning'		// 	тип (предупреждение, объявление и т.п.)	
				);
			}
 
			
		}
		else
		{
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
	)
	{ 
		// проверим переменные
		if( $id_user != '' && $id_bot != '' && $timezones_bot != ''  )
		{ 
		
			// запрос в бд
			$query = "
								UPDATE 
									{$this->tablebots}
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
			$this -> objDatabase -> Query($query, $params , 0, 0);	
		}		
		
	}

	// получить токен по id_bot
	public function getTokenByIdBot(
			$id_bot,	//id бота в бд 
			$status_delete	// 0 те которые действующие
	)
	{
			// сначала проверяем есть ли такой бот по токену 
			$query = "
				SELECT 
					* 
				FROM 
					{$this->tablebots}  
				WHERE 
					id_bot = :id_bot             
				AND 
					status_delete = :status_delete
			";

			// Параметры для подстановки в SQL-запрос (вместо :id_bot и т.д.)
			$params = [ 
				'id_bot' => $id_bot,
				'status_delete' => $status_delete
			];

			// Выполняем запрос к базе данных и получаем результат
			// Аргументы: (SQL, параметры, вернуть 1 строку, как ассоциативный массив)
			$getTokenByIdBot = $this->objDatabase->Query($query, $params, 1, 1); 
			//print_r($getTokenByIdBot);
			$token = $getTokenByIdBot[0]['token'];
			//echo $token;
			return $token;
	}


	// ОТКЛЮЧИТЬ бот 
	public function stopBot(
				$id_user,					// id пользователя на сайте
				$id_bot,					// id_bot 
				$bot_name_tg
	)
	{
		echo $id_bot.'<br>'; 
		echo $id_user.'<br>'; 
		// получить token по id_bot
		// проверим есть ли уже точно такой же бот у id_user по $token и $bot_name_tg 
		$token = $this -> getTokenByIdBot(
			$id_bot,	//id бота в бд 
			0			// 0 те которые действующие
		);
		
		echo $token;
		  
		// если токен есть 
		if( $token != '')
		{ 
			// выполнить удаление вебхука 
			$response = $this->objTGbot->deleteWebhook($token); 
			echo '<pre>';
			print_r($response);
			echo '<pre>';
			
			// если бот успешно отключен 
			if($response)
			{
				// обновляем статус бота в бд 
				// запрос в бд
				$query = "
							UPDATE 
								{$this->tablebots}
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
				$this -> objDatabase -> Query($query, $params , 0, 0);					
				
				// возвращаем сообщение что бот успешно отключен  			 	
				$this->objToasts->insertToast(
					$id_user,					// id пользователя на сайте 
					"Бот $bot_name_tg успешно отключен!",			// текст самого сообщение
					'success'					// 	тип (предупреждение, объявление и т.п.)	
				);	
	
				$response = $this->objTGbot->getWebhookInfo($token);
				echo '<pre>';
				print_r($response);
				echo '<pre>';
			}
			else
			{
				// Не удалось отключить бот!
				// возвращаем сообщение что е удалось отключить бот			 	
				$this->objToasts->insertToast(
					$id_user,					// id пользователя на сайте 
					"Не удалось отключить бот $bot_name_tg!",			// текст самого сообщение
					'warning'					// 	тип (предупреждение, объявление и т.п.)	
				);
			}
			
		}
		else
		{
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
	)
	{
		 
		//echo $id_user.'<br>';;
		//echo $id_bot.'<br>';;
		//echo $bot_name_tg.'<br>';;
		
		// получить token по id_bot
		$token = $this -> getTokenByIdBot(
			$id_bot,	//id бота в бд 
			0			// 0 те которые действующие
		);
		
		//echo $token;		 
		 
		// если подключился, то тогда сразу получаем имя бота в ТГ
		$bot_info = $this->objTGbot->getMe($token);
		//print_r($bot_info);
				
		// сделаем проверку есть ли массив bot_info вообще 
		// если имя бота удалось получить, то создаем новую запись о боте в БД 
		if( !empty($bot_info))
		{
			// если нужно обновить имя и название бота 
			if( $updateNameBot == 1 )
			{
				// получаем название бота (его заголовок)
				$bot_name_user = $bot_info['first_name'];
				// получаем имя самого бота в ТГ 
				$bot_name_tg   = $bot_info['username'];
						
				// echo $bot_name_user.'<br>';
				// echo $bot_name_tg.'<br>';

				// получим информацию о вебхуке webhook_Info
				$webhook_Info = $this->objTGbot->getWebhookInfo($token); 
				
				// Преобразуем в JSON
				$webhook_Info = json_encode($webhook_Info, JSON_UNESCAPED_UNICODE);
				// Преобразуем в JSON
				$bot_info = json_encode($bot_info, JSON_UNESCAPED_UNICODE);
			
				// запрос в бд
				$query = "
									UPDATE  
										{$this->tablebots}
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
				$this -> objDatabase -> Query($query, $params , 0, 0);					
			}
			
			// если нужно обновить имя и название бота 
			if( $updateNameBot == 0 )
			{   
				// получим информацию о вебхуке webhook_Info
				$webhook_Info = $this->objTGbot->getWebhookInfo($token);  
				// Преобразуем в JSON
				$webhook_Info = json_encode($webhook_Info, JSON_UNESCAPED_UNICODE);
				// Преобразуем в JSON
				$bot_info = json_encode($bot_info, JSON_UNESCAPED_UNICODE);
			
				// запрос в бд
				$query = "
									UPDATE  
										{$this->tablebots}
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
				$this -> objDatabase -> Query($query, $params , 0, 0);					
			}			

			
			// есди надо выводить $ViewToast ==1 
			if( $ViewToast == 1)
			{
				// выводим сообщение об обновлении  
				$this->objToasts->insertToast(
						$id_user,		// id пользователя на сайте 
						"Бот $bot_name_tg успешно обновлен!",			// текст самого сообщение
						'success'		// 	тип (предупреждение, объявление и т.п.)	
				);					
			}

						
		}
		else
		{
			// если имя бота не удалось получить, то возвращаем ошибку 
			// массив botInfo вообще пустой 
			// фиксируем ошибку 
			// есди надо выводить $ViewToast ==1 
			if( $ViewToast == 1)
			{					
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
			
 



 

	
	
}	
	
	
	