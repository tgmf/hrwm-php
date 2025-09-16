<?php
// --- НАСТРОЙКИ И ИНИЦИАЛИЗАЦИЯ (Блок 1) ---

// Эта команда говорит PHP показывать все ошибки. Очень полезно при разработке, чтобы видеть все проблемы.
ini_set('display_errors', 1);
// Эта команда говорит PHP сообщать о всех типах ошибок, даже не самых критичных.
error_reporting(E_ALL);

// Эта команда говорит браузеру, что страница будет в кодировке UTF-8, чтобы русские буквы отображались правильно.
header('Content-Type: text/html; charset=utf-8');

// Подключаем файл с настройками (например, с доступом к базе данных).
$config = require(__DIR__ . '/../../config.php');
// Подключаем файл, который, в свою очередь, подключает все нужные нам классы.
require_once(__DIR__ . '/../../classes/requireClasses.php');

// Запускаем сессию, чтобы получить доступ к данным пользователя, который зашел на сайт.
$objSession->startSession();
// Проверяем, авторизован ли пользователь. Если нет, работа скрипта, скорее всего, прервется.
$objSession->checkUserInSession($_SESSION['login']);
// Получаем ID текущего пользователя из сессии.
$id_user = $_SESSION['id_user'];

// "Привязываем" наши объекты к объекту для работы с базой данных, чтобы они могли делать запросы.
$objTests->getObjDatabase($objData);
$objTest->getObjDatabase($objData);


// --- ПОЛУЧЕНИЕ ДАННЫХ О ТЕСТЕ (Блок 2) ---

// Получаем из базы информацию о тесте, который пользователь сейчас редактирует.
$Mass = $objTests->getAllActivTestByIdUser($id_user);

// Проверяем, нашелся ли тест.
if (empty($Mass)) {
    die('❌ Ошибка: Не найден активный тест для пользователя. Пожалуйста, выберите тест и попробуйте снова.');
}

// Извлекаем нужные нам данные из результата запроса.
$id_test = $Mass[0]['id_test'];
$id_bot = $Mass[0]['id_bot'];
$id_scenario = $Mass[0]['id_scenario'];

// Проверяем, что тест связан со сценарием, иначе мы не сможем сгенерировать правильные колбеки.
if (empty($id_scenario) or empty($id_bot)) {
    die('❌ Ошибка: Текущий тест не связан со сценарием или ботом. Пожалуйста, установите связь и повторите загрузку.');
}

// Выводим отладочную информацию на экран.
echo '<b>--- Отладочная информация ---</b><br>';
echo 'id_test: ' . htmlspecialchars($id_test) . '<br>';
echo 'id_user: ' . htmlspecialchars($id_user) . '<br>';
echo 'id_bot: ' . htmlspecialchars($id_bot) . '<br>';
echo 'id_scenario: ' . htmlspecialchars($id_scenario) . '<br>';
echo '<hr>';


// --- ОБРАБОТКА ЗАГРУЖЕННОГО ФАЙЛА (Блок 3) ---

// Проверяем, был ли загружен файл и нет ли ошибок.
if (isset($_FILES['csv_file']) and $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
    
    // Код сохранения файла на диск
    $uploadDir = __DIR__ . '/uploads/';
    $filename = basename($_FILES['csv_file']['name']);
    $targetPath = $uploadDir . $filename;
    if (!is_dir($uploadDir)) { if (!mkdir($uploadDir, 0777, true)) { die('❌ Критическая ошибка: Не удалось создать папку для загрузки.'); } }
    if (!move_uploaded_file($_FILES['csv_file']['tmp_name'], $targetPath)) { die('❌ Критическая ошибка: Не удалось переместить загруженный файл.'); }
    echo "✅ Файл успешно сохранён по пути: $targetPath<br><hr>";

    // Открываем сохраненный файл для чтения.
    if (($handle = fopen($targetPath, 'r')) !== false) {
        
        // Читаем заголовки.
        $headers = fgetcsv($handle, 2000, ",");
        if ($headers === false) { die('❌ Ошибка: не удалось прочитать заголовки из CSV файла.'); }
        
        // --- ЭТАП 1: ПЕРВИЧНАЯ ЗАГРУЗКА ДАННЫХ ---
        echo "<b>Этап 1: Загрузка данных из CSV с временными колбеками...</b><br>";
        
        // Перед загрузкой новых данных, полностью очищаем старые шаги этого теста.
        $objTests->deleteAllStepsForTest($id_test, $id_user);
        echo "Старые шаги теста (ID: " . htmlspecialchars($id_test) . ") были удалены.<br>";

        // --- Цикл первичной загрузки ---
        while (($data = fgetcsv($handle, 2000, ",")) !== false) {
            
            if (count($headers) != count($data)) { continue; }
            $row = array_combine($headers, $data);
            
            $type_text = isset($row['type_text']) ? trim($row['type_text']) : '';
            $text = isset($row['text']) ? trim($row['text']) : '';
            $state_key = isset($row['state_key']) ? trim($row['state_key']) : '';
            $next_state = isset($row['next_state']) ? trim($row['next_state']) : '';
            if (empty($type_text) or empty($state_key)) { continue; }
            
            $message_text = '';
            $keyboard_json = '';
            $vars = array();
            for ($i = 1; $i <= 10; $i++) { $vars['var'.$i] = ''; }

            // --- Генерация клавиатуры с ЗАГЛУШКОЙ `_BLOCK_ID_` ---
            if ($type_text === 'QuestionVar') {
                $message_text = '<b>' . $text . '</b>' . "\n\n";
                $keyboard = array();
                $buttonRow = array();
                for ($i = 1; $i <= 10; $i++) {
                    if (!empty($row["var$i"])) {
                        $message_text .= "$i. " . $row["var$i"] . "\n\n";
                        $score = isset($row["score$i"]) ? (int)$row["score$i"] : 0;
                        
                        $event_part = "Te:" . $id_test . ":" . $state_key . ":" . $i;
                        // ВАЖНО: Вместо реального ID блока ставим заглушку 'b=_BLOCK_ID_'.
                        $params_part = http_build_query(array('b' => '_BLOCK_ID_', 's' => $score));
                        $navigation_part = "Te:" . $id_test . ":" . $next_state;
                        
                        $buttonRow[] = array(
                            'text' => "$i",
                            'callback_data' => $event_part . "|" . $params_part . "|" . $navigation_part
                        );
                        $vars['var'.$i] = json_encode(array('text' => $row["var$i"], 'score' => (string)$score));
                    }
                }
                if (!empty($buttonRow)) { $keyboard[] = $buttonRow; }
                $keyboard_json = json_encode(array('inline_keyboard' => $keyboard), JSON_UNESCAPED_UNICODE);
            
            } elseif ($type_text === 'Story') {
                $message_text = $text;
                $event_part = "Te:{$id_test}:{$state_key}:1";
                $navigation_part = "Te:{$id_test}:{$next_state}";
                $keyboard_json = json_encode(array('inline_keyboard' => array(array(
                    array('text' => 'Далее ➡️', 'callback_data' => "{$event_part}||{$navigation_part}")
                ))), JSON_UNESCAPED_UNICODE);

            } elseif ($type_text === 'Results') {
                $message_text = $text;
                $event_retry = "Te:{$id_test}:{$state_key}:1";
                $nav_retry = "Te:{$id_test}:1";
                $callback_retry = "{$event_retry}||{$nav_retry}";
                $event_back = "Te:{$id_test}:{$state_key}:2";
                $nav_back = "Sc:{$id_scenario}:start";
                $callback_back = "{$event_back}||{$nav_back}";
                $keyboard_json = json_encode(array('inline_keyboard' => array(
                    array(array('text' => 'Пройти тест еще раз 🔄', 'callback_data' => $callback_retry)),
                    array(array('text' => '⬅️ Обратно', 'callback_data' => $callback_back))
                )), JSON_UNESCAPED_UNICODE);
            }

            // Вызываем метод для записи в базу.
            // Этот метод должен быть изменен, чтобы принимать массив $vars.
            $objTests->uploadTest(
                'DeActive', 1, $id_test, $id_user, $id_scenario, $id_bot,
                $text, $message_text, $keyboard_json, $state_key, $next_state,
                'test', $id_test, 'test', $type_text,
                $vars
            );
        } // Конец цикла while
        fclose($handle);

        echo "<hr>✅ Данные из CSV успешно загружены в базу.<br>";

        // --- ЭТАП 2: ОБНОВЛЕНИЕ КОЛБЕКОВ РЕАЛЬНЫМИ ID ---
        echo "<b>Этап 2: Обновление колбеков для обеспечения целостности данных...</b><br>";

        // Вызываем наш специализированный метод, который заменит все заглушки '_BLOCK_ID_'.
        $objTest->refreshCallbacksWithRealIds($id_test);

        echo "✅ Обновление колбеков завершено! Тест готов к использованию.";

    } else {
        echo "❌ Критическая ошибка: Не удалось открыть сохраненный CSV-файл: " . htmlspecialchars($targetPath);
    }
} else {
    $errorCode = isset($_FILES['csv_file']['error']) ? $_FILES['csv_file']['error'] : 'Файл не был отправлен';
    echo "❌ Ошибка загрузки файла на сервер. Код ошибки: " . htmlspecialchars($errorCode);
}

// --- ФИНАЛЬНЫЙ РЕДИРЕКТ ---
// Выводим сообщение и через 5 секунд перенаправляем пользователя обратно.
// Это дает время прочитать отладочные сообщения.
// Для продакшена можно убрать все echo и использовать мгновенный редирект.
echo "<br><br>Вы будете перенаправлены обратно через 5 секунд...";
header("Refresh:5; url=" . $objTest->URLtest);
exit(); // Завершаем выполнение скрипта после отправки заголовка.

?>