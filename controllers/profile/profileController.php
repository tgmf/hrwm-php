<?php
header('Content-Type: text/html; charset=utf-8');

// profileController.php
// контроллер сайта
// https://helpseller.ru/__HR/controllers/profile/profileController.php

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
 
// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    //var_dump($objView);
    //var_dump($objSession);
    var_dump($objProfile);
    echo '</pre><br>';
}

// передаём объект objData в другие классы
$objProfile->getObjDatabase($objData);

if ($ViewAll == 1) {
    echo '<pre>';
   // var_dump($objBlock);
   // var_dump($objErrors);
    var_dump($objProfile);
    echo '</pre><br>';
}

// получить масиив с данными о пользователе (клиенте сайта) по id_user 
$MassUserProfile = $objProfile->getUserProfile(
		$id_user,	// id_user на сайте из Users (клиенты сайта)
		$ViewAll	// 1 показать, 0 не показывать
);

// подключаем вид profileView.php
require_once '../../views/profile/profileView.php';
?>
