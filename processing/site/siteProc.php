<?php
// processing/site/siteProc.php
// Public site editor actions: save_site_content, reset_site_content, save_site_settings.
// Routed through siteRouter.php (POST). Admin only + CSRF token on every action.
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');
require_once(__DIR__ . '/../../classes/SiteContent.php');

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

$listUrl = '/controllers/site/siteContentListController.php';
$editUrl = '/controllers/site/siteContentEditController.php';
$settingsUrl = '/controllers/site/siteSettingsController.php';

// CSRF
if (!$objSiteContent->checkCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
	logEvent('[SiteContent] CSRF token mismatch', ['id_user' => $id_user], 'ERROR');
	$objToasts->insertToast($id_user, 'Сессия устарела, обновите страницу и повторите', 'error');
	header('Location: ' . $listUrl);
	exit;
}

$lang = isset($_POST['lang']) ? (string) $_POST['lang'] : '';
$page = isset($_POST['page']) ? (string) $_POST['page'] : '';
$backUrl = $editUrl . '?' . http_build_query(['lang' => $lang, 'page' => $page]);

// SAVE PAGE COPY
if (isset($_POST['save_site_content'])) {
	$content = $objSiteContent->normalizeForm(isset($_POST['c']) ? $_POST['c'] : null);
	if ($content !== false && $objSiteContent->saveOverride($lang, $page, $content, $id_user)) {
		$objToasts->insertToast($id_user, 'Страница сохранена', 'success');
	} else {
		// keep what was typed so the form can be refilled
		$_SESSION['site_form_old'] = ['lang' => $lang, 'page' => $page, 'c' => isset($_POST['c']) ? $_POST['c'] : null];
		$objToasts->insertToast($id_user, $objSiteContent->getLastError(), 'error');
	}
	header('Location: ' . $backUrl);
	exit;
}

// RESET PAGE TO THE FILE DEFAULTS
if (isset($_POST['reset_site_content'])) {
	if ($objSiteContent->resetOverride($lang, $page)) {
		$objToasts->insertToast($id_user, 'Страница возвращена к исходному тексту', 'success');
	} else {
		$objToasts->insertToast($id_user, 'Не удалось сбросить страницу', 'error');
	}
	header('Location: ' . $backUrl);
	exit;
}

// SAVE SETTINGS
if (isset($_POST['save_site_settings'])) {
	if ($objSiteContent->saveSettings($_POST, $id_user)) {
		$objToasts->insertToast($id_user, 'Настройки сохранены', 'success');
	} else {
		$objToasts->insertToast($id_user, $objSiteContent->getLastError(), 'error');
	}
	header('Location: ' . $settingsUrl);
	exit;
}

header('Location: ' . $listUrl);
exit;
