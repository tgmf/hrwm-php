<?php
// Файл: processing/scenarios/uploadPhoto.php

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

// --- НАСТРОЙКИ ---
$upload_dir = __DIR__ . '/../../uploads/bot_photos/'; 
$upload_url = 'https://' . $_SERVER['HTTP_HOST'] . '/__HR/uploads/bot_photos/';
$max_width    = 1280; // Максимальная ширина для сжатия
$max_height   = 1280; // Максимальная высота для сжатия
$jpeg_quality = 85;   // Качество сжатия для JPG (от 0 до 100)

// В файле uploadPhoto.php

// --- ЗАМЕНИТЕ СТАРУЮ ФУНКЦИЮ optimizeImage НА ЭТУ ---
/**
 * [ФИНАЛЬНАЯ ВЕРСИЯ] Оптимизирует, изменяет размер и исправляет ориентацию
 * изображения, не пытаясь изменить временный файл PHP.
 */
function optimizeImage($source_path, $destination_path, $max_w, $max_h, $quality) {
    $image_info = getimagesize($source_path);
    if ($image_info === false) return false;
    
    $width = $image_info[0];
    $height = $image_info[1];
    $mime = $image_info['mime'];

    // 1. Загружаем исходное изображение в память
    switch ($mime) {
        case 'image/jpeg': $source_image = imagecreatefromjpeg($source_path); break;
        case 'image/png': $source_image = imagecreatefrompng($source_path); break;
        case 'image/gif': $source_image = imagecreatefromgif($source_path); break;
        default: return false;
    }

    // 2. Исправляем ориентацию, если нужно (работаем с изображением в памяти)
    if (function_exists('exif_read_data')) {
        $exif = @exif_read_data($source_path);
        if ($exif && isset($exif['Orientation'])) {
            switch ($exif['Orientation']) {
                case 3:
                    $source_image = imagerotate($source_image, 180, 0);
                    break;
                case 6:
                    $source_image = imagerotate($source_image, -90, 0);
                    // После поворота ширина и высота меняются местами
                    list($width, $height) = array($height, $width);
                    break;
                case 8:
                    $source_image = imagerotate($source_image, 90, 0);
                    // После поворота ширина и высота меняются местами
                    list($width, $height) = array($height, $width);
                    break;
            }
        }
    }

    // 3. Рассчитываем новые размеры на основе (возможно) повернутого изображения
    $ratio = $width / $height;
    if ($width > $max_w || $height > $max_h) {
        if ($width > $height) {
            $new_width = $max_w;
            $new_height = $max_w / $ratio;
        } else {
            $new_height = $max_h;
            $new_width = $max_h * $ratio;
        }
    } else {
        $new_width = $width;
        $new_height = $height;
    }
    
    // 4. Создаем новое пустое изображение нужного размера
    $new_image = imagecreatetruecolor($new_width, $new_height);
    
    // Если исходник был PNG, сохраняем прозрачность
    if ($mime == 'image/png') {
        imagealphablending($new_image, false);
        imagesavealpha($new_image, true);
    }
    
    // 5. Копируем и изменяем размер изображения из памяти в новое изображение
    imagecopyresampled($new_image, $source_image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);

    // 6. Сохраняем финальное изображение на диск в формате JPG
    imagejpeg($new_image, $destination_path, $quality);

    // 7. Очищаем память
    imagedestroy($source_image);
    imagedestroy($new_image);

    return true;
}


// --- ОСНОВНАЯ ЛОГИКА СКРИПТА ---
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if (!isset($_FILES['photoFile']) || $_FILES['photoFile']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'message' => 'Файл не был отправлен или произошла ошибка загрузки.']);
    exit;
}

$file = $_FILES['photoFile'];
$temp_path = $file['tmp_name'];

// Проверка, что это действительно изображение
$image_info = getimagesize($temp_path);
if ($image_info === false) {
    echo json_encode(['status' => 'error', 'message' => 'Загруженный файл не является изображением.']);
    exit;
}

// Генерируем уникальное имя файла, но сохраняем расширение .jpg для лучшей совместимости
$new_filename = 'photo_' . uniqid() . '.jpg';
$destination_path = $upload_dir . $new_filename;

// Вызываем нашу новую функцию для оптимизации
if (optimizeImage($temp_path, $destination_path, $max_width, $max_height, $jpeg_quality)) {
    $public_url = $upload_url . $new_filename;
    echo json_encode(['status' => 'success', 'url' => $public_url]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Не удалось обработать изображение.']);
}
?>