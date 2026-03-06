<?php
/**
 * Delete Paper
 */

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$id = intval($_POST['id'] ?? 0);

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Paper ID is required']);
    exit();
}

try {
    // Soft delete by setting deleted_at
    $result = updateData('papers', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Paper deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete paper']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
