<?php
/**
 * Update User (Admin)
 */

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$id = intval($_POST['id'] ?? 0);
$role = $_POST['role'] ?? 'user';
$status = $_POST['status'] ?? 'active';

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit();
}

// Validate role and status
$validRoles = ['user', 'admin', 'moderator'];
$validStatuses = ['active', 'inactive', 'suspended', 'banned'];

if (!in_array($role, $validRoles) || !in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid role or status']);
    exit();
}

try {
    $result = updateData('users', ['role' => $role, 'status' => $status], 'id = ?', [$id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update user']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
