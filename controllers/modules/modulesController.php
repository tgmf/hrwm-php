<?php
header('Content-Type: text/html; charset=utf-8');

// modulesController.php
// контроллер сайта
// https://helpseller.ru/__HR/modules/modulesController.php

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
$objScenarios->getObjDatabase($objData);
  
// получим список всех сценариев у пользователя 
$AllScenarios = $objScenarios-> getAllScenarios(
		$id_user
);



// подключаем вид modules
require_once '../../views/modules/modulesView.php';

?>
