<?php
// Browser runs are Admin-only (see cronWebGuard.php); the real cron runs via CLI.
// Optional: login.php and loginProc.php lift expired blocks themselves.
require_once __DIR__ . '/cronWebGuard.php';

// https://helpseller.ru/__HR/processing/unlockUsersCron.php
/*
	проверяет кто из пользователей по ip заблокирован 
	если с момента блокировки прошло более 29 минут, то разблокирует
	разблокирует это значит, что 
	удаляем запись о блокировке в таблице 
	удаляем все попытки неудачные из таблицы где было зафиксирован тип ошибки 
	
*/
$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
// Подключение конфигурации 
$config = require(__DIR__ . '/../config.php');
// print_r($config);
//echo '<br>';
//echo '<br>';

// Подключение классов
require_once __DIR__ . '/../classes/requireClasses.php';

// Передаём соединение с БД в объекты 
$objBlock->getObjDatabase($objData); 
//var_dump($objBlock);
//echo '<br>';
//echo '<br>';

// разблокируем пользователей 
$objBlock->unlockUsers( 
		29	// минут с момента блокировки
);

 
 
