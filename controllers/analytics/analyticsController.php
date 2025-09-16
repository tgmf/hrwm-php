<?php
header('Content-Type: text/html; charset=utf-8');

// analyticsController.php
// контроллер сайта
// https://helpseller.ru/__HR/controllers/analytics/analyticsController.php

//echo 'Контроллер сайта подключен.' . '<br>';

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

// echo 'id_user: ' . $id_user . '<br>';
// echo 'login: ' . $login . '<br>';
// echo 'password: ' . $password . '<br>';
// echo 'ip: ' . $ip . '<br>';
// echo 'rights: ' . $rights . '<br>';
// echo 'id_user_tg: ' . $id_user_tg . '<br>';
 

// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    var_dump($objView);
    var_dump($objSession);
    echo '</pre><br>';
}

// передаём объект objData в другие классы
$objToasts->getObjDatabase($objData);
$objBots->getObjDatabase($objData);
$objBots->getobjToasts($objToasts); 
$objScenarios->getObjDatabase($objData);
$objAnalytics->getObjDatabase($objData);
 

$AllAnketsByIdBot = $objAnalytics->getAllAnketsByIdBot(
			$id_user
	);

// получить масиив с данными о пользователе (клиенте сайта) по id_user 
$MassBots = $objBots->getBots(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		0,		// статус 1 - бот в корзине, статус 0 бот в списке ботов 
		0			// 1 показать, 0 не показывать
);


// Получаем количество
$failed_count = $objAnalytics->countFailedAnkets($id_user, 114);
$done_count = $objAnalytics->countDoneAnkets($id_user, 114);





// подключаем вид analytics
require_once '../../views/analytics/analyticsView.php';

?>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
      new bootstrap.Tooltip(tooltipTriggerEl);
    });
  });
</script>

