<?php
// botsDeleteProc.php
// https://helpseller.ru/__HR/processing/bots/botsDeleteProc.php
header('Content-Type: text/html; charset=utf-8'); 

    // Подключение конфигурации и классов
    $config = require(__DIR__ . '/../../config.php');
    require_once(__DIR__ . '/../../classes/requireClasses.php');
      
	// открываем сессию
	$objSession->startSession();
	// проверям пользователя в сессии 
	$objSession->checkUserInSession($_SESSION['login']);
	 
	$id_user = $objAccess->accountId();
	$objAccess->requireCan('bots');

    // Передаём соединение с БД в объект objBots
	$objToasts->getObjDatabase($objData);
	$objBots->getObjDatabase($objData);
	// var_dump( $objBots);
	 
    // Передаём objToasts в объект objBots	
	$objBots->getobjToasts($objToasts); 

	
	// УДАЛИТЬ BOT ПОЛЬЗОВАТЕЛЯ НА САЙТЕ	
	// проверяем есть ли что в $id_bot_delete
	if( $id_bot_restore != '' )
	{
		// echo $id_user.'<br>';
		// echo $id_bot_restore.'<br>';
		// echo $restore_bot_name_tg_hidden.'<br>';
		
		// УДАЛИТЬ Bot пользователя на сайте
		$objBots->DeleteOrRestoreBot(
				$id_user,					// id пользователя на сайте
				$id_bot_restore,				// id_bot
				$restore_bot_name_tg_hidden,	// bot_name_tg
				0,							// status_delete статус удаления бота (если 1, то бот отключается и перемещается в корзину)	
				'Восстановлен'					// status статус 'Удален' 'Восстановлен'	
		);		
	}	 
	
	// редирект на страницу контроллера
	$objBots->redirect($objBots->URLbots);
	
	
?>

