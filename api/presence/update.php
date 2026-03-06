<?php
// Update Presence API Endpoint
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

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
$status = $input['status'] ?? 'online';

$valid_statuses = ['online', 'away', 'busy', 'offline'];
if (!in_array($status, $valid_statuses)) {
    $status = 'online';
}

try {
    // Insert or update presence
    executeQuery(
        "INSERT INTO user_presence (user_id, status, last_seen) VALUES (?, ?, NOW())
         ON DUPLICATE KEY UPDATE status = VALUES(status), last_seen = NOW()",
        [$user_id, $status],
        'is'
    );

    echo json_encode(['success' => true, 'message' => 'Presence updated successfully']);

} catch (Exception $e) {
    error_log('Update presence error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while updating presence']);
}
?>