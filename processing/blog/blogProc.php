<?php
// processing/blog/blogProc.php
// Blog admin actions: save_post, delete_post, toggle_post_status; A/B variants: save_variant, toggle_variant,
// delete_variant. Routed through siteRouter.php (POST).
// Admin only + CSRF token on every action.
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/requireClasses.php');
require_once(__DIR__ . '/../../classes/Blog.php');

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

// Admin only: everybody else goes back to the app home
if (!isset($_SESSION['rights']) || $_SESSION['rights'] !== 'Admin') {
	header('Location: /siteRouter.php?page=scenarios');
	exit;
}

$id_user = $objAccess->userId();

$objToasts->getObjDatabase($objData);
$objBlog = new Blog($config);
$objBlog->getObjDatabase($objData);

$listUrl = '/controllers/blog/blogListController.php';
$editUrl = '/controllers/blog/blogEditController.php';
$variantUrl = '/controllers/blog/blogVariantController.php';

// list filters survive the round trip
$listQuery = [];
foreach (['filter_lang' => 'lang', 'filter_status' => 'status'] as $field => $param) {
	if (!empty($_POST[$field])) {
		$listQuery[$param] = (string) $_POST[$field];
	}
}
$listUrlWithFilters = $listUrl . (empty($listQuery) ? '' : '?' . http_build_query($listQuery));

// CSRF
if (!$objBlog->checkCsrf(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '')) {
	logEvent('[Blog] CSRF token mismatch', ['id_user' => $id_user], 'ERROR');
	$objToasts->insertToast($id_user, 'Сессия устарела, обновите страницу и повторите', 'error');
	header('Location: ' . $listUrl);
	exit;
}

// SAVE POST
if (isset($_POST['save_post'])) {
	$data = [
		'id' => isset($_POST['id']) ? (int) $_POST['id'] : 0,
		'lang' => isset($_POST['lang']) ? $_POST['lang'] : '',
		'title' => isset($_POST['title']) ? $_POST['title'] : '',
		'slug' => isset($_POST['slug']) ? $_POST['slug'] : '',
		'excerpt' => isset($_POST['excerpt']) ? $_POST['excerpt'] : '',
		'content_html' => isset($_POST['content_html']) ? $_POST['content_html'] : '',
		'cover_image' => isset($_POST['cover_image']) ? $_POST['cover_image'] : '',
		'meta_title' => isset($_POST['meta_title']) ? $_POST['meta_title'] : '',
		'meta_description' => isset($_POST['meta_description']) ? $_POST['meta_description'] : '',
		'status' => isset($_POST['status']) ? $_POST['status'] : 'draft',
		'published_at' => isset($_POST['published_at']) ? $_POST['published_at'] : '',
		'translation_group' => isset($_POST['translation_group']) ? (int) $_POST['translation_group'] : 0,
	];
	$translateFrom = isset($_POST['translate_from']) ? (int) $_POST['translate_from'] : 0;

	$savedId = $objBlog->savePost($data, $id_user);

	if ($savedId === false) {
		// keep what was typed so the form can be refilled
		$_SESSION['blog_form_old'] = $_POST;
		$objToasts->insertToast($id_user, $objBlog->getLastError(), 'error');
		if ($data['id'] > 0) {
			header('Location: ' . $editUrl . '?id=' . $data['id']);
		} elseif ($translateFrom > 0) {
			header('Location: ' . $editUrl . '?translate_from=' . $translateFrom);
		} else {
			header('Location: ' . $editUrl);
		}
		exit;
	}

	// tags: comma separated names
	$names = isset($_POST['tags']) ? explode(',', (string) $_POST['tags']) : [];
	$objBlog->setPostTags($savedId, $data['lang'], $names);

	$objToasts->insertToast($id_user, 'Пост сохранён', 'success');
	header('Location: ' . $editUrl . '?id=' . $savedId);
	exit;
}

// DELETE POST
if (isset($_POST['delete_post'])) {
	$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
	if ($id > 0 && $objBlog->deletePost($id)) {
		$objToasts->insertToast($id_user, 'Пост удалён', 'success');
	} else {
		$objToasts->insertToast($id_user, 'Не удалось удалить пост', 'error');
	}
	header('Location: ' . $listUrlWithFilters);
	exit;
}

// TOGGLE POST STATUS (draft <-> published)
if (isset($_POST['toggle_post_status'])) {
	$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
	$newStatus = $id > 0 ? $objBlog->togglePostStatus($id) : false;
	if ($newStatus === 'published') {
		$objToasts->insertToast($id_user, 'Пост опубликован', 'success');
	} elseif ($newStatus === 'draft') {
		$objToasts->insertToast($id_user, 'Пост снят с публикации', 'success');
	} else {
		$objToasts->insertToast($id_user, 'Не удалось изменить статус', 'error');
	}
	header('Location: ' . $listUrlWithFilters);
	exit;
}

// SAVE VARIANT (A/B)
if (isset($_POST['save_variant'])) {
	$data = [
		'id' => isset($_POST['id']) ? (int) $_POST['id'] : 0,
		'id_post' => isset($_POST['id_post']) ? (int) $_POST['id_post'] : 0,
		'title' => isset($_POST['title']) ? $_POST['title'] : '',
		'excerpt' => isset($_POST['excerpt']) ? $_POST['excerpt'] : '',
		'content_html' => isset($_POST['content_html']) ? $_POST['content_html'] : '',
		'cover_image' => isset($_POST['cover_image']) ? $_POST['cover_image'] : '',
		'weight' => isset($_POST['weight']) ? $_POST['weight'] : '',
		'is_active' => !empty($_POST['is_active']),
	];

	$savedId = $objBlog->saveVariant($data);

	if ($savedId === false) {
		// keep what was typed so the form can be refilled
		$_SESSION['blog_variant_old'] = $_POST;
		$objToasts->insertToast($id_user, $objBlog->getLastError(), 'error');
		header('Location: ' . $variantUrl . ($data['id'] > 0 ? '?id=' . $data['id'] : '?post=' . $data['id_post']));
		exit;
	}

	$objToasts->insertToast($id_user, 'Вариант сохранён', 'success');
	header('Location: ' . $variantUrl . '?id=' . $savedId);
	exit;
}

// TOGGLE VARIANT (active <-> inactive) / DELETE VARIANT: back to the post's A/B section
if (isset($_POST['toggle_variant']) || isset($_POST['delete_variant'])) {
	$variant = $objBlog->getVariantById(isset($_POST['id']) ? (int) $_POST['id'] : 0);
	if (!$variant) {
		$objToasts->insertToast($id_user, 'Вариант не найден', 'error');
		header('Location: ' . $listUrl);
		exit;
	}

	if (isset($_POST['toggle_variant'])) {
		$active = $objBlog->toggleVariant($variant['id']);
		if ($active === false) {
			$objToasts->insertToast($id_user, $objBlog->getLastError(), 'error');
		} else {
			$objToasts->insertToast($id_user, $active ? 'Вариант запущен' : 'Вариант остановлен', 'success');
		}
	} elseif ($objBlog->deleteVariant($variant['id'])) {
		$objToasts->insertToast($id_user, 'Вариант удалён', 'success');
	} else {
		$objToasts->insertToast($id_user, 'Не удалось удалить вариант', 'error');
	}
	header('Location: ' . $editUrl . '?id=' . (int) $variant['id_post'] . '#ab');
	exit;
}

header('Location: ' . $listUrl);
exit;
