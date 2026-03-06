<?php
/**
 * Forum Statistics API Endpoint
 * Provides forum statistics for admin dashboard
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
    // Get total discussions
    $total_discussions = getRow("SELECT COUNT(*) as count FROM discussions WHERE deleted_at IS NULL", [], '')['count'] ?? 0;

    // Get total replies
    $total_replies = getRow("SELECT COUNT(*) as count FROM discussion_replies WHERE deleted_at IS NULL", [], '')['count'] ?? 0;

    // Get active users (users who have posted in the last 30 days)
    $active_users = getRow("
        SELECT COUNT(DISTINCT user_id) as count
        FROM (
            SELECT user_id FROM discussions WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            UNION
            SELECT user_id FROM discussion_replies WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ) as active_users
    ", [], '')['count'] ?? 0;

    echo json_encode([
        'success' => true,
        'total_discussions' => $total_discussions,
        'total_replies' => $total_replies,
        'active_users' => $active_users
    ]);

} catch (Exception $e) {
    error_log('Forum stats error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load forum statistics'
    ]);
}
?>