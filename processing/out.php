<?
header('Content-Type: text/html; charset=utf-8');
// Подключение конфигурации и классов https://helpseller.ru/__HR/processing/out.php
$config = require(__DIR__ . '/../config.php');
require_once '../classes/requireClasses.php';

// открываем сессию
$objSession -> startSession();

// уничтожаем сессию
$objSession -> closeSession();

	// проверяем логин в сесии
$objSession -> checkUserInSession($_SESSION['log']);

?>