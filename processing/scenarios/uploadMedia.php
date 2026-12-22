<?php
/**
 * /processing/scenarios/uploadMedia.php
 * 
 * MEDIA UPLOAD ENDPOINT
 * 
 * Handles file uploads from scenario editor
 * Saves to /media/ directory and creates media_library entry
 */

$config = require_once '../../config.php';
require_once '../../classes/requireClasses.php';
require_once 'allowMedia.php';

header('Content-Type: application/json; charset=utf-8');

// Only logged-in editors may upload
$objSession->startSession();
$objAccess->requireCan('scenarios');

// Files land in a web-served directory: allow media/document extensions only, never scripts
$allowed_extensions = [
	'jpg', 'jpeg', 'png', 'gif', 'webp',
	'mp4', 'webm', 'mov',
	'mp3', 'mpeg', 'ogg', 'oga', 'm4a', 'wav',
	'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip'
];

// ============================================================================
// STEP 1: VALIDATE REQUEST
// ============================================================================

// Check file upload
if (!isset($_FILES['mediaFile']) || $_FILES['mediaFile']['error'] !== UPLOAD_ERR_OK) {
	echo json_encode([
		'status' => 'error',
		'message' => 'File upload failed',
		'error_code' => $_FILES['mediaFile']['error'] ?? 'NO_FILE'
	]);
	exit;
}

// Check bot ID
if (empty($_POST['id_bot'])) {
	echo json_encode([
		'status' => 'error',
		'message' => 'Bot ID required'
	]);
	exit;
}

$id_bot = intval($_POST['id_bot']);
$file = $_FILES['mediaFile'];

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed_extensions, true)) {
	echo json_encode([
		'status' => 'error',
		'message' => 'Недопустимый тип файла: .' . $ext
	]);
	exit;
}

// ============================================================================
// STEP 2: VALIDATE FILE SIZE
// ============================================================================

// 20MB max (Telegram's limit for URL uploads)
$maxSize = 50 * 1024 * 1024;
if ($file['size'] > $maxSize) {
	echo json_encode([
		'status' => 'error',
		'message' => 'File too large (max 50MB)',
		'file_size' => $file['size'],
		'max_size' => $maxSize
	]);
	exit;
}

// ============================================================================
// STEP 3: CHECK IF FILE ALREADY EXISTS (DEDUPLICATION)
// ============================================================================

// The same file is stored once for all accounts, and media_accounts lists who may use it. A matching name is not enough:
// it would hand out another account's file. Reuse an entry only when the stored file is byte-for-byte the uploaded one.
$candidates = $objData->Query(
	'SELECT id, storage_url, media_type, original_filename, file_size
	FROM media_library
	WHERE original_filename = :original_filename AND file_size = :file_size',
	['original_filename' => $file['name'], 'file_size' => $file['size']], 1, 1
);

$existing = null;
$upload_hash = hash_file('sha256', $file['tmp_name']);
foreach ((array)$candidates as $candidate) {
	$stored_path = $_SERVER['DOCUMENT_ROOT'] . '/' . $config['multimedia']['media_storage_path']
		. basename((string)parse_url((string)($candidate['storage_url'] ?? ''), PHP_URL_PATH));
	if (is_file($stored_path) && hash_file('sha256', $stored_path) === $upload_hash) {
		$existing = $candidate;
		break;
	}
}

if ($existing) {
	allowMedia($objData, (int)$existing['id'], $objAccess->accountId());

	// File already exists - return existing media_id without uploading
	echo json_encode([
		'status' => 'success',
		'media_id' => $existing['id'],
		'storage_url' => $existing['storage_url'],
		'media_type' => $existing['media_type'],
		'filename' => $existing['original_filename'],
		'file_size' => $existing['file_size'],
		'message' => 'File already exists in library'
	]);
	exit;
}

// ============================================================================
// STEP 4: DETECT MEDIA TYPE
// ============================================================================

$mime_type = $file['type'];
$media_type = TGbot::detectMediaType($mime_type);

// ============================================================================
// STEP 5: GENERATE UNIQUE FILENAME & PATHS
// ============================================================================

$filename = uniqid('media_') . '_' . time() . '.' . $ext;

// Get paths from config
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/' . $config['multimedia']['media_storage_path'];
$upload_path = $upload_dir . $filename;

// ============================================================================
// STEP 6: CREATE DIRECTORY IF NOT EXISTS
// ============================================================================

if (!is_dir($upload_dir)) {
	if (!mkdir($upload_dir, 0755, true)) {
		echo json_encode([
			'status' => 'error',
			'message' => 'Failed to create upload directory',
			'directory' => $upload_dir
		]);
		exit;
	}
}

// ============================================================================
// STEP 7: MOVE UPLOADED FILE
// ============================================================================

if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
	echo json_encode([
		'status' => 'error',
		'message' => 'Failed to save file',
		'tmp_name' => $file['tmp_name'],
		'target_path' => $upload_path
	]);
	exit;
}

// Generate storage URL
$storage_url = $config['multimedia']['media_storage_url'] . $filename;

// ============================================================================
// STEP 8: INSERT INTO DATABASE
// ============================================================================

try {
	$sql = 'INSERT INTO media_library 
			(media_type, original_filename, file_size, mime_type, storage_url, id_account) 
			VALUES (:media_type, :original_filename, :file_size, :mime_type, :storage_url, :id_account)';
	
	$result = $objData->Query($sql, [
		'media_type' => $media_type,
		'original_filename' => $file['name'],
		'file_size' => $file['size'],
		'mime_type' => $mime_type,
		'storage_url' => $storage_url,
		'id_account' => $objAccess->accountId()
	], 0, 0);

	// Check if INSERT actually worked
	if ($result === false || $result === 0) {
		// Delete uploaded file
		if (file_exists($upload_path)) {
			unlink($upload_path);
		}
		
		// Get PDO error info
		$errorInfo = $objData->getPDO()->errorInfo();
		
		logEvent('[UPLOAD] INSERT failed', [
			'result' => $result,
			'errorInfo' => $errorInfo,
			'sql' => $sql
		], 'ERROR');
		
		echo json_encode([
			'status' => 'error',
			'message' => 'Database insert failed: ' . ($errorInfo[2] ?? 'Unknown error')
		]);
		exit;
	}
	
	$media_id = $objData->getPDO()->lastInsertId();	
	allowMedia($objData, (int)$media_id, $objAccess->accountId());
} catch (Exception $e) {
	// Delete uploaded file if database insert fails
	if (file_exists($upload_path)) {
		unlink($upload_path);
	}
	
	echo json_encode([
		'status' => 'error',
		'message' => 'Database error: ' . $e->getMessage()
	]);
	exit;
}

// ============================================================================
// STEP 9: SUCCESS RESPONSE
// ============================================================================

echo json_encode([
	'status' => 'success',
	'media_id' => $media_id,
	'storage_url' => $storage_url,
	'media_type' => $media_type,
	'filename' => $file['name'],
	'file_size' => $file['size']
]);