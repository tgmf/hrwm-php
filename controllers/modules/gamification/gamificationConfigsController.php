<?php
// controllers/modules/gamification/gamificationConfigsController.php
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../../config.php');
require_once '../../../classes/requireClasses.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);
$objGamificationModule->getObjDatabase($objData);

$id_user = $objAccess->accountId();
$objAccess->requireCan('reports');

try {
    $configs = $objGamificationModule->getConfigsForUser($id_user);

    require_once '../../../views/menuView.php';
    require_once '../../../views/modules/gamification/gamificationConfigsView.php';
} catch (Exception $e) {
    die('Ошибка загрузки конфигураций геймификации: ' . $e->getMessage());
}
?>
