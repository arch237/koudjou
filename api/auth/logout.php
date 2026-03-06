<?php
/**
 * Logout API Endpoint
 * Handles user logout and session destruction
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start session
// Start session and include auth helpers
require_once __DIR__ . '/../../functions/auth.php';

// Set headers
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

/**
 * Send JSON response
 * 
 * @param int $statusCode HTTP status code
 * @param bool $success Success status
 * @param string $message Response message
 */
function sendResponse($statusCode, $success, $message) {
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s'),
        'redirect' => '../../auth/login.php'
    ]);
    exit;
}

try {
    // Use centralized logout function
    $res = logoutUser();
    if ($res['success']) {
        sendResponse(200, true, 'You have been successfully logged out.');
    } else {
        sendResponse(500, false, 'Logout failed.');
    }

} catch (Exception $e) {
    error_log("Error in logout.php: " . $e->getMessage());
    sendResponse(500, false, 'An error occurred during logout. Please try again.');
}
?>