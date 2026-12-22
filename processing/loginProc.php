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
		
		// Аккаунт, в котором работает пользователь
		$membership = $objAccess->findMembership($MassUserData['id_user']);
		// Открыл ссылку-приглашение и вошёл, чтобы принять его: аккаунта у него может ещё не быть
		$has_invite = !empty($_SESSION['invite_token']) && $MassUserData['status'] === 'active'
			&& $objMembers->findInvite($_SESSION['invite_token']) !== null;
		if ($membership === null && !$has_invite) {
			$_SESSION['error_message'] = 'Нет доступа ни к одному аккаунту. Обратитесь к администратору.';
			redirect($config['redirects']['login_redirect_url']);
		}

		$objAccess->signIn($MassUserData, (int)($membership['id_account'] ?? 0));
		redirect($has_invite ? '/invite.php' : $objAccess->homeUrl());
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
