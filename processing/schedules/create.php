<?php
// Файл: /__HR/processing/schedules/create.php

// Подключение и сессия
$config = require(__DIR__ . '/../../config.php');
require_once '../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();
$objAccess->requireCan('schedules');

$pdo = $objData->getPDO();

try {
    // 1. Создаем новую пустую запись в таблице schedules
$query = "
        INSERT INTO schedules (id_user, name, id_scenario, settings_json, created_at, created_by)
        VALUES (:id_user, :name, NULL, '{}', :created_at, :created_by)
    ";
    $params = [
        'id_user' => $id_user,
        'name' => 'Новое расписание от ' . date('d.m.Y H:i'),
        'created_at' => date('Y-m-d H:i:s'),
        'created_by' => $objAccess->userId()
    ];
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $new_schedule_id = $pdo->lastInsertId();

    if (empty($new_schedule_id)) {
        throw new Exception("Не удалось создать новое расписание в базе данных.");
    }
    
    // 2. Жестко прописываем полный URL
    // Скопируй этот URL из адресной строки браузера, когда ты находишься
    // на странице со списком расписаний, и просто добавь в конце id.
    
    // Формируем URL для редиректа с "антикеш" параметром
    $redirect_url = '../../controllers/modules/schedules/schedulesListController.php?nocache=' . time();
    
    // Выполняем редирект
    header('Location: ' . $redirect_url);
    exit;

} catch (Exception $e) {
    die("Ошибка при создании расписания: " . $e->getMessage());
}
?>