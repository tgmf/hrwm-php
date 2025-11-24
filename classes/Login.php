<?

class Login extends Base
{
	protected $table;
	
	public function __construct(array $config)
	{
		// Вызов конструктора родительского класса
        parent::__construct($config); 
		
		// определяем таблицы из конфига 
		$this->table = $this->getFromConfig('tables.users');
    }	
	
		// проверяем на валидность пароль
	public function validationPassword(
			$pass,			// пароль
			$returnOrExit,	// return возврат ошибки, exıt прерывание и выход из скрипта 
			$veiwRes		// viewError показать результат выполнения метода, если $returnOrExit = return 
	)
	{
		// если пароль не от 8 до 64 символов, то
		if (!preg_match("/^[^ ]{8,64}$/", $pass)) 
		{ 
			// если было выбрано вернуть результат ошибки return
			if($returnOrExit == 'return')
			{				
				// создаем переменную, в которую кладем текст ошибки
				$error = 'errorValidationPassword';
				
				// если нужно показать результат выполнения метода $veiwRes = view и была ошибка
				if( $veiwRes == 'viewError')
				{
					// показываем ошибку для отладки
					//echo "ValidationPassword = Error";
					
					// выходим
					exit();
				}
				
				// возвращаем ошибку
				return $error;
			}	

			// если было выбрано выйти из скрипта exit
			if($returnOrExit == 'exit')
			{				
				// прекращаем выполнение скрипта
				exit();
			}
		}	
	}	
	
		// проверяем на валидность логин
	public function validationLogin(
			$log,			// логин
			$returnOrExit,	// return возврат ошибки, exıt прерывание и выход из скрипта 
			$veiwRes		// viewError показать результат выполнения метода, если $returnOrExit = return
	)
	{
		if (!preg_match("/^[^ ]{8,64}$/", $log)) 
		{ 
			// если было выбрано вернуть результат ошибки return
			if($returnOrExit == 'return')
			{				
				// создаем переменную, в которую кладем текст ошибки
				$error = 'errorValidationLogin';
				
				// если нужно показать результат выполнения метода $veiwRes = view и была ошибка
				if( $veiwRes == 'viewError')
				{
					// показываем ошибку для отладки
					//echo "ValidationLogin = Error";
					
					// выходим
					exit();
				}				
				// возвращаем ошибку
				return $error;
			}	

			// если было выбрано выйти из скрипта exit
			if($returnOrExit == 'exit')
			{				
				// прекращаем выполнение скрипта
				exit();
			} 
		}	
	}	
	
	
		// проверяем на валидность телефон
	public function validationPhone($phone)
	{
		if (!preg_match("/89[0-9]{9}$/", $phone)) 
		{
			// выводим сообщение о том, что проврека не пройдена
			print ' <div class = "text-danger col-md-offset-6 col-md-3">Номер должен состоять из 11 цифр и начинаться на 89!</div>'; 
			
			// прекращаем выполнение скрипта
			// exit();
		}
	}	
	
		// проверяем на совпадение пароль
	public function checkPassword(
			$pass,			// пароль
			$returnOrExit,	// return возврат ошибки, exıt прерывание и выход из скрипта 
			$veiwRes		// viewError показать результат выполнения метода, работает, если $returnOrExit = return 
	)
	{
		// таблица с пользователями сайта 
		//$users = $this->getFromConfig('tables.users');		
		
			// делаем запрос в БД по паролю что ввел пользователь
		$query = "
				SELECT * 
				FROM 
					{$this->table}
				WHERE 
					password = :password
				";
		$params = 	[ 
						'password' => $pass
					];
			
			// проверяем пользователя в базе данных по паролю
		$res = $this -> objDatabase -> Query($query, $params , 1, 1);	
		//var_dump($res); echo '<br><br>'; 

			// получаем из массива данных пароль
		$passFromBase = $res[0]['password'];
		// echo 'logFromBase '.$logFromBase.'<br>';
		
			// проверяем пароль на совпадение
		if($passFromBase != $pass and $returnOrExit == "return")
		{
				// создаем переменную, в которую кладем текст ошибки
				$error = 'errorCheckPassword';
				
				// если нужно показать результат выполнения метода $veiwRes = view и была ошибка
				if( $veiwRes == 'viewError')
				{
					// показываем ошибку для отладки
					//echo "errorCheckPassword = Error";
					
					// выходим
					exit();
				}					
			// возвращаем ошибку
			return $error;
		}	

			// если было выбрано выйти из скрипта exit
		if($passFromBase != $pass and $returnOrExit == "exit")
		{				
			// прекращаем выполнение скрипта
			exit();
		} 		
	}	
	
		// проверяем на совпадение логин
	public function checkLogin(
			$log,			// логин
			$returnOrExit,	// return возврат ошибки, exıt прерывание и выход из скрипта 
			$veiwRes		// viewError показать результат выполнения метода, работает, если $returnOrExit = return 
			)
	{
		

		// таблица с пользователями сайта 
		//$users = $this->getFromConfig('tables.users');	
		
			// делаем запрос в БД по логину что ввел пользователь
		$query = "
				SELECT * 
				FROM 
					{$this->table}
				WHERE 
					login = :login 
				";
		$params = 	[ 
						'login' => $log 
					];
			 
			// проверяем пользователя в базе данных по логину
		$res = $this -> objDatabase -> Query($query, $params , 1, 1);	
		//var_dump($res); echo '<br><br>'; 
  
			// получаем из массива данных логин
		$logFromBase = $res[0]['login'];
		//echo 'logFromBase '.$logFromBase.'<br>';
		  
			// проверяем логин на совпадение
		if($logFromBase != $log and $returnOrExit == "return")
		{
			// создаем переменную, в которую кладем текст ошибки
			$error = 'errorCheckLogin';
			
			// если нужно показать результат выполнения метода $veiwRes = view и была ошибка
			if( $veiwRes == 'viewError')
			{
				// показываем ошибку для отладки
				//echo "errorCheckPassword = Error";
				
				// выходим
				exit();
			}				 
				
			// возвращаем ошибку
			return $error; 
		}			
					
		// если было выбрано выйти из скрипта exit
		if($logFromBase != $log and $returnOrExit == "exit")
		{				
			// прекращаем выполнение скрипта
			exit();
		} 
 	 			
	}	
	
		// обновляем ip
	public function updateIp(
			$log,		// логин
			$ip			// ip
	)
	{

		// таблица с пользователями сайта 
		//$users = $this->getFromConfig('tables.users');	
		
			// делаем запрос в БД по логину что ввел пользователь
		$query = "
				UPDATE 
					{$this->table}
				SET 
					ip  = :ip 
			WHERE 
				login = :login 
			";
		$params = 	[ 
						'ip' => $ip,
						'login' => $log 
					];			// проверяем пользователя в базе данных по логину
		$this -> objDatabase -> Query($query, $params, 0, 0);			
	}	
	
	public function checkCaptcha()
	{
		if ($_SERVER['REQUEST_METHOD'] === 'POST') 
		{

			if (!empty($_POST['g-recaptcha-response'])) 
			{
				
				// ключ на сайте от рекапчи 
				$secret = $this -> getFromConfig(
						'tokens.RecaphaSecretKey'	// ключ  из конфига  
				); 	
					
				$response = $_POST['g-recaptcha-response'];

				// Делаем запрос к Google с настройками SSL
				$context = stream_context_create([
					'ssl' => [
						'verify_peer' => false,
						'verify_peer_name' => false,
					],
					'http' => [
						'timeout' => 10
					]
				]);
				$verify = @file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$secret}&response={$response}&remoteip=" . $_SERVER['REMOTE_ADDR'], false, $context);
				$captcha_success = $verify ? json_decode($verify) : null;

				if ($captcha_success && $captcha_success->success) 
				{
					// Всё хорошо ✅
					return true;
				}
				else 
				{
					// Ошибка капчи ❌
					return false;
				}
			} 
			else 
			{
				// Поле g-recaptcha-response пустое ❗
				$_SESSION['error_message'] = 'Нажмите я не робот!';
				return false;
			}
		}

		// Если запрос не POST
		return false;
	}

		// проверяем права у логина
	public function checkRights(
			$log			// логин
	)
	{
			// делаем запрос в БД по логину что ввел пользователь
		$query = "
				SELECT * 
				FROM 
					{$this->table}
				WHERE 
					login = :login 
				";
		$params = 	[ 
						'login' => $log 
					];
			 
			// проверяем пользователя в базе данных по логину
		$res = $this -> objDatabase -> Query($query, $params , 1, 1);	
		//var_dump($res); echo '<br><br>'; 
  
			// получаем из массива данных логин
		$Rights = $res[0]['rights'];
		//echo 'Rights '.$Rights.'<br>';
		  
			// возвращаем Rights
			return $Rights; 
		}			

		// получим все данные из users по логину $log 
	public function getAllFromUsersByLogin(
		$log	// логин
	)
	{
		// делаем проверку есть ли вообще $log 
		if( $log != '')
		{
			
				// делаем запрос в БД по логину что ввел пользователь
			$query = "
					SELECT 
				* 
				FROM 
					{$this->table}
				WHERE 
					login = :login 
				";
			$params = 	[ 
							'login' => $log 
						];				// проверяем пользователя в базе данных по логину
			$res = $this -> objDatabase -> Query($query, $params , 1, 1);	
			
			
			// проверяем не пустой ли массив 
			if( !empty($res) )
			{
				//print_r($res); echo '<br><br>'; 
				
				return $res; 
			}
			else
			{
				return false; 
			}	 			
		}
		else
		{
			return false; 
		}

	}	


 		
	 
	
	
}	
	
	