<?php
/**
 * Login API Endpoint
 * Handles user authentication
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/api_errors.log');

// Set session parameters before starting session
ini_set('session.use_strict_mode', 1);
ini_set('session.use_cookies', 1);
ini_set('session.use_only_cookies', 1);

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

/**
 * Send JSON response
 * 
 * @param int $statusCode HTTP status code
 * @param bool $success Success status
 * @param string $message Response message
 * @param array $data Additional data
 */
function sendResponse($statusCode, $success, $message, $data = []) {
    http_response_code($statusCode);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ], $data));
    exit;
}

// Custom error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    error_log("API Error [$errno]: $errstr in $errfile on line $errline");
    sendResponse(500, false, 'An error occurred. Please try again later.');
});

// Catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== null) {
        error_log("Fatal Error: " . $error['message']);
        sendResponse(500, false, 'A fatal error occurred. Please try again later.');
    }
});

try {
    // Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse(405, false, 'Method not allowed. Please use POST.');
    }

    // Get and sanitize input
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) ? (bool)$_POST['remember'] : false;

    // Validate input
    if (empty($email)) {
        sendResponse(400, false, 'Email address is required.');
    }

    if (empty($password)) {
        sendResponse(400, false, 'Password is required.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(400, false, 'Please enter a valid email address.');
    }

    // Attempt login
    $result = loginUser($email, $password);

    if (!$result['success']) {
        // Log failed attempt
        error_log("Failed login attempt for email: $email from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        sendResponse(401, false, $result['message'] ?? 'Invalid email or password.');
    }

    // Regenerate session ID for security
    session_regenerate_id(true);

    // Log successful login
    error_log("Successful login for user: {$result['user']['email']} (ID: {$result['user']['id']})");

    // Send success response
    sendResponse(200, true, 'Login successful! Redirecting...', [
        'user' => [
            'id' => $result['user']['id'],
            'name' => $result['user']['first_name'] . ' ' . $result['user']['last_name'],
            'email' => $result['user']['email'],
            'role' => $result['user']['role'] ?? 'user',
            'avatar' => $result['user']['avatar'] ?? null
        ],
        'redirect' => getDashboardRedirect($result['user']['role'] ?? 'user')
    ]);

} catch (PDOException $e) {
    error_log("Database error in login.php: " . $e->getMessage());
    sendResponse(500, false, 'A database error occurred. Please try again later.');
} catch (Exception $e) {
    error_log("General error in login.php: " . $e->getMessage());
    sendResponse(500, false, 'An unexpected error occurred. Please try again later.');
}

/**
 * Get dashboard redirect based on user role
 * 
 * @param string $role User role
 * @return string Redirect URL
 */
function getDashboardRedirect($role) {
    switch ($role) {
        case 'admin':
            return '../admin/index.php';
        case 'moderator':
            return '../moderator/index.php';
        default:
            return '../user/dashboard.php';
    }
}
?>