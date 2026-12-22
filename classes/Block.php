<?php
class Block extends Base
{
	protected $tableTry;
	protected $tableBlocked;
	protected $tableRedirect;
    public function __construct(array $config)
    {
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableTry = $this->getFromConfig('tables.try_login');
		$this->tableBlocked = $this->getFromConfig('tables.blocked_ips');
		
		// определяем редиректы из конфига 
		$this->tableRedirect = $this->getFromConfig('redirects.login_redirect_url');
    }	

		// проверяем количество неверных вводов данных по айпи за количество минут $minutes
    public function checkCountIncorrectAttempts(
			$ip, 			// айпи адрес пользователя
			$minutes		// количество минут в течение которого были сделаны попытки входа относительно системного времени
	)
	{
		// Приводим к числу на всякий случай
		$minutes = intval($minutes);		

		// делаем запрос в БД по логину что ввел пользователь
		$query = "
			SELECT 
				COUNT(ip) 
			FROM 
				{$this->tableTry}
			WHERE 
				ip = :ip
			AND 
				date_time_try_login > :since
		";

		// PHP time, as in setError(): the database clock may be in another timezone
		$params = [ 'ip' => $ip, 'since' => date('Y-m-d H:i:s', time() - $minutes * 60) ];
 
			// проверяем пользователя в базе данных по логину
		$res = $this -> objDatabase -> Query($query, $params , 1, 1);	
		//var_dump($res); echo '<br><br>'; 
		// получаем из массива данных логин
		$CountIncorrectAttempts = (!empty($res) && isset($res[0]['COUNT(ip)'])) ? $res[0]['COUNT(ip)'] : 0;
		//echo 'CountIncorrectAttempts '.$CountIncorrectAttempts.'<br>';
    
		// возвращаем количество неверных попыток по айпи за указанный период времени в минутах
		return $CountIncorrectAttempts;
	}

		// проверяем статус ip на блокировку в таблице {$blokcedIpTable}
    public function checkStatusBlockUserIP(
			$ip 			// айпи адрес пользователя
	)
	{
		// запрос в бд
		$query = "
				SELECT 
					* 
				FROM 
					{$this->tableBlocked}  
				WHERE 
					ip = :ip
				";
		// массив с переменными
		$params = 	['ip' => $ip];
				 
		// вставляем новую запись в таблицу {$blokcedIpTable} новую запись
		$resCheckStatusBlockUserIP = $this -> objDatabase -> Query($query, $params , 1, 1);	 
		//var_dump($resCheckStatusBlockUserIP); echo '<br><br>'; 

		// получаем из массива данных айпи
		if (empty($resCheckStatusBlockUserIP) || !isset($resCheckStatusBlockUserIP[0]['status'])) {
			error_log("Block::checkStatusBlockUserIP - IP {$ip} not found in blocked table (this is normal if IP is not blocked)");
			return '';
		}
		$status = $resCheckStatusBlockUserIP[0]['status'];
		//echo 'статус status блокировки в таблице {$blokcedIpTable}: '.$status.'<br>';		

		// возвращаем результат
		return $status;
	}	
	
	// проверяем есть ли ip в таблице {$blokcedIpTable}
    public function checkUserIP(
			$ip 			// айпи адрес пользователя
	)
	{
				// запрос в бд
			$query = "
				SELECT 
					* 
				FROM 
					{$this->tableBlocked} 
				WHERE 
					ip = :ip
				";
				// массив с переменными
			$params = 	[ 
							'ip' => $ip
						];
				 
				// вставляем новую запись в таблицу {$blokcedIpTable} новую запись
			$resCheckStatusBlockUserIP = $this -> objDatabase -> Query($query, $params , 1, 1);	 
			//var_dump($resCheckStatusBlockUserIP); echo '<br><br>'; 

				// получаем из массива данных айпи
			if (empty($resCheckStatusBlockUserIP) || !isset($resCheckStatusBlockUserIP[0]['ip'])) {
				// Запись не найдена - это нормально, IP не заблокирован
				error_log("Block::checkUserIP - IP {$ip} not found in blocked table (this is normal if IP is not blocked)");
				return '';
			}
			$ip = $resCheckStatusBlockUserIP[0]['ip'];
			//echo 'ip '.$ip.'<br>';		

				// возвращаем результат
			return $ip;
	}	
			
		// блокируем пользователя по ip адресу на нужное количество минут
    public function lockUserIP(
				$ip, 				// айпи адрес пользователя
				$Minutes,			// количество минут на которое нужно заблокировать айпи юзера
				$checkUserIP,		// проверяем есть ли уже данный ip в таблице {$blokcedIpTable}
				$Status,			// статус блокировки locked
				$disabled			// заблокирована кнопка disabled 
	)
	{
			// если checkUserIP = "" то вставляем новую запись в таблицу {$blokcedIpTable} новую запись
		if( $checkUserIP == "" )
		{
			 
				// запрос в бд
			$query = "
				INSERT INTO  
					{$this->tableBlocked} 
						 ( ip, status, date_time_blocked, minutes, status_view) 
				VALUES 
						( :ip, :status, :date_time_blocked, :minutes, :status_view)
				";
				// массив с переменными disabled
			$params = 	[ 
							'ip' => $ip, 
							'status' => $Status,
							'date_time_blocked' => date('Y-m-d H:i:s'),
							'minutes' => $Minutes, 
							'status_view' => $disabled
						];
				 
			// вставляем новую запись в таблицу {$blokcedIpTable} новую запись
			$this -> objDatabase -> Query($query, $params , 0, 0);	 
			
			// получаем ссылку для редиректа 
			$url = $this->tableRedirect; 			
			
			// так как блокируем, то возвращаем пользователя на страницу входа 
			$this -> redirect($url);
			 
			// прекращаем выполнение скрипта
			//exit();			
		}
		
 			// если checkUserIP != "" то обновляем запись в таблице blokcedIpTable в поле status_view
		if( $checkUserIP != "" )
		{
				// запрос в бд
			$query = "
				UPDATE 
					{$this->tableBlocked} 
				SET
					status = :status, 
					minutes = :minutes, 
					date_time_blocked = :date_time_blocked,
					status_view = :status_view
				WHERE 
					ip = :ip
				";
				
				// массив с переменными
			$params = 	[ 
							'ip' => $ip, 
							'status' => $Status, 
							'minutes' => $Minutes,
							'date_time_blocked' => date('Y-m-d H:i:s'),
							'status_view' => $disabled

						];
				 
				// вставляем новую запись в таблицу {$blokcedIpTable} новую запись
			$this -> objDatabase -> Query($query, $params , 0, 0);	 
			
			// получаем ссылку для редиректа 
			$url = $this->tableRedirect; 			
			
			// так как блокируем, то возвращаем пользователя на страницу входа 
			$this -> redirect($url);
			
			// прекращаем выполнение скрипта
			//exit();			
		}
	}

	// разблокируем пользователей через нужное количество минут, удаляя все записи по условию
	public function unlockUsers(
			$minutes	// через сколько минут разблокировать
	)
	{
		$current_time = date('Y-m-d H:i:s');

		// запрос в БД
		$query = "
			DELETE FROM {$this->tableBlocked}
			WHERE TIMESTAMPDIFF(MINUTE, date_time_blocked, :current_time) >= :minutes
		";		

		// массив с переменными
		$params = ['current_time' => $current_time, 'minutes' => $minutes];

		// выполняем удаление записей из таблицы
		$this->objDatabase->Query($query, $params, 0, 0);

		// запрос в БД
		$query = "
			DELETE FROM {$this->tableTry}
			WHERE TIMESTAMPDIFF(MINUTE, date_time_try_login, :current_time) >= :minutes
		";		

		// массив с переменными
		$params = ['current_time' => $current_time, 'minutes' => $minutes];

		// выполняем удаление записей из таблицы
		$this->objDatabase->Query($query, $params, 0, 0);
		
	}

	// получаем статус блокировки вида кнопки для входа на сайт
    public function getStatusViewBtnLogin(
			$ip 			// айпи адрес пользователя
	)
	{
				// запрос в бд
			$query = "
				SELECT 
					* 
				FROM 
					{$this->tableBlocked} 
				WHERE 
					ip = :ip
				";
				// массив с переменными
			$params = 	[ 
							'ip' => $ip
						];
				 
				// вставляем новую запись в таблицу {$this->tableBlocked} новую запись
			$resStatusViewBtnLogin = $this -> objDatabase -> Query($query, $params , 1, 1);	 
			//var_dump($resCheckStatusBlockUserIP); echo '<br><br>'; 

				// получаем из массива данных айпи
			$StatusViewBtnLogin = (!empty($resStatusViewBtnLogin) && isset($resStatusViewBtnLogin[0]['status_view'])) ? $resStatusViewBtnLogin[0]['status_view'] : '';
			//echo 'StatusViewBtnLogin '.$StatusViewBtnLogin.'<br>';		

				// возвращаем результат
			return $StatusViewBtnLogin;
	}
}