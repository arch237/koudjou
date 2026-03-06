<?php
/**
 * Messages Conversations API Endpoint
 * Provides conversation list for admin dashboard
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

$current_user_id = $_SESSION['user_id'];

try {
    // For admin, get all unique conversations (grouped by sender-recipient pairs)
    if ($_SESSION['role'] === 'admin') {
        $conversations = getRows("
            SELECT
                LEAST(sender_id, recipient_id) as user1_id,
                GREATEST(sender_id, recipient_id) as user2_id,
                CONCAT(LEAST(sender_id, recipient_id), '-', GREATEST(sender_id, recipient_id)) as conversation_id,
                MIN(m.created_at) as started_at,
                MAX(m.created_at) as last_message_at,
                COUNT(*) as message_count,
                SUM(CASE WHEN m.is_read = FALSE AND m.recipient_id = ? THEN 1 ELSE 0 END) as unread_count,
                (SELECT content FROM messages
                 WHERE (sender_id = LEAST(m.sender_id, m.recipient_id) AND recipient_id = GREATEST(m.sender_id, m.recipient_id))
                    OR (sender_id = GREATEST(m.sender_id, m.recipient_id) AND recipient_id = LEAST(m.sender_id, m.recipient_id))
                 ORDER BY created_at DESC LIMIT 1) as last_message,
                CASE
                    WHEN LEAST(sender_id, recipient_id) = ? THEN u2.first_name
                    ELSE u1.first_name
                END as participant_first_name,
                CASE
                    WHEN LEAST(sender_id, recipient_id) = ? THEN u2.last_name
                    ELSE u1.last_name
                END as participant_last_name
            FROM messages m
            JOIN users u1 ON m.sender_id = u1.id
            JOIN users u2 ON m.recipient_id = u2.id
            WHERE m.deleted_at IS NULL
            GROUP BY LEAST(sender_id, recipient_id), GREATEST(sender_id, recipient_id)
            ORDER BY last_message_at DESC
            LIMIT 50
        ", [$current_user_id, $current_user_id, $current_user_id], 'iii');

        // Format the results
        $formatted_conversations = array_map(function($conv) {
            return [
                'id' => $conv['conversation_id'],
                'started_at' => $conv['started_at'],
                'participant_name' => $conv['participant_first_name'] . ' ' . $conv['participant_last_name'],
                'last_message' => $conv['last_message'] ?: 'No messages yet',
                'last_message_at' => $conv['last_message_at'],
                'message_count' => $conv['message_count'],
                'unread_count' => $conv['unread_count']
            ];
        }, $conversations);
    } else {
        // For regular users, get their conversations
        $conversations = getRows("
            SELECT
                LEAST(sender_id, recipient_id) as user1_id,
                GREATEST(sender_id, recipient_id) as user2_id,
                CONCAT(LEAST(sender_id, recipient_id), '-', GREATEST(sender_id, recipient_id)) as conversation_id,
                MIN(m.created_at) as started_at,
                MAX(m.created_at) as last_message_at,
                COUNT(*) as message_count,
                SUM(CASE WHEN m.is_read = FALSE AND m.recipient_id = ? THEN 1 ELSE 0 END) as unread_count,
                (SELECT content FROM messages
                 WHERE (sender_id = LEAST(m.sender_id, m.recipient_id) AND recipient_id = GREATEST(m.sender_id, m.recipient_id))
                    OR (sender_id = GREATEST(m.sender_id, m.recipient_id) AND recipient_id = LEAST(m.sender_id, m.recipient_id))
                 ORDER BY created_at DESC LIMIT 1) as last_message,
                CASE
                    WHEN LEAST(sender_id, recipient_id) = ? THEN u2.first_name
                    ELSE u1.first_name
                END as participant_first_name,
                CASE
                    WHEN LEAST(sender_id, recipient_id) = ? THEN u2.last_name
                    ELSE u1.last_name
                END as participant_last_name
            FROM messages m
            JOIN users u1 ON m.sender_id = u1.id
            JOIN users u2 ON m.recipient_id = u2.id
            WHERE (m.sender_id = ? OR m.recipient_id = ?)
            AND m.deleted_at IS NULL
            GROUP BY LEAST(sender_id, recipient_id), GREATEST(sender_id, recipient_id)
            ORDER BY last_message_at DESC
        ", [$current_user_id, $current_user_id, $current_user_id, $current_user_id, $current_user_id], 'iiiii');

        // Format the results
        $formatted_conversations = array_map(function($conv) {
            return [
                'id' => $conv['conversation_id'],
                'started_at' => $conv['started_at'],
                'participant_name' => $conv['participant_first_name'] . ' ' . $conv['participant_last_name'],
                'last_message' => $conv['last_message'] ?: 'No messages yet',
                'last_message_at' => $conv['last_message_at'],
                'message_count' => $conv['message_count'],
                'unread_count' => $conv['unread_count']
            ];
        }, $conversations);
    }

    echo json_encode([
        'success' => true,
        'conversations' => $formatted_conversations
    ]);

} catch (Exception $e) {
    error_log('Messages conversations error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to load conversations'
    ]);
}
?>