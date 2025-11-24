<?php
// subscribersProc.php
// https://helpseller.ru/__HR/processing/subscribers/subscribersProc.php
header('Content-Type: text/html; charset=utf-8'); 

    // Подключение конфигурации и классов
    $config = require(__DIR__ . '/../../config.php');
    require_once(__DIR__ . '/../../classes/requireClasses.php');
      
	// открываем сессию
	$objSession->startSession();
	// проверям пользователя в сессии 
	$objSession->checkUserInSession($_SESSION['login']);
	 
	$id_user = $_SESSION['id_user'];

    // Передаём соединение с БД в объект objBots
	$objToasts->getObjDatabase($objData);
	$objBots->getObjDatabase($objData);
	// var_dump( $objBots);
	 
    // Передаём objToasts в объект objBots	
	$objBots->getobjToasts($objToasts); 
	
    // Передаём objTGbot 	
	$objBots->getobjTGbot($objTGbot); 
	$objSubscribers->getObjDatabase($objData); 

	// Получаем POST переменные
	$id_bot_delete_history_tg_user = isset($_POST['id_bot_delete_history_tg_user']) ? $_POST['id_bot_delete_history_tg_user'] : '';
	$chat_id_delete_history_tg = isset($_POST['chat_id_delete_history_tg']) ? $_POST['chat_id_delete_history_tg'] : '';
	$id_bot_filt_subscribes = isset($_POST['select_filt_subscribes']) ? $_POST['select_filt_subscribes'] : '';
	$chat_id_lock_tg_user = isset($_POST['chat_id_lock_tg_user']) ? $_POST['chat_id_lock_tg_user'] : '';
	$id_bot_lock_tg_user = isset($_POST['id_bot_lock_tg_user']) ? $_POST['id_bot_lock_tg_user'] : '';

	// ОЧИСТИТЬ ИСТОРИЮ ВЗАМОДЕЙСТВИЯ ПОЛЬЗОВАТЕЛЯ С БОТОМ  	
	if( $id_bot_delete_history_tg_user != '' && $chat_id_delete_history_tg != '' )
	{
		$objSubscribers-> deleteHistoryTGSubscriber( 
			$id_user,					// пользователя сайта (админ бота)
			$id_bot_delete_history_tg_user,		// бота 
			$chat_id_delete_history_tg		// chat_id подписчика 	
		);
	}

	// ОТФИЛЬТРОВАТЬ КАНДИДАТОВ 	
	if( $id_bot_filt_subscribes != '' )
	{
		
		// echo $id_bot_filt_subscribes.'<br>';
		
		$objSubscribers->setAtatusIdUserIdFilterSubscribers(
			$id_user,					// пользователя сайта (админ бота)
			'Active',					// Active чтобы показать после фильтра
			$id_bot_filt_subscribes		// id_bot
		);
	}


	// БЛОКИРОВАТЬ ИЛИ РАЗБЛОКИРОВАТЬ КАНДИДАТА В БОТЕ ВООБЩЕ ТОТАЛЬНО НА СТАРТЕ  	
	if( $chat_id_lock_tg_user != '' && $id_bot_lock_tg_user != '' )
	{
		
		// echo $chat_id_lock_tg_user.'<br>';
		// echo $id_bot_lock_tg_user.'<br>';
		
		$objSubscribers-> blockSubscriber(
			$id_user,		// пользователя сайта (админ бота) 
			$id_bot_lock_tg_user,		// бота 
			$chat_id_lock_tg_user		// chat_id подписчика 	
		);
	}

	// редирект на страницу контроллера
	$objSubscribers->redirectToSubscribers();  
?>