<?
/*
Tests.php

класс для работы с модулем ТЕСТЫ на сайте 

*/
 
class Tests extends Base
{ 
	
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tabletests = $this->getFromConfig('tables.tests'); 
		$this->tablebots = $this->getFromConfig('tables.bots');
		$this->tablescenarios = $this->getFromConfig('tables.scenarios');
		$this->tableTest = $this->getFromConfig('tables.test');
		
		// определяем редирект на котроллер profile из конфига 
		$this->URLtests = $this->getFromConfig('redirects.tests_controller_redirect_url');  
		 
    } 


    // ===================================================================
    // НОВЫЙ МЕТОД: Полностью удаляет все шаги для указанного теста.
    // Это нужно, чтобы при загрузке нового CSV-файла старые данные не мешались.
    // ===================================================================
 public function deleteAllStepsForTest($id_test, $id_user)
    {
        if (!empty($id_test) and !empty($id_user)) {
            $query = "
                DELETE FROM 
                    {$this->tableTest} 
                WHERE 
                    id_test = :id_test 
                    AND id_user = :id_user
            ";
            $params = array('id_test' => $id_test, 'id_user' => $id_user);
            $this->objDatabase->Query($query, $params, 0, 0);
        }
    }



  
    // ===================================================================
    // ИСПРАВЛЕННЫЙ МЕТОД: uploadTest, который принимает массив $vars.
    // ===================================================================
    public function uploadTest(
        $choice_status, $include_status, $id_test, $id_user, $id_scenario, $id_bot,
        $text, $message_text, $keyboard_json, $state_key, $next_state,
        $module_key, $next_module_id, $next_module_key, $type_text,
        $vars // <- Теперь он правильно принимает ОДИН массив $vars
    ) {
        // Формируем SQL-запрос на вставку.
        $query = "
            INSERT INTO {$this->tableTest} 
            (choice_status, include_status, id_test, id_user, keyboard_json, text, message_text, state_key, next_state, module_key, next_module_key, next_module_id, type_text, id_bot, id_scenario, var1, var2, var3, var4, var5, var6, var7, var8, var9, var10)
            VALUES 
            (:choice_status, :include_status, :id_test, :id_user, :keyboard_json, :text, :message_text, :state_key, :next_state, :module_key, :next_module_key, :next_module_id, :type_text, :id_bot, :id_scenario, :var1, :var2, :var3, :var4, :var5, :var6, :var7, :var8, :var9, :var10)";
        
        // Собираем основной массив параметров, которые всегда есть.
        $params = array(
            'choice_status' => $choice_status, 
            'include_status' => $include_status, 
            'id_test' => $id_test, 
            'id_user' => $id_user, 
            'keyboard_json' => $keyboard_json, 
            'text' => $text, 
            'message_text' => $message_text, 
            'state_key' => $state_key, 
            'next_state' => $next_state,
            'module_key' => $module_key, 
            'next_module_key' => $next_module_key, 
            'next_module_id' => $next_module_id, 
            'type_text' => $type_text, 
            'id_bot' => $id_bot, 
            'id_scenario' => $id_scenario
        );
        
        // Сливаем основной массив параметров с массивом $vars.
        // Это безопасно добавит в $params ключи 'var1', 'var2' и т.д. с их значениями.
        $params = array_merge($params, $vars);
        
        // Выполняем запрос и возвращаем ID созданной строки.
        // Добавляем `true` в конце, чтобы метод Query вернул lastInsertId.
        $this->objDatabase->Query($query, $params, 0, 0);
    }
 


		// УСТАНОВИТЬ ПРОХОДНОЙ БАЛЛ 
		public function setScoreSystem(
				$id_test, 		// id теста
				$score_config	// score_config
		)	
		{ 
			// Если id_test не передан или нет соответствующей конфигурации в score_config
			if (!$id_test || !isset($score_config[$id_test])) 
			{
				// Показываем сообщение об ошибке
				echo "❌ Ошибка: ID теста не найден или не передана конфигурация.";
				exit; // Завершаем выполнение скрипта
			}

			// Получаем конфигурацию конкретного теста по ID
			$config = $score_config[$id_test];

			// Определяем тип подсчёта баллов: none | percent | sum
			$type = isset($config['score_type']) ? $config['score_type'] : null;

			// Если выбрано "без оценки" (просто прохождение без ограничений)
			if ($type === 'none') 
			{
				// Выводим отладочную информацию
				echo "id_test: $id_test<br>";
				echo "✔️ Оценивание отключено.";

				// Сформируем массив с типом и значением, и закодируем его в JSON
				$score_system = json_encode([
					'type' => 'none',   // Тип оценки: "none" — без проходного балла
					'value' => 0        // Значение всегда 0, так как ничего считать не нужно
				], JSON_UNESCAPED_UNICODE); // флаг, чтобы сохранить русский текст читаемым

				// SQL-запрос на обновление таблицы тестов
				$query = "
					UPDATE 
						{$this->tabletests}  
					SET 
						score_system = :score_system 
					WHERE  
						id_test = :id_test
				";

				// Подготовка параметров для безопасной вставки в запрос (через привязку)
				$params = [ 		
					'score_system' => $score_system, 
					'id_test' => $id_test
				];

				// Выполняем запрос через объект базы данных
				$this->objDatabase->Query($query, $params, 0, 0);						
			}

			// Если выбран подсчёт по проценту правильных ответов
			elseif ($type === 'percent') 
			{
				// Получаем значение проходного процента, приводим к целому числу
				$percent = isset($config['pass_percent']) ? (int)$config['pass_percent'] : 0;
				echo "id_test: $id_test<br>";
				echo "✔️ Тип: процент. Проходной процент: $percent%";
				
				// Сформируем массив с типом и значением, и закодируем его в JSON
				$score_system = json_encode([
					'type' => 'percent',   // Тип оценки: "none" — без проходного балла
					'value' => $percent        // Значение всегда 0, так как ничего считать не нужно
				], JSON_UNESCAPED_UNICODE); // флаг, чтобы сохранить русский текст читаемым

				// SQL-запрос на обновление таблицы тестов
				$query = "
					UPDATE 
						{$this->tabletests}  
					SET 
						score_system = :score_system 
					WHERE  
						id_test = :id_test
				";

				// Подготовка параметров для безопасной вставки в запрос (через привязку)
				$params = [ 		
					'score_system' => $score_system, 
					'id_test' => $id_test
				];

				// Выполняем запрос через объект базы данных
				$this->objDatabase->Query($query, $params, 0, 0);				
				
			}

			// Если выбран подсчёт по сумме баллов за ответы
			elseif ($type === 'sum') 
			{
				// Получаем значение минимальной суммы баллов, приводим к целому числу
				$sum = isset($config['pass_score']) ? (int)$config['pass_score'] : 0;
				echo "id_test: $id_test<br>";
				echo "✔️ Тип: сумма баллов. Проходной балл: $sum";
				
				// Сформируем массив с типом и значением, и закодируем его в JSON
				$score_system = json_encode([
					'type' => 'sum',   // Тип оценки: "none" — без проходного балла
					'value' => $sum        // Значение всегда 0, так как ничего считать не нужно
				], JSON_UNESCAPED_UNICODE); // флаг, чтобы сохранить русский текст читаемым

				// SQL-запрос на обновление таблицы тестов
				$query = "
					UPDATE 
						{$this->tabletests}  
					SET 
						score_system = :score_system 
					WHERE  
						id_test = :id_test
				";

				// Подготовка параметров для безопасной вставки в запрос (через привязку)
				$params = [ 		
					'score_system' => $score_system, 
					'id_test' => $id_test
				];

				// Выполняем запрос через объект базы данных
				$this->objDatabase->Query($query, $params, 0, 0);					
				
				
			}

			// Если тип подсчёта не распознан
			else 
			{
				echo "❌ Неверный тип расчета!";
			}

			// Завершаем выполнение скрипта, чтобы не продолжать дальше
			//exit;
		
		}




// Этот метод должен находиться в вашем классе Tests.php
public function updateKeyboardJsonIds($id_test) 
{
    // Проверяем, передан ли ID теста
    if (empty($id_test)) {
        return; 
    }
    
    // 1. Получаем все только что загруженные шаги для этого теста
    $query = "SELECT id, keyboard_json FROM {$this->tableTest} WHERE id_test = :id_test";
    $params = array('id_test' => $id_test);
    $all_steps = $this->objDatabase->Query($query, $params, 1, 1);

    if (empty($all_steps)) {
        return;
    }

    // 2. Проходимся по каждому шагу
    foreach ($all_steps as $step) {    
        $step_id = $step['id'];
        $keyboard_json = $step['keyboard_json'];
        
        if (empty($keyboard_json)) {
            continue;
        }
        
        $keyboard = json_decode($keyboard_json, true);
        
        if (!isset($keyboard['inline_keyboard'])) {
            continue;
        }
        
        $is_changed = false;
        
        // 3. Проходимся по каждой кнопке
        foreach ($keyboard['inline_keyboard'] as &$button_row) {
            foreach ($button_row as &$button) {
                if (isset($button['callback_data'])) {
                    
                    // --- ИЗМЕНЕНИЕ ЗДЕСЬ ---
                    // ИЩЕМ НАШ НОВЫЙ ПЛЕЙСХОЛДЕР "id_block=_id_placeholder_"
                    if (strpos($button['callback_data'], 'id_block=_id_placeholder_') !== false) {
                        
                        // Заменяем его на реальный ID текущего шага
                        $button['callback_data'] = str_replace(
                            'id_block=_id_placeholder_', 
                            'id_block=' . $step_id, 
                            $button['callback_data']
                        );
                        
                        $is_changed = true;
                    }
                }
            }
        }
        unset($button_row, $button);

        // 4. Если в клавиатуре этого шага были изменения, обновляем его в базе
        if ($is_changed) {
            $newKeyboardJson = json_encode($keyboard, JSON_UNESCAPED_UNICODE);
            $update_query = "UPDATE {$this->tableTest} SET keyboard_json = :kb WHERE id = :id";
            $update_params = array('kb' => $newKeyboardJson, 'id' => $step_id);
            $this->objDatabase->Query($update_query, $update_params, 0, 0);
        }
    }
}
	
	// СОХРАНИМ АКТИВНО ВЫБРАННЫЙ ТЕСТ В ТАБЛИЦЕ TESTS В ПОЛЕ CHOICE_STATUS
	public function setActiveTestInTests(
			$id_test, 
			$id_user
	)
	{
		// сначала установим по всем тестам DeActive статус по пользователю 
		$query = "
								UPDATE 
									{$this->tabletests}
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
		
		// далее установим статус Active по id теста и user_id 
		$query = "
								UPDATE 
									{$this->tabletests}
								SET  		 
									choice_status = :choice_status  
								WHERE
									id_test  = :id_test 
								AND 
									id_user = :id_user 
							";
													
		// массив с переменными
		$params = 	[    
									'choice_status' => 'Active',
									'id_test' => $id_test,
									'id_user' => $id_user
								];
													 
		// Выполняем
		$this -> objDatabase -> Query($query, $params, 0, 0);			
	}


    // ПОЛУЧИМ все тесты, которые связаны со сценарием, в формате, удобном для JS
    public function getAllTestsByIdScenario(
            $id_user,       // id_user
            $id_scenario    // id_scenario
    )
    {
        if (empty($id_user) || empty($id_scenario)) {
            return []; // Всегда возвращаем массив, чтобы избежать ошибок
        }
        
        // Запрос остается прежним
        $query = "
                SELECT 
                    id_test,  -- Выбираем только нужные поля
                    name      -- Нам нужны ID и имя теста
                FROM 
                    {$this->tabletests}  
                WHERE 
                    id_user = :id_user
                AND 
                    id_scenario = :id_scenario
                ";
        
        $params = [ 
            'id_user' => $id_user, 
            'id_scenario' => $id_scenario
        ];
                 
        $results = $this->objDatabase->Query($query, $params, 1, 1);     
        
        // Преобразуем результат в удобный формат "ключ-значение"
        $tests_map = [];
        if (!empty($results)) {
            foreach ($results as $test) {
                // Ключ - это ID теста, значение - его имя
                $tests_map[$test['id_test']] = $test['name'];
            }
        }
        
        return $tests_map;
    }
	



	// ПОЛУЧИМ id_test Active АКТИВНО ВЫБРАННЫЙ ТЕСТ ИЗ ТАБЛИЦЫ TESTS ПО ID_USER 
	public function getActivTestByIdUser(
			$id_user	// id_user
	)
	{
		// проверяем
		if(  $id_user!= '' )
		{
			//echo 'id_user '.$id_user.'<br>';  
			
			// получим id_test по id_user 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tabletests}  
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

			// получим id_test
			$id_test = $res[0]['id_test'];
			
			return $id_test;
		}
	}


/**
 * Получает ВСЕ тесты, созданные конкретным пользователем.
 */
public function getAllTestsForUser($id_user) {
    if (empty($id_user)) {
        return [];
    }
    $query = "
        SELECT id_test, name 
        FROM {$this->tabletests}
        WHERE id_user = :id_user ORDER BY name ASC
    ";
    return $this->objDatabase->Query($query, [':id_user' => (int)$id_user], 1, 1);
}

	
	
	// ПОЛУЧИМ все данные по АКТИВНО ВЫБРАННЫЙ ТЕСТ ИЗ ТАБЛИЦЫ TESTS ПО ID_USER 
	public function getAllActivTestByIdUser(
			$id_user	// id_user
	)
	{
		// проверяем
		if(  $id_user!= '' )
		{
			//echo 'id_user '.$id_user.'<br>';  
			
			// получим id_test по id_user 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tabletests}  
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
/* 
			// получим id_test
			$id_test = $res[0]['id_test']; */
			
			return $res;
		}
	}

	// УСТАНОВИТЬ ПОРЯДОК ЭЛЕМЕНТОВ В ТЕСТЕ
	public function orderTest(
			$id_test	// id_test 
	)
	{
		// проверяем
		if(  $id_test!= '' )
		{
			echo 'id_test '.$id_test.'<br>';  
			
			// получим new_order по id_test 
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tabletests}  
					WHERE 
						id_test = :id_test  
					";
			// массив с переменными
			$params = 	[ 
								'id_test' => $id_test
							];
					 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			// получим new_order
			$new_order = $res[0]['new_order'];
			$new_order = json_decode($new_order, true);
			
			
			// обязательная проверка массива на пустоту 
			if( !empty($new_order) )
			{
/* 				echo '<pre>';
				print_r($new_order);
				echo '<pre>'; */	

				// мы получили массив типа 
				// Array
				// (
					// [0] => 163
					// [1] => 150
					// [2] => 152
					// [3] => 151
					// [4] => 160
					// [5] => 153
					// [6] => 161
					// [7] => 162
					// [8] => 164
					// [9] => 165
				// )
				
				// расфетчим массив 
				foreach( $new_order as $state_key => $id )
				{
					// прибавим теперь к state_key +1, так как массив имеет индекс 0 в начале 
					$state_key = $state_key + 1;
					
					echo 'Инфоблок с id '.$id.' имеет state_key '.$state_key.'<br>'; 
					
					// теперь обновим порядок по тесту 
					// запрос в бд
					$query = "
								UPDATE 
									{$this->tableTest}
								SET  		 
									state_key = :state_key  
								WHERE
									id_test  = :id_test 
								AND 
									id = :id 
							";
													
					// массив с переменными
					$params = 	[    
									'state_key' => $state_key,
									'id_test' => $id_test,
									'id' => $id
								];
													 
					// Выполняем
					$this -> objDatabase -> Query($query, $params, 0, 0);

					// и теперь обновим next_state
					$next_state = $state_key + 1;
					
					// запрос в бд
					$query = "
								UPDATE 
									{$this->tableTest}
								SET  		 
									next_state = :next_state  
								WHERE
									id_test  = :id_test 
								AND 
									id = :id 
							";
													
					// массив с переменными
					$params = 	[    
									'next_state' => $next_state,
									'id_test' => $id_test,
									'id' => $id
								];
													 
					// Выполняем
					$this -> objDatabase -> Query($query, $params, 0, 0);
					
				}
				
			}
			
			
			
			// после того как установили новый порядок, нужно его полностью удалить у теста в поле new_order по id_test иначе потом будет треш
			// запрос в бд
			$query = "
						UPDATE 
							{$this->tabletests}
						SET  		 
							new_order = :new_order  
						WHERE
							id_test  = :id_test    	
					";
											
			// массив с переменными
			$params = 	[    
							'new_order' => '',
							'id_test' => $id_test
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);	

			
/* 			// запрос в бд
			$query = "
						UPDATE 
							{$this->tabletests}
						SET  		 
							new_order = :new_order  
						WHERE
							id_test  = :id_test    	
					";
											
			// массив с переменными
			$params = 	[    
							'new_order' => json_encode($new_order, JSON_UNESCAPED_UNICODE),
							'id_test' => $id_test
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);	 */			
		}  
    } 	
	
	

	// получить все данные из таблицы test 
	public function saveNewOrder(
			$id_test,	// id_test 
			$new_order		// order
	)
	{
		// проверяем
		if(  $id_test!= '' )
		{
			// запрос в бд
			$query = "
						UPDATE 
							{$this->tabletests}
						SET  		 
							new_order = :new_order  
						WHERE
							id_test  = :id_test    	
					";
											
			// массив с переменными
			$params = 	[    
							'new_order' => json_encode($new_order, JSON_UNESCAPED_UNICODE),
							'id_test' => $id_test
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);				
		}  
    } 	
	
	
	
	

	// получить все данные из таблицы test 
	public function getAllFromTest()
	{
		// получим из таблицы test  
		$query = "
			SELECT * 
			FROM {$this->tableTest}  
			ORDER BY {$this->tableTest}.state_key 
			ASC
		";
		$params = [];
		$res = $this->objDatabase->Query($query, $params, 1, 1);	
		
		return $res;	
	}
	
	// создать новый тест 
	public function createTest(
			$id_user,					// пользователя сайта (админ бота)
			$status,					// Active чтобы показать после фильтра
			$name						// имя test 
	)
	{
		// проверяем
		if(  $id_user!= '' )
		{
			$query = "
					INSERT INTO 
						{$this->tabletests}
							(  
								id_user, 
								name, 
								status, 
								date_time_created
							) 
					VALUES 
							( 
								:id_user, 
								:name, 
								:status,  
								:date_time_created
							) 			 
					";
											
			// массив с переменными
			$params = 	[ 
							'id_user' => $id_user,
							'name' => $name,
							'status' => $status,
							'date_time_created' => date('Y-m-d H:i:s')
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params , 0, 0);				
		}
			
	}
	
	
	// удалить тест 
	public function deleteTest(
				$id_test				// id теста 	
	)
	{ 
		// проверяем id_test name
		if( $id_test != '' )
		{
			
			// echo 'id_test '.$id_test.'<br>'; 
			 
			// запрос в бд
			$query = "
						DELETE FROM 
							{$this->tabletests}  
						WHERE
							id_test  = :id_test    	
					";
											
			// массив с переменными
			$params = 	[    
							'id_test' => $id_test
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);	
			 
			// запрос в бд
			$query = "
						DELETE FROM 
							{$this->tableTest}  
						WHERE
							id_test  = :id_test    	
					";
											
			// массив с переменными
			$params = 	[    
							'id_test' => $id_test
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);	 
		}		
	}
	
	// переименовать тест 
	public function renameTest(
				$id_test,				// id теста 
				$name,				// id_scenario массив [] в котором лежат id сценариев с которыми нужно связать id_test			
				$comment		
	)
	{ 
		// проверяем id_test name
		if( $id_test != '' && $name != '' )
		{
			
			// echo 'id_test '.$id_test.'<br>'; 
			// echo 'name '.$name.'<br>'; 
			// echo 'comment '.$comment.'<br>'; 
			  
			 
			// обновляем  
			// запрос в бд
			$query = "
						UPDATE 
							{$this->tabletests}
						SET  		 
							name = :name, 
							comment = :comment   
						WHERE
							id_test  = :id_test    	
					";
											
			// массив с переменными
			$params = 	[   
							'name' => $name,
							'comment' => $comment,
							'id_test' => $id_test
						];
											 
			// Выполняем
			$this -> objDatabase -> Query($query, $params, 0, 0);		 
		}		
	
	}
/**
 * Проверяет, есть ли у пользователя хотя бы один тест со статусом фильтра 'On'.
 * @param int $id_user
 * @return bool
 */
public function checkIfAnyTestHasFilterOn($id_user)
{
    $query = "SELECT 1 FROM {$this->tabletests} WHERE id_user = :id_user AND view_status_by_filter = 'On' LIMIT 1";
    $params = ['id_user' => $id_user];
    $res = $this->objDatabase->Query($query, $params, 1, 1);
    return !empty($res); // вернет true, если хоть одна запись найдена, иначе false
}

/**
 * Обновляет флаги видимости тестов по фильтру сценария.
 * Либо по ID, либо по тестам, которые не привязаны (id_scenario = '0').
 */
public function setViewStatusByFilterInTests(
    $id_user,
    $id_scenario // Принимает ID или '0'. Не может быть пустым.
) { 
    if (empty($id_user) || !isset($id_scenario)) {
        return;
    }

    // 1. Сначала всегда сбрасываем всё на 'Off'.
    $this->objDatabase->Query("UPDATE {$this->tabletests} SET view_status_by_filter = 'Off' WHERE id_user = :id_user", ['id_user' => $id_user]);
    
    // 2. Готовим запрос для включения нужных тестов
    $params = ['id_user' => $id_user];
    
    if ($id_scenario === '0') {
        // Пользователь выбрал "Не связан"
        $query = "UPDATE {$this->tabletests} SET view_status_by_filter = 'On' WHERE id_user = :id_user AND id_scenario IS NULL";
    } else {
        // Пользователь выбрал конкретный ID сценария
        $query = "UPDATE {$this->tabletests} SET view_status_by_filter = 'On' WHERE id_user = :id_user AND id_scenario = :id_scenario";
        $params['id_scenario'] = $id_scenario;
    }
    
    // 3. Выполняем запрос
    $this->objDatabase->Query($query, $params, 0, 0);
}

 

	// получить массив с данными о тестах по фильтру view_status_by_filter статус для фильтра On показывать, Off не показывать
	public function getTestsByViewStatusByFilter(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		$view_status_by_filter,		// view_status_by_filter статус для фильтра On показывать, Off не показывать
		$ViewAll			// Отладка 1 показать, 0 не показывать
	)
	{ 
		// проверка id_user
		if( $id_user != '')
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tabletests}  
					WHERE 
						id_user = :id_user
					AND	
						view_status_by_filter = :view_status_by_filter
					ORDER BY 
						{$this->tabletests}.date_time_created 
					DESC	
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user,
								'view_status_by_filter' => $view_status_by_filter
							];
					 
			// получаем данные о Tests
			$resTests = $this -> objDatabase -> Query($query, $params, 1, 1);	

			// проверяем есть ли что в массиве вообще 
			if( !empty($resTests) )
			{
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					print_r($resTests); 
					echo '<br><br>'; 
				}
	
				// возвращаем resTests
				return $resTests;				
			}
			else
			{	
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					echo '<b>Ошибка! Массив пуст! (Tests, getTests)</b><br><br>';
				}
				
/* 				$this->objToasts->insertToast(
						$id_user,		// id пользователя на сайте 
						"Тут ничего еще нет. Создайте бот!",			// текст самого сообщение
						'warning'			// 	тип (предупреждение, объявление и т.п.)	
				);	 */
				
				// возвращаем ошибку 
				return false; 
			}						
		}
		else
		{	
			// Отладка если надо показать 
			if( $ViewAll == 1 )
			{
				echo '<b>Ошибка! id_user пуст!</b><br><br>';
			}
			
			// возвращаем ошибку 
			return false;
		} 
	}		


	
	// получить массив с данными о тестах
	public function getTests(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		$ViewAll			// 1 показать, 0 не показывать
	)
	{ 
		// проверка id_user
		if( $id_user != '')
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tabletests}  
					WHERE 
						id_user = :id_user
					ORDER BY 
						{$this->tabletests}.date_time_created 
					DESC	
					";
			// массив с переменными
			$params = 	[ 
								'id_user' => $id_user
							];
					 
			// получаем данные о Tests
			$resTests = $this -> objDatabase -> Query($query, $params, 1, 1);	

			// проверяем есть ли что в массиве вообще 
			if( !empty($resTests) )
			{
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					print_r($resTests); 
					echo '<br><br>'; 
				}
	
				// возвращаем resTests
				return $resTests;				
			}
			else
			{	
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					echo '<b>Ошибка! Массив пуст! (Tests, getTests)</b><br><br>';
				}
				
/* 				$this->objToasts->insertToast(
						$id_user,		// id пользователя на сайте 
						"Тут ничего еще нет. Создайте бот!",			// текст самого сообщение
						'warning'			// 	тип (предупреждение, объявление и т.п.)	
				);	 */
				
				// возвращаем ошибку 
				return false; 
			}						
		}
		else
		{	
			// Отладка если надо показать 
			if( $ViewAll == 1 )
			{
				echo '<b>Ошибка! id_user пуст!</b><br><br>';
			}
			
			// возвращаем ошибку 
			return false;
		} 
	}		


    // Установить связь теста с ОДНИМ сценарием или разорвать связь.
    public function connectTestToScenarios( 
                $id_test,                   // id теста 
                $id_scenario,               // массив [], в котором лежит ОДИН id сценария для связи
                $id_user                    // id_user
    )
    {
        // Проверяем id_test и id_user 
        if (empty($id_test) || empty($id_user)) {
            return; // Выходим, если ключевые ID не переданы
        }

        // =========================================================================
        // БЛОК 1: СВЯЗЫВАЕМ ТЕСТ СО СЦЕНАРИЕМ
        // =========================================================================
        if (!empty($id_scenario)) {
            
            // --- Шаг 1.1: Парсим данные сценария ---
            $selected_scenario_string = $id_scenario[0];
            $scenario_id = null;
            $scenario_name = null;
            
            if (preg_match('/\[(\d+)\]\s*(.+)/', $selected_scenario_string, $matches)) {
                $scenario_id = (int)$matches[1];
                $scenario_name = "[$scenario_id] " . trim($matches[2]);
            }

            if ($scenario_id === null) { return; }

            // --- Шаг 1.2: Получаем информацию о боте, к которому привязан сценарий ---
            $query_bot_info = "
                SELECT b.id_bot, b.bot_name_user, b.bot_name_tg
                FROM {$this->tablescenarios} s
                JOIN {$this->tablebots} b ON s.id_bot = b.id_bot
                WHERE s.id_scenario = :id_scenario LIMIT 1
            ";
            $params_bot = ['id_scenario' => $scenario_id];
            $bot_info = $this->objDatabase->Query($query_bot_info, $params_bot, 1, 1);

            $bot_id_to_save = !empty($bot_info) ? $bot_info[0]['id_bot'] : null;
            $bot_name_user_to_save = !empty($bot_info) ? $bot_info[0]['bot_name_user'] : null;
            $bot_name_tg_to_save = !empty($bot_info) ? $bot_info[0]['bot_name_tg'] : null;

            // --- Шаг 1.3: Обновляем ГЛАВНУЮ запись в таблице `tests` ---
            $query_update_main = "
                UPDATE {$this->tabletests}
                SET id_scenario = :id_scenario, name_scenario = :name_scenario,
                    id_bot = :id_bot, bot_name_user = :bot_name_user, bot_name_tg = :bot_name_tg,
                    status = 'Подключен'
                WHERE id_test = :id_test AND id_user = :id_user
            ";
            $params_update_main = [   
                'id_scenario' => $scenario_id,
                'name_scenario' => $scenario_name,
                'id_bot' => $bot_id_to_save,
                'bot_name_user' => $bot_name_user_to_save,
                'bot_name_tg' => $bot_name_tg_to_save,
                'id_test' => $id_test,
                'id_user' => $id_user
            ];
            $this->objDatabase->Query($query_update_main, $params_update_main, 0, 0);	
            
            // --- Шаг 1.4 (НОВЫЙ И ВАЖНЫЙ): Обновляем ВСЕ ШАГИ теста в таблице `test` ---
            $query_update_steps = "
                UPDATE {$this->tableTest} -- Имя таблицы шагов теста
                SET id_scenario = :id_scenario, id_bot = :id_bot
                WHERE id_test = :id_test AND id_user = :id_user
            ";
            $params_update_steps = [
                'id_scenario' => $scenario_id,
                'id_bot' => $bot_id_to_save,
                'id_test' => $id_test,
                'id_user' => $id_user
            ];
            $this->objDatabase->Query($query_update_steps, $params_update_steps, 0, 0);

        } 
        // =========================================================================
        // БЛОК 2: ОТРЫВАЕМ ТЕСТ ОТ СЦЕНАРИЯ
        // =========================================================================
        else {
            // --- Шаг 2.1: Сбрасываем данные в ГЛАВНОЙ записи `tests` ---
            $query_disconnect_main = "
                UPDATE {$this->tabletests}
                SET id_scenario = NULL, name_scenario = NULL, id_bot = NULL,
                    bot_name_user = NULL, bot_name_tg = NULL, status = 'Не связан'
                WHERE id_test = :id_test AND id_user = :id_user
            ";
            $params_disconnect_main = ['id_test' => $id_test, 'id_user' => $id_user];
            $this->objDatabase->Query($query_disconnect_main, $params_disconnect_main, 0, 0);		
            
            // --- Шаг 2.2 (НОВЫЙ И ВАЖНЫЙ): Сбрасываем данные во ВСЕХ ШАГАХ теста ---
            $query_disconnect_steps = "
                UPDATE {$this->tableTest} -- Имя таблицы шагов теста
                SET id_scenario = 0, id_bot = 0 -- или NULL, в зависимости от структуры таблицы
                WHERE id_test = :id_test AND id_user = :id_user
            ";
            $params_disconnect_steps = [
                'id_test' => $id_test,
                'id_user' => $id_user
            ];
            $this->objDatabase->Query($query_disconnect_steps, $params_disconnect_steps, 0, 0);
        }
    }


	// получить массив с данными об одном тесте по его id_test 
	public function getInfoAboutTestByIdTest(
		$id_test,			// id_user на сайте из Users (клиенты сайта)
		$ViewAll = null			// 1 показать, 0 не показывать
	)
	{ 
		// проверка id_test
		if( $id_test != '')
		{ 
			
			// запрос в бд
			$query = "
					SELECT 
						* 
					FROM 
						{$this->tabletests}  
					WHERE 
						id_test = :id_test
					";
			// массив с переменными
			$params = 	[ 
								'id_test' => $id_test
							];
					 
			// получаем данные о Test
			$resTest = $this -> objDatabase -> Query($query, $params, 1, 1);	

			// проверяем есть ли что в массиве вообще 
			if( !empty($resTest) )
			{
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					print_r($resTest); 
					echo '<br><br>'; 
				}
	
				// возвращаем resTest
				return $resTest;				
			}
			else
			{	
				// Отладка если надо показать 
				if( $ViewAll == 1 )
				{
					echo '<b>Ошибка! Массив пуст! (Tests, getTests)</b><br><br>';
				}
				
/* 				$this->objToasts->insertToast(
						$id_user,		// id пользователя на сайте 
						"Тут ничего еще нет. Создайте бот!",			// текст самого сообщение
						'warning'			// 	тип (предупреждение, объявление и т.п.)	
				);	 */
				
				// возвращаем ошибку 
				return false; 
			}						
		}
		else
		{	
			// Отладка если надо показать 
			if( $ViewAll == 1 )
			{
				echo '<b>Ошибка! id_user пуст!</b><br><br>';
			}
			
			// возвращаем ошибку 
			return false;
		} 
	}		


	// ПРОГРЕСС БАР ВКЛЮЧИТЬ ИЛИ ВЫКЛЮЧИТЬ progressToggle.13
	public function progressToggle(
				$str 	// progressToggle.13
	)
	{
		// проверка str
		if( $str != '')
		{ 
			// разбиваем строку 
			$str = explode('.', $str);
			$id_test = $str[1];
			
			
				// получаем текущее значение progress_bar
				// запрос в бд
				$query = "
						SELECT 
							* 
						FROM 
							{$this->tabletests}  
						WHERE 
							id_test = :id_test
						";
				// массив с переменными
				$params = 	[ 
									'id_test' => $id_test
								];
						 
				// получаем данные о Test
				$res = $this -> objDatabase -> Query($query, $params, 1, 1);

				// текущее состояние прогресс бара у теста 
				$current_progress_bar = $res[0]['progress_bar'];
			
				// если прогресс бар checked, это значит что он уже включен и его надо выключить unchecked
				if( $current_progress_bar === 'checked' )
				{
					// обновляем состояние прогресс бара у теста 
					// запрос в бд
					$query = "
								UPDATE 
									{$this->tabletests}
								SET  		 
									progress_bar = :progress_bar      
								WHERE
									id_test  = :id_test  		
							";
													
					// массив с переменными
					$params = 	[   
									'progress_bar' => 'unchecked',
									'id_test' => $id_test
								];
													 
					// Выполняем
					$this -> objDatabase -> Query($query, $params, 0, 0);	
					exit();	
				}
				
				// если прогресс бар unchecked, это значит что он выключен и его надо включить checked
				if( $current_progress_bar === 'unchecked' || $current_progress_bar == '')
				{
					// обновляем состояние прогресс бара у теста 
					// запрос в бд
					$query = "
								UPDATE 
									{$this->tabletests}
								SET  		 
									progress_bar = :progress_bar      
								WHERE
									id_test  = :id_test  		
							";
													
					// массив с переменными
					$params = 	[   
									'progress_bar' => 'checked',
									'id_test' => $id_test
								];
													 
					// Выполняем
					$this -> objDatabase -> Query($query, $params, 0, 0);	
					exit();						
				}
			
					
		}
	}

	//	получить данные включен ли прогресс бар или нет 
	public function getStatusProgressBar(
		$id_test 
	)
	{
		// проверяем  
		if( $id_test != '')
		{	
			// получаем id (idinfoblock)
			// запрос в бд
			$query = "
						SELECT 
							*
						FROM 
							{$this->tabletests}  
						WHERE 
							id_test = :id_test   
						";
			// массив с переменными
			$params = 	[ 'id_test' => $id_test ];
						 
			// получаем данные о Tests
			$res = $this -> objDatabase -> Query($query, $params, 1, 1);	

			$progress_bar = $res[0]['progress_bar'];		
			
			return $progress_bar;
		}			
	}


	

}