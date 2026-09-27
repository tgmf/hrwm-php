<?php
// Файл: processing/scenarios/deletePhoto.php

header('Content-Type: application/json; charset=utf-8');

// Только для авторизованных пользователей
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['login'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Перелогиньтесь!']);
    exit;
}

// --- НАСТРОЙКИ БЕЗОПАСНОСТИ ---
// Эти пути ДОЛЖНЫ СОВПАДАТЬ с путями в вашем скрипте uploadPhoto.php

// 1. Путь к папке с загрузками от корня сайта
$upload_dir_from_root = '/__HR/uploads/bot_photos/';

// 2. Полный путь к папке на сервере
$base_server_path = $_SERVER['DOCUMENT_ROOT'] . $upload_dir_from_root;


// --- ЛОГИКА ---

// Получаем JSON из тела запроса
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['fileUrl']) || empty($input['fileUrl'])) {
    echo json_encode(['status' => 'error', 'message' => 'URL файла не был предоставлен.']);
    exit;
}

$fileUrl = $input['fileUrl'];

// --- ВАЖНЕЙШАЯ ПРОВЕРКА БЕЗОПАСНОСТИ ---
// Убеждаемся, что мы пытаемся удалить файл именно из нашей разрешенной папки.
// Это защищает от попыток удалить другие файлы на сервере (например, /__HR/config.php)
if (strpos($fileUrl, $upload_dir_from_root) === false) {
    // Если URL не содержит разрешенного пути, это подозрительная активность.
    echo json_encode(['status' => 'error', 'message' => 'Недопустимый путь к файлу.']);
    exit;
}

// Извлекаем только имя файла из URL
$filename = basename($fileUrl);

// Формируем полный путь к файлу на диске
$filepath = $base_server_path . $filename;

// Проверяем, существует ли файл, прежде чем его удалять
if (file_exists($filepath)) {
    // Пытаемся удалить файл
    if (unlink($filepath)) {
        // Успех!
        echo json_encode(['status' => 'success', 'message' => 'Файл успешно удален.']);
    } else {
        // Ошибка удаления (например, из-за прав доступа к файлу)
        echo json_encode(['status' => 'error', 'message' => 'Не удалось удалить файл. Проверьте права доступа.']);
    }
} else {
    // Файл уже был удален или URL некорректный
    echo json_encode(['status' => 'warning', 'message' => 'Файл не найден на сервере. Возможно, он уже был удален.']);
}

?>