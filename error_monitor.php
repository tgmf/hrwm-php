<?php
// Скрипт для мониторинга лог-файла и отправки оповещений об ошибках в Telegram.
// ФИНАЛЬНАЯ, УЛУЧШЕННАЯ ВЕРСИЯ

// --- НАСТРОЙКИ ---
define('BOT_TOKEN', '8363777422:AAEyUY6gHHBuVcNdSP-Q8w-MYYmTaXuJRwY'); // ВАЖНО: Замените на ваш токен
define('ADMIN_CHAT_ID', '1741775152');     // ВАЖНО: Замените на ваш chat_id
define('LOG_FILE_PATH', __DIR__ . '/platform_journal.log');
define('STATE_FILE_PATH', __DIR__ . '/error_monitor_state.txt');
// -----------------

// Проверяем, существует ли лог-файл
if (!file_exists(LOG_FILE_PATH)) {
    exit('Log file not found.');
}

// Получаем номер строки, на которой мы остановились в прошлый раз
$last_processed_line = (int)@file_get_contents(STATE_FILE_PATH);

// Читаем все строки из лог-файла
$all_lines = file(LOG_FILE_PATH, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($all_lines === false) {
    exit('Could not read log file.');
}
$current_total_lines = count($all_lines);

if ($current_total_lines <= $last_processed_line) {
    exit('No new lines to process.');
}

$new_lines = array_slice($all_lines, $last_processed_line);

$errors_found = 0;

foreach ($new_lines as $line) {
    // Ищем только строки с уровнем ERROR или WARNING
    if (strpos($line, '[ERROR]') !== false || strpos($line, '[WARNING]') !== false) {
        
        $errors_found++;
        
        // --- ГЛАВНОЕ УЛУЧШЕНИЕ: Отправляем каждую ошибку отдельным сообщением ---
        
        // Определяем "заголовок" сообщения
        $level = (strpos($line, '[ERROR]') !== false) ? 'ERROR' : 'WARNING';
        $icon = ($level === 'ERROR') ? '🚨' : '⚠️'; // Разные иконки для разной важности
        
        // Формируем текст сообщения
        $message_text = "{$icon} **Обнаружена проблема на платформе!**\n\n**Уровень:** `{$level}`\n\n**Детали:**\n" . "```\n" . htmlspecialchars($line) . "\n```";

        // Отправляем сообщение. Если оно слишком длинное, наша функция разобьет его.
        sendMessageToAdmin($message_text);
    }
}

// Сохраняем новый номер последней обработанной строки для следующего запуска
file_put_contents(STATE_FILE_PATH, $current_total_lines);

if ($errors_found > 0) {
    echo "Monitor run completed. Found and sent {$errors_found} errors.\n";
} else {
    echo "Monitor run completed. Processed " . count($new_lines) . " new lines. No errors found.\n";
}

/**
 * Улучшенная функция для отправки сообщения администратору.
 * Автоматически разбивает слишком длинные сообщения.
 * @param string $text
 */
function sendMessageToAdmin($text) {
    $max_length = 4096; // Максимальная длина сообщения в Telegram

    // Если сообщение не превышает лимит, отправляем как есть
    if (mb_strlen($text, 'UTF-8') <= $max_length) {
        sendChunk($text);
        return;
    }

    // Если сообщение слишком длинное, разбиваем его на части
    $chunks = str_split($text, $max_length);
    foreach ($chunks as $chunk) {
        sendChunk($chunk);
        // Небольшая задержка между отправкой частей, чтобы избежать спам-фильтров
        usleep(500000); // 0.5 секунды
    }
}

/**
 * Вспомогательная функция для отправки одной части сообщения.
 * @param string $chunk
 */
function sendChunk($chunk) {
    $params = [
        'chat_id' => ADMIN_CHAT_ID,
        'text' => $chunk,
        'parse_mode' => 'Markdown'
    ];
    
    $url = 'https://api.telegram.org/bot' . BOT_TOKEN . '/sendMessage?' . http_build_query($params);
    
    // Выполняем запрос к API Telegram
    @file_get_contents($url);
}

?>