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
	 
	$id_user = $_SESSION['id_user'];
	

    // Передаём соединение с БД в объект objProfile
    $objProfile->getObjDatabase($objData);
	// var_dump( $objProfile);

	// Обновить или создать запись профайла пользователя на сайте  
	$objProfile-> insertUpdateUserProfile(
		$id_user,
		$first_name_user,
		$last_name_user,
		$email,
		$phone,
		$company_name_user,
		$company_field_of_activity
	);
	
	// редирект на страницу контроллера
	$objProfile->redirect($objProfile->URLprofile);
?>

