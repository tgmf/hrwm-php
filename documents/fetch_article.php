<?php
// подключаем файл конфигурации  
$config = require(__DIR__ . '/config.php');
// подгружаем классы
require_once 'classes/requireClasses.php';
// открываем сессию
$objSession->startSession();
// проверям пользователя в сессии 
$objSession->checkUserInSession($_SESSION['login']);

// --- Конец вашего стандартного блока инициализации ---

header('Content-Type: application/json');

$articleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($articleId <= 0) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Некорректный ID статьи.']);
    exit();
}

try {
    $sql = "SELECT * FROM help_content WHERE id = :id";
    $params = [':id' => $articleId];
    
    // Вызываем ваш метод, он вернет массив с одним элементом
    $result = $objData->Query($sql, $params, true, true); // true - fetchAll

    // ✅ ГЛАВНОЕ ИСПРАВЛЕНИЕ:
    // Проверяем, что результат не пустой, и берем из него ПЕРВЫЙ элемент
    if (!empty($result)) {
        $article = $result[0]; // Вот здесь мы извлекаем нужный нам массив
        echo json_encode(['success' => true, 'data' => $article]);
    } else {
        http_response_code(404); // Not Found
        echo json_encode(['success' => false, 'message' => 'Статья не найдена.']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Внутренняя ошибка сервера.']);
}
?>