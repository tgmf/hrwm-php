<?php
header('Content-Type: text/html; charset=utf-8');
// обработчик ответов ботов 
// botIndex.php
// https://helpseller.ru/__HR/botIndex.php

// Получено обновление
// Определили токен → определили бота
// Получили chat_id → определили пользователя
// Из users_fsm узнали, в каком он состоянии
// Из fsm_states узнали, что ему сейчас показывать
// Отправили сообщение
// Обновили его состояние



/*   
Универсальная правильная логика
Ваша "Новая логика" идеальна для колбеков. На самом деле, это универсальный паттерн для любого действия, меняющего состояние 
(команды, ввод текста, который ожидается в данном состоянии и т.д.).
Вот как будет выглядеть полный, универсальный и правильный алгоритм:

Получить Обновление (Update от Telegram).
        // ПОЛУЧАЕМ ДАННЫЕ О ПОЛЬЗОВАТЕЛЕ ИЗ ОБНОВЛЕНИЯ ТГ
        $chat_id     = $update['message']['chat']['id']; 			// chat_id
        $first_name  = $update['message']['from']['first_name'];	// first_name
        $last_name   = $update['message']['from']['last_name'];		// last_name
        $user_name   = $update['message']['from']['username'];		// user_name
		$text 		 = $update['message']['text']; 					// текст сообщения 
        $message_id  = $update['message']['message_id'];			// message_id 

Идентифицировать Сущности:
Определить бота по токену.

Определить пользователя по chat_id.

Определить связанный с ботом сценарий.


Проанализировать Ввод:
Это колбек (callback_query)?
Это команда (/start, /menu)?
Это обычный текст (message['text'])?
Определить Следующее Состояние (next_state):
Если это колбек: Распарсить callback_data (например, B{id_bot}_S{id_scenario}_C{current_state}_T{target_state}) и извлечь из него target_state. 
Это и есть наш next_state.
Если это команда/текст: Запросить из вашей таблицы fsm_states запись, где state_key равен текущему состоянию пользователя И где есть обработчик 
для полученной команды/текста. Если такой переход найден, его target — это наш next_state.
Если переход не найден (невалидный ввод): next_state не определен. В этом случае можно либо ничего не делать, либо отправить сообщение 
"Я вас не понимаю", либо повторно отправить сообщение для текущего состояния.
Выполнить Переход (если next_state определен):
Шаг 5.1 (САМЫЙ ВАЖНЫЙ): Обновить запись в таблице users_fsm, установив для пользователя current_state = next_state.
Шаг 5.2: Получить из таблицы fsm_states все данные для состояния next_state (текст, клавиатуру, тип и т.д.).
Шаг 5.3: Сформировать и отправить пользователю сообщение на основе данных из шага 5.2.


*/


$id_bot_from_webhook = $_GET['id']; // получим id_bot 

// ПРОВЕРИМ ПРИШЕЛ ЛИ id_bot от ТГ  
if( $id_bot_from_webhook != '' )
{
    // ПОДКЛЮЧАЕМ ФАЙЛ КОНФИГУРАЦИИ  
    $config = require(__DIR__ . '/config.php');

    // ПОДГРУЖАЕМ КЛАССЫ
    require_once 'classes/requireClasses.php';
    // передаём объект
    $objBots->getObjDatabase($objData);
    $objSubscribers->getObjDatabase($objData);
    $objFSM->getObjDatabase($objData);
    $objFSMstates->getObjDatabase($objData);
    $objScenarios->getObjDatabase($objData);
    $objTests->getObjDatabase($objData);
    $objTest->getObjDatabase($objData);
    
    // ПРОВЕРЯЕМ БОТ
    $AllAboutBot = $objBots->getAllAboutBot(
        $id_bot_from_webhook        // id_bot на сайте   
    );
    
    $token 				= $AllAboutBot[0]['token'];					// получим токен бота 
    $bot_name_user 		= $AllAboutBot[0]['bot_name_user'];			// имя бота 
    $date_time_created 	= $AllAboutBot[0]['date_time_created'];		// дата создания бота 
    $status 			= $AllAboutBot[0]['status'];				// статус подключения (Подключен) 
    $id_user 			= $AllAboutBot[0]['id_user'];  				// id_user 

    // Получаем тело POST-запроса от Telegram
    $content = file_get_contents("php://input");
    $update = json_decode($content, true);
    
    // Проверяем, есть ли  
    if( isset($update['message']) ) 
    {
        // ПОЛУЧАЕМ ДАННЫЕ О ПОЛЬЗОВАТЕЛЕ ИЗ ОБНОВЛЕНИЯ ТГ
        $chat_id     = $update['message']['chat']['id']; 			// chat_id
        $first_name  = $update['message']['from']['first_name'];	// first_name
        $last_name   = $update['message']['from']['last_name'];		// last_name
        $user_name   = $update['message']['from']['username'];		// user_name
		$text 		 = $update['message']['text']; 					// текст сообщения 
        $message_id  = $update['message']['message_id'];			// message_id 


        // ПРОВЕРЯЕМ ИЛИ СОЗДАЕМ ПОЛЬЗОВАТЕЛЯ 
        $objSubscribers -> createSubscriber(
            $id_user,               // id_user пользователя сайта (админ бота) 
            $id_bot_from_webhook,   // id_bot бота 
            $chat_id,               // chat_id подписчика 
            $first_name,            // first_name имя
            $last_name,             // last_name фамилия
            $user_name              // user_name ник     
        );        
        
        // МАССИВ ТЕКУЩЕГО СОСТОЯНИЯ 
        $MassCurrentstate = $objFSM -> getCurrentState(
            $chat_id,               // id пользователя в ТГ 
            $id_bot_from_webhook    // id_bot 
        );
		// ТЕКУЩЕЕ СОСТОЯНИЕ  
		$current_state = $MassCurrentstate[0]['current_state'];
		// НАЗВАНИЕ МОДУЛЯ		
		$module_key = $MassCurrentstate[0]['module_key'];
		// ID МОДУЛЯ 
		$module_id = $MassCurrentstate[0]['module_id'];

		// ID_SCENARIO 
		$id_scenario = $objScenarios -> getIdScenarioByIdBot(
			$id_bot_from_webhook 
		);

        // ПОЛУЧИМ ТЕКУЩИЙ ШАГ  
        $CurrentStep = $objFSMstates -> getCurrentStep(
            $id_scenario,           // id_scenario
            $current_state,         // state_key ключ состояния  
            $module_key,            // module_key ключ состояния 
            $module_id           	// next_module_id  
        );

		// ОБРАБОТКА МОДУЛЬНЫХ СОСТОЯНИЙ 
		// если module_key = test
		if( $module_key === 'test' )
		{
			require_once 'handlers/handlerTest.php';
		}
        

        // MESSAGE_TEXT
        $message_text = $CurrentStep[0]['message_text'];
		
		$StatusProgressBar = $objTests->getStatusProgressBar(
				$module_id 
		);
		
		if( $StatusProgressBar === 'checked' )
		{
			$ProgressBar = $objTest->generateProgressBar(
				$current_state,
				$module_id
			);
			
			$message_text = "$ProgressBar\n\n" . $message_text;
		}        
		
        // KEYBOARD
        $keyboard = $CurrentStep[0]['keyboard_json'];
        $keyboard = json_decode($keyboard, true);
 			
        // СЛЕДУЮЩЕЕ СОСТОЯНИЕ (ключ следующего шага) next_state
        $next_state = $CurrentStep[0]['next_state'];
        // NEXT_MODULE_KEY следующего шага next_module_key         
		$next_module_key = $CurrentStep[0]['next_module_key'];
		// NEXT_MODULE_ID
		$next_module_id = $CurrentStep[0]['next_module_id'];
		
		// ОБНОВИМ СЛЕДУЮЩЕЕ СОСТОЯНИЕ
		$objFSM -> setCurrentState(
				$chat_id,               // id пользователя в ТГ 
				$id_bot_from_webhook,   // id_bot 
				$next_state,            // next_state следующее состояние (ключ следующего шага) 
				$next_module_key,       // module_key  
				$next_module_id         // next_module_id   
		); 	       
			// Отправляем приветственное сообщение
			$objTGbot->sendMessage(
				$token, 
				$chat_id, 
				$message_text, 
				$keyboard
			);

					
    } 
 

    // Обработка callback-запроса (нажатие на inline-кнопку)
    if (isset($update['callback_query'])) 
	{
        $callback_id = $update['callback_query']['id'];               // ID callback-запроса
        $chat_id     = $update['callback_query']['from']['id'];       // ID пользователя
        $data        = $update['callback_query']['data'];             // Данные кнопки
        $message_id  = $update['callback_query']['message']['message_id']; // ID сообщения

        // обязательно ответить на callback-запрос, чтобы убрать "крутилку"
        $objTGbot->answerCallbackQuery($token, $callback_id);

       // МАССИВ ТЕКУЩЕГО СОСТОЯНИЯ 
        $MassCurrentstate = $objFSM -> getCurrentState(
            $chat_id,               // id пользователя в ТГ 
            $id_bot_from_webhook    // id_bot 
        );
		// ТЕКУЩЕЕ СОСТОЯНИЕ  
		$current_state = $MassCurrentstate[0]['current_state'];
		// НАЗВАНИЕ МОДУЛЯ		
		$module_key = $MassCurrentstate[0]['module_key'];
		// ID МОДУЛЯ 
		$module_id = $MassCurrentstate[0]['module_id'];
		
		// ID_SCENARIO 
		$id_scenario = $objScenarios -> getIdScenarioByIdBot(
			$id_bot_from_webhook 
		);

        // ПОЛУЧИМ ТЕКУЩИЙ ШАГ  
        $CurrentStep = $objFSMstates -> getCurrentStep(
            $id_scenario,           // id_scenario
            $current_state,         // state_key ключ состояния  
            $module_key,            // module_key ключ состояния 
            $module_id           	// next_module_id  
        );

		// ОБРАБОТКА МОДУЛЬНЫХ СОСТОЯНИЙ 
		// если module_key = test
		if( $module_key === 'test' )
		{
			require_once 'handlers/handlerTest.php';
			
			// посчитать результаты теста 
			$res_message_text = $objTest->calculateTestResults(
				$id_user,				// id_user
				$id_bot_from_webhook,	// id_bot
				$id_scenario,			// id_scenario
				$module_key,			// module_key
				$module_id,				// module_id
				$chat_id,				// chat_id
				$num_try				// num_try номер попытки 				
					
			);				
			
		}

		// получим сообщение в текущем состоянии 
		$message_text = $CurrentStep[0]['message_text'];
		$message_text = stripslashes($message_text);             // Превращает \\n в \n
		$message_text = str_replace('\n', "\n", $message_text);  // Превращает \n в перенос строки 
 
		$StatusProgressBar = $objTests->getStatusProgressBar(
				$module_id 
		);
		
		if( $StatusProgressBar === 'checked' )
		{
			$ProgressBar = $objTest->generateProgressBar(
				$current_state,
				$module_id
			);
			
			$message_text = "$ProgressBar\n\n" . $message_text;
		}
		 
        // получим keyboard
        $keyboard = $CurrentStep[0]['keyboard_json'];
        $keyboard = json_decode($keyboard, true);

		
		// получим type_text
		$type_text_now = $CurrentStep[0]['type_text'];	


        // получим next_state следующее состояние (ключ следующего шага) 
        $next_state = $CurrentStep[0]['next_state'];
        // получим module_key следующего шага        
		$next_module_key = $CurrentStep[0]['next_module_key'];
		// получим next_module_id
		$next_module_id = $CurrentStep[0]['next_module_id'];
        // следующее состояние
        $objFSM -> setCurrentState(
            $chat_id,               // id пользователя в ТГ 
            $id_bot_from_webhook,   // id_bot 
            $next_state,            // next_state следующее состояние (ключ следующего шага) 
            $next_module_key,       // module_key  
            $next_module_id        // next_module_id    
        ); 
			// отправим сообщение 
			$objTGbot->editMessageText(
				$token, 
				$chat_id, 
				$message_id, 
				/* 'Было нажато: '.$type_text.
				' Сейчас: '.$current_state.
				' '.$type_text_now.
				' '. */$message_text, 
				$keyboard
			);	
	

		

		
    }
}

  

?>

