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
	