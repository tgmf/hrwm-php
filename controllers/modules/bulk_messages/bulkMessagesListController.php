<?php
// bulkMessagesListController.php
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $_SESSION['id_user'];

$objBulkMessagesModule->getObjDatabase($objData);
$objSubscribers->getObjDatabase($objData);
$objScenarios->getObjDatabase($objData);

try {
    // Get all campaigns for user
    $campaignsList = $objBulkMessagesModule->getAllCampaigns($id_user);
    
    // Get all subscriber groups for dropdowns
    $saved_groups = $objSubscribers->getGroups($id_user);
    
    // Get all scenarios for user
    $allScenarios = $objScenarios->getAllScenarios($id_user);
    
    require_once '../../../views/menuView.php';
    require_once '../../../views/modules/bulk_messages/bulkMessagesListView.php';
    
} catch (Exception $e) {
    die('Произошла ошибка при загрузке: ' . $e->getMessage());
}