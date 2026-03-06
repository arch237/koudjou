<?php
/**
 * Download Paper File
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$paper_id = intval($_GET['id'] ?? 0);

if (!$paper_id) {
    http_response_code(400);
    echo 'Paper ID is required';
    exit;
}

try {
    // Get paper details
    $paper = getRow(
        "SELECT p.*, u.first_name, u.last_name FROM papers p 
         LEFT JOIN users u ON p.user_id = u.id
         WHERE p.id = ? AND p.status = 'published' AND p.visibility = 'public' AND p.deleted_at IS NULL",
        [$paper_id],
        ''
    );

    if (!$paper || empty($paper['file_path'])) {
        http_response_code(404);
        echo 'Paper file not found';
        exit;
    }

    $file_path = __DIR__ . '/../../' . $paper['file_path'];

    // Verify file exists and is readable
    if (!file_exists($file_path) || !is_readable($file_path)) {
        http_response_code(404);
        echo 'File not found on server';
        exit;
    }

    // Get file size
    $file_size = filesize($file_path);
    $file_name = basename($file_path);

    // Update view count
    updateData('papers', 
        ['views' => $paper['views'] + 1], 
        'id = ?', 
        [$paper_id]
    );

    // Set headers for download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($paper['title']) . '_' . pathinfo($file_path, PATHINFO_EXTENSION) . '"');
    header('Content-Length: ' . $file_size);
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Read and output file
    readfile($file_path);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo 'Error: ' . $e->getMessage();
    exit;
}
?>
