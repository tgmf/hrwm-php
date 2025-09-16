<?php
// botsProc.php
// https://helpseller.ru/__HR/processing/bots/botsProc.php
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
	
    // Передаём objTGbot в объект objTGbot	
	$objBots->getobjTGbot($objTGbot); 


	// СОЗДАТЬ BOT ПОЛЬЗОВАТЕЛЯ НА САЙТЕ	
	// проверяем есть ли что в $token
	if( $token != '' AND $create_bot == 1)
	{
		// создать Bot пользователя на сайте
		$objBots->CreateBot(
				$id_user,				// id пользователя на сайте
				$token,					// token токен бота  
				$comment, 				// comment комментарий к боту
				'https://helpseller.ru/__HR/botIndex.php'				// ссылка на обработчик 	
		);		
	}
	
	// УДАЛИТЬ BOT ПОЛЬЗОВАТЕЛЯ НА САЙТЕ	
	// проверяем есть ли что в $id_bot_delete
	if( $id_bot_delete != '' )
	{
		
		// УДАЛИТЬ Bot пользователя на сайте
		$objBots->DeleteOrRestoreBot(
				$id_user,					// id пользователя на сайте
				$id_bot_delete,				// id_bot
				$delete_bot_name_tg_hidden,	// bot_name_tg
				1,							// status_delete статус удаления бота (если 1, то бот отключается и перемещается в корзину)	
				'Удален'					// status статус 'Удален' 'Восстановлен'	
		);		
		
		// ОБНОВИТЬ Bot пользователя на сайте 
		$objBots->refreshBot(
				$id_user,					// id пользователя на сайте
				$id_bot_delete,				// id_bot 
				$delete_bot_name_tg_hidden,	// bot_name_tg 
				0,							// 1 обновлять, 0 не надо обновлять (важно при удалении бота)
				0							// 1 показывать, 0 нет (показывать уведомление об успешном обновлении или нет), важно при подключении, создании  
		);			
		
	}	
	
	// ПОДКЛЮЧИТЬ бот  ПОЛЬЗОВАТЕЛЯ НА САЙТЕ	
	// проверяем есть ли что в $id_bot_play
	if( $id_bot_play != '' )
	{
		//echo $id_bot_play.'<br>';
		
		$url = 'https://helpseller.ru/__HR/botIndex.php';
		$url .= '?id=';
		$url .= $id_bot_play;
		
		//echo $url.'<br>';
		
		// ПОДКЛЮЧИТЬ Bot пользователя на сайте 
		$objBots->playBot(
				$id_user,					// id пользователя на сайте
				$id_bot_play,				// id_bot
				$play_bot_name_tg_hidden,	// bot_name_tg  
				$url				// ссылка на обработчик 	
		);	

		// ОБНОВИТЬ Bot пользователя на сайте 
		$objBots->refreshBot(
				$id_user,					// id пользователя на сайте
				$id_bot_play,				// id_bot 
				$play_bot_name_tg_hidden, 	// bot_name_tg 
				1,							// 1 обновлять, 0 не надо обновлять (важно при удалении бота)
				0							// 1 показывать, 0 нет (показывать уведомление об успешном обновлении или нет), важно при подключении, создании  
		);	
		
	}		
	
	// ОТКЛЮЧИТЬ бот  ПОЛЬЗОВАТЕЛЯ НА САЙТЕ	stop_bot
	// проверяем есть ли что в $id_bot_stop
	if( $id_bot_stop != '' )
	{
		// echo $id_bot_stop.'<br>'; 
		
		
		// ОТКЛЮЧИТЬ Bot пользователя на сайте 
		$objBots->stopBot(
				$id_user,					// id пользователя на сайте
				$id_bot_stop,				// id_bot 
				$stop_bot_name_tg_hidden	// bot_name_tg
		);		
		
		// ОБНОВИТЬ Bot пользователя на сайте 
		$objBots->refreshBot(
				$id_user,					// id пользователя на сайте
				$id_bot_stop,				// id_bot 
				$stop_bot_name_tg_hidden, 	// bot_name_tg 
				1,							// 1 обновлять, 0 не надо обновлять (важно при удалении бота)
				0							// 1 показывать, 0 нет (показывать уведомление об успешном обновлении или нет), важно при подключении, создании  
		);				
		
	}	  
	
	// ОБНОВИТЬ бот  ПОЛЬЗОВАТЕЛЯ НА САЙТЕ	bot_refresh
	// проверяем есть ли что в $id_bot_refresh
	if( $id_bot_refresh != '' )
	{
		//echo $id_bot_refresh.'<br>'; 
		
		
		// ОБНОВИТЬ Bot пользователя на сайте 
		$objBots->refreshBot(
				$id_user,						// id пользователя на сайте
				$id_bot_refresh,				// id_bot 
				$refresh_bot_name_tg_hidden, 	// bot_name_tg 
				1,								// 1 обновлять, 0 не надо обновлять (важно при удалении бота)
				1								// 1 показывать, 0 нет (показывать уведомление об успешном обновлении или нет), важно при подключении, создании  
		);		
	}	
 

	
	// редирект на страницу контроллера
	$objBots->redirect($objBots->URLbots);
	
	
?>

