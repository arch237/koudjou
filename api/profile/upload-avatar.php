<?php
// Avatar Upload API Endpoint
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

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit();
}

$file = $_FILES['avatar'];

// Validate file type
$allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed.']);
    exit();
}

// Validate file size (max 5MB)
$max_size = 5 * 1024 * 1024; // 5MB
if ($file['size'] > $max_size) {
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB.']);
    exit();
}

// Create uploads directory if it doesn't exist
$upload_dir = '../../uploads/profile-pictures/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'avatar_' . $user_id . '_' . time() . '.' . $extension;
$filepath = $upload_dir . $filename;

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $filepath)) {
    try {
        // Get current avatar to delete old file
        $current_user = getRow("SELECT profile_picture FROM users WHERE id = ?", [$user_id], 'i');
        if ($current_user && $current_user['profile_picture']) {
            $old_file = $upload_dir . $current_user['profile_picture'];
            if (file_exists($old_file)) {
                unlink($old_file);
            }
        }

        // Update database
        $result = executeQuery(
            "UPDATE users SET profile_picture = ?, updated_at = NOW() WHERE id = ?",
            [$filename, $user_id],
            'si'
        );

        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Avatar uploaded successfully',
                'avatar_url' => '../uploads/profile-pictures/' . $filename
            ]);
        } else {
            // Delete uploaded file if database update failed
            unlink($filepath);
            echo json_encode(['success' => false, 'message' => 'Failed to update database']);
        }

    } catch (Exception $e) {
        // Delete uploaded file if error occurred
        unlink($filepath);
        error_log('Avatar upload error: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'An error occurred while uploading avatar']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
}
?>