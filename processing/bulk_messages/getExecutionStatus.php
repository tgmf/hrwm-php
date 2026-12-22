<?php
// getExecutionStatus.php - AJAX endpoint for refreshing execution status
header('Content-Type: application/json; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

$id_user = $objAccess->accountId();
$objAccess->requireCan('bulk');
$objBulkMessagesModule->getObjDatabase($objData);

$campaign_id = isset($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;

if (empty($campaign_id)) {
    echo json_encode(['success' => false, 'error' => 'Campaign ID not provided']);
    exit;
}

// Verify ownership
$campaign = $objBulkMessagesModule->getCampaign($campaign_id, $id_user);

if (empty($campaign)) {
    echo json_encode(['success' => false, 'error' => 'Campaign not found or access denied']);
    exit;
}

// Get execution status
$sql = "
    SELECT 
        COUNT(*) as total_executions,
        COALESCE(SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END), 0) as ready_count,
        COALESCE(SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END), 0) as processing_count,
        COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) as completed_count,
        COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) as failed_count
    FROM bulk_messages_executions
    WHERE id_bulk_messages = :id
";

$status = $objData->Query($sql, ['id' => $campaign_id], false, true);

// Status changed = no more active executions
$status_changed = ($status['processing_count'] == 0 && $status['ready_count'] == 0);

echo json_encode([
    'success' => true,
    'execution_count' => $status['total_executions'],
    'ready_count' => $status['ready_count'],
    'processing_count' => $status['processing_count'],
    'completed_count' => $status['completed_count'],
    'failed_count' => $status['failed_count'],
    'status_changed' => $status_changed
]);