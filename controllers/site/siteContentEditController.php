<?php
// controllers/site/siteContentEditController.php
// Public site editor: edit the copy of one page in one language (?lang=ru&page=home). Admin only.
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
$listUrl = '/controllers/site/siteContentListController.php';

$objToasts->getObjDatabase($objData);
$objSiteContent = new SiteContent($config);
$objSiteContent->getObjDatabase($objData);

$langs = $config['site']['langs'];
$lang = isset($_GET['lang']) ? (string) $_GET['lang'] : '';
$page = isset($_GET['page']) ? (string) $_GET['page'] : '';
// only the copy that is edited as a form; the landing pages are edited in the page editor
if (!in_array($lang, $langs, true) || !in_array($page, SiteContent::FORM_PAGES, true)) {
	header('Location: ' . $listUrl);
	exit;
}

$defaults = $objSiteContent->getDefaults($lang, $page);
$content = $objSiteContent->getEffective($lang, $page);
if (empty($content)) {
	$objToasts->insertToast($id_user, 'Для этой страницы нет исходного файла', 'warning');
	header('Location: ' . $listUrl);
	exit;
}

// after a failed save the typed values come back from the session
if (isset($_SESSION['site_form_old']) && is_array($_SESSION['site_form_old'])) {
	$old = $_SESSION['site_form_old'];
	unset($_SESSION['site_form_old']);
	if ($old['lang'] === $lang && $old['page'] === $page) {
		$typed = $objSiteContent->normalizeForm($old['c']);
		if (is_array($typed)) {
			$content = $objSiteContent->merge($content, $typed);
		}
	}
}

$isCustomized = array_key_exists($lang . '|' . $page, $objSiteContent->getCustomized());
$csrfToken = $objSiteContent->getCsrfToken();

// toast from the last action
$Masstoast = $objToasts->takeToast($id_user);
$toast = $Masstoast[0];
$type_toast = $Masstoast[1];

require_once '../../views/site/siteContentEditView.php';
