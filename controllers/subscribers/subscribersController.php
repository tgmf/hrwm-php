<?php
// controllers/subscribers/subscribersController.php
header('Content-Type: text/html; charset=utf-8');

// переменная для включения отладочного режима
$ViewAll = 0; // ← включай/выключай отладку тут

// подключаем файл конфигурации  
$config = require(__DIR__ . '/../../config.php');

// подгружаем классы
require_once '../../classes/requireClasses.php';

// открываем сессию
$objSession->startSession();
// проверям пользователя в сессии 
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();
$objAccess->requireCan('candidates');
$objSubscribers->setScenarioScope($objAccess->scenarioIds());

// ========================================
// HANDLE EXPORT CSV (GET REQUEST) - AT THE END
// ========================================
if (isset($_GET['export_csv'])) {
	$objAccess->requireCan('export');
	$objSubscribers->getObjDatabase($objData);
	$objToasts->getObjDatabase($objData);

	$result = $objSubscribers->exportToCSV($id_user, 'subscribers_' . date('Y-m-d') . '.csv');

	if ($result === false) {
		$objToasts->insertToast($id_user, 'Нет подписчиков для экспорта', 'warning');
		header('Location: ' . $_SERVER['PHP_SELF']);
		exit;
	}
}

$login = $_SESSION['login'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];

// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    var_dump($objBots);
    echo '</pre><br>';
}

$objToasts->getObjDatabase($objData);
$objBots->getObjDatabase($objData);
$objBots->getobjToasts($objToasts); 
$objView->getobjBots($objBots);

$objSubscribers->getObjDatabase($objData);
$objSubscribers->getObjBots($objBots);

// Load scenarios for filter dropdown
$objScenarios = new Scenarios($config);
$objScenarios->getObjDatabase($objData);

if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objBots);
    echo '</pre><br>';
}

// ========================================
// PAGINATION
// ========================================
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = (int)($_SESSION['subscribers_per_page'] ?? 50);

$AllIdUserIdFilterSubscribers = $objSubscribers->getFilteredSubscribersPage($id_user, $page, $per_page);
$CountAllSubscribersByFiltStatus = $objSubscribers->countFilteredSubscribers($id_user);
// How many of them blocked the bot; not needed when the filter itself is about that
$subscribers_filter = $_SESSION['subscribers_filter'] ?? [];
$CountBotBlocked = isset($subscribers_filter['bot_blocked'])
	? null
	: $objSubscribers->countFilteredSubscribers($id_user, $subscribers_filter + ['bot_blocked' => '1']);
$total_pages = $per_page > 0 ? (int)ceil($CountAllSubscribersByFiltStatus / $per_page) : 1;

$AllGetBots = $objBots->getBots($id_user, 0, $ViewAll);
$AllGetBots = $objAccess->filterBots($AllGetBots, $objScenarios->getAllScenarios($id_user));
$AllScenarios = $objAccess->filterScenarios($objScenarios->getAllScenariosForUser($id_user), 'id');
$saved_groups = $objSubscribers->getGroups($id_user);

// подключаем вид subscribersController.php
require_once '../../views/subscribers/subscribersView.php';
?>
<script src="../../js/toasts.js"></script>
<script>
	document.addEventListener('DOMContentLoaded', function () {
		const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
		tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));
	});
</script>