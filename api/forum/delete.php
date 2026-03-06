<?php
/**
 * Delete Discussion API Endpoint
 * Handles deletion of forum discussions
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start session
session_start();

// Required files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/auth.php';

// Set headers
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Authentication required'
    ]);
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
$discussion_id = $input['discussion_id'] ?? null;

if (!$discussion_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Discussion ID is required'
    ]);
    exit();
}

try {
    // Check if discussion exists and user has permission to delete
    $discussion = getRow("SELECT * FROM discussions WHERE id = ? AND deleted_at IS NULL", [$discussion_id], 'i');

    if (!$discussion) {
        echo json_encode([
            'success' => false,
            'message' => 'Discussion not found'
        ]);
        exit();
    }

    // Only allow deletion by discussion author, moderator or admin
    if ($discussion['user_id'] != $user_id && $user_role !== 'admin' && $user_role !== 'moderator') {
        echo json_encode([
            'success' => false,
            'message' => 'You do not have permission to delete this discussion'
        ]);
        exit();
    }

    // Soft delete the discussion
    $stmt = $conn->prepare("UPDATE discussions SET deleted_at = NOW() WHERE id = ?");
    if (!$stmt) {
        throw new Exception('Database prepare error: ' . $conn->error);
    }

    $stmt->bind_param("i", $discussion_id);

    if (!$stmt->execute()) {
        throw new Exception('Database execute error: ' . $stmt->error);
    }

    $stmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Discussion deleted successfully'
    ]);

} catch (Exception $e) {
    error_log('Delete discussion error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete discussion. Please try again.'
    ]);
}
?>