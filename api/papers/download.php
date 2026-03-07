<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$paper_id = $_GET['id'] ?? 0;

if (!$paper_id) {
    die('Invalid paper ID');
}

try {
    // Get paper info
    $paper = getRow(
        "SELECT * FROM papers WHERE id = ? AND deleted_at IS NULL",
        [$paper_id],
        'i'
    );
    
    if (!$paper) {
        die('Paper not found');
    }
    
    // Record download in background (don't wait for it)
    register_shutdown_function(function() use ($paper_id) {
        require_once __DIR__ . '/../../config/database.php';
        executeQuery(
            "UPDATE papers SET downloads = COALESCE(downloads, 0) + 1 WHERE id = ?",
            [$paper_id],
            'i'
        );
        
        executeQuery(
            "INSERT INTO user_history (user_id, item_id, action, created_at) VALUES (?, ?, 'download_paper', NOW())",
            [$_SESSION['user_id'], $paper_id],
            'ii'
        );
    });
    
    // Get file path
    $file_path = __DIR__ . '/../../uploads/papers/' . $paper['file_path'];
    
    if (!file_exists($file_path)) {
        die('File not found');
    }
    
    // Set headers for download
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($paper['title'] . '.pdf') . '"');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    
    // Clear output buffer
    ob_clean();
    flush();
    
    // Read file
    readfile($file_path);
    exit();
    
} catch (Exception $e) {
    die('Error downloading file: ' . $e->getMessage());
}
?>