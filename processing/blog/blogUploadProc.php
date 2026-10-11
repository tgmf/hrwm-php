<?php
// processing/blog/blogUploadProc.php
// Image upload for the blog editor (content images and cover) and the site pages editor (target=site).
// Admin + CSRF only.
// Returns {"location": "/uploads/blog/YYYY/MM/<hex>.<ext>"} for TinyMCE. Never writes to /media/.
header('Content-Type: application/json; charset=utf-8');

$config = require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/Base.php');
require_once(__DIR__ . '/../../classes/Blog.php');

session_start();

function uploadFail($code, $message)
{
	http_response_code($code);
	echo json_encode(['error' => $message]);
	exit;
}

// Admin only
if (!isset($_SESSION['rights']) || $_SESSION['rights'] !== 'Admin') {
	uploadFail(403, 'Forbidden');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	uploadFail(405, 'POST only');
}

// CSRF: header (editor) or form field
$objBlog = new Blog($config);
$token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : (isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '');
if (!$objBlog->checkCsrf($token)) {
	uploadFail(403, 'Bad CSRF token');
}

if (!isset($_FILES['file']) || !is_array($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
	uploadFail(400, 'Upload failed');
}
$tmp = $_FILES['file']['tmp_name'];
if (!is_uploaded_file($tmp)) {
	uploadFail(400, 'Upload failed');
}
if ($_FILES['file']['size'] > 5 * 1024 * 1024) {
	uploadFail(413, 'File is larger than 5 MB');
}

// Real content check, the client file name and type are ignored
$allowed = [
	'image/jpeg' => ['ext' => 'jpg', 'type' => IMAGETYPE_JPEG],
	'image/png' => ['ext' => 'png', 'type' => IMAGETYPE_PNG],
	'image/webp' => ['ext' => 'webp', 'type' => IMAGETYPE_WEBP],
	'image/gif' => ['ext' => 'gif', 'type' => IMAGETYPE_GIF],
];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmp);
$info = @getimagesize($tmp);
if (!isset($allowed[$mime]) || $info === false || $info[2] !== $allowed[$mime]['type']) {
	uploadFail(415, 'Only jpg, png, webp and gif images are allowed');
}

// target=site: images of the site pages (scenario pictures, og image); default: blog images
$baseDir = (isset($_POST['target']) && $_POST['target'] === 'site') ? 'uploads/site' : trim($config['site']['blog_upload_dir'], '/');
$relDir = $baseDir . '/' . gmdate('Y') . '/' . gmdate('m') . '/';
$absDir = __DIR__ . '/../../' . $relDir;
if (!is_dir($absDir) && !mkdir($absDir, 0755, true)) {
	uploadFail(500, 'Cannot create upload directory');
}

$name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime]['ext'];
if (!move_uploaded_file($tmp, $absDir . $name)) {
	uploadFail(500, 'Cannot save file');
}
chmod($absDir . $name, 0644);

echo json_encode(['location' => '/' . $relDir . $name]);
