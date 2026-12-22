<?php
header('Content-Type: application/json; charset=utf-8');

$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();
$objAccess->requireCan('reports');

$objAnalyticsModule->getObjDatabase($objData);

$input = json_decode(file_get_contents('php://input'), true);
$id = (int)($input['id'] ?? 0);

if (empty($id)) {
    echo json_encode(['success' => false, 'error' => 'ID обязателен']);
    exit;
}

$objAccess->requireShared('analytics', 'analytics_templates', $id);
$success = $objAnalyticsModule->deleteTemplate($id, $id_user);
echo json_encode(['success' => $success]);