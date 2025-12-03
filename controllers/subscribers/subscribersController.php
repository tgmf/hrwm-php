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
$id_user = $_SESSION['id_user'];

// ========================================
// HANDLE EXPORT CSV (GET REQUEST) - AT THE END
// ========================================
if (isset($_GET['export_csv'])) {
	$objSubscribers->getObjDatabase($objData);
	$objToasts->getObjDatabase($objData);
	
	// Get selections from session (if any)
    $selected_ids = null;
    if (!empty($_SESSION['selected_subscribers']) && is_array($_SESSION['selected_subscribers'])) {
        $selected_ids = $_SESSION['selected_subscribers'];
    }
	
	$result = $objSubscribers->exportToCSV($id_user, 'subscribers_' . date('Y-m-d') . '.csv', $selected_ids);
	
	if ($result === false) {
		$objToasts->insertToast($id_user, 'Нет подписчиков для экспорта', 'warning');
		header('Location: ' . $_SERVER['PHP_SELF']);
		exit;
	}
}

$login = $_SESSION['login'];
$password = $_SESSION['password'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];

 
// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    //var_dump($objView);
    //var_dump($objSession);
    var_dump($objBots);
    echo '</pre><br>';
}
 
// передаём объект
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

// получить подписчиков бота по фильтру Active у выбранного бота 
$AllIdUserIdFilterSubscribers = $objSubscribers->getFilteredSubscribers($id_user);

// посчитать количество подписчиков по фильру (активно выбранные в фильтре по боту)
$CountAllSubscribersByFiltStatus = is_array($AllIdUserIdFilterSubscribers) 
	? count($AllIdUserIdFilterSubscribers) 
	: 0;

	// получим всех ботов по id_user
$AllGetBots = $objBots->getBots(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		0,					// статус 1 - бот в корзине, статус 0 бот в списке ботов 
		$ViewAll			// 1 показать, 0 не показывать
);

// получим все сценарии пользователя
$AllScenarios = $objScenarios->getAllScenariosForUser($id_user);

// получим сохраненные группы подписчиков
$saved_groups = $objSubscribers->getGroups($id_user);

// подключаем вид subscribersController.php
require_once '../../views/subscribers/subscribersView.php';

?>
<script src="../../js/toasts.js"></script>
<script>
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    const tooltipList = [...tooltipTriggerList].map(el => new bootstrap.Tooltip(el));
</script>

<script>
	document.addEventListener('DOMContentLoaded', function () {
		const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
		tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));
	});
</script>