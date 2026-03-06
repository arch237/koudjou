<?php
/**
 * Create Discussion API Endpoint
 * Handles creation of new forum discussions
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
if (!$input) {
    // Fallback for form data
    $input = $_POST;
}

$title = trim($input['title'] ?? '');
$content = trim($input['content'] ?? '');
$category = trim($input['category'] ?? '');

// Validate input
$errors = [];

if (empty($title)) {
    $errors[] = 'Title is required';
} elseif (strlen($title) > 200) {
    $errors[] = 'Title must not exceed 200 characters';
}

if (empty($content)) {
    $errors[] = 'Content is required';
} elseif (strlen($content) > 5000) {
    $errors[] = 'Content must not exceed 5000 characters';
}

if (empty($category)) {
    $errors[] = 'Category is required';
}

if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'message' => implode(', ', $errors)
    ]);
    exit();
}

try {
    // Insert discussion
    $stmt = $conn->prepare("
        INSERT INTO discussions (user_id, title, content, category, created_at, updated_at)
        VALUES (?, ?, ?, ?, NOW(), NOW())
    ");

    if (!$stmt) {
        throw new Exception('Database prepare error: ' . $conn->error);
    }

    $stmt->bind_param("isss", $user_id, $title, $content, $category);

    if (!$stmt->execute()) {
        throw new Exception('Database execute error: ' . $stmt->error);
    }

    $discussion_id = $conn->insert_id;
    $stmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'Discussion created successfully',
        'discussion_id' => $discussion_id
    ]);

} catch (Exception $e) {
    error_log('Create discussion error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to create discussion. Please try again.'
    ]);
}
?>