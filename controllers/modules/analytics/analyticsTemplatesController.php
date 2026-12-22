<?php
// controllers/modules/analytics/analyticsTemplatesController.php
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$objAnalyticsModule->getObjDatabase($objData);

$id_user = $objAccess->accountId();
$objAccess->requireCan('reports');

try {
    $templates = $objAnalyticsModule->getTemplatesForUser($id_user);
    $agg_variables = AnalyticsModule::getRegisteredAggVars();
    $agg_variables_json = json_encode($agg_variables, JSON_UNESCAPED_UNICODE);

    require_once '../../../views/menuView.php';
    require_once '../../../views/modules/analytics/analyticsTemplatesView.php';
} catch (Exception $e) {
    die('Ошибка загрузки шаблонов: ' . $e->getMessage());
}
?>
