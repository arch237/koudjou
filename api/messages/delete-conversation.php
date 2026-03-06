<?php
/**
 * Delete Conversation API Endpoint
 * Handles deletion of message conversations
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
$conversation_id = $input['conversation_id'] ?? null;

if (!$conversation_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Conversation ID is required'
    ]);
    exit();
}

try {
    // Parse conversation ID (format: "user1-user2")
    $users = explode('-', $conversation_id);
    if (count($users) !== 2) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid conversation ID format'
        ]);
        exit();
    }

    $user1_id = (int)$users[0];
    $user2_id = (int)$users[1];

    // Only allow deletion by conversation participants or admin
    if (($user1_id != $user_id && $user2_id != $user_id) && $user_role !== 'admin' && $user_role !== 'moderator') {
        echo json_encode([
            'success' => false,
            'message' => 'You do not have permission to delete this conversation'
        ]);
        exit();
    }

    // Soft delete all messages in the conversation
    $stmt = $conn->prepare("
        UPDATE messages
        SET deleted_at = NOW()
        WHERE ((sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?))
        AND deleted_at IS NULL
    ");

    if (!$stmt) {
        throw new Exception('Database prepare error: ' . $conn->error);
    }

    $stmt->bind_param("iiii", $user1_id, $user2_id, $user2_id, $user1_id);

    if (!$stmt->execute()) {
        throw new Exception('Database execute error: ' . $stmt->error);
    }

    $affected_rows = $stmt->affected_rows;
    $stmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Conversation deleted successfully',
        'deleted_messages' => $affected_rows
    ]);

} catch (Exception $e) {
    error_log('Delete conversation error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete conversation. Please try again.'
    ]);
}
?>