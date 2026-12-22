<?php
// getCampaign.php - AJAX endpoint for fetching campaign data
header('Content-Type: application/json; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

$id_user = $objAccess->accountId();
$objAccess->requireCan('bulk');
$objBulkMessagesModule->getObjDatabase($objData);

$campaign_id = $_GET['id'] ?? null;

if (empty($campaign_id)) {
    echo json_encode(['success' => false, 'message' => 'Campaign ID not provided']);
    exit;
}

// getCampaign() returns single row directly, not array of rows
$campaign = $objBulkMessagesModule->getCampaign($campaign_id, $id_user);

if (empty($campaign)) {
    echo json_encode(['success' => false, 'message' => 'Campaign not found']);
    exit;
}

echo json_encode(['success' => true, 'campaign' => $campaign]);