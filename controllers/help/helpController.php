<?php
header('Content-Type: text/html; charset=utf-8');

// helpController.php
// контроллер страницы «Справка»

// подключаем файл конфигурации
$config = require(__DIR__ . '/../../config.php');

// подгружаем классы
require_once '../../classes/requireClasses.php';

// открываем сессию
$objSession->startSession();
// проверям пользователя в сессии
$objSession->checkUserInSession($_SESSION['login']);

// подключаем вид helpView.php
require_once '../../views/help/helpView.php';
?>
