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

header('Content-Type: application/json; charset=utf-8');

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

// ============================================================================
// STEP 2: VALIDATE FILE SIZE
// ============================================================================

// 20MB max (Telegram's limit for URL uploads)
$maxSize = 20 * 1024 * 1024;
if ($file['size'] > $maxSize) {
	echo json_encode([
		'status' => 'error',
		'message' => 'File too large (max 20MB)',
		'file_size' => $file['size'],
		'max_size' => $maxSize
	]);
	exit;
}

// ============================================================================
// STEP 3: DETECT MEDIA TYPE
// ============================================================================

$mime_type = $file['type'];
$media_type = TGbot::detectMediaType($mime_type);

// ============================================================================
// STEP 4: GENERATE UNIQUE FILENAME & PATHS
// ============================================================================

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid('media_') . '_' . time() . '.' . $ext;

// Get paths from config
$upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/' . $config['multimedia']['media_storage_path'];
$upload_path = $upload_dir . $filename;
$storage_url = $config['multimedia']['media_storage_url'] . $filename;

// ============================================================================
// STEP 5: CREATE DIRECTORY IF NOT EXISTS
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
// STEP 6: MOVE UPLOADED FILE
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

// ============================================================================
// STEP 7: INSERT INTO DATABASE
// ============================================================================

try {
	$sql = 'INSERT INTO media_library 
			(media_type, original_filename, file_size, mime_type, storage_url) 
			VALUES (:media_type, :original_filename, :file_size, :mime_type, :storage_url)';
	
	$objData->Query($sql, [
		'media_type' => $media_type,
		'original_filename' => $file['name'],
		'file_size' => $file['size'],
		'mime_type' => $mime_type,
		'storage_url' => $storage_url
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
// STEP 8: SUCCESS RESPONSE
// ============================================================================

logEvent('[UPLOAD] Paths', [
    'DOCUMENT_ROOT' => $_SERVER['DOCUMENT_ROOT'],
    'upload_dir' => $upload_dir,
    'upload_path' => $upload_path,
    'file_exists' => file_exists($upload_path)
]);

echo json_encode([
	'status' => 'success',
	'media_id' => $media_id,
	'storage_url' => $storage_url,
	'media_type' => $media_type,
	'filename' => $file['name'],
	'file_size' => $file['size']
]);