<?php
header('Content-Type: text/html; charset=utf-8');
// Подключение конфигурации и классов
$config = require(__DIR__ . '/../config.php');
require_once '../classes/requireClasses.php';

// открываем сессию
$objSession -> startSession();

// уничтожаем сессию
$objSession -> closeSession();

// перенаправляем на страницу логина
$objLogin -> redirectToLogin();
?>