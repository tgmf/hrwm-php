<?php
require_once __DIR__ . '/log_rotation.php';
/**
 * =========================================================================
 *  ГЛАВНАЯ ФУНКЦИЯ ЛОГИРОВАНИЯ (ФИНАЛЬНАЯ ВЕРСИЯ С МЕСТОПОЛОЖЕНИЕМ)
 * =========================================================================
 */
function logEvent($message, $context = [], $level = 'INFO')
{
    global $id_user, $chat_id;
    $logFilePath = __DIR__ . '/platform_journal.log';

    // Rotate log if needed (1MB max, keep 10 files)
    rotateLogIfNeeded($logFilePath, 1, 10);

    // --- НОВОЕ: АВТОМАТИЧЕСКИ ОПРЕДЕЛЯЕМ, ОТКУДА ВЫЗВАНА ФУНКЦИЯ ---
    $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
    $caller = isset($backtrace[0]) ? $backtrace[0] : null;
    $location = 'unknown';
    if ($caller && isset($caller['file']) && isset($caller['line'])) {
        // basename() убирает длинный путь, оставляя только имя файла.
        $location = basename($caller['file']) . ':' . $caller['line'];
    }
    // -------------------------------------------------------------

    $identities = sprintf("[Владелец: %s] [Клиент TG: %s]",
        isset($id_user) ? $id_user : '-',
        isset($chat_id) ? $chat_id : '-'
    );

    $contextString = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';

    // --- НОВОЕ: ДОБАВЛЯЕМ $location В ЗАПИСЬ ---
    $logEntry = sprintf(
        "[%s] [%s] [%s] %s %s %s\r\n", // Добавили новый %s
        date('Y-m-d H:i:s'),
        strtoupper($level),
        $location, // Новая улика!
        $identities,
        $message,
        $contextString
    );

    file_put_contents($logFilePath, $logEntry, FILE_APPEND | LOCK_EX);
}
?>