<?php
// bulkMessagesListController.php
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();
$objAccess->requireCan('bulk');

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

    // Get execution statuses for ALL campaigns in ONE query
$execution_statuses = [];
if (!empty($campaignsList)) {
    $campaign_ids = array_column($campaignsList, 'id');
    $placeholders = implode(',', array_fill(0, count($campaign_ids), '?'));
    
    $sql_exec_status = "
        SELECT 
            e.id_bulk_messages,
            COALESCE(SUM(CASE WHEN e.status = 'ready' THEN 1 ELSE 0 END), 0) as ready_count,
            COALESCE(SUM(CASE WHEN e.status = 'processing' THEN 1 ELSE 0 END), 0) as processing_count,
            COALESCE(SUM(CASE WHEN e.status = 'completed' THEN 1 ELSE 0 END), 0) as completed_count,
            COALESCE(SUM(CASE WHEN e.status = 'failed' THEN 1 ELSE 0 END), 0) as failed_count
        FROM bulk_messages_executions e
        JOIN bulk_messages bm ON e.id_bulk_messages = bm.id
        WHERE e.id_bulk_messages IN ($placeholders)
        AND bm.deleted_at IS NULL
        GROUP BY e.id_bulk_messages
    ";
    
    $pdo = $objData->getPDO();
    $stmt = $pdo->prepare($sql_exec_status);
    $stmt->execute($campaign_ids);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $execution_statuses[$row['id_bulk_messages']] = $row;
    }
}
    
    require_once '../../../views/menuView.php';
    require_once '../../../views/modules/bulk_messages/bulkMessagesListView.php';
    
} catch (Exception $e) {
    die('Произошла ошибка при загрузке: ' . $e->getMessage());
}