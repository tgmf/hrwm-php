<?php
// Включаем отображение всех ошибок для отладки
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Устанавливаем кодировку ответа
header('Content-Type: text/html; charset=utf-8');

// --- 1. ИНИЦИАЛИЗАЦИЯ ---

// Подключаем конфигурацию и классы
$config = require(__DIR__ . '/../../config.php');
$token = ''; 
require_once(__DIR__ . '/../../classes/requireClasses.php');

// Запускаем сессию и проверяем пользователя
$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $_SESSION['id_user'];

// Привязываем объекты к базе данных 
$objTests->getObjDatabase($objData);
$objTest->getObjDatabase($objData);

// --- 2. ПОЛУЧЕНИЕ ДАННЫХ О ТЕСТЕ ---

// Получаем активный тест пользователя
$Mass = $objTests->getAllActivTestByIdUser($id_user);

if (empty($Mass)) {
    die('❌ Ошибка: Не найден активный тест для пользователя. Пожалуйста, выберите тест и попробуйте снова.');
}

// Извлекаем ID
$id_test = $Mass[0]['id_test'];
$id_bot_raw = $Mass[0]['id_bot'];
$id_scenario_raw = $Mass[0]['id_scenario'];

// Безопасно получаем ID бота и сценария
$id_bot_array = json_decode($id_bot_raw, true);
$id_bot = (is_array($id_bot_array) && isset($id_bot_array[0])) ? (int)$id_bot_array[0] : 0;
$id_scenario_array = json_decode($id_scenario_raw, true);
$id_scenario = (is_array($id_scenario_array) && isset($id_scenario_array[0])) ? (int)$id_scenario_array[0] : 0;

// Выводим отладочную информацию
echo '<b>--- Отладочная информация ---</b><br>';
echo 'id_test: ' . htmlspecialchars($id_test) . '<br>';
echo 'id_user: ' . htmlspecialchars($id_user) . '<br>';
echo 'id_bot: ' . htmlspecialchars($id_bot) . '<br>';
echo 'id_scenario: ' . htmlspecialchars($id_scenario) . '<br>';
echo '<hr>';

// --- 3. ОБРАБОТКА ЗАГРУЖЕННОГО ФАЙЛА ---

// Проверяем, был ли вообще отправлен файл и нет ли ошибок
if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {

    echo "✅ Файл получен сервером. Начинаем обработку.<br>";

    // Определяем папку, куда будем сохранять файлы
    $uploadDir = __DIR__ . '/uploads/';

    // Получаем оригинальное имя файла и очищаем его от небезопасных символов
    $filename = basename($_FILES['csv_file']['name']);

    // Формируем полный путь для сохранения файла
    $targetPath = $uploadDir . $filename;

    echo "Папка для сохранения: " . htmlspecialchars($uploadDir) . "<br>";
    echo "Имя файла: " . htmlspecialchars($filename) . "<br>";
    echo "Полный путь для сохранения: " . htmlspecialchars($targetPath) . "<br>";

    // Проверяем, существует ли папка для загрузки, если нет - создаем ее
    if (!is_dir($uploadDir)) {
        echo "Папка uploads не существует, пытаемся создать...<br>";
        if (!mkdir($uploadDir, 0777, true)) {
            die('❌ Критическая ошибка: Не удалось создать папку для загрузки. Проверьте права на запись.');
        }
        echo "Папка успешно создана.<br>";
    }
    
    // Перемещаем загруженный файл из временной папки в нашу папку
    if (move_uploaded_file($_FILES['csv_file']['tmp_name'], $targetPath)) {
        
        echo "✅ Файл успешно сохранён по пути: $targetPath<br><hr>";

        // Открываем CSV-файл для чтения
        if (($handle = fopen($targetPath, 'r')) !== false) {
            
            // Читаем первую строку - это заголовки
            $headers = fgetcsv($handle, 2000, ","); // Увеличил лимит на длину строки
            if ($headers === false) {
                die('❌ Ошибка: не удалось прочитать заголовки из CSV файла.');
            }

            // --- ОСНОВНОЙ ЦИКЛ ОБРАБОТКИ CSV ---
 $row_number = 1;
while (($data = fgetcsv($handle, 2000, ",")) !== false) {
    $row_number++;
    
    // Проверяем, что количество колонок в данных совпадает с количеством заголовков
    if (count($headers) != count($data)) {
        echo "⚠️ Предупреждение: Пропускаем строку $row_number, количество ячеек не совпадает с заголовками.<br>";
        continue;
    }
    
    // Создаем ассоциативный массив "заголовок" => "значение"
    $row = array_combine($headers, $data);

    // Получаем основные данные из строки CSV
    $type_text = isset($row['type_text']) ? trim($row['type_text']) : '';
    $text = isset($row['text']) ? trim($row['text']) : '';
    $state_key = isset($row['state_key']) ? trim($row['state_key']) : '';
    $next_state = isset($row['next_state']) ? trim($row['next_state']) : '';

    // Если нет типа или ключа шага, пропускаем строку
    if (empty($type_text) || empty($state_key)) {
        continue;
    }
    
    // Готовим переменные для записи в базу
    $message_text = '';
    $keyboard_json = '';
    $vars = array();

    // --- ЛОГИКА ДЛЯ РАЗНЫХ ТИПОВ БЛОКОВ ---

    // Если это вопрос с вариантами ответов
    if ($type_text === 'QuestionVar') {
        $message_text = '<b>' . $text . '</b>' . "\n\n";
        $keyboard = array();
        $buttonRow = array();
        
        for ($i = 1; $i <= 10; $i++) {
            $var_text_key = "var$i";
            $score_key = "score$i";
            
            if (!empty($row[$var_text_key])) {
                $message_text .= "$i. " . $row[$var_text_key] . "\n\n";
                $score = isset($row[$score_key]) ? (int)$row[$score_key] : 0;
                
                // --- ГЕНЕРИРУЕМ CALLBACK В НОВОМ ФОРМАТЕ ---
                // Используем плейсхолдер _id_placeholder_, который потом заменим
                $params_str = "module=test;id_test={$id_test};id_block=_id_placeholder_;score={$score};ans={$i}";
                $buttonRow[] = array(
                    'text' => "$i",
                    'callback_data' => "ANSWER|{$params_str}|T:{$next_state}"
                );
                
                $vars[$i] = json_encode(array('text' => "$i. " . $row[$var_text_key], 'score' => (string)$score), JSON_UNESCAPED_UNICODE);
            } else {
                $vars[$i] = json_encode(array('text' => '', 'score' => '0'));
            }
        }
        
        if (!empty($buttonRow)) {
            $keyboard[] = $buttonRow;
        }
        $keyboard_json = json_encode(array('inline_keyboard' => $keyboard), JSON_UNESCAPED_UNICODE);
    
    // Если это текстовый блок (история)
    } elseif ($type_text === 'Story') {
        $message_text = $text;
        
        // --- ГЕНЕРИРУЕМ CALLBACK В НОВОМ ФОРМАТЕ ---
        $keyboard_json = json_encode(array('inline_keyboard' => array(array(
            array('text' => 'Далее ➡️', 'callback_data' => "STEP|T:{$next_state}")
        ))), JSON_UNESCAPED_UNICODE);

        // Заполняем пустые переменные для var1-var10
        for ($i = 1; $i <= 10; $i++) {
            $vars[$i] = json_encode(array('text' => '', 'score' => '0'));
        }
    }

    // Загружаем собранные данные в базу
    $objTests->uploadTest(
        'DeActive', 1, $id_test, $id_user, $id_scenario, $id_bot,
        $text, $message_text, $keyboard_json, $state_key, $next_state,
        'test', $id_test, 'test', $type_text,
        $vars[1], $vars[2], $vars[3], $vars[4], $vars[5],
        $vars[6], $vars[7], $vars[8], $vars[9], $vars[10]
    );
} // конец цикла while

            fclose($handle);
            
            echo "<hr>✅ Данные успешно загружены в базу. Начинаем обновление клавиатур...<br>";
            
            // Финальное обновление всех callback_data
            $objTests->updateKeyboardJsonIds($id_test);

            // Удаляем временные строки
            $objTest->deleteStateKeyTest($id_test);
            
            echo "✅ Вся обработка завершена!";

        } else {
            echo "❌ Критическая ошибка: Не удалось открыть сохраненный CSV-файл: $targetPath";
        }
    } else {
        echo "❌ Критическая ошибка: Не удалось переместить загруженный файл. Проверьте права на запись в папку " . htmlspecialchars($uploadDir);
    }
} else {
    // Обработка ошибок загрузки
    $errorCode = isset($_FILES['csv_file']['error']) ? $_FILES['csv_file']['error'] : 'Файл не был отправлен';
    echo "❌ Ошибка загрузки файла на сервер. Код ошибки: " . htmlspecialchars($errorCode);
}

// Редирект обратно на страницу
// Закомментировал на время отладки, чтобы вы могли видеть сообщения
$objTest->redirect($objTest->URLtest);