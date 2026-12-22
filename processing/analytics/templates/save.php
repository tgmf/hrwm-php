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
$id       = (int)($input['id'] ?? 0);
$name     = trim($input['name'] ?? '');
$template_text = trim($input['template_text'] ?? '');

if (empty($name) || empty($template_text)) {
    echo json_encode(['success' => false, 'error' => 'Название и текст обязательны']);
    exit;
}

$description = trim($input['description'] ?? '');
if ($id) $objAccess->requireShared('analytics', 'analytics_templates', $id);
$result_id = $objAnalyticsModule->saveTemplate($id_user, $name, $template_text, $description, $id, $objAccess->userId());
echo json_encode(['success' => true, 'id' => $result_id]);