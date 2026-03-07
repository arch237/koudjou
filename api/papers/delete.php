<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$id = $_GET['id'] ?? 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Invalid paper ID']);
    exit();
}

try {
    // Get file path to delete
    $paper = getRow("SELECT file_path FROM papers WHERE id = ?", [$id], 'i');
    
    if ($paper && $paper['file_path']) {
        $file_path = __DIR__ . '/../../uploads/papers/' . $paper['file_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    // Soft delete
    executeQuery("UPDATE papers SET deleted_at = NOW() WHERE id = ?", [$id], 'i');
    
    echo json_encode(['success' => true, 'message' => 'Paper deleted successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>