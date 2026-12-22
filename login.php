<?php
header('Content-Type: text/html; charset=utf-8');
// login.php

// переменная для включения отладочного режима
$ViewAll = 0; // ← включай/выключай отладку тут

// подключаем файл конфигурации  
$config = require(__DIR__ . '/config.php');

// подгружаем классы
require_once 'classes/requireClasses.php';

// открываем сессию
$objSession->startSession();

// проверка и отладка объектов
if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objData);
    var_dump($objView);
    var_dump($objSession);
    echo '</pre><br>';
}

// передаём объект objData в другие классы
$objBlock->getObjDatabase($objData);
$objErrors->getObjDatabase($objData);

if ($ViewAll == 1) {
    echo '<pre>';
    var_dump($objBlock);
    var_dump($objErrors);
    echo '</pre><br>';
}

// получаем IP пользователя
$ip = $_SERVER['REMOTE_ADDR'];

// кладём IP в сессию
$objSession->ipInSession($ip);

// снимаем блокировки старше 29 минут (не зависим от крона)
$objBlock->unlockUsers(29);

// получаем статус отображения кнопки входа
$StatusViewBtnLogin = $objBlock->getStatusViewBtnLogin($ip);
if ($ViewAll == 1) {
    echo 'Статус отображения кнопки входа: ' . $StatusViewBtnLogin . '<br>';
    echo 'IP пользователя: ' . $ip . '<br>';
}

// проверка на истечение тайм-аута ошибки входа
$getError = $objErrors->getError($ip, 29);
if ($ViewAll == 1) {
    echo 'Ошибка входа (если была): ' . $getError . '<br>';
}

// подключаем вид loginView
require_once 'views/loginView.php';
?>
