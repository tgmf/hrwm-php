
<?php
// Устанавливаем заголовки для корректного вывода, особенно ошибок
header('Content-Type: text/plain; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- ВАЖНО: Замените на ваш реальный ключ API ---
$apiKey = 'AIzaSyCj0AjaYCm8-8cfzKxElDnVSVqhS6ZZD_s';

// --- Проверки перед запуском ---
if (!function_exists('curl_init')) {
    die("КРИТИЧЕСКАЯ ОШИБКА: Расширение cURL не установлено или не включено в вашем PHP. Обратитесь в поддержку хостинга.");
}
if ($apiKey === 'YOUR_GEMINI_API_KEY' || empty($apiKey)) {
    die("КРИТИЧЕСКАЯ ОШИБКА: Пожалуйста, замените 'YOUR_GEMINI_API_KEY' на ваш реальный ключ API в строке 10 этого скрипта.");
}

// --- Параметры запроса ---
$model = 'gemini-1.5-flash-latest';
$prompt = 'Привет, мир!'; // Используем максимально простой запрос для теста

$apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/" . $model . ":generateContent";

$data = array(
    'contents' => array(
        array(
            'parts' => array(
                array('text' => $prompt)
            )
        )
    )
);

$headers = array(
    'Content-Type: application/json',
    'X-goog-api-key: ' . $apiKey
);

// --- Выполнение запроса cURL ---
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // Таймаут соединения 10 секунд
curl_setopt($ch, CURLOPT_TIMEOUT, 20);      // Общий таймаут 20 секунд
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// --- ПОДРОБНЫЙ ВЫВОД ДЛЯ ДИАГНОСТИКИ ---

echo "--- Начало отладки ---\n\n";

if ($curlError) {
    echo "ОШИБКА НА УРОВНЕ cURL:\n" . $curlError . "\n\n";
    echo "Что это значит: Ваш сервер не смог соединиться с сервером Google.\n";
    echo "Возможные причины:\n";
    echo "1. Файрвол на вашем хостинге блокирует исходящие запросы. (Самая частая причина)\n";
    echo "2. Проблема с SSL-сертификатами на сервере.\n";
    echo "Решение: Обратитесь в службу поддержки вашего хостинга с текстом этой ошибки.\n";
    exit;
}

echo "HTTP код ответа от сервера Google: " . $httpCode . "\n\n";
echo "Сырой ответ от API Google:\n";
echo "=================================\n";
print_r($response);
echo "\n=================================\n\n";

if ($httpCode !== 200) {
    echo "АНАЛИЗ ОШИБКИ:\n";
    $errorData = json_decode($response, true);
    if (isset($errorData['error']['message'])) {
        echo "Сообщение от Google: " . $errorData['error']['message'] . "\n\n";
        echo "Вероятная причина:\n";
        switch ($httpCode) {
            case 400:
                echo "Код 400 (Bad Request) - Скорее всего, ваш ключ API недействителен или указана неверная модель.\n";
                break;
            case 403:
                echo "Код 403 (Forbidden) - Убедитесь, что:\n";
                echo "   1. Для вашего проекта Google Cloud ВКЛЮЧЕНА ОПЛАТА (Billing Account).\n";
                echo "   2. В проекте АКТИВИРОВАН 'Generative Language API'.\n";
                break;
            case 429:
                echo "Код 429 (Too Many Requests) - Вы превысили бесплатный лимит запросов в минуту.\n";
                break;
            default:
                echo "Неизвестная ошибка. Изучите сообщение от Google выше.\n";
        }
    } else {
        echo "Не удалось получить детальное сообщение об ошибке. Изучите сырой ответ выше.\n";
    }
} else {
    echo "УСПЕХ! Сервер ответил кодом 200. Ответ от Gemini должен быть виден в 'сыром ответе' выше.\n";
}

echo "\n--- Конец отладки ---\n";

?>