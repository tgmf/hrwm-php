<?php
/*  
	открытие сессии
	закрытие сессии
	положить в сессиию логин 
	
	
*/

class Session
{
	
    private $config;

    // Получаем конфиг снаружи
    public function __construct($config) {
        $this->config = $config;
    }	
	
		// получаем ссылку redirects из конфига по ключу
    function getRedirectLink(
			$key	// ключ от таблицы из конфига 
	) 
	{
		// делаем проверку есть ли такая таблица в конфиге по ключу 
		if (isset($this->config['redirects'][$key])) 
		{
			// если есть то возвращаем имя таблицы 
			return $this->config['redirects'][$key];
		} 
		else 
		{
			// если нет то выводим ошибку что такой таблицы нет 
			throw new Exception("Ссылка с ключом '{$key}' не найдена в конфиге.");
		}		
		
    }
	
		// редирект 
	function redirect($url) {
		echo "<script> window.setTimeout(function() { window.location = '{$url}'; }, 1); </script>";
		exit();
	}	
	
	
	// открываем сессию
	function startSession()
	{
		if (session_status() === PHP_SESSION_NONE) {
			$is_https = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
				|| strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
			ini_set('session.use_strict_mode', '1');
			session_set_cookie_params([
				'lifetime' => 0,
				'path' => '/',
				'secure' => $is_https,
				'httponly' => true,
				'samesite' => 'Lax',
			]);
			session_start();
		}

		$this->rejectCrossSitePost();
	}	

	// CSRF: every page and handler of the app starts its session here, so a POST sent by another site's page is
	// refused in one place. Browsers always add Origin to such a POST. The blog and site forms also keep their token.
	private function rejectCrossSitePost()
	{
		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;

		$source = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
		if ($source === '') return; // not a browser form: the SameSite cookie is the protection

		$parts = parse_url($source);
		$source_host = strtolower(($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : ''));
		if ($source_host !== strtolower($_SERVER['HTTP_HOST'] ?? '')) {
			http_response_code(403);
			exit('Forbidden');
		}
	}
		 
	// ложим в сессию логин
	function logInSession($log)
	{ 		
		$_SESSION['log'] = $log; 
	}	
		 
	// ложим в сессию IdCRM
	function IdCRMInSession($IdCRM)
	{ 		
		$_SESSION['IdCRM'] = $IdCRM; 
	}	
	
	// ложим в сессию айпи
	function ipInSession($ip)
	{ 		
		$_SESSION['ip'] = $ip; 
	}	
	
	// ложим в сессию айпи
	function RightsInSession($Rights)
	{ 		
		$_SESSION['Rights'] = $Rights; 
	}
	
	// ложим в сессию имя
	function NameInSession($Name)
	{ 		
		$_SESSION['Name'] = $Name; 
	}	
		
	// проверяем есть ли пользователь в сессии
	function checkUserInSession(
					$userSessionData	// переменная или массив данных о пользователе в сессии 
	)
	{ 		 
			// если пользователя нет в сессии то редиректим на страницу входа 
		if (!isset($userSessionData) || empty($userSessionData)) 
		{	 
			// получаем ссылку для редиректа из конфига 
			$url = $this -> getRedirectLink('login_redirect_url'); 			
			
			// возвращаем пользователя на страницу входа 
			$this -> redirect($url);	 
		}

	}	
	  
	// уничтожаем сессию
	function closeSession()
	{
		$_SESSION = array();
		session_destroy();	
	}	
	
}