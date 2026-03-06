<?php
/**
 * Register API Endpoint
 * Handles new user registration
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../logs/api_errors.log');

// Start session
session_start();

// Required files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/auth.php';

// Constants
if (!defined('PASSWORD_MIN_LENGTH')) {
    define('PASSWORD_MIN_LENGTH', 8);
}
define('PASSWORD_MAX_LENGTH', 72); // bcrypt limit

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

/**
 * Validate password strength
 * 
 * @param string $password Password to validate
 * @return array Validation result
 */
function validatePassword($password) {
    $errors = [];
    
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
    }
    
    if (strlen($password) > PASSWORD_MAX_LENGTH) {
        $errors[] = 'Password must not exceed ' . PASSWORD_MAX_LENGTH . ' characters.';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter.';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }
    
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = 'Password must contain at least one special character.';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

try {
    // Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse(405, false, 'Method not allowed. Please use POST.');
    }

    // Get and sanitize input
    $role = $_POST['role'] ?? 'user';
    $allowed_roles = ['user', 'admin', 'moderator'];
    if (!in_array($role, $allowed_roles)) {
        $role = 'user';
    }
    $data = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim(strtolower($_POST['email'] ?? '')),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'expertise' => trim($_POST['expertise'] ?? ''),
        'terms' => isset($_POST['terms']) ? (bool)$_POST['terms'] : false,
        'role' => $role
    ];

    // Validate required fields
    $required = ['first_name', 'last_name', 'email', 'password', 'confirm_password'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            $fieldName = str_replace('_', ' ', $field);
            sendResponse(400, false, ucfirst($fieldName) . ' is required.');
        }
    }

    // Validate terms acceptance
    if (!$data['terms']) {
        sendResponse(400, false, 'You must accept the Terms of Service and Privacy Policy.');
    }

    // Validate email
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        sendResponse(400, false, 'Please enter a valid email address.');
    }

    // Check email domain (optional - prevent disposable emails)
    $disposableDomains = ['tempmail.com', 'throwaway.com']; // Add more as needed
    $emailDomain = explode('@', $data['email'])[1];
    if (in_array($emailDomain, $disposableDomains)) {
        sendResponse(400, false, 'Please use a permanent email address.');
    }

    // Validate password
    $passwordValidation = validatePassword($data['password']);
    if (!$passwordValidation['valid']) {
        sendResponse(400, false, implode(' ', $passwordValidation['errors']));
    }

    // Check password match
    if ($data['password'] !== $data['confirm_password']) {
        sendResponse(400, false, 'Passwords do not match.');
    }

    // Check if email already exists
    if (emailExists($data['email'])) {
        sendResponse(409, false, 'An account with this email already exists.');
    }

    // Attempt registration
    $result = registerUser($data);

    if (!$result['success']) {
        sendResponse(400, false, $result['message'] ?? 'Registration failed. Please try again.');
    }

    $user_id = $result['user_id'];
    
    // Log successful registration
    error_log("New user registered: {$data['email']} (ID: $user_id) with role: $role from IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

    // Auto-login user
    $loginResult = loginUser($data['email'], $data['password']);

    if ($loginResult['success']) {
        // Session created successfully
        $redirect = '../user/dashboard.php';
        if ($role === 'admin') {
            $redirect = '../admin/index.php';
        } elseif ($role === 'moderator') {
            $redirect = '../user/dashboard.php';
        }
        
        sendResponse(201, true, 'Registration successful! Welcome to Koudjou.', [
            'user' => [
                'id' => $user_id,
                'name' => $data['first_name'] . ' ' . $data['last_name'],
                'email' => $data['email'],
                'role' => $role,
                'expertise' => $data['expertise']
            ],
            'redirect' => $redirect,
            'session_active' => true
        ]);
    } else {
        // Registration successful but auto-login failed
        sendResponse(201, true, 'Registration successful! Please login to continue.', [
            'user' => [
                'id' => $user_id,
                'name' => $data['first_name'] . ' ' . $data['last_name'],
                'email' => $data['email'],
                'role' => $role
            ],
            'redirect' => '../auth/login.php',
            'session_active' => false
        ]);
    }

} catch (PDOException $e) {
    error_log("Database error in register.php: " . $e->getMessage());
    sendResponse(500, false, 'A database error occurred. Please try again later.');
} catch (Exception $e) {
    error_log("General error in register.php: " . $e->getMessage());
    sendResponse(500, false, 'An unexpected error occurred. Please try again later.');
}

/**
 * Check if email already exists
 * 
 * @param string $email Email to check
 * @return bool True if exists
 */
function emailExists($email) {
    $result = getRow("SELECT id FROM users WHERE email = ?", [$email], 's');
    return $result !== null;
}
?>