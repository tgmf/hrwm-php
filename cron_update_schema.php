<?php
// cron_update_schema.php
// Browser runs are Admin-only (see processing/cronWebGuard.php); the real cron runs via CLI
require_once __DIR__ . '/processing/cronWebGuard.php';

header('Content-Type: text/html; charset=utf-8'); 
// Путь к вашему классу Data
require_once __DIR__ . '/classes/Data.php'; 

// Подключаем конфиг и присваиваем возвращенный массив переменной $config
$config = require_once __DIR__ . '/config.php'; 

// --- ИСПРАВЛЕНИЕ ЗДЕСЬ ---
// Используйте ПОЛНЫЙ путь от корня сервера!
$schemaFilePath = '/home/host1475163/helpseller.ru/htdocs/www/__HR/tables/tables2.php';

// Проверка для отладки
if (empty($config) || !is_array($config)) {
    die("Ошибка: файл конфигурации не вернул массив или не был найден.");
}

echo "Запуск обновления файла схемы...\n";

// Создаем экземпляр класса Data
$data = new Data($config);

// Вызываем метод для обновления файла
if ($data->updateSchemaFile($schemaFilePath)) {
    // Выводим полный путь для ясности
    echo "Файл схемы успешно обновлен: " . $schemaFilePath . "\n";
} else {
    echo "Произошла ошибка при обновлении файла схемы.\n";
}