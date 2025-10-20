<?php
header('Content-Type: text/html; charset=utf-8');

// subscribersController.php
// контроллер subscribersController.php
// https://helpseller.ru/__HR/controllers/subscribers/subscribersController.php

//echo 'Контроллер botsController.php подключен.' . '<br>';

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
/*     echo '<pre>';
var_dump($objSubscribers);
    echo '<pre>'; */
	
if ($ViewAll == 1) {
    echo '<pre>';
   // var_dump($objBlock);
   // var_dump($objErrors);
    var_dump($objBots);
    echo '</pre><br>';
}

//echo 'id_user ' .$id_user. '<br>';

// получить подписчиков бота по фильтру Active у выбранного бота 
$AllIdUserIdFilterSubscribers = $objSubscribers->getAllIdUserIdFilterSubscribers(
			$id_user,	// пользователя сайта (админ бота)
			'Active'	// Active чтобы показать после фильтра 
);

// посчитать количество подписчиков по фильру (активно выбранные в фильтре по боту)
$CountAllSubscribersByFiltStatus = $objSubscribers->getCountAllSubscribersByFiltStatus('Active', $id_user);

	// получим всех ботов по id_user
$AllGetBots = $objBots->getBots(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		0,					// статус 1 - бот в корзине, статус 0 бот в списке ботов 
		$ViewAll			// 1 показать, 0 не показывать
);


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