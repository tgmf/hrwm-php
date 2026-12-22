<?php
// activateCampaign.php - AJAX endpoint for activating campaigns
header('Content-Type: application/json; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

$id_user = $objAccess->accountId();
$objBulkMessagesModule->getObjDatabase($objData);
$objBots->getObjDatabase($objData);
$objSubscribers->getObjDatabase($objData);

$input = json_decode(file_get_contents('php://input'), true);
$campaign_id = isset($input['campaign_id']) ? $input['campaign_id'] : null;

if (empty($campaign_id)) {
    echo json_encode(['success' => false, 'error' => 'Campaign ID not provided']);
    exit;
}

$result = $objBulkMessagesModule->activateCampaign(
    $campaign_id,
    $id_user,
    $objBots,
    $objSubscribers
);

echo json_encode($result);