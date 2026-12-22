<?php
header('Content-Type: application/json; charset=utf-8');

$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $objAccess->accountId();
$objAccess->requireCan('reports');

$objGamificationModule->getObjDatabase($objData);

$input = json_decode(file_get_contents('php://input'), true);
$id   = (int)($input['id'] ?? 0);
$name = trim($input['name'] ?? '');

if (empty($name)) {
    echo json_encode(['success' => false, 'error' => 'Название обязательно']);
    exit;
}

$description     = trim($input['description'] ?? '');
$order_direction  = ($input['order_direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
$allowed_periods  = [
    'full', 'static', 'last_week', 'last_month', 'start_of_year', 'last_year',
    'current_week', 'previous_week', 'current_month', 'previous_month',
];
$period_type      = in_array($input['period_type'] ?? 'full', $allowed_periods, true) ? $input['period_type'] : 'full';
$period_start     = trim($input['period_start'] ?? '') ?: null;
$period_end       = trim($input['period_end'] ?? '') ?: null;
$result_limit     = max(1, (int)($input['result_limit'] ?? 10));

if ($id) $objAccess->requireShared('gamification', 'gamification_configs', $id);
$result_id = $objGamificationModule->saveConfig(
    $id_user, $name, $description, $order_direction, $period_type, $period_start, $period_end, $result_limit, $id, $objAccess->userId()
);
echo json_encode(['success' => true, 'id' => $result_id]);
