<?php
header('Content-Type: text/html; charset=utf-8');

// botsController.php
// контроллер botsController.php
// https://helpseller.ru/__HR/controllers/profile/botsController.php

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

$id_user = $objAccess->accountId();
$objAccess->requireCan('bots');
$login = $_SESSION['login'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg'];

//$error_create_bot = $_SESSION['error_create_bot'];

 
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
	
if ($ViewAll == 1) {
    echo '<pre>';
   // var_dump($objBlock);
   // var_dump($objErrors);
    var_dump($objBots);
    echo '</pre><br>';
}

$Masstoast = $objToasts->takeToast(
			$id_user	// id пользователя на сайте ,
	);
$toast = $Masstoast[0];	
$type_toast = $Masstoast[1];

//echo $toast;
//echo $type_toast;


// получить масиив с данными о пользователе (клиенте сайта) по id_user 
$MassBots = $objBots->getBots(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		0,		// статус 1 - бот в корзине, статус 0 бот в списке ботов 
		$ViewAll			// 1 показать, 0 не показывать
);

 
// подключаем вид botsController.php
require_once '../../views/bots/botsView.php';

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