<?php
// controllers/site/sitePageEditController.php
// Public site editor: create or edit a landing page (?id=N, or ?lang=ru for a new one,
// or ?translate_from=N for a new page in a free language of N's translation group, title prefilled). Admin only.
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

$id_user = $_SESSION['id_user'];
$listUrl = '/controllers/site/siteContentListController.php';

$objToasts->getObjDatabase($objData);
$objSiteContent = new SiteContent($config);
$objSiteContent->getObjDatabase($objData);
$objSitePages = new SitePages($config);
$objSitePages->getObjDatabase($objData);

$langs = $config['site']['langs'];

// a new page starts with a hero and a call to action
$starter = '<section class="hero"><div class="container"><h1>Заголовок страницы</h1><p class="hero-subtitle">Короткое описание.</p>'
	. '<p><a class="btn" href="/cta/default">Написать в Telegram</a></p></div></section>'
	. '<section class="section"><div class="container"><h2>Раздел</h2><p>Текст раздела.</p></div></section>';

$form = [
	'id' => 0, 'lang' => $config['site']['default_lang'], 'slug' => '', 'title' => '', 'meta_title' => '', 'meta_description' => '',
	'body_html' => $starter, 'show_menu' => 1, 'in_menu' => 0, 'menu_order' => 0,
	'header_button_label' => '', 'header_button_link' => '/cta/default',
	'translation_group' => 0, 'translate_from' => 0,
];
$translations = [];	// the other language versions of this page

if (isset($_GET['id'])) {
	// edit
	$row = $objSitePages->getById((int) $_GET['id']);
	if (!$row) {
		$objToasts->insertToast($id_user, 'Страница не найдена', 'error');
		header('Location: ' . $listUrl);
		exit;
	}
	foreach ($form as $key => $value) {
		if (isset($row[$key])) {
			$form[$key] = $row[$key];
		}
	}
	if ($form['header_button_link'] === '') {
		$form['header_button_link'] = '/cta/default';
	}
	foreach ($objSitePages->getGroupPages($row['translation_group']) as $other) {
		if ((int) $other['id'] !== (int) $row['id']) {
			$translations[] = $other;
		}
	}
} elseif (isset($_GET['translate_from'])) {
	// translation of an existing page: the first language of its group that is still free
	$source = $objSitePages->getById((int) $_GET['translate_from']);
	if (!$source) {
		$objToasts->insertToast($id_user, 'Исходная страница не найдена', 'error');
		header('Location: ' . $listUrl);
		exit;
	}
	if (empty($source['translation_group'])) {
		$objToasts->insertToast($id_user, 'У страницы нет группы переводов (translation_group)', 'error');
		header('Location: ' . $listUrl);
		exit;
	}
	$free = array_values(array_diff($langs, array_column($objSitePages->getGroupPages($source['translation_group']), 'lang')));
	if (empty($free)) {
		$objToasts->insertToast($id_user, 'Переводы на все языки уже есть', 'warning');
		header('Location: ' . $listUrl);
		exit;
	}
	$form['lang'] = $free[0];
	$form['title'] = (string) $source['title'];
	$form['translation_group'] = (int) $source['translation_group'];
	$form['translate_from'] = (int) $source['id'];
} else {
	// new page in the chosen language
	$lang = isset($_GET['lang']) ? (string) $_GET['lang'] : '';
	if (!in_array($lang, $langs, true)) {
		header('Location: ' . $listUrl);
		exit;
	}
	$form['lang'] = $lang;
}

// after a failed save the typed values come back from the session
if (isset($_SESSION['site_page_old']) && is_array($_SESSION['site_page_old'])) {
	$old = $_SESSION['site_page_old'];
	unset($_SESSION['site_page_old']);
	if ((int) (isset($old['id']) ? $old['id'] : 0) === (int) $form['id']) {
		foreach ($form as $key => $value) {
			if (isset($old[$key]) && is_string($old[$key])) {
				$form[$key] = $old[$key];
			}
		}
		$form['show_menu'] = !empty($old['show_menu']) ? 1 : 0;
		$form['in_menu'] = !empty($old['in_menu']) ? 1 : 0;
	}
}

$csrfToken = $objSiteContent->getCsrfToken();

// toast from the last action
$Masstoast = $objToasts->takeToast($id_user);
$toast = $Masstoast[0];
$type_toast = $Masstoast[1];

require_once '../../views/site/sitePageEditView.php';
