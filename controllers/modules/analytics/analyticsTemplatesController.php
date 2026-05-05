<?php
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$id_user = $_SESSION['id_user'];

$objAnalytics->getObjDatabase($objData);
$objAnalyticsModule->getObjDatabase($objData);
$objAnalyticsModule->setObjAnalytics($objAnalytics);

try {
    $templates = $objAnalyticsModule->getTemplatesForUser($id_user);

    require_once '../../../views/menuView.php';
    require_once '../../../views/modules/analytics/analyticsTemplatesView.php';
} catch (Exception $e) {
    die('Ошибка загрузки шаблонов: ' . $e->getMessage());
}
?>
