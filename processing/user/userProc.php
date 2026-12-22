<?php
// processing/profile/userProc.php

header('Content-Type: text/html; charset=utf-8'); 

    // Подключение конфигурации и классов
    $config = require(__DIR__ . '/../../config.php');
    require_once(__DIR__ . '/../../classes/requireClasses.php');
      
	// открываем сессию
	$objSession->startSession();
	// проверям пользователя в сессии 
	$objSession->checkUserInSession($_SESSION['login']);
    
    $id_user = $objAccess->userId();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $id_user_tg = $_POST['id_user_tg'] ?? '';
		
    // Передаём соединение с БД в объекты
    $objUser->getObjDatabase($objData);
    $objLogin->getObjDatabase($objData);

	// Смена логина или пароля — только с текущим паролем и по тем же правилам, что при входе
	$error = '';
	if ($login !== $_SESSION['login'] || $password !== '') {
		if ($objLogin->verifyPassword($current_password, $_SESSION['login'], 'return', '') !== null) {
			$error = 'Неверный текущий пароль.';
		} elseif ($login !== $_SESSION['login'] && $objLogin->validationLogin($login, 'return', '') !== null) {
			$error = 'Логин: от 8 до 64 символов без пробелов.';
		} elseif ($login !== $_SESSION['login'] && $objUser->isLoginTaken($login, $id_user)) {
			$error = 'Этот логин уже занят.';
		} elseif ($password !== '' && $objLogin->validationPassword($password, 'return', '') !== null) {
			$error = 'Пароль: от 8 до 64 символов без пробелов.';
		}
	}
	if ($error !== '') {
		$_SESSION['user_settings_error'] = $error;
		$objUser->redirect($objUser->URLuser);
	}

	// Обновить или создать запись профайла пользователя на сайте  
	$objUser-> UpdateUsersByIdUser(
		$id_user,
		$login,
		$password,
		$id_user_tg
	);
	
	// страницы ищут пользователя по логину из сессии
	$_SESSION['login'] = $login;

	// редирект на страницу контроллера
	$objUser->redirect($objUser->URLuser);
?>
