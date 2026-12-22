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

$id_user = $objAccess->accountId();
$objAccess->requireCan('candidates');
$objSubscribers->setScenarioScope($objAccess->scenarioIds());

// Передаём соединение с БД в объект objBots
$objToasts->getObjDatabase($objData);
$objBots->getObjDatabase($objData);
$objBots->getobjToasts($objToasts);
$objBots->getobjTGbot($objTGbot);
$objSubscribers->getObjDatabase($objData);

// Получаем POST переменные
$id_bot_delete_history_tg_user = $_POST['id_bot_delete_history_tg_user'] ?? '';
$chat_id_delete_history_tg = $_POST['chat_id_delete_history_tg'] ?? '';
$chat_id_lock_tg_user = $_POST['chat_id_lock_tg_user'] ?? '';
$id_bot_lock_tg_user = $_POST['id_bot_lock_tg_user'] ?? '';
$clear_filter = $_POST['clear_filter'] ?? '';

// ========================================
// INDIVIDUAL SUBSCRIBER ACTIONS
// ========================================

// Оба действия касаются всего бота: ограниченному менеджеру нужен доступ ко всем его сценариям
foreach ([$id_bot_delete_history_tg_user, $id_bot_lock_tg_user] as $id_bot_action) {
	if ($id_bot_action != '' && !$objAccess->canManageCandidatesOf($id_bot_action)) {
		$objAccess->deny();
	}
}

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

// ========================================
// FILTER ACTIONS
// ========================================

// ПРИМЕНИТЬ ФИЛЬТР
if (isset($_POST['apply_json_filter']) || isset($_POST['apply_filter'])) {
	// Clear selections when filter changes
	unset($_SESSION['selected_subscribers']);
	unset($_SESSION['deselected_subscribers']);
	unset($_SESSION['select_all_filtered']);

	$json_query = isset($_POST['json_query']) ? trim($_POST['json_query']) : '';

	if (!empty($json_query)) {
		// Validate and parse JSON
		$parsed = json_decode($json_query, true);

		if (json_last_error() === JSON_ERROR_NONE && is_array($parsed)) {
			// Store both raw JSON and parsed array
			$_SESSION['subscribers_json_query'] = $json_query;
			$_SESSION['subscribers_filter'] = $parsed;
			log_to_file('[subscribersProc] Filter applied: ' . $json_query);
		} else {
			// Invalid JSON - show error
			$objToasts->insertToast($id_user, 'Ошибка JSON: ' . json_last_error_msg(), 'danger');
			log_to_file('[subscribersProc] Invalid JSON: ' . $json_query . ' Error: ' . json_last_error_msg());
		}
	} else {
		// Empty JSON means clear filter
		unset($_SESSION['subscribers_filter']);
		unset($_SESSION['subscribers_json_query']);
	}
}

// CLEAR FILTER 
if (isset($_POST['clear_filter'])) {
	unset($_SESSION['selected_subscribers']);
	unset($_SESSION['deselected_subscribers']);
	unset($_SESSION['select_all_filtered']);
	unset($_SESSION['subscribers_filter']);
	unset($_SESSION['subscribers_json_query']);
}

// ========================================
// PER PAGE
// ========================================

if (isset($_POST['set_per_page'])) {
	$per_page = (int)($_POST['per_page'] ?? 50);
	$allowed  = [25, 50, 100, 250, 500];
	if (in_array($per_page, $allowed)) $_SESSION['subscribers_per_page'] = $per_page;
	header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../controllers/subscribers/subscribersController.php'));
	exit;
}

// ========================================
// GROUP MANAGEMENT
// ========================================

// СОХРАНИТЬ ТЕКУЩИЙ ФИЛЬТР КАК ГРУППУ
if (isset($_POST['save_filter_as_group'])) {
	$group_name = isset($_POST['group_name']) ? trim($_POST['group_name']) : '';
	$description = isset($_POST['group_description']) ? trim($_POST['group_description']) : '';

	if ($group_name != '' && isset($_SESSION['subscribers_filter']) && !empty($_SESSION['subscribers_filter'])) {
		$result = $objSubscribers->createGroup(
			$id_user,
			$group_name,
			$description,
			$_SESSION['subscribers_filter'],
			$objAccess->userId()
		);

		// Логируем результат для отладки
		log_to_file($result ? '[subscribersProc] Группа сохранена: ' . $group_name : '[subscribersProc] Ошибка сохранения группы: ' . $group_name);
	} else {
		log_to_file('[subscribersProc] Не сохранено: пустое имя или фильтр. Name: ' . $group_name);
	}
}

// ЗАГРУЗИТЬ ГРУППУ
if (isset($_POST['load_group'])) {
	// Clear selections when loading group (new context)
	unset($_SESSION['selected_subscribers']);
	unset($_SESSION['deselected_subscribers']);
	unset($_SESSION['select_all_filtered']); 

	$group_id = isset($_POST['group_id']) ? $_POST['group_id'] : '';

	if ($group_id != '') {
		$group = $objSubscribers->getGroup($id_user, $group_id);

		if (!empty($group)) {
			$_SESSION['subscribers_filter'] = json_decode($group['filter_criteria'], true);
			$_SESSION['subscribers_json_query'] = $group['filter_criteria'];
		}
	}
}

// УДАЛИТЬ ГРУППУ
if (isset($_POST['delete_group'])) {
	$group_id = isset($_POST['group_id']) ? $_POST['group_id'] : '';

	if ($group_id != '') {
		$group = $objSubscribers->getGroup($id_user, $group_id);
		if (empty($group) || !$objAccess->canChangeGroup($group)) {
			$objAccess->deny();
		}
		$objSubscribers->deleteGroup($id_user, $group_id);
	}
}

// ========================================
// BULK ACTIONS
// ========================================
// ОБНОВИТЬ СПИСОК ВЫБРАННЫХ ПОДПИСЧИКОВ (checkbox)
if (isset($_POST['update_selections'])) {
	// AJAX endpoint - updates session with current checkbox selections
	header('Content-Type: application/json');

	$mode = $_POST['selection_mode'] ?? 'include';

	if ($mode === 'exclude') {
    	$_SESSION['select_all_filtered'] = true;
		if (!empty($_POST['deselected_subscribers']) && is_array($_POST['deselected_subscribers'])) {
			$_SESSION['deselected_subscribers'] = array_map('intval', $_POST['deselected_subscribers']);
		} else {
			unset($_SESSION['deselected_subscribers']);
		}
		unset($_SESSION['selected_subscribers']);
		$count = count($_SESSION['deselected_subscribers'] ?? []);
	} else {
    	unset($_SESSION['select_all_filtered']);
		if (!empty($_POST['selected_subscribers']) && is_array($_POST['selected_subscribers'])) {
			$_SESSION['selected_subscribers'] = array_map('intval', $_POST['selected_subscribers']);
		} else {
			unset($_SESSION['selected_subscribers']);
		}
		unset($_SESSION['deselected_subscribers']);
		$count = count($_SESSION['selected_subscribers'] ?? []);
	}

	echo json_encode(['success' => true, 'count' => $count, 'mode' => $mode]);
	exit;
}

// ОТПРАВИТЬ МАССОВОЕ СООБЩЕНИЕ
if (isset($_POST['send_bulk_messages'])) {
	$objAccess->requireCan('bulk');
	$message_template = isset($_POST['message_template']) ? trim($_POST['message_template']) : '';

	if ($message_template != '') {
		log_to_file('[subscribersProc] Начало массовой рассылки для user: ' . $id_user);

		$objVariableManager->getObjDatabase($objData);

		// Call sendBulkMessages with all required objects
		$result = $objSubscribers->sendBulkMessages(
			$id_user,
			$message_template,
			$objTGbot,           // Already initialized at top of file
			$objVariableManager, // Now has database connection
			$objBots,            // Already initialized at top of file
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
