<?php
// Устанавливаем заголовки для корректного отображения в браузере
header('Content-Type: text/plain; charset=utf-8');
error_reporting(E_ALL); // Включаем вывод всех ошибок
ini_set('display_errors', 1); // Показываем ошибки на странице

// --- КОНФИГУРАЦИЯ ---
$projectId = 'eastern-map-475114-d3'; // Ваш ID проекта Google Cloud
$location = 'us-central1';             // Регион (us-central1 обычно самый надежный)
$model = 'gemini-2.5-pro';             // Используемая модель Gemini
$credentialsFile = 'credentials.json'; // Путь к вашему JSON-файлу ключей сервисного аккаунта

// --- ТЕКСТЫ ДЛЯ ОЦЕНКИ ---
// Эталонный (идеальный) ответ кандидата
$etalonAnswer = "Я готов приступить к работе немедленно, как только будет принято решение о моем найме.";

// Ответ кандидата (раскомментируйте нужный вариант для тестирования)
// $candidateAnswer = "Моя доступность немедленная, я готов выйти на работу сразу после согласования всех деталей."; // Идеальный
$candidateAnswer = "Я смогу приступить к работе ориентировочно через одну неделю после оффера, так как мне нужно завершить текущие дела."; // Средний
// $candidateAnswer = "Не знаю, когда смогу приступить. Мне нужно подумать."; // Плохой

$prompt = "Вы — эксперт по подбору персонала. Вам нужно оценить ответ кандидата на вопрос о готовности к работе.
\n\n**Задание:**
1. Оцените **соответствие** ответа кандидата эталонному по шкале от 1 до 10, где 10 — полное соответствие и идеальный ответ, а 1 — полное несоответствие и очень плохой ответ.
2. Сначала выведите только числовой балл.
3. Затем, на новой строке, напишите **короткий комментарий** (2-3 предложения), объясняющий оценку и указывающий на основные сильные/слабые стороны ответа кандидата по сравнению с эталоном.

\n\n**Эталонный ответ:**
\"{$etalonAnswer}\"

\n\n**Ответ кандидата:**
\"{$candidateAnswer}\"
";

// --- ПРОВЕРКИ ПЕРЕД ЗАПУСКОМ ---
if (!file_exists($credentialsFile)) {
    die("КРИТИЧЕСКАЯ ОШИБКА: Файл ключа '{$credentialsFile}' не найден. Убедитесь, что он лежит рядом со скриптом.");
}
if (!function_exists('curl_init')) {
    die("КРИТИЧЕСКАЯ ОШИБКА: Расширение cURL не установлено. Установите его для PHP.");
}
if (!function_exists('openssl_sign')) {
    die("КРИТИЧЕСКАЯ ОШИБКА: Расширение OpenSSL не установлено. Установите его для PHP.");
}

/**
 * Функция для получения Access Token от Google с использованием сервисного аккаунта.
 * @param string $credentialsPath Путь к JSON-файлу ключа сервисного аккаунта.
 * @return string|null Access Token или null в случае ошибки.
 */
function get_gcp_access_token($credentialsPath) {
    $credentials = json_decode(file_get_contents($credentialsPath), true);
    if (!$credentials || !isset($credentials['private_key'], $credentials['client_email'], $credentials['token_uri'])) {
        echo "Ошибка: Неверный формат файла ключа '{$credentialsPath}' или отсутствуют необходимые поля.\n";
        return null;
    }

    $header = ['alg' => 'RS256', 'typ' => 'JWT'];
    $header_encoded = rtrim(strtr(base64_encode(json_encode($header)), '+/', '-_'), '=');

    $iat = time();
    $exp = $iat + 3600; // Токен действителен 1 час
    $claim_set = [
        'iss'   => $credentials['client_email'],
        'scope' => 'https://www.googleapis.com/auth/cloud-platform', // Необходимая область доступа
        'aud'   => $credentials['token_uri'],
        'exp'   => $exp,
        'iat'   => $iat
    ];
    $claim_set_encoded = rtrim(strtr(base64_encode(json_encode($claim_set)), '+/', '-_'), '=');

    $signature = '';
    // Подписываем JWT-токен приватным ключом
    if (!openssl_sign("$header_encoded.$claim_set_encoded", $signature, $credentials['private_key'], 'sha256')) {
        echo "Ошибка: Не удалось подписать JWT-токен.\n";
        return null;
    }
    $signature_encoded = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

    $jwt = "$header_encoded.$claim_set_encoded.$signature_encoded";

    // Отправляем запрос на получение Access Token
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $credentials['token_uri']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ]));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // Всегда проверяйте SSL-сертификаты в продакшене

    $response_json = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($http_code != 200) {
         echo "Ошибка получения токена (HTTP {$http_code}): {$response_json}\n";
         if ($curl_error) {
            echo "cURL ошибка: {$curl_error}\n";
         }
         return null;
    }

    $response = json_decode($response_json, true);
    return $response['access_token'] ?? null;
}

// --- ОСНОВНАЯ ЛОГИКА ---

// 1. Получаем токен доступа
$accessToken = get_gcp_access_token($credentialsFile);
if (!$accessToken) {
    die("Не удалось получить токен доступа. Скрипт остановлен.");
}

// 2. Формируем запрос к Vertex AI API Gemini
$apiUrl = "https://{$location}-aiplatform.googleapis.com/v1/projects/{$projectId}/locations/{$location}/publishers/google/models/{$model}:streamGenerateContent";

// Данные для отправки. Добавляем 'generationConfig' для контроля 'temperature'.
$data = [
    'contents' => [
        [
            'role' => 'user', 
            'parts' => [['text' => $prompt]]
        ]
    ],
    'generationConfig' => [
        'temperature' => 0.2, // Низкая температура для более детерминированных и стабильных ответов
        //'maxOutputTokens' => 500 // Ограничиваем длину ответа, если требуется
    ]
];

$headers = [
    'Authorization: Bearer ' . $accessToken,
    'Content-Type: application/json'
];

// 3. Выполняем запрос к Gemini
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Возвращать результат в виде строки
curl_setopt($ch, CURLOPT_POST, true);         // Использовать метод POST
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data)); // Тело запроса в формате JSON
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers); // Устанавливаем заголовки
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20); // Максимальное время соединения в секундах
curl_setopt($ch, CURLOPT_TIMEOUT, 60);       // Максимальное время выполнения cURL в секундах
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // Проверять SSL-сертификат сервера

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// --- ВЫВОД ДЛЯ ДИАГНОСТИКИ И ОБРАБОТКИ ОТВЕТА ---
echo "--- Начало отладки ---\n\n";
echo "Время запроса: " . date('Y-m-d H:i:s') . "\n";

if ($curlError) {
    echo "КРИТИЧЕСКАЯ ОШИБКА НА УРОВНЕ cURL:\n" . $curlError . "\n";
    die("Скрипт остановлен из-за cURL ошибки.");
}

echo "HTTP код ответа от сервера Google: " . $httpCode . "\n\n";
echo "Сырой ответ от API Google:\n";
echo "=================================\n";
print_r($response); // Выводим сырой ответ для полной картины
echo "\n=================================\n\n";

if ($httpCode === 200) {
    echo "УСПЕХ! Ответ от Gemini получен.\n";
    $responseText = '';
    
    // --- НАДЕЖНЫЙ ПАРСИНГ ПОТОКОВОГО ОТВЕТА ---
    // Разделяем полный ответ на отдельные строки. Каждый JSON-объект обычно приходит на новой строке.
    $jsonLines = explode("\n", trim($response));

    foreach ($jsonLines as $line) {
        $line = trim($line);
        if (empty($line)) {
            continue; // Пропускаем пустые строки
        }

        $dataPart = json_decode($line, true);

        // Проверяем, что JSON декодирован успешно и содержит нужные данные
        if (json_last_error() === JSON_ERROR_NONE && 
            isset($dataPart['candidates'][0]['content']['parts'][0]['text'])) {
            $responseText .= $dataPart['candidates'][0]['content']['parts'][0]['text'];
        } else if (json_last_error() !== JSON_ERROR_NONE) {
            // Если была ошибка JSON декодирования, возможно, это неполный JSON или мусор.
            // Для отладки можно вывести, но в продакшене лучше логировать.
            // echo "Внимание: Ошибка JSON декодирования строки: " . json_last_error_msg() . " -> " . htmlspecialchars($line) . "\n";
        }
    }
    // --- КОНЕЦ НАДЕЖНОГО СПАРСИНГА ---

    echo "\n--- Ответ Gemini ---\n";
    echo $responseText;
    echo "\n---------------------\n";

} else {
    echo "ОШИБКА. Ответ от Gemini не получен или получен с ошибкой. Изучите сырой ответ и HTTP код выше.\n";
}

echo "\n--- Конец отладки ---\n";
?>