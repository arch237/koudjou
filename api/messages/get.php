<?php
// Get Messages API Endpoint
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$currentUserId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$recipientId = $_GET['recipient_id'] ?? null;

if (!$recipientId) {
    echo json_encode(['success' => false, 'message' => 'Recipient ID required']);
    exit();
}

try {
    // Get messages between current user and recipient (both directions)
    $stmt = $pdo->prepare("
        SELECT m.*, u.first_name, u.last_name, u.email
        FROM messages m
        JOIN users u ON (
            (m.sender_id = u.id AND m.recipient_id = ?) OR
            (m.recipient_id = u.id AND m.sender_id = ?)
        )
        WHERE (m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$recipientId, $recipientId, $currentUserId, $recipientId, $recipientId, $currentUserId]);

    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format messages for frontend
    $formattedMessages = array_map(function($msg) use ($currentUserId) {
        return [
            'id' => $msg['id'],
            'sender_id' => $msg['sender_id'],
            'recipient_id' => $msg['recipient_id'],
            'content' => $msg['content'],
            'created_at' => $msg['created_at'],
            'is_mine' => $msg['sender_id'] == $currentUserId,
            'sender_name' => $msg['first_name'] . ' ' . $msg['last_name']
        ];
    }, $messages);

    echo json_encode([
        'success' => true,
        'messages' => $formattedMessages
    ]);

} catch (Exception $e) {
    error_log('Get messages error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while retrieving messages']);
}
?>