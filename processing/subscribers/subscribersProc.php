<?php
// /processing/subscribers/subscribersProc.php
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
$clear_filter = isset($_POST['clear_filter']) ? $_POST['clear_filter'] : '';

// ОЧИСТИТЬ ИСТОРИЮ ВЗАМОДЕЙСТВИЯ ПОЛЬЗОВАТЕЛЯ С БОТОМ  	
if ($id_bot_delete_history_tg_user != '' && $chat_id_delete_history_tg != '') {
	$objSubscribers->deleteHistoryTGSubscriber( 
		$id_user,					// пользователя сайта (админ бота)
		$id_bot_delete_history_tg_user,		// бота
		$chat_id_delete_history_tg		// chat_id подписчика
	);
}

// БЛОКИРОВАТЬ ИЛИ РАЗБЛОКИРОВАТЬ КАНДИДАТА В БОТЕ ВООБЩЕ ТОТАЛЬНО НА СТАРТЕ  	
if ($chat_id_lock_tg_user != '' && $id_bot_lock_tg_user != '') {
	$objSubscribers->blockSubscriber(
		$id_user,
		$id_bot_lock_tg_user,
		$chat_id_lock_tg_user
	);
}

// ПРИМЕНИТЬ ФИЛЬТР
if (isset($_POST['apply_filter'])) {
    $_SESSION['subscribers_filter'] = [
        'id_bot' => isset($_POST['filter_id_bot']) ? $_POST['filter_id_bot'] : '',
        'is_banned' => isset($_POST['filter_is_banned']) ? $_POST['filter_is_banned'] : '',
        'date_from' => isset($_POST['filter_date_from']) ? $_POST['filter_date_from'] : '',
        'date_to' => isset($_POST['filter_date_to']) ? $_POST['filter_date_to'] : '',
        'id_scenario' => isset($_POST['filter_id_scenario']) ? $_POST['filter_id_scenario'] : '',
        'current_state' => isset($_POST['filter_current_state']) ? trim($_POST['filter_current_state']) : '',
        'stuck_on_step' => isset($_POST['filter_stuck_on_step']) ? $_POST['filter_stuck_on_step'] : '',
        'days_since_last_visit' => isset($_POST['filter_days_since_last_visit']) ? (int)$_POST['filter_days_since_last_visit'] : 0,
        'filter_tag' => isset($_POST['filter_tag']) ? trim($_POST['filter_tag']) : '',
        'has_active_booking' => isset($_POST['filter_has_active_booking']) ? $_POST['filter_has_active_booking'] : '',
        'cancellation_count_min' => isset($_POST['filter_cancellation_count_min']) ? (int)$_POST['filter_cancellation_count_min'] : 0,
        'reschedule_count_min' => isset($_POST['filter_reschedule_count_min']) ? (int)$_POST['filter_reschedule_count_min'] : 0,
        'scenario_variable' => isset($_POST['filter_scenario_variable']) ? trim($_POST['filter_scenario_variable']) : '',
        'scenario_variable_value' => isset($_POST['filter_scenario_variable_value']) ? trim($_POST['filter_scenario_variable_value']) : '',
    ];
}

// Handle JSON query
if (isset($_POST['apply_json_filter'])) {
    $json_query = isset($_POST['json_query']) ? trim($_POST['json_query']) : '';
    
    if (!empty($json_query)) {
        // Validate and parse JSON
        $parsed = json_decode($json_query, true);
        
        if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
            // Store both the JSON string and parsed array
            $_SESSION['subscribers_json_query'] = $json_query;
            $_SESSION['subscribers_filter'] = $parsed;
            
            log_to_file('[subscribersProc] JSON filter applied: ' . $json_query);
        } else {
            // Invalid JSON - show error toast
            $objToasts->insertToast($id_user, 'Ошибка: некорректный JSON формат', 'danger');
            log_to_file('[subscribersProc] Invalid JSON: ' . $json_query . ' Error: ' . json_last_error_msg());
        }
    }
}

// ОЧИСТИТЬ ФИЛЬТР 
if ($clear_filter != '') {
	unset($_SESSION['subscribers_filter']);
}
// ОТФИЛЬТРОВАТЬ КАНДИДАТОВ (legacy support - just bot filter)
if ($id_bot_filt_subscribes != '') {
	$_SESSION['subscribers_filter'] = [
		'id_bot' => $id_bot_filt_subscribes
	];
}

// СОХРАНИТЬ ТЕКУЩИЙ ФИЛЬТР КАК ГРУППУ
if (isset($_POST['save_filter_as_group'])) {
	$group_name = isset($_POST['group_name']) ? trim($_POST['group_name']) : '';
	$description = isset($_POST['group_description']) ? trim($_POST['group_description']) : '';
	
	if ($group_name != '' && isset($_SESSION['subscribers_filter']) && !empty($_SESSION['subscribers_filter'])) {
		$result = $objSubscribers->createGroup(
			$id_user,
			$group_name,
			$description,
			$_SESSION['subscribers_filter']
		);
		
		// Логируем результат для отладки
		if ($result) {
			log_to_file('[subscribersProc] Группа сохранена: ' . $group_name);
		} else {
			log_to_file('[subscribersProc] Ошибка сохранения группы: ' . $group_name);
		}
	} else {
		log_to_file('[subscribersProc] Не сохранено: пустое имя или фильтр. Name: ' . $group_name);
	}
}

// ЗАГРУЗИТЬ ГРУППУ
if (isset($_POST['load_group'])) {
	$group_id = isset($_POST['group_id']) ? $_POST['group_id'] : '';
	
	if ($group_id != '') {
		$group = $objSubscribers->getGroup($id_user, $group_id);
		
		if (!empty($group)) {
			$_SESSION['subscribers_filter'] = json_decode($group['filter_criteria'], true);
		}
	}
}

// УДАЛИТЬ ГРУППУ
if (isset($_POST['delete_group'])) {
	$group_id = isset($_POST['group_id']) ? $_POST['group_id'] : '';
	
	if ($group_id != '') {
		$objSubscribers->deleteGroup($id_user, $group_id);
	}
}

// ОТПРАВИТЬ МАССОВОЕ СООБЩЕНИЕ
if (isset($_POST['send_bulk_message'])) {
	$message_template = isset($_POST['message_template']) ? trim($_POST['message_template']) : '';
	
	if ($message_template != '') {
		log_to_file('[subscribersProc] Начало массовой рассылки для user: ' . $id_user);
		
		// Initialize VariableManager with database
		$objVariableManager->getObjDatabase($objData);
		
		// Call sendBulkMessage with all required objects
		$result = $objSubscribers->sendBulkMessage(
			$id_user,
			$message_template,
			$objTGbot,           // Already initialized at top of file
			$objVariableManager, // Now has database connection
			$objBots            // Already initialized at top of file
		);
		
		// Show result through toast notification
		if ($result['success'] > 0 || $result['failed'] > 0) {
			$message = 'Отправлено: ' . $result['success'];
			if ($result['failed'] > 0) {
				$message .= ', Ошибок: ' . $result['failed'];
			}
			$objToasts->insertToast($id_user, $message, 'info');
		} else {
			$objToasts->insertToast($id_user, 'Не удалось отправить сообщения', 'warning');
		}
		
		log_to_file('[subscribersProc] Массовая рассылка завершена. Success: ' . $result['success'] . ', Failed: ' . $result['failed']);
	} else {
		log_to_file('[subscribersProc] Массовая рассылка отменена: пустое сообщение');
		$objToasts->insertToast($id_user, 'Сообщение не может быть пустым', 'warning');
	}
}

// редирект на страницу контроллера
$objSubscribers->redirectToSubscribers();