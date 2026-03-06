<?php
// Profile Update API Endpoint
session_start();
require_once '../../config/database.php';
require_once '../../functions/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Get current user data
    $current_user = getRow("SELECT * FROM users WHERE id = ?", [$user_id], 'i');

    // Prepare update data
    $update_data = [];
    $types = '';
    $params = [];

    // Handle text fields
    $text_fields = ['first_name', 'last_name', 'email', 'phone', 'country', 'city', 'expertise', 'bio'];
    foreach ($text_fields as $field) {
        if (isset($_POST[$field])) {
            $value = trim($_POST[$field]);
            if ($field === 'email') {
                // Validate email format
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                    exit();
                }
                // Check if email is already taken by another user
                $existing = getRow("SELECT id FROM users WHERE email = ? AND id != ?", [$value, $user_id], 'si');
                if ($existing) {
                    echo json_encode(['success' => false, 'message' => 'Email already in use']);
                    exit();
                }
            }
            $update_data[] = "$field = ?";
            $types .= 's';
            $params[] = $value;
        }
    }

    if (empty($update_data)) {
        echo json_encode(['success' => false, 'message' => 'No fields to update']);
        exit();
    }

    // Add user_id to params
    $params[] = $user_id;
    $types .= 'i';

    // Build and execute update query
    $query = "UPDATE users SET " . implode(', ', $update_data) . ", updated_at = NOW() WHERE id = ?";
    $result = executeQuery($query, $params, $types);

    if ($result) {
        // Update session data if name or email changed
        if (isset($_POST['first_name']) || isset($_POST['last_name'])) {
            $first_name = $_POST['first_name'] ?? $current_user['first_name'];
            $last_name = $_POST['last_name'] ?? $current_user['last_name'];
            $_SESSION['name'] = $first_name . ' ' . $last_name;
        }
        if (isset($_POST['email'])) {
            $_SESSION['email'] = $_POST['email'];
        }

        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
    }

} catch (Exception $e) {
    error_log('Profile update error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while updating profile']);
}
?>