<?php
/* подключаем файл конфигурации */ 
$config = require(__DIR__ . '/config.php');
/* подгружаем классы */
require_once 'classes/requireClasses.php';
/* открываем сессию */
$objSession->startSession();
/* проверям пользователя в сессии */
$objSession->checkUserInSession($_SESSION['login']);

/* --- Конец вашего стандартного блока инициализации --- */

$action = '';
if (isset($_GET['action'])) {
    $action = $_GET['action'];
}

/* --- Создание (Create) --- */
if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $parentId = ($_POST['parent_id'] == 0) ? null : (int)$_POST['parent_id'];
    
    $sql = "INSERT INTO help_content (title, parent_id, type, sort_order, content) VALUES (:title, :parent_id, :type, :sort_order, :content)";
    $params = [
        ':title'      => $_POST['title'],
        ':parent_id'  => $parentId,
        ':type'       => $_POST['type'],
        ':sort_order' => (int)$_POST['sort_order'],
        ':content'    => $_POST['content']
    ];
    
    $objData->Query($sql, $params, 0, 0);
}

/* --- Обновление (Update) --- */
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        $parentId = ($_POST['parent_id'] == 0) ? null : (int)$_POST['parent_id'];

        $sql = "UPDATE help_content SET title = :title, parent_id = :parent_id, type = :type, sort_order = :sort_order, content = :content WHERE id = :id";
        $params = [
            ':title'      => $_POST['title'],
            ':parent_id'  => $parentId,
            ':type'       => $_POST['type'],
            ':sort_order' => (int)$_POST['sort_order'],
            ':content'    => $_POST['content'],
            ':id'         => $id
        ];
        
        $objData->Query($sql, $params, 0, 0);
    }
}

/* --- Удаление (Delete) --- */
if ($action === 'delete') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        $sql = "DELETE FROM help_content WHERE id = :id";
        $params = [':id' => $id];
        
        $objData->Query($sql, $params, 0, 0);
    }
}

/* После любого действия перенаправляем обратно на главную страницу админки */
header('Location: admin.php');
exit();
?>