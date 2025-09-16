<?php
// schedulesListController.php

header('Content-Type: text/html; charset=utf-8');
$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $_SESSION['id_user'];

$objScenarios->getObjDatabase($objData); 

try {
    // ЗАПРОС ИЗМЕНЕН: мы просим у базы данных отдать нам и новые поля тоже.
    $querySchedules = "
        SELECT 
            s.id, 
            s.name, 
            s.created_at,
            s.id_scenario,
            s.booking_lead_time_minutes, -- <-- Просим это поле
            s.booking_window_days, 
    s.reporting_group_id -- <<<< ВОТ САМАЯ ВАЖНАЯ СТРОКА
        FROM 
            schedules s
        WHERE 
            s.id_user = :id_user 
        ORDER BY 
            s.created_at DESC
    ";
    $schedulesList = $objData->Query($querySchedules, ['id_user' => $id_user], 1, 1); 

    // Этот блок не меняется
    $allScenarios = $objScenarios->getAllScenariosForUser($id_user);

    // Этот блок не меняется
    require_once '../../../views/menuView.php';
    require_once '../../../views/modules/schedules/schedulesListView.php';

} catch (Exception $e) {
    die("Произошла ошибка при загрузке: " . $e->getMessage());
}
?>