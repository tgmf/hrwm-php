<?php
// profileProc.php
// https://helpseller.ru/__HR/processing/profile/profileProc.php
header('Content-Type: text/html; charset=utf-8'); 

    // Подключение конфигурации и классов
    $config = require(__DIR__ . '/../../config.php');
    require_once(__DIR__ . '/../../classes/requireClasses.php');
      
	// открываем сессию
	$objSession->startSession();
	// проверям пользователя в сессии 
	$objSession->checkUserInSession($_SESSION['login']);
	 
	$id_user = $objAccess->userId();
	

    // Передаём соединение с БД в объект objProfile
    $objProfile->getObjDatabase($objData);
	// var_dump( $objProfile);

	// Компания — это аккаунт (accounts), в профиле человека остаётся то, что было
	$profile = $objProfile->getUserProfile($id_user, 0)[0] ?? [];
	if ($objAccess->isOwner() && isset($_POST['company_name_user'])) {
		$objAccess->saveCompany(trim($_POST['company_name_user']), trim($_POST['company_field_of_activity'] ?? ''));
	}

	// Обновить или создать запись профайла пользователя на сайте  
	$objProfile-> insertUpdateUserProfile(
		$id_user,
		$first_name_user,
		$last_name_user,
		$email,
		$phone,
		$profile['company_name_user'] ?? '',
		$profile['company_field_of_activity'] ?? ''
	);
	
	// редирект на страницу контроллера
	$objProfile->redirect($objProfile->URLprofile);
?>

