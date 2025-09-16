<?

// handlerTest.php
// МОДУЛЬ ТЕСТ
// обработка сохранение ответов 

 /* // id_bot
$id_bot_from_webhook
// получим из массива текущее состояние пользователя 
$current_state = $MassCurrentstate[0]['current_state'];		
// получим модуль где находится пользователь 
$module_key = $MassCurrentstate[0]['module_key'];
// получим module_id
$module_id = $MassCurrentstate[0]['module_id'];		
// определяем id_scenario который подключен к боту $id_bot_from_webhook
$id_scenario	
// ID callback-запроса	
$callback_id = $update['callback_query']['id'];   
// ID пользователя		
$chat_id     = $update['callback_query']['from']['id']; 
// Данные кнопки		
$data = $update['callback_query']['data'];  */

// кодировка
// data = 'test_'.$id_test.'_'.$id_this_info_block.'_QuestionVar_score_1'
			

/*     // подключаем файл конфигурации  
    $config = require(__DIR__ . '/../config.php');

    // подгружаем классы
    require_once '../classes/requireClasses.php';
    // передаём объект
    $objBots->getObjDatabase($objData);
    $objSubscribers->getObjDatabase($objData);
    $objFSM->getObjDatabase($objData);
    $objFSMstates->getObjDatabase($objData);
    $objScenarios->getObjDatabase($objData);
    $objTest->getObjDatabase($objData); */

	// посчитаем номер попытки 
	$num_try = $objTest->countNumTry(
		$current_state,// current_state
		$module_id,	// module_id
		$chat_id	// id_test
	);
	
	// создадим пустую строку чтобы зафиксировать номер попытки в ней на первой же интерации где current_state == 1
	if( $current_state == 1 )
	{
		// создаем пустую строку и в нее кладем num_try по module_id chat_id
		$objTest->insertEmptyOneRecordForNumTry(
			$current_state,// current_state
			$module_id,	// module_id
			$chat_id,	// id_test
			$num_try	// num_try
		);
	}
		
	// если тип инфоблока type_text	== QuestionVar 
	if($data != '')
	{ 
		// callback-data
		$data = explode('_', $data); 
		$module_key = $data[0];
		$module_id = $data[1];
		$id_info_block = $data[2];
		$type_text = $data[3];
		$score = $data[4];
		$answer = $data[5];			
		 
		// положить сохранить запись ответа на тест с блока вопрос с вариантами ответов 
		$objTest->saveVarAnswerTestInHistoryTest(
			$id_bot_from_webhook,
			$id_user,  
			$id_scenario, 
			$module_key,  
			$module_id,  
			$type_text,
			$id_info_block,  
			$chat_id,     
			$current_state,  
			$answer,  
			$score,  
			$num_try     
		);	
		
/* 		// если тип инфоблока Results 
		if( $type_text === 'Results' )
		{ */


		/* } */
	}
	


        // $id_scenario,            // id_scenario
        // $current_state,          // state_key ключ состояния  
        // $module_key,             // module_key ключ состояния 
        // $module_id           	// next_module_id  
		// $$text 					// текст сообщения 
        // $chat_id     = $update['message']['chat']['id']; 			// chat_id
        // $first_name  = $update['message']['from']['first_name'];	// first_name
        // $last_name   = $update['message']['from']['last_name'];		// last_name
        // $user_name   = $update['message']['from']['username'];		// user_name
		// $text 		 = $update['message']['text']; 					// текст сообщения 
        // $message_id  = $update['message']['message_id'];			// message_id 			
		// $id_bot_from_webhook,   // id_bot бота 
		// $token 				= $AllAboutBot[0]['token'];					// получим токен бота 
		// $bot_name_user 		= $AllAboutBot[0]['bot_name_user'];			// имя бота 
		// $date_time_created 	= $AllAboutBot[0]['date_time_created'];		// дата создания бота 
		// $status 			= $AllAboutBot[0]['status'];				// статус подключения (Подключен) 
		// $id_user 			= $AllAboutBot[0]['id_user'];  				// id_user 	

/* $text = 1; */

	// если тип инфоблока type_text	== QuestionNotVar 
/*     if( $text != '' ) 
    {  */

/* 			$id_bot_from_webhook = 100;
			$id_user = 784;  
			$id_scenario = 13; 
			$module_key = 'test';  
			$module_id = 13;    
			$chat_id = 888;     
			$current_state = 5;  
			$text = 'text text text'; */

			
		// положить сохранить запись ответа на тест с блока вопрос без вариантов ответов 
		$objTest->saveNotVarAnswerTestInHistoryTest(
			$id_bot_from_webhook,
			$id_user,  
			$id_scenario, 
			$module_key,  
			$module_id,    
			$chat_id,     
			$current_state,  
			$text,  
			$num_try     
		);	
	/* } */






















