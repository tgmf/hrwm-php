<?
/*
Scenarios.php

*/
 
class Scenarios extends Base
{
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tablescenarios = $this->getFromConfig('tables.scenarios'); 
		$this->fsmstates = $this->getFromConfig('tables.fsm_states'); 
		
		
		
		// определяем редирект на котроллер profile из конфига 
		$this->URLscenarios = $this->getFromConfig('redirects.scenarios_controller_redirect_url');  
		 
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
    $query = "SELECT * FROM {$this->tablescenarios} WHERE id_scenario = :id_scenario AND id_user = :id_user LIMIT 1";
    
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
						{$this->tablescenarios}  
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

    // >>>>> ГЛАВНОЕ ИСПРАВЛЕНИЕ ЗДЕСЬ <<<<<
    // Заменяем `id` на `id_scenario`, чтобы соответствовать твоей таблице.
    // Также используем переменную $this->tablescenarios из конструктора.
    $query = "
        SELECT 
            id_scenario as id, -- Выбираем id_scenario, но даем ему псевдоним 'id' для удобства
            name 
        FROM 
            {$this->tablescenarios}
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
			//echo 'id_scenario '.$id_scenario.'<br>';	
			//echo 'id_user '.$id_user.'<br>';
  
  

		// сначала установим по всем сценариям DeActive статус по пользователю 
		$query = "
								UPDATE 
									{$this->tablescenarios}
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
									{$this->tablescenarios}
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
 		//echo '<br><br>';
		//echo 'id_user: '.$id_user.'<br>';
		//echo 'status: '.$status.'<br>';
		//echo 'name: '.$name.'<br>'; 
		//echo 'name: '.$this->tablescenarios.'<br>'; 

		// проверяем переменные id_user id_bot status name, если они пустые, то мы не можем создать сценарий 
		if( $id_user != '' AND $status != '' AND $name != '' )
		{ 
			 
				// создаем новую запись в БД 
				$query = "
						INSERT INTO 
							{$this->tablescenarios}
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
			$id_scenario			// id_scenario 
	)
	{ 

		// проверяем переменные id_user id_scenario , если они пустые, то мы не можем создать сценарий 
		if( $id_user != '' AND $id_scenario )
		{ 
			// echo '<br><br>';
			// echo 'id_user: '.$id_user.'<br>';
			// echo 'id_scenario: '.$id_scenario.'<br>';

		/*
			ЛОГИКА 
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
						{$this->tablescenarios}  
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
							{$this->tablescenarios}
								(  
									id_user, 
									status, 
									name,
									id_bot,
									json_scenario,
									date_time_created
								) 
						VALUES 
								( 
									:id_user, 
									:status, 
									:name,  
									:id_bot,  
									:json_scenario,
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
			//echo 'id_scenario '.$id_scenario.'<br>';	
  
			// запрос в бд
			$query = "
						DELETE FROM 
							{$this->tablescenarios} 
						WHERE
							id_scenario  = :id_scenario  	
					";
											
			// массив с переменными
			$params = 	[    
							'id_scenario' => $id_scenario 
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);			
			
		}	
	
	}  
	
	// изменить сценарий 
	public function editScenario(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
	
	}  
	
	// блокировать сценарий 
	public function blockScenario(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{ 
	
	} 
	 
	
	// проверить сценарий 
	public function checkScenario(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot,		// бота 
			$chat_id		// chat_id подписчика 	
	)
	{
 
	} 
	 
	
	
	// получить боты сценария  
	public function getStatusScenario(
			$id_user,	// пользователя сайта (админ бота)
			$filt_status	// Active чтобы показать после фильтра 
	)
	{
		 		
 
	} 
	 	
	
	
	// установить статус сценария 
	public function setStatusScenario(
			$id_user,	// пользователя сайта (админ бота)
			$filt_status,	// Active чтобы показать после фильтра
			$id_bot		// id_bot
	)
	{
  	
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
						{$this->tablescenarios}  
					WHERE 
						id_user = :id_user 
					ORDER BY 
						{$this->tablescenarios}.date_time_created 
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
		// проверка 
		if( $id_bot !='' && $id_scenario !='' )
		{ 
			// echo 'id_bot '.$id_bot.'<br>';	
			// echo 'id_scenario '.$id_scenario.'<br>';	



			// запрос в бд
			$query = "
						UPDATE 
							{$this->tablescenarios}
						SET 
											 
							id_bot = :id_bot, 
							status = :status 
						WHERE
							id_scenario  = :id_scenario  	
					";
											
			// массив с переменными
			$params = 	[   
							'id_bot' => $id_bot,
							'status' => 'Подключен',
							'id_scenario' => $id_scenario 
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);			
			
		}

		// проверка 
		if( $id_bot === 'disconnect' && $id_scenario !='' )
		{ 
			// echo 'id_bot '.$id_bot.'<br>';	
			// echo 'id_scenario '.$id_scenario.'<br>';	



			// запрос в бд
			$query = "
						UPDATE 
							{$this->tablescenarios}
						SET 
											 
							id_bot = :id_bot, 
							status = :status 
						WHERE
							id_scenario  = :id_scenario  	
					";
											
			// массив с переменными
			$params = 	[   
							'id_bot' => $id_bot,
							'status' => 'Не связан',
							'id_scenario' => $id_scenario 
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);			
			
		}
		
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
			 //echo 'scenario_name '.$scenario_name.'<br>';	
			 //echo 'id_scenario '.$id_scenario.'<br>';	
			 //echo 'comment '.$comment.'<br>';	
			 
			// запрос в бд
			$query = "
						UPDATE 
							{$this->tablescenarios}
						SET  			 
							name = :name, 
							comment = :comment 
						WHERE
							id_scenario  = :id_scenario  	
					";
											
			// массив с переменными
			$params = 	[   
							'name' => $name,
							'comment' => $comment,
							'id_scenario' => $id_scenario 
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);				 
			 
			 
		}	
	}

	// НАСТРОЙКИ СЦЕНАРИЯ
	public function setSettingsScenario(
		$group_chat_id,          // group_chat_id
		$chat_ids,               // chat_ids
		$google_credentials,     // google_credentials (JSON text)
		$google_project_id,      // google_project_id
		$google_location,        // google_location
		$id_scenario             // id_scenario
	)
	{
		// проверка 
		if( $id_scenario != '')
		{ 
			// echo 'id_scenario '.$id_scenario.'<br>';	
			// echo 'chat_ids '.$chat_ids.'<br>';	
			// echo 'group_chat_id '.$group_chat_id.'<br>';	
			// echo 'google_credentials '.$google_credentials.'<br>';	
			// echo 'google_project_id '.$google_project_id.'<br>';	
			// echo 'google_location '.$google_location.'<br>';	
			
			// запрос в бд
			$query = "
						UPDATE 
							{$this->tablescenarios}
						SET  			 
							chat_ids = :chat_ids, 
							group_chat_id = :group_chat_id,
							google_credentials = :google_credentials,
							google_project_id = :google_project_id,
							google_location = :google_location
						WHERE
							id_scenario  = :id_scenario  	
					";
											
			// массив с переменными
			$params = [   
							'chat_ids' => $chat_ids,
							'group_chat_id' => $group_chat_id,
							'google_credentials' => $google_credentials,
							'google_project_id' => $google_project_id,
							'google_location' => $google_location,
							'id_scenario' => $id_scenario 
						];
											
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);				 
		}	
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
						{$this->tablescenarios}  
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
			$id_scenario = $res[0]['id_scenario'];
			
			// вернем 
			return 	$id_scenario;
		} 			
	}











	
}	
	