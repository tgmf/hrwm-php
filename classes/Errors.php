<?php

class Errors extends Base
{
	protected $tableRedirect;
	protected $tableTry;
	protected $tableTry_login;
	protected $tableBlocked;

	public function __construct(array $config)
	{
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->tableTry = $this->getFromConfig('tables.try_log');
		$this->tableTry_login = $this->getFromConfig('tables.try_login');
		
		$this->tableBlocked = $this->getFromConfig('tables.blocked_ips');
		
		// определяем редиректы из конфига 
		$this->tableRedirect = $this->getFromConfig('redirects.login_redirect_url');
    }	
  
		// зафиксировать логин пароль айпи адрес входящего и дату попытки
	public function setLogPass(						
					$ip,		// айпи адрес из сессии
					$log,		// логин 
					$pass		// пароль
					)
	{
		  
		// составляем запрос на фиксацию ошибки в бд {$tryLogTable}
		$query = "
							INSERT INTO 
								{$this->tableTry}
									(
									ip, 
									date_time_try_login,
									login, 
									password
									) 
							VALUES 
									(
									:ip,  
									:date_time_try_login,
									:login, 
									:password
									)						 
					";
					
		$params = 	[ 
							'ip' => $ip,
							'date_time_try_login' => date('Y-m-d H:i:s'),
							'password' => $pass,
							'login' => $log
						];
				
			// фиксируем логин пароль айпи дату в таблице {$tryLogTable}
		$this -> objDatabase -> Query($query, $params , 0, 0);	  
 	
		
	}	

		// получаем логин пароль по айпи адрес входящего 
	public function getLogPass(						
			$ip		// айпи адрес из сессии 
	)
	{ 
		
		// составляем запрос на фиксацию ошибки в бд {$tryLogTable}in
		$query = "
						SELECT 
							* 
						FROM 
							{$this->tableTry} 
						WHERE 
							ip = :ip 							
						ORDER BY 
							date_time_try_login 
						DESC 
							LIMIT 1
					";
					
		$params = 	[ 
							'ip' => $ip
					];
				
		// вставляем запись об шибке в таблицу {$tryLogTable}in
		$res = $this -> objDatabase -> Query($query, $params , 1, 1);	 		
		//var_dump($res); echo '<br><br>'; 

		// получаем из массива данных айпи
		$Login = (!empty($res) && isset($res[0]['login'])) ? $res[0]['login'] : '';
		//echo 'Login: '.$Login.'<br>';	
			
		// получаем из массива данных айпи
		$Password = (!empty($res) && isset($res[0]['password'])) ? $res[0]['password'] : '';
		//echo 'Password: '.$Password.'<br>';	
			
		// кладем данные в массив 
		$mass = array(0 => $Login, 1  => $Password);			
				// возвращаем массив
		return $mass;		
 	 
	}
	
	
		// получить ошибку
	public function getError(						
			$ip,			// айпиадрес из сессии
			$minutes	// за какое количество минут
	)
	{ 
		
		// составляем запрос на фиксацию ошибки в бд {$tryLogTable} 
		$query = "
						SELECT 
							* 
						FROM 
							{$this->tableTry_login} 
						WHERE 
							ip = :ip
						AND
							(UNIX_TIMESTAMP( CURRENT_TIMESTAMP ) - UNIX_TIMESTAMP( date_time_try_login ))/60 < {$minutes}						
						ORDER BY 
							date_time_try_login 
						DESC 
							LIMIT 1
					";
					
			$params = 	[ 
							'ip' => $ip
						];
				
				// вставляем запись об шибке в таблицу {$tryLoginTable}
			$res = $this -> objDatabase -> Query($query, $params , 1, 1);	 		
			//var_dump($res); echo '<br><br>'; 

				// получаем из массива данных айпи
			if (empty($res) || !isset($res[0]['type_error'])) {
				// Запись не найдена - это нормально если нет ошибок входа
				error_log("Errors::getTypeError - No error record found for IP {$ip} (this is normal if no login errors)");
				return '';
			}
			$TypeError = $res[0]['type_error'];
			//echo 'TypeError: '.$TypeError.'<br>';		

				// возвращаем результат
			return $TypeError;		
		
	}
	
		// положить ошибки errorValidationLogin, errorValidationPassword, errorCheckLogin, errorCheckPassword
	public function setError(
			$Error,		// виды ошибки errorValidationLogin, errorValidationPassword, errorCheckLogin, errorCheckPassword
			$ip			// айпиадрес из сессии
	)
	{
			// определяем переменную типа ошибки
			$TypeError = '';
			// если ошибка валидации логина
		if( $Error == "errorValidationLogin" )
		{
			$TypeError = "errorValidationLogin";
		}
			// если ошибка валидации пароля
		if( $Error == "errorValidationPassword" )
		{
			$TypeError = "errorValidationPassword";
		}
			// если ошибка проверки логина в базе
		if( $Error == "errorCheckLogin" )
		{
			$TypeError = "errorCheckLogin";
		}
			// если ошибка проверки пароля в базе
		if( $Error == "errorCheckPassword" )
		{
			$TypeError = "errorCheckPassword";
		}
		
		if( $TypeError == "errorValidationLogin" || $TypeError == "errorValidationPassword" || $TypeError == "errorCheckLogin" || $TypeError == "errorCheckPassword" )
		{
			 
			
			// составляем запрос на фиксацию ошибки в бд {$tryLoginTable} 
			$query = "
					INSERT INTO 
						{$this->tableTry_login}
							(
							ip,  
							date_time_try_login,
							type_error
							
							) 
					VALUES 
							(
							:ip, 
							:date_time_try_login,
							:type_error
							)
					";
					
			$params = 	[ 
							'ip' => $ip,
							'date_time_try_login' => date('Y-m-d H:i:s'),
							'type_error' => $TypeError
						];
				
				// вставляем запись об шибке в таблицу {$tryLogTable}in
			$this -> objDatabase -> Query($query, $params , 0, 0);	 
			
			// так как найдены ошибки, то возвращаем пользователя на страницу входа
			// получаем ссылку для редиректа 
			$url = $this->tableRedirect; 			
			
			// так как блокируем, то возвращаем пользователя на страницу входа 
			$this -> redirect($url);	
			
			// прекращаем выполнение скрипта
			exit();
		}		
	}
	
		// удалить ошибку
	public function delError(
						$ip,
						$minutes
	)
	{ 
		// составляем запрос на удаление ошибок в бд {$tryLoginTable} по ip 
			$query = "
						DELETE FROM 
							{$this->tableTry_login} 
						WHERE 
							ip = :ip
						AND
							(UNIX_TIMESTAMP( CURRENT_TIMESTAMP ) - UNIX_TIMESTAMP( date_time_try_login ))/60 < {$minutes}							

					";
					
			$params = 	[ 
							'ip' => $ip
						];
				
				// вставляем запись об шибке в таблицу {$tryLoginTable}
			$this -> objDatabase -> Query($query, $params , 0, 0);	 			
	}		
		
	
}	
		