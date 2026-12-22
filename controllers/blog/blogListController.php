<?php
// controllers/blog/blogListController.php
// Blog admin: list of posts. Admin only.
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

$objToasts->getObjDatabase($objData);
$objBlog = new Blog($config);
$objBlog->getObjDatabase($objData);

// filters
$langs = $config['site']['langs'];
$filterLang = (isset($_GET['lang']) && in_array($_GET['lang'], $langs, true)) ? $_GET['lang'] : '';
$filterStatus = (isset($_GET['status']) && in_array($_GET['status'], ['draft', 'published'], true)) ? $_GET['status'] : '';

$posts = $objBlog->getAdminPosts($filterLang, $filterStatus);
$csrfToken = $objBlog->getCsrfToken();

// toast from the last action
$Masstoast = $objToasts->takeToast($id_user);
$toast = $Masstoast[0];
$type_toast = $Masstoast[1];

require_once '../../views/blog/blogListView.php';
