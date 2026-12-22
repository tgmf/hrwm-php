<?php
// deactivateCampaign.php - AJAX endpoint for deactivating campaigns
header('Content-Type: application/json; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

$id_user = $objAccess->accountId();
$objAccess->requireCan('bulk');
$objBulkMessagesModule->getObjDatabase($objData);

$input = json_decode(file_get_contents('php://input'), true);
$campaign_id = isset($input['campaign_id']) ? $input['campaign_id'] : null;

if (empty($campaign_id)) {
    echo json_encode(['success' => false, 'error' => 'Campaign ID not provided']);
    exit;
}

$objAccess->requireShared('bulkMessages', 'bulk_messages', $campaign_id);
$result = $objBulkMessagesModule->deactivateCampaign($campaign_id, $id_user);

echo json_encode($result);