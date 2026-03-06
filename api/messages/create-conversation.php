<?php
// Create Conversation API Endpoint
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
$other_user_id = $input['user_id'] ?? null;

if (!$other_user_id) {
    echo json_encode(['success' => false, 'message' => 'User ID required']);
    exit();
}

$other_user_id = (int)$other_user_id;

if ($other_user_id === $user_id) {
    echo json_encode(['success' => false, 'message' => 'Cannot create conversation with yourself']);
    exit();
}

try {
    // Check if other user exists
    $other_user = getRow("SELECT id FROM users WHERE id = ? AND deleted_at IS NULL", [$other_user_id], 'i');
    if (!$other_user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }

    // Check if conversation already exists
    $existing_conv = getRow(
        "SELECT c.id FROM conversations c
         JOIN conversation_participants cp1 ON c.id = cp1.conversation_id AND cp1.user_id = ?
         JOIN conversation_participants cp2 ON c.id = cp2.conversation_id AND cp2.user_id = ?
         WHERE c.id IN (
             SELECT conversation_id FROM conversation_participants
             GROUP BY conversation_id HAVING COUNT(*) = 2
         )",
        [$user_id, $other_user_id],
        'ii'
    );

    if ($existing_conv) {
        echo json_encode([
            'success' => true,
            'conversation_id' => $existing_conv['id'],
            'message' => 'Conversation already exists'
        ]);
        exit();
    }

    // Create new conversation
    $conn->begin_transaction();

    try {
        // Insert conversation
        $conv_result = executeQuery(
            "INSERT INTO conversations (created_at, updated_at) VALUES (NOW(), NOW())",
            [],
            ''
        );

        if (!$conv_result) {
            throw new Exception('Failed to create conversation');
        }

        $conversation_id = $conn->insert_id;

        // Add participants
        executeQuery(
            "INSERT INTO conversation_participants (conversation_id, user_id, joined_at) VALUES (?, ?, NOW())",
            [$conversation_id, $user_id],
            'ii'
        );

        executeQuery(
            "INSERT INTO conversation_participants (conversation_id, user_id, joined_at) VALUES (?, ?, NOW())",
            [$conversation_id, $other_user_id],
            'ii'
        );

        $conn->commit();

        echo json_encode([
            'success' => true,
            'conversation_id' => $conversation_id,
            'message' => 'Conversation created successfully'
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }

} catch (Exception $e) {
    error_log('Create conversation error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while creating conversation']);
}
?>