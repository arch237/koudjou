<?php
// Send Message API Endpoint
session_start();
require_once '../../config/database.php';
require_once '../../functions/auth.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$sender_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get request data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input && isset($_POST['recipient'])) {
    // Fallback for form data
    $input = $_POST;
}

$message = trim($input['message'] ?? $input['content'] ?? '');
$recipient_id = $input['recipient'] ?? $input['recipient_id'] ?? null;
$subject = $input['subject'] ?? null;

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
    exit();
}

if (!$recipient_id) {
    echo json_encode(['success' => false, 'message' => 'Recipient is required']);
    exit();
}

// Validate recipient exists and is active
$recipient = getRow("SELECT id, first_name, last_name FROM users WHERE id = ? AND status = 'active' AND deleted_at IS NULL", [$recipient_id], 'i');
if (!$recipient) {
    echo json_encode(['success' => false, 'message' => 'Invalid recipient']);
    exit();
}

try {
    // Insert message
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_id, subject, content, created_at) VALUES (?, ?, ?, ?, NOW())");

    if (!$stmt) {
        throw new Exception('Database prepare error: ' . $conn->error);
    }

    $stmt->bind_param("iiss", $sender_id, $recipient_id, $subject, $message);

    if (!$stmt->execute()) {
        throw new Exception('Database execute error: ' . $stmt->error);
    }

    $message_id = $conn->insert_id;
    $stmt->close();

    // Get the inserted message data
    $message_data = getRow("SELECT * FROM messages WHERE id = ?", [$message_id], 'i');

    echo json_encode([
        'success' => true,
        'message' => 'Message sent successfully',
        'message_data' => $message_data
    ]);

} catch (Exception $e) {
    error_log('Send message error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while sending message']);
}