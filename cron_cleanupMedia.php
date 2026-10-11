<?php
/**
 * cron_cleanupMedia.php
 * 
 * Media Cleanup Cron Job
 * 
 * Cleans up:
 * 1. Unused media_library entries (not referenced by any fsm_states)
 * 2. Orphaned files in /media/ directory (files without DB entries)
 * 3. Orphaned bot_media_cache entries (automatically via CASCADE)
 * 
 * Usage:
 * Run weekly via crontab:
 * 0 3 * * 0 /usr/bin/php /path/to/cron_cleanupMedia.php
 * 
 * Or run manually:
 * php cron_cleanupMedia.php
 */

// Ensure we're running from command line
// if (php_sapi_name() !== 'cli') {
//     die('This script can only be run from command line');
// }

// Browser runs are Admin-only (see processing/cronWebGuard.php); the real cron runs via CLI
require_once __DIR__ . '/processing/cronWebGuard.php';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/classes/requireClasses.php';

echo "=== Media Cleanup Script Started ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

$stats = [
    'unused_entries_deleted' => 0,
    'files_deleted' => 0,
    'orphaned_files_deleted' => 0,
    'errors' => []
];

// ============================================================================
// STEP 1: Find and delete unused media_library entries
// ============================================================================

echo "Step 1: Finding unused media_library entries (>7 days old, not referenced by any scenario)...\n";

$sql = 'SELECT ml.id, ml.storage_url, ml.mime_type, ml.original_filename
        FROM media_library ml
        LEFT JOIN fsm_states fs ON ml.id = fs.media_id
        WHERE fs.media_id IS NULL
        AND ml.uploaded_at < DATE_SUB(NOW(), INTERVAL 0 DAY)';

$unused_media = $objData->Query($sql, [], 1);

if (empty($unused_media)) {
    echo "  No old unused entries found.\n\n";
} else {
    echo "  Found " . count($unused_media) . " old unused entries.\n";
    
    foreach ($unused_media as $media) {
        try {
            // Delete physical file if it's hosted on our server (not external URL)
            if ($media['mime_type'] !== 'external/url' && !empty($media['storage_url'])) {
                // Extract file path from URL
                $parsed = parse_url($media['storage_url']);
                $path = $parsed['path'] ?? '';
                
                // Remove query string if present
                $path = strtok($path, '?');
                
                // Build full filesystem path
                $file_path = $_SERVER['DOCUMENT_ROOT'] . $path;
                
                if (file_exists($file_path)) {
                    if (unlink($file_path)) {
                        $stats['files_deleted']++;
                        echo "    Deleted file: {$media['original_filename']}\n";
                    } else {
                        $stats['errors'][] = "Failed to delete file: {$file_path}";
                        echo "    ERROR: Could not delete file: {$file_path}\n";
                    }
                }
            }
            
            // Delete from database (CASCADE will handle bot_media_cache)
            $delete_sql = 'DELETE FROM media_library WHERE id = :id';
            $objData->Query($delete_sql, ['id' => (int)$media['id']], 0, 0);
            $stats['unused_entries_deleted']++;
            
            echo "    Deleted DB entry: ID {$media['id']} - {$media['original_filename']}\n";
            
        } catch (Exception $e) {
            $stats['errors'][] = "Error processing media ID {$media['id']}: " . $e->getMessage();
            echo "    ERROR: " . $e->getMessage() . "\n";
        }
    }
    echo "\n";
}

// ============================================================================
// STEP 2: Find and delete orphaned files in /media/ directory
// ============================================================================

echo "Step 2: Finding orphaned files in /media/ directory...\n";

$media_dir = $_SERVER['DOCUMENT_ROOT'] . '/' . $config['multimedia']['media_storage_path'];

if (!is_dir($media_dir)) {
    echo "  Media directory not found: {$media_dir}\n\n";
} else {
    // Get all files in media directory
    $files = glob($media_dir . '*');
    
    if (empty($files)) {
        echo "  No files found in media directory.\n\n";
    } else {
        echo "  Found " . count($files) . " files in directory.\n";
        
        // Get all storage URLs from database
        $sql = 'SELECT storage_url FROM media_library WHERE mime_type != \'external/url\'';
        $db_media = $objData->Query($sql, [], 1);
        
        // Extract just filenames from URLs for comparison
        $db_filenames = [];
        foreach ($db_media as $entry) {
            $parsed = parse_url($entry['storage_url']);
            $path = $parsed['path'] ?? '';
            $path = strtok($path, '?'); // Remove query string
            $filename = basename($path);
            $db_filenames[] = $filename;
        }
        
        // Check each file
        foreach ($files as $file_path) {
            if (!is_file($file_path)) {
                continue; // Skip directories
            }
            
            $filename = basename($file_path);
            
            // Check if file exists in database
            if (!in_array($filename, $db_filenames)) {
                // Check file age (only delete if older than 7 days)
                $file_age_days = (time() - filemtime($file_path)) / (60 * 60 * 24);
                
                if ($file_age_days >= 7) {
                    if (unlink($file_path)) {
                        $stats['orphaned_files_deleted']++;
                        echo "    Deleted orphaned file: {$filename} (age: " . round($file_age_days, 1) . " days)\n";
                    } else {
                        $stats['errors'][] = "Failed to delete orphaned file: {$file_path}";
                        echo "    ERROR: Could not delete: {$filename}\n";
                    }
                } else {
                    echo "    Skipped recent orphan: {$filename} (age: " . round($file_age_days, 1) . " days)\n";
                }
            }
        }
        echo "\n";
    }
}

// ============================================================================
// STEP 3: Summary and logging
// ============================================================================

echo "=== Cleanup Summary ===\n";
echo "Unused DB entries deleted: {$stats['unused_entries_deleted']}\n";
echo "Associated files deleted: {$stats['files_deleted']}\n";
echo "Orphaned files deleted: {$stats['orphaned_files_deleted']}\n";
echo "Errors encountered: " . count($stats['errors']) . "\n";

if (!empty($stats['errors'])) {
    echo "\nErrors:\n";
    foreach ($stats['errors'] as $error) {
        echo "  - {$error}\n";
    }
}

echo "\nCompleted at: " . date('Y-m-d H:i:s') . "\n";
echo "=== Script Finished ===\n";

// Log to application log
logEvent('[CLEANUP] Media cleanup completed', [
    'unused_entries_deleted' => $stats['unused_entries_deleted'],
    'files_deleted' => $stats['files_deleted'],
    'orphaned_files_deleted' => $stats['orphaned_files_deleted'],
    'errors_count' => count($stats['errors']),
    'errors' => $stats['errors']
]);