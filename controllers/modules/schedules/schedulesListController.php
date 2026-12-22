<?php
// schedulesListController.php

header('Content-Type: text/html; charset=utf-8');
$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();
$objAccess->requireCan('schedules');

$objScenarios->getObjDatabase($objData); 

try {
    // ЗАПРОС ИЗМЕНЕН: мы просим у базы данных отдать нам и новые поля тоже.
    $querySchedules = "
        SELECT 
            s.id, 
            s.name, 
            s.created_at,
            s.id_scenario,
            s.created_by,
            s.booking_lead_time_minutes,
            s.booking_window_days,
            s.report_window_days, 
            s.destinations
        FROM 
            schedules s
        WHERE 
            s.id_user = :id_user 
        ORDER BY 
            s.created_at DESC
    ";
    $schedulesList = $objData->Query($querySchedules, ['id_user' => $id_user], 1, 1); 
    $schedulesList = array_filter($schedulesList ?: [], [$objAccess, 'canUseSchedule']);

    // Этот блок не меняется
    $allScenarios = $objAccess->filterScenarios($objScenarios->getAllScenariosForUser($id_user), 'id');

    // Этот блок не меняется
    require_once '../../../views/menuView.php';
    require_once '../../../views/modules/schedules/schedulesListView.php';

} catch (Exception $e) {
    die("Произошла ошибка при загрузке: " . $e->getMessage());
}
?>