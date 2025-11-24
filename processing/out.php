<?
header('Content-Type: text/html; charset=utf-8');
// Подключение конфигурации и классов https://tgbot.tech/processing/out.php
$config = require(__DIR__ . '/../config.php');
require_once '../classes/requireClasses.php';

// открываем сессию
$objSession -> startSession();

// уничтожаем сессию
$objSession -> closeSession();

	// проверяем логин в сесии (но сессия уже закрыта, так что это не имеет смысла)
// $objSession -> checkUserInSession($_SESSION['login']);

?>