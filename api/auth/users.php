<?php
/**
 * Users API Endpoint
 * Provides user list for messaging and other features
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

$current_user_id = $_SESSION['user_id'];

try {
    // Get all active users except current user
    $users = getRows("
        SELECT id, first_name, last_name, email, role, profile_picture
        FROM users
        WHERE id != ?
        AND status = 'active'
        AND deleted_at IS NULL
        ORDER BY first_name, last_name
    ", [$current_user_id], 'i');

    echo json_encode([
        'success' => true,
        'users' => $users
    ]);

} catch (Exception $e) {
    error_log('Users list error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load users'
    ]);
}
?>