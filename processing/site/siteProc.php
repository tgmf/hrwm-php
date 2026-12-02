<?php
// processing/site/siteProc.php
// Public site editor actions: save_site_content, reset_site_content, save_site_settings (shared copy and settings),
// save_site_page, delete_site_page, import_site_pages (landing pages).
// Routed through siteRouter.php (POST). Admin only + CSRF token on every action.
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');
require_once(__DIR__ . '/../../classes/SiteContent.php');
require_once(__DIR__ . '/../../classes/SitePages.php');
require_once(__DIR__ . '/../../classes/PublicSite.php');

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
$objSitePages = new SitePages($config);
$objSitePages->getObjDatabase($objData);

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

// SAVE A LANDING PAGE (new or existing)
if (isset($_POST['save_site_page'])) {
	$pageId = $objSitePages->save($_POST, $id_user);
	if ($pageId !== false) {
		$objToasts->insertToast($id_user, 'Страница сохранена', 'success');
		header('Location: /controllers/site/sitePageEditController.php?id=' . (int) $pageId);
	} else {
		// keep what was typed so the editor can be refilled
		$_SESSION['site_page_old'] = $_POST;
		$objToasts->insertToast($id_user, $objSitePages->getLastError(), 'error');
		$sameId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
		$translateFrom = isset($_POST['translate_from']) ? (int) $_POST['translate_from'] : 0;
		if ($sameId > 0) {
			$back = 'id=' . $sameId;
		} elseif ($translateFrom > 0) {
			$back = 'translate_from=' . $translateFrom;
		} else {
			$back = 'lang=' . urlencode($lang);
		}
		header('Location: /controllers/site/sitePageEditController.php?' . $back);
	}
	exit;
}

// DELETE A LANDING PAGE
if (isset($_POST['delete_site_page'])) {
	if ($objSitePages->delete(isset($_POST['id']) ? (int) $_POST['id'] : 0)) {
		$objToasts->insertToast($id_user, 'Страница удалена', 'success');
	} else {
		$objToasts->insertToast($id_user, 'Не удалось удалить страницу', 'error');
	}
	header('Location: ' . $listUrl);
	exit;
}

// MOVE THE FILE-BASED PAGES (home, features, partners, integration, hr) INTO THE EDITOR
if (isset($_POST['import_site_pages'])) {
	$objPublicSite = new PublicSite($config);
	$created = $objSitePages->importLegacy($objSiteContent, $objPublicSite, $id_user);
	$objToasts->insertToast($id_user, $created > 0 ? 'Перенесено страниц: ' . $created : 'Переносить нечего', $created > 0 ? 'success' : 'warning');
	header('Location: ' . $listUrl);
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
