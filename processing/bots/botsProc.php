<?php
// botsProc.php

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
	
    // Передаём objTGbot в объект objTGbot	
	$objBots->getobjTGbot($objTGbot); 

	// Передаём objScenarios в objBots (остановка триггеров/репортеров при отключении и удалении бота)
	$objScenarios->getObjDatabase($objData);
	$objBots->getobjScenarios($objScenarios);


	// бот из формы должен принадлежать пользователю
	foreach ([$id_bot_delete ?? '', $id_bot_play ?? '', $id_bot_stop ?? '', $id_bot_refresh ?? ''] as $id_bot_action) {
		if ($id_bot_action != '' && !$objBots->botBelongsToUser($id_user, $id_bot_action)) {
			$objToasts->insertToast($id_user, 'Бот не найден!', 'warning');
			$objBots->redirect($objBots->URLbots);
		}
	}

	// СОЗДАТЬ BOT ПОЛЬЗОВАТЕЛЯ НА САЙТЕ	
	// проверяем есть ли что в $token
	if( $token != '' AND $create_bot == 1)
	{
		// создать Bot пользователя на сайте
		$objBots->CreateBot(
				$id_user,				// id пользователя на сайте
				$token					// token токен бота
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

		// ПОДКЛЮЧИТЬ Bot пользователя на сайте 
		$objBots->playBot(
				$id_user,					// id пользователя на сайте
				$id_bot_play,				// id_bot
				$play_bot_name_tg_hidden,	// bot_name_tg  
		);

		// Смена часового пояса: с расписаниями/напоминаниями нужен режим fix | move (см. TimezoneChangeService)
		$objVariableManager->getObjDatabase($objData);
		$objScheduleModule->getObjDatabase($objData);
		$tz_report = $objTimezoneChangeService->change(
			$id_user,
			$id_bot_play,
			$timezones_bot,
			$tz_change_mode
		);

		if ($tz_report['result'] === 'mode_required') {
			$objToasts->insertToast(
				$id_user,
				'Часовой пояс не изменён: у бота есть расписания или напоминания, выберите «Исправить» или «Бот переезжает».',
				'warning'
			);
		} elseif ($tz_report['result'] === 'invalid') {
			$objToasts->insertToast($id_user, 'Часовой пояс не изменён: неизвестный часовой пояс.', 'warning');
		} elseif ($tz_report['result'] === 'changed' && $tz_report['mode'] !== '') {
			$summary = $tz_report['mode'] === TimezoneChangeService::MODE_FIX
				? 'Часовой пояс исправлен: слотов сдвинуто ' . $tz_report['slots_shifted'] . ', записей обновлено ' . $tz_report['users_synced'] . '.'
				: 'Бот переехал: расписаний с обновлённым рабочим временем ' . $tz_report['worktime_converted'] . '.';
			$objToasts->insertToast($id_user, $summary, 'success');
		}
		foreach ($tz_report['warnings'] as $tz_warning) {
			$objToasts->insertToast($id_user, $tz_warning, 'warning');
		}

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
