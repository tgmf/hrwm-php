<?php
header('Content-Type: text/html; charset=utf-8');

// scenariosController.php
// контроллер сайта
// https://helpseller.ru/__HR/controllers/scenarios/scenariosController.php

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
 
$id_user = $objAccess->accountId();
$objAccess->requireCan('scenarios');
$login = $_SESSION['login'];
$ip = $_SESSION['ip'];
$rights = $_SESSION['rights'];
$id_user_tg = $_SESSION['id_user_tg']; 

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
  
// получим список всех сценариев у пользователя 
$AllScenarios = $objAccess->filterScenarios($objScenarios-> getAllScenarios(
		$id_user
));

// вкладки сценариев пользователя
$ScenarioTabs = $objScenarios->getTabs($id_user);

// получить масиив с данными о пользователе (клиенте сайта) по id_user 
$MassBots = $objBots->getBots(
		$id_user,			// id_user на сайте из Users (клиенты сайта)
		0,		// статус 1 - бот в корзине, статус 0 бот в списке ботов 
		0			// 1 показать, 0 не показывать
);
$MassBots = $objAccess->filterBots($MassBots, $AllScenarios);

// подключаем вид scenarios
require_once '../../views/scenarios/scenariosView.php';

?>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.forEach(function (tooltipTriggerEl) {
      new bootstrap.Tooltip(tooltipTriggerEl);
    });
  });
</script>

