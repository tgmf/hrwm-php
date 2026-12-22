<?php
// controllers/site/siteContentListController.php
// Public site editor: list of editable pages (page x language). Admin only.
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once '../../classes/requireClasses.php';
require_once '../../classes/SiteContent.php';
require_once '../../classes/SitePages.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

// Admin only: everybody else goes back to the app home
if (!isset($_SESSION['rights']) || $_SESSION['rights'] !== 'Admin') {
	header('Location: /siteRouter.php?page=scenarios');
	exit;
}

$id_user = $objAccess->userId();

$objToasts->getObjDatabase($objData);
$objSiteContent = new SiteContent($config);
$objSiteContent->getObjDatabase($objData);

$objSitePages = new SitePages($config);
$objSitePages->getObjDatabase($objData);

$langs = $config['site']['langs'];
$customized = $objSiteContent->getCustomized();
$pages = $objSitePages->getAllLight();
$missingLegacy = $objSitePages->getMissingLegacy();
$csrfToken = $objSiteContent->getCsrfToken();

// toast from the last action
$Masstoast = $objToasts->takeToast($id_user);
$toast = $Masstoast[0];
$type_toast = $Masstoast[1];

require_once '../../views/site/siteContentListView.php';
