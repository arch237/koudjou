<?php
/**
 * Authentication Functions
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Hash a password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Register a new user
 */
function registerUser($data) {
    global $connection;
    
    // Ensure data is an array
    if (!is_array($data)) {
        return ['success' => false, 'message' => 'Invalid data format'];
    }
    
    // Validate email
    if (empty($data['email'])) {
        return ['success' => false, 'message' => 'Email is required'];
    }
    
    $existingUser = getRow("SELECT id FROM users WHERE email = ?", [$data['email']], 's');
    if ($existingUser) {
        return ['success' => false, 'message' => 'Email already registered'];
    }
    
    // Validate password
    if (empty($data['password']) || strlen($data['password']) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
    }
    
    // Create user
    $role = isset($data['role']) && in_array($data['role'], ['user','admin','moderator']) ? $data['role'] : 'user';
    $userData = [
        'first_name' => $data['first_name'] ?? '',
        'last_name' => $data['last_name'] ?? '',
        'email' => $data['email'],
        'password' => hashPassword($data['password']),
        'expertise' => $data['expertise'] ?? '',
        'role' => $role,
        'status' => 'active'
    ];
    
    $userId = insertData('users', $userData);
    
    if ($userId) {
        // Assign basic subscription plan
        $planId = getRow("SELECT id FROM subscription_plans WHERE name = 'Basic'", [], '');
        if ($planId) {
            $subscriptionData = [
                'user_id' => $userId,
                'plan_id' => $planId['id'],
                'status' => 'active',
                'start_date' => date('Y-m-d'),
                'end_date' => date('Y-m-d', strtotime('+30 days'))
            ];
            insertData('subscriptions', $subscriptionData);
        }
        
        return ['success' => true, 'message' => 'Registration successful', 'user_id' => $userId];
    }
    
    return ['success' => false, 'message' => 'Registration failed'];
}

/**
 * Login user
 */
function loginUser($email, $password) {
    if (empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'Email and password are required'];
    }
    
    $user = getRow("SELECT * FROM users WHERE email = ?", [$email], 's');
    
    if (!$user) {
        logActivity(null, 'failed_login', "Failed login attempt for email: $email", getClientIP());
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    if ($user['status'] === 'suspended' || $user['status'] === 'banned') {
        return ['success' => false, 'message' => 'Your account is ' . $user['status']];
    }
    
    if (!verifyPassword($password, $user['password'])) {
        logActivity($user['id'], 'failed_login', 'Failed login attempt', getClientIP());
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    // Update last login
    updateData('users', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
    
    // Create session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    $_SESSION['status'] = $user['status'];
    $_SESSION['login_time'] = time();
    
    logActivity($user['id'], 'login', 'User logged in', getClientIP());
    
    return ['success' => true, 'message' => 'Login successful', 'user' => $user];
}

/**
 * Logout user
 */
function logoutUser() {
    // Ensure session is started
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Log activity if available
    if (isset($_SESSION['user_id'])) {
        logActivity($_SESSION['user_id'], 'logout', 'User logged out', getClientIP());
    }

    // Clear session data
    $_SESSION = [];

    // Delete session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }

    // Destroy session
    session_unset();
    session_destroy();
    // Regenerate session id for safety
    if (function_exists('session_regenerate_id')) {
        session_regenerate_id(true);
    }

    return ['success' => true, 'message' => 'Logged out successfully'];
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check session timeout
 */
function checkSessionTimeout() {
    if (isset($_SESSION['login_time'])) {
        if (time() - $_SESSION['login_time'] > SESSION_TIMEOUT) {
            logoutUser();
            return false;
        }
        // Reset timeout
        $_SESSION['login_time'] = time();
    }
    return true;
}

/**
 * Require authentication
 */
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/auth/login.php');
        exit();
    }
    
    if (!checkSessionTimeout()) {
        header('Location: ' . APP_URL . '/auth/login.php?expired=true');
        exit();
    }
}

/**
 * Require admin
 */
function requireAdmin() {
    requireAuth();
    
    if (!isAdmin()) {
        header('Location: ' . APP_URL . '/user/dashboard.php');
        exit();
    }
}

/**
 * Get client IP
 */
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    } else {
        $ip = 'Unknown';
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'Unknown';
}

/**
 * Log user activity
 */
function logActivity($userId, $action, $description, $ipAddress) {
    $data = [
        'user_id' => $userId,
        'action' => $action,
        'description' => $description,
        'ip_address' => $ipAddress,
        'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
    ];
    
    insertData('audit_logs', $data);
}

/**
 * Send verification email
 */
function sendVerificationEmail($email, $token) {
    $subject = "Verify your Koudjou account";
    $message = "Click this link to verify your email: " . APP_URL . "/auth/verify.php?token=$token";
    
    return mail($email, $subject, $message);
}

/**
 * Generate password reset token
 */
function generateResetToken($email) {
    $user = getRow("SELECT id FROM users WHERE email = ?", [$email], 's');
    
    if (!$user) {
        return false;
    }
    
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Store token (you'd need to create a password_resets table)
    // For now, update user directly
    updateData('users', ['password' => 'reset_pending'], 'id = ?', [$user['id']]);
    
    return $token;
}

/**
 * Update user profile
 */
function updateUserProfile($userId, $data) {
    $allowedFields = ['first_name', 'last_name', 'bio', 'expertise', 'country', 'city', 'phone'];
    
    $updateData = [];
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updateData[$field] = $data[$field];
        }
    }
    
    if (empty($updateData)) {
        return ['success' => false, 'message' => 'No valid fields to update'];
    }
    
    if (updateData('users', $updateData, 'id = ?', [$userId])) {
        return ['success' => true, 'message' => 'Profile updated successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to update profile'];
}

/**
 * Change password
 */
function changePassword($userId, $oldPassword, $newPassword) {
    $user = getRow("SELECT password FROM users WHERE id = ?", [$userId], 'i');
    
    if (!$user) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    if (!verifyPassword($oldPassword, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters'];
    }
    
    if (updateData('users', ['password' => hashPassword($newPassword)], 'id = ?', [$userId])) {
        logActivity($userId, 'password_changed', 'User changed password', getClientIP());
        return ['success' => true, 'message' => 'Password changed successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to change password'];
}
?>
