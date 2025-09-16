<?php
// testsProcNewOrder.php
// echo 'testsProcNewOrder.php'.'<br>';
// https://helpseller.ru/__HR/processing/tests/testsProcNewOrder.php
header('Content-Type: text/html; charset=utf-8'); 

// Подключение конфигурации и классов
$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');
      
// открываем сессию
$objSession->startSession();
// проверям пользователя в сессии 
$objSession->checkUserInSession($_SESSION['login']); 

// Получи JSON-данные
$rawJSON = file_get_contents('php://input');
$data = json_decode($rawJSON, true);

if (!is_array($data)) {
    echo json_encode(['success' => false, 'message' => 'Некорректные данные']);
    exit;
}

$id_test = $data['id_test'];
$order = $data['order'];

if (!$id_test || !is_array($order)) {
    echo json_encode(['success' => false, 'message' => 'Пустой id_test или order']);
    exit;
}

// Подключи нужный объект
$objTests->getObjDatabase($objData);

// Сохрани порядок (нужно создать метод)
$result = $objTests->saveNewOrder($id_test, $order);

echo json_encode([
    'success' => $result,
    'message' => $result ? 'Порядок успешно сохранён' : 'Ошибка при сохранении'
]);
exit;
