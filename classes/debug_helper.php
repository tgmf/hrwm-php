<?php
// Файл: classes/debug_helper.php

// Проверяем, не была ли функция уже определена, чтобы избежать ошибок
if (!function_exists('writeToLog')) {
    
    function writeToLog($data, $title = '') {
        $log_message = "\n\n---------- " . $title . " | " . date('Y-m-d H:i:s') . " ----------\n";
        if (is_array($data) || is_object($data)) {
            $log_message .= print_r($data, true);
        } else {
            $log_message .= $data;
        }
        // Используем __DIR__ . '/../' чтобы найти debug_log.txt на уровень выше папки classes/
        file_put_contents(__DIR__ . '/../debug_log77.txt', $log_message, FILE_APPEND);
    }
    
}
?>