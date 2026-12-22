<?php
// loginProc.php
header('Content-Type: text/html; charset=utf-8'); 
// Получение данных из формы
$btnLogin = isset($_POST['btnLogin']) ? $_POST['btnLogin'] : null;
$log = isset($_POST['log']) ? $_POST['log'] : '';
$pass = isset($_POST['pass']) ? $_POST['pass'] : '';
$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

//echo 'IP пользователя: ' . $ip . '<br>';

// Проверяем, нажата ли кнопка "Войти"
if (isset($btnLogin)) {
    // Подключение конфигурации и классов
    $config = require(__DIR__ . '/../config.php');
    require_once '../classes/requireClasses.php';
    
    // Стартуем сессию
    $objSession->startSession();
    
    // Передаём соединение с БД в объекты
    foreach ([$objLogin, $objBlock, $objErrors] as $obj) {
        $obj->getObjDatabase($objData);
    }
	
		// Всё хорошо, продолжаем обработку данных пользователя 
	if ($objLogin->checkCaptcha()) 
	{
		// Снимаем блокировки старше 29 минут (не зависим от крона)
		$objBlock->unlockUsers(29);

		// Проверяем, заблокирован ли IP
		if ($objBlock->checkStatusBlockUserIP($ip) === "locked") {
			redirect($config['redirects']['login_redirect_url']);
		}
		
		// Логируем попытку входа
		$objErrors->logLoginAttempt($ip, $log);

		// Проверка количества неправильных попыток
		checkAndLockIP($objBlock, $ip, $config);

		// Проверка логина
		if (!processValidation($objLogin->validationLogin($log, 'return', ''), $objErrors, $ip)) {
			checkAndLockIP($objBlock, $ip, $config);
		}

		// Проверка пароля
		if (!processValidation($objLogin->validationPassword($pass, 'return', ''), $objErrors, $ip)) {
			checkAndLockIP($objBlock, $ip, $config);
		}

		// Проверка логина в базе данных
		if (!processValidation($objLogin->checkLogin($log, 'return', ''), $objErrors, $ip)) {
			checkAndLockIP($objBlock, $ip, $config);
		}

		// Проверка пароля
		if (!processValidation($objLogin->verifyPassword($pass, $log, 'return', ''), $objErrors, $ip)) {
			checkAndLockIP($objBlock, $ip, $config);
		}
    
		// обновим ip адрес в таблице пользователей по $log
		$objLogin->updateIp(
				$log,		// логин
				$ip			// ip
		);	
 
		// получим MassUserData все данные что есть по $log в users и положим их в сессию 
		// получим все данные из users по логину $log 
		$MassUserData = $objLogin->getAllFromUsersByLogin(
			$log	// логин
		);	
		
		// id пользователя на сайте	
		$id_user = $MassUserData['id_user'];
		// логин на сайте	
		$login = $MassUserData['login'];
		// ip адрес пользователя
		$ip = $MassUserData['ip']; 
		// 	права (роль пользователя)
		$rights = $MassUserData['rights'];
		// 		id пользователя в телеграмм	
		$id_user_tg = $MassUserData['id_user_tg'];
		 
		// Аккаунт, в котором работает пользователь
		$membership = $objAccess->findMembership($id_user);
		if ($membership === null) {
			$_SESSION['error_message'] = 'Нет доступа ни к одному аккаунту. Обратитесь к администратору.';
			redirect($config['redirects']['login_redirect_url']);
		}

		// Новый id сессии после входа (защита от фиксации сессии)
		session_regenerate_id(true);

		// Сохраняем в сессию
		$_SESSION['id_user'] = $id_user;
		$_SESSION['id_account'] = (int)$membership['id_account'];
		$_SESSION['login'] = $login;
		$_SESSION['ip'] = $ip;
		$_SESSION['rights'] = $rights;
		$_SESSION['id_user_tg'] = $id_user_tg;

		// Редирект в зависимости от прав
		switch ($rights) 
		{
			case 'Admin':
				redirect($config['redirects']['admin_redirect_url']);
				break;
			case 'User':
				redirect($config['redirects']['user_redirect_url']);
				break;
			default:
				redirect($config['redirects']['login_redirect_url']);
				break;
		}
	} 
	else 
	{
		// echo 'Проверка не пройдена, показать сообщение или остановить процесс '.'<br>';
		redirect($config['redirects']['login_redirect_url']);
	}	
}

// --- Функции ---

/**
 * Универсальная функция для перенаправления
 */
function redirect($url) {
    echo "<script> window.setTimeout(function() { window.location = '{$url}'; }, 1); </script>";
    exit();
}

/**
 * Проверка ошибок и сохранение в базу
 */
function processValidation($validationResult, $objErrors, $ip) {
    if (!empty($validationResult)) {
        $objErrors->setError($validationResult, $ip);
        return false;
    }
    return true;
}

/**
 * Проверка количества попыток входа и блокировка IP при необходимости
 */
function checkAndLockIP($objBlock, $ip, $config) {
    $attempts = $objBlock->checkCountIncorrectAttempts($ip, 29);
    //echo "Количество неверных попыток за 29 минут: $attempts<br>";

    if ($attempts >= 3) {
        $checkUserIP = $objBlock->checkUserIP($ip);
        $objBlock->lockUserIP($ip, 29, $checkUserIP, 'locked', 'disabled');

        // После блокировки сразу проверяем статус
        if ($objBlock->checkStatusBlockUserIP($ip) === "locked") {
            redirect($config['redirects']['login_redirect_url']);
        }
    }
}
?>
