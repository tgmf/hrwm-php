<?php
/**
 * log_rotation.php
 * Reusable log rotation functionality
 */

/**
 * Rotates a log file if it exceeds the maximum size
 * 
 * @param string $log_file_path Full path to the log file
 * @param int $max_size_mb Maximum file size in MB before rotation (default: 5MB)
 * @param int $max_files Maximum number of rotated files to keep (default: 10)
 * @return bool True if rotation occurred, false otherwise
 */
function rotateLogIfNeeded($log_file_path, $max_size_mb = 5, $max_files = 10) {
    // Check if file exists and get its size
    if (!file_exists($log_file_path)) {
        return false;
    }
    
    $file_size_mb = filesize($log_file_path) / (1024 * 1024);
    
    // If file is smaller than max size, no rotation needed
    if ($file_size_mb < $max_size_mb) {
        return false;
    }
    
    // Perform rotation
    $dir = dirname($log_file_path);
    $filename = basename($log_file_path);
    
    // Shift existing rotated files
    for ($i = $max_files - 1; $i >= 1; $i--) {
        $old_file = $dir . '/' . $filename . '.' . $i;
        $new_file = $dir . '/' . $filename . '.' . ($i + 1);
        
        if (file_exists($old_file)) {
            if ($i == $max_files - 1) {
                // Delete the oldest file
                @unlink($old_file);
            } else {
                // Rename to next number
                @rename($old_file, $new_file);
            }
        }
    }
    
    // Rename current log to .1
    $rotated_file = $log_file_path . '.1';
    @rename($log_file_path, $rotated_file);
    
    // Create new empty log file
    @touch($log_file_path);
    @chmod($log_file_path, 0666);
    
    return true;
}
?>