<?php
/**
 * Messages Management Functions
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Send message
 */
function sendMessage($senderId, $recipientId, $data) {
    if (empty($data['content'])) {
        return ['success' => false, 'message' => 'Message content is required'];
    }
    
    // Verify recipient exists
    $recipient = getRow("SELECT id FROM users WHERE id = ?", [$recipientId], 'i');
    if (!$recipient) {
        return ['success' => false, 'message' => 'Recipient not found'];
    }
    
    $messageData = [
        'sender_id' => $senderId,
        'recipient_id' => $recipientId,
        'subject' => $data['subject'] ?? '',
        'content' => $data['content'],
        'is_read' => 0
    ];
    
    $messageId = insertData('messages', $messageData);
    
    if ($messageId) {
        // Create notification
        createNotification($recipientId, 'message', 'New Message', 
                         "You have a new message from a user", $messageId, 'message');
        
        logActivity($senderId, 'message_sent', "Message sent to user $recipientId", getClientIP());
        
        return ['success' => true, 'message' => 'Message sent successfully', 'message_id' => $messageId];
    }
    
    return ['success' => false, 'message' => 'Failed to send message'];
}

/**
 * Get user conversations
 */
function getUserConversations($userId, $page = 1, $limit = 10) {
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT 
              CASE 
                  WHEN sender_id = ? THEN recipient_id 
                  ELSE sender_id 
              END as other_user_id,
              u.first_name,
              u.last_name,
              u.profile_picture,
              m.content as last_message,
              m.created_at as last_message_time,
              CASE 
                  WHEN m.recipient_id = ? AND m.is_read = 0 THEN 1 
                  ELSE 0 
              END as has_unread
              FROM messages m
              JOIN users u ON (
                  CASE WHEN m.sender_id = ? THEN m.recipient_id ELSE m.sender_id END = u.id
              )
              WHERE (m.sender_id = ? OR m.recipient_id = ?) AND m.deleted_at IS NULL
              GROUP BY other_user_id
              ORDER BY m.created_at DESC
              LIMIT ? OFFSET ?";
    
    $conversations = getRows($query, [$userId, $userId, $userId, $userId, $userId, $limit, $offset], 'iiiiiii');
    
    $total = getRow(
        "SELECT COUNT(DISTINCT CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END) as count 
         FROM messages WHERE (sender_id = ? OR recipient_id = ?) AND deleted_at IS NULL",
        [$userId, $userId, $userId],
        'iii'
    );
    
    return [
        'conversations' => $conversations,
        'total' => $total['count'] ?? 0,
        'page' => $page,
        'limit' => $limit
    ];
}

/**
 * Get conversation messages
 */
function getConversationMessages($userId, $otherUserId, $page = 1, $limit = 20) {
    $offset = ($page - 1) * $limit;
    
    $messages = getRows(
        "SELECT * FROM messages 
         WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
         AND deleted_at IS NULL
         ORDER BY created_at DESC
         LIMIT ? OFFSET ?",
        [$userId, $otherUserId, $otherUserId, $userId, $limit, $offset],
        'iiiiii'
    );
    
    // Reverse to show chronological order
    $messages = array_reverse($messages);
    
    $total = getRow(
        "SELECT COUNT(*) as count FROM messages 
         WHERE (sender_id = ? AND recipient_id = ?) OR (sender_id = ? AND recipient_id = ?)
         AND deleted_at IS NULL",
        [$userId, $otherUserId, $otherUserId, $userId],
        'iiii'
    );
    
    // Mark messages as read
    updateData('messages', ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')], 
               'recipient_id = ? AND sender_id = ? AND is_read = 0', [$userId, $otherUserId]);
    
    return [
        'messages' => $messages,
        'total' => $total['count'] ?? 0,
        'page' => $page,
        'limit' => $limit
    ];
}

/**
 * Get unread message count
 */
function getUnreadMessageCount($userId) {
    $result = getRow(
        "SELECT COUNT(*) as count FROM messages WHERE recipient_id = ? AND is_read = 0 AND deleted_at IS NULL",
        [$userId],
        'i'
    );
    
    return $result['count'] ?? 0;
}

/**
 * Search messages
 */
function searchMessages($userId, $searchTerm, $page = 1, $limit = 10) {
    $offset = ($page - 1) * $limit;
    $searchTerm = '%' . $searchTerm . '%';
    
    $messages = getRows(
        "SELECT * FROM messages 
         WHERE (sender_id = ? OR recipient_id = ?) AND deleted_at IS NULL
         AND (subject LIKE ? OR content LIKE ?)
         ORDER BY created_at DESC
         LIMIT ? OFFSET ?",
        [$userId, $userId, $searchTerm, $searchTerm, $limit, $offset],
        'iissii'
    );
    
    $total = getRow(
        "SELECT COUNT(*) as count FROM messages 
         WHERE (sender_id = ? OR recipient_id = ?) AND deleted_at IS NULL
         AND (subject LIKE ? OR content LIKE ?)",
        [$userId, $userId, $searchTerm, $searchTerm],
        'iiss'
    );
    
    return [
        'messages' => $messages,
        'total' => $total['count'] ?? 0,
        'page' => $page,
        'limit' => $limit
    ];
}

/**
 * Create notification
 */
function createNotification($userId, $type, $title, $content, $relatedId, $relatedType) {
    $notificationData = [
        'user_id' => $userId,
        'type' => $type,
        'title' => $title,
        'content' => $content,
        'related_id' => $relatedId,
        'related_type' => $relatedType,
        'is_read' => 0
    ];
    
    return insertData('notifications', $notificationData);
}

/**
 * Get user notifications
 */
function getUserNotifications($userId, $limit = 10) {
    return getRows(
        "SELECT * FROM notifications 
         WHERE user_id = ? AND deleted_at IS NULL
         ORDER BY created_at DESC
         LIMIT ?",
        [$userId, $limit],
        'ii'
    );
}

/**
 * Mark notification as read
 */
function markNotificationAsRead($notificationId, $userId) {
    return updateData('notifications', 
        ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')],
        'id = ? AND user_id = ?',
        [$notificationId, $userId]
    );
}

/**
 * Delete message
 */
function deleteMessage($messageId, $userId) {
    $message = getRow("SELECT * FROM messages WHERE id = ? AND (sender_id = ? OR recipient_id = ?)", 
                     [$messageId, $userId, $userId], 'iii');
    
    if (!$message) {
        return ['success' => false, 'message' => 'Message not found'];
    }
    
    if (updateData('messages', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [$messageId])) {
        return ['success' => true, 'message' => 'Message deleted successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to delete message'];
}

require_once __DIR__ . '/auth.php';
?>
