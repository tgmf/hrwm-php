<?php
// controllers/blog/blogVariantController.php
// Blog admin: create / edit an A/B variant of a post.
//   ?post=N  new variant of post N
//   ?id=V    edit variant V
// Admin only.
header('Content-Type: text/html; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once '../../classes/requireClasses.php';
require_once '../../classes/Blog.php';

$objSession->startSession();
$objSession->checkUserInSession($_SESSION['login']);

// Admin only: everybody else goes back to the app home
if (!isset($_SESSION['rights']) || $_SESSION['rights'] !== 'Admin') {
	header('Location: /siteRouter.php?page=scenarios');
	exit;
}

$id_user = $objAccess->userId();
$listUrl = '/controllers/blog/blogListController.php';

$objToasts->getObjDatabase($objData);
$objBlog = new Blog($config);
$objBlog->getObjDatabase($objData);

$variant = false;
if (isset($_GET['id'])) {
	$variant = $objBlog->getVariantById((int) $_GET['id']);
	if (!$variant) {
		$objToasts->insertToast($id_user, 'Вариант не найден', 'error');
		header('Location: ' . $listUrl);
		exit;
	}
	$idPost = (int) $variant['id_post'];
} else {
	$idPost = isset($_GET['post']) ? (int) $_GET['post'] : 0;
}

// the post itself is variant A: its values are the placeholders and the source of "copy from A"
$post = $objBlog->getPostById($idPost);
if (!$post) {
	$objToasts->insertToast($id_user, 'Пост не найден', 'error');
	header('Location: ' . $listUrl);
	exit;
}

// a new variant takes half of what the active variants leave, at least 1%
$freeWeight = 100;
foreach ($objBlog->getVariantsForPost($idPost) as $row) {
	if ((int) $row['is_active'] && (!$variant || (int) $row['id'] !== (int) $variant['id'])) {
		$freeWeight -= (int) $row['weight'];
	}
}

$form = [
	'id' => $variant ? (int) $variant['id'] : 0,
	'id_post' => $idPost,
	'title' => $variant ? (string) $variant['title'] : '',
	'excerpt' => $variant ? (string) $variant['excerpt'] : '',
	'content_html' => $variant ? (string) $variant['content_html'] : '',
	'cover_image' => $variant ? (string) $variant['cover_image'] : '',
	'weight' => $variant ? (string) $variant['weight'] : (string) max(1, min(50, $freeWeight)),
	'is_active' => $variant ? (string) $variant['is_active'] : '0',
];

// after a failed save the typed values come back from the session
if (isset($_SESSION['blog_variant_old']) && is_array($_SESSION['blog_variant_old'])) {
	$old = $_SESSION['blog_variant_old'];
	foreach (['title', 'excerpt', 'content_html', 'cover_image', 'weight'] as $key) {
		if (isset($old[$key]) && is_string($old[$key])) {
			$form[$key] = $old[$key];
		}
	}
	$form['is_active'] = !empty($old['is_active']) ? '1' : '0';
	unset($_SESSION['blog_variant_old']);
}

$csrfToken = $objBlog->getCsrfToken();

// toast from the last action
$Masstoast = $objToasts->takeToast($id_user);
$toast = $Masstoast[0];
$type_toast = $Masstoast[1];

require_once '../../views/blog/blogVariantEditView.php';
