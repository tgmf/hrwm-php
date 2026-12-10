<?php
// controllers/site/siteSettingsController.php
// Public site editor: settings (CTA links, noindex, blog page size, og image, logo). Admin only.
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once '../../classes/requireClasses.php';
require_once '../../classes/SiteContent.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

// Admin only: everybody else goes back to the app home
if (!isset($_SESSION['rights']) || $_SESSION['rights'] !== 'Admin') {
	header('Location: /siteRouter.php?page=scenarios');
	exit;
}

$id_user = $_SESSION['id_user'];

$objToasts->getObjDatabase($objData);
$objSiteContent = new SiteContent($config);
$objSiteContent->getObjDatabase($objData);

$settings = $objSiteContent->getSettings();
// per-language settings as each language sees them (a language not saved yet shows the default language's values)
$langSettings = [];
foreach ($settings['langs'] as $lang) {
	$langSettings[$lang] = $objSiteContent->localizeSettings($settings, $lang);
}
$csrfToken = $objSiteContent->getCsrfToken();

// toast from the last action
$Masstoast = $objToasts->takeToast($id_user);
$toast = $Masstoast[0];
$type_toast = $Masstoast[1];

require_once '../../views/site/siteSettingsView.php';
