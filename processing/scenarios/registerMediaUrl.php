<?php
/**
 * /processing/scenarios/registerMediaUrl.php
 * 
 * Creates a media_library entry for an external URL
 * Returns media_id for use in block data
 */

$config = require_once '../../config.php';
require_once '../../classes/requireClasses.php';
require_once 'allowMedia.php';

header('Content-Type: application/json; charset=utf-8');

// Only logged-in editors may register media
$objSession->startSession();
$objAccess->requireCan('scenarios');

// Check if URL provided
if (empty($_POST['media_url'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'URL required'
    ]);
    exit;
}

$media_url = trim($_POST['media_url']);

// Validate URL format
if (!filter_var($media_url, FILTER_VALIDATE_URL)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid URL format'
    ]);
    exit;
}

// Detect media type from URL extension or default to photo
$media_type = 'photo'; // Default
$path_info = pathinfo(parse_url($media_url, PHP_URL_PATH));
$ext = strtolower($path_info['extension'] ?? '');

if (in_array($ext, ['mp4', 'avi', 'mov', 'webm'])) {
    $media_type = 'video';
} elseif (in_array($ext, ['mp3', 'wav', 'ogg', 'mpeg'])) {
    $media_type = 'audio';
} elseif (in_array($ext, ['gif'])) {
    $media_type = 'animation';
} elseif (in_array($ext, ['pdf', 'doc', 'docx', 'txt', 'zip'])) {
    $media_type = 'document';
}

// Check if this URL already exists in media_library
$checkSql = 'SELECT id, media_type FROM media_library WHERE storage_url = :url LIMIT 1';
$existing = $objData->Query($checkSql, ['url' => $media_url], 0, 1);

if ($existing) {
    allowMedia($objData, (int)$existing['id'], $objAccess->accountId());

    // URL already registered, return existing media_id
    echo json_encode([
        'status' => 'success',
        'media_id' => $existing['id'],
        'media_type' => $existing['media_type'],
        'storage_url' => $media_url,
        'is_existing' => true
    ]);
    exit;
}

// Insert new media_library entry for external URL
try {
    $sql = 'INSERT INTO media_library 
            (media_type, original_filename, file_size, mime_type, storage_url, id_account) 
            VALUES (:media_type, :original_filename, :file_size, :mime_type, :storage_url, :id_account)';
    
    $objData->Query($sql, [
        'media_type' => $media_type,
        'original_filename' => basename(parse_url($media_url, PHP_URL_PATH)),
        'file_size' => 0, // Unknown for external URLs
        'mime_type' => 'external/url',
        'storage_url' => $media_url,
        'id_account' => $objAccess->accountId()
    ], 0, 0);
    
    $media_id = $objData->getPDO()->lastInsertId();
    allowMedia($objData, (int)$media_id, $objAccess->accountId());
    
    echo json_encode([
        'status' => 'success',
        'media_id' => $media_id,
        'media_type' => $media_type,
        'storage_url' => $media_url,
        'is_existing' => false
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
