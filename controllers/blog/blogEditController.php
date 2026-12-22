<?php
// controllers/blog/blogEditController.php
// Blog admin: create / edit a post.
//   (no params)        new post
//   ?id=N              edit post N
//   ?translate_from=N  new post in the other language, same translation_group, title prefilled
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

$langs = $config['site']['langs'];

// defaults for a new post
$form = [
	'id' => 0,
	'lang' => $config['site']['default_lang'],
	'title' => '',
	'slug' => '',
	'excerpt' => '',
	'content_html' => '',
	'cover_image' => '',
	'meta_title' => '',
	'meta_description' => '',
	'status' => 'draft',
	'published_at' => '',
	'tags' => '',
	'translation_group' => 0,
	'translate_from' => 0,
];
$post = false;
$translations = [];
$variants = [];	// A/B variants of the post being edited

if (isset($_GET['id'])) {
	// edit
	$post = $objBlog->getPostById((int) $_GET['id']);
	if (!$post) {
		$objToasts->insertToast($id_user, 'Пост не найден', 'error');
		header('Location: ' . $listUrl);
		exit;
	}
	foreach (['id', 'lang', 'title', 'slug', 'excerpt', 'content_html', 'meta_title', 'meta_description', 'status', 'translation_group'] as $key) {
		$form[$key] = (string) $post[$key];
	}
	$form['cover_image'] = (string) $post['cover_image'];
	$form['published_at'] = $post['published_at'] ? str_replace(' ', 'T', substr($post['published_at'], 0, 16)) : '';
	$form['tags'] = implode(', ', array_column($post['tags'], 'name'));
	$translation = $objBlog->getTranslation($post, false);
	if ($translation) {
		$translations[] = $translation;
	}
	$variants = $objBlog->getVariantsForPost($post['id']);
} elseif (isset($_GET['translate_from'])) {
	// translation of an existing post: the first language of the group that is still free
	$source = $objBlog->getPostById((int) $_GET['translate_from']);
	if (!$source) {
		$objToasts->insertToast($id_user, 'Исходный пост не найден', 'error');
		header('Location: ' . $listUrl);
		exit;
	}
	$taken = $objBlog->getGroupLangs($source['translation_group']);
	$free = array_values(array_diff($langs, $taken));
	if (empty($free)) {
		$objToasts->insertToast($id_user, 'Переводы на все языки уже есть', 'warning');
		header('Location: ' . $listUrl);
		exit;
	}
	$form['lang'] = $free[0];
	$form['title'] = (string) $source['title'];
	$form['translation_group'] = (int) $source['translation_group'];
	$form['translate_from'] = (int) $source['id'];
}

// after a failed save the typed values come back from the session
if (isset($_SESSION['blog_form_old']) && is_array($_SESSION['blog_form_old'])) {
	foreach ($form as $key => $value) {
		if (isset($_SESSION['blog_form_old'][$key]) && is_string($_SESSION['blog_form_old'][$key])) {
			$form[$key] = $_SESSION['blog_form_old'][$key];
		}
	}
	unset($_SESSION['blog_form_old']);
}

$csrfToken = $objBlog->getCsrfToken();

// toast from the last action
$Masstoast = $objToasts->takeToast($id_user);
$toast = $Masstoast[0];
$type_toast = $Masstoast[1];

require_once '../../views/blog/blogEditView.php';
