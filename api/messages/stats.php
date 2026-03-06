<?php
/**
 * Messages Statistics API Endpoint
 * Provides message statistics for admin dashboard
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

try {
    // Get total messages
    $total_messages = getRow("SELECT COUNT(*) as count FROM messages WHERE deleted_at IS NULL", [], '')['count'] ?? 0;

    // Get active conversations
    $active_conversations = getRow("
        SELECT COUNT(DISTINCT conversation_id) as count
        FROM messages
        WHERE deleted_at IS NULL
        AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ", [], '')['count'] ?? 0;

    // Get unread messages (for admin - all unread messages)
    $unread_messages = getRow("
        SELECT COUNT(*) as count
        FROM messages m
        LEFT JOIN message_reads mr ON m.id = mr.message_id AND mr.user_id = ?
        WHERE m.deleted_at IS NULL
        AND mr.id IS NULL
        AND m.user_id != ?
    ", [$_SESSION['user_id'], $_SESSION['user_id']], 'ii')['count'] ?? 0;

    echo json_encode([
        'success' => true,
        'total_messages' => $total_messages,
        'active_conversations' => $active_conversations,
        'unread_messages' => $unread_messages
    ]);

} catch (Exception $e) {
    error_log('Messages stats error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load message statistics'
    ]);
}
?>