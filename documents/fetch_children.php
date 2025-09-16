<?php
header('Content-Type: application/json');
// https://helpseller.ru/__HR/fetch_children.php

// подключаем файл конфигурации  
$config = require(__DIR__ . '/config.php');

// подгружаем классы
require_once 'classes/requireClasses.php';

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

$parentId = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : null;

if ($parentId === 0) {
    $parentId = null;
}

try {
    if ($parentId === null) {
        // Запрос для корневых элементов
        $sql = "SELECT * FROM help_content WHERE parent_id IS NULL ORDER BY sort_order, title";
        $params = [];
    } else {
        // Запрос для дочерних элементов
        $sql = "SELECT * FROM help_content WHERE parent_id = :parent_id ORDER BY sort_order, title";
        $params = [':parent_id' => $parentId];
    }
    
    // Используем ваш универсальный метод Query()
    $children = $objData->Query($sql, $params, true, true); // true - fetchAll (по умолчанию)

    echo json_encode(['success' => true, 'data' => $children]);

} catch (Exception $e) { // Ловим любые исключения
    http_response_code(500);
    // Можно добавить логирование ошибки $e->getMessage()
    echo json_encode(['success' => false, 'message' => 'Внутренняя ошибка сервера.']);
}
?>