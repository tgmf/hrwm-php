<?php
// deleteCampaign.php - AJAX endpoint for deleting campaign (soft delete)
header('Content-Type: application/json; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

$id_user = $_SESSION['id_user'];
$objBulkMessagesModule->getObjDatabase($objData);

$input = json_decode(file_get_contents('php://input'), true);
$campaign_id = isset($input['campaign_id']) ? $input['campaign_id'] : null;

if (empty($campaign_id)) {
    echo json_encode(['success' => false, 'message' => 'Campaign ID not provided']);
    exit;
}

$result = $objBulkMessagesModule->deleteCampaign($campaign_id, $id_user);

if ($result === false) {
    echo json_encode(['success' => false, 'message' => 'Cannot delete campaign while actively processing']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Campaign deleted successfully']);