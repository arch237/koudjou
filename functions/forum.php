<?php
/**
 * Forum Management Functions
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Create forum discussion
 */
function createDiscussion($userId, $data) {
    if (empty($data['title']) || empty($data['content'])) {
        return ['success' => false, 'message' => 'Title and content are required'];
    }
    
    $discussionData = [
        'user_id' => $userId,
        'title' => $data['title'],
        'content' => $data['content'],
        'category' => $data['category'] ?? 'General Discussion'
    ];
    
    $discussionId = insertData('forum_discussions', $discussionData);
    
    if ($discussionId) {
        logActivity($userId, 'discussion_created', "Discussion created: {$data['title']}", getClientIP());
        return ['success' => true, 'message' => 'Discussion created successfully', 'discussion_id' => $discussionId];
    }
    
    return ['success' => false, 'message' => 'Failed to create discussion'];
}

/**
 * Get discussion by ID
 */
function getDiscussion($discussionId) {
    $discussion = getRow(
        "SELECT fd.*, u.first_name, u.last_name, u.profile_picture 
         FROM forum_discussions fd 
         JOIN users u ON fd.user_id = u.id 
         WHERE fd.id = ? AND fd.deleted_at IS NULL",
        [$discussionId],
        'i'
    );
    
    if ($discussion) {
        // Increment views
        updateData('forum_discussions', ['views_count' => 'views_count + 1'], 'id = ?', [$discussionId]);
    }
    
    return $discussion;
}

/**
 * Get forum discussions
 */
function getDiscussions($page = 1, $limit = 10, $category = null, $searchTerm = '') {
    $offset = ($page - 1) * $limit;
    
    $query = "SELECT fd.*, u.first_name, u.last_name, COUNT(fr.id) as reply_count 
              FROM forum_discussions fd 
              JOIN users u ON fd.user_id = u.id 
              LEFT JOIN forum_replies fr ON fd.id = fr.discussion_id 
              WHERE fd.deleted_at IS NULL";
    
    $params = [];
    $types = '';
    
    if ($category && $category !== 'All Topics') {
        $query .= " AND fd.category = ?";
        $params[] = $category;
        $types .= 's';
    }
    
    if ($searchTerm) {
        $query .= " AND (MATCH(fd.title, fd.content) AGAINST(? IN BOOLEAN MODE))";
        $params[] = $searchTerm;
        $types .= 's';
    }
    
    $query .= " GROUP BY fd.id ORDER BY fd.is_pinned DESC, fd.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $discussions = getRows($query, $params, $types);
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as count FROM forum_discussions WHERE deleted_at IS NULL";
    if ($category && $category !== 'All Topics') {
        $countQuery .= " AND category = ?";
    }
    if ($searchTerm) {
        $countQuery .= " AND (MATCH(title, content) AGAINST(? IN BOOLEAN MODE))";
    }
    
    $total = getRow($countQuery, array_slice($params, 0, count($params) - 2), substr($types, 0, strlen($types) - 2));
    
    return [
        'discussions' => $discussions,
        'total' => $total['count'] ?? 0,
        'page' => $page,
        'limit' => $limit
    ];
}

/**
 * Add reply to discussion
 */
function addReply($discussionId, $userId, $data) {
    if (empty($data['content'])) {
        return ['success' => false, 'message' => 'Reply content is required'];
    }
    
    $discussion = getRow("SELECT id FROM forum_discussions WHERE id = ?", [$discussionId], 'i');
    
    if (!$discussion) {
        return ['success' => false, 'message' => 'Discussion not found'];
    }
    
    $replyData = [
        'discussion_id' => $discussionId,
        'user_id' => $userId,
        'content' => $data['content'],
        'parent_reply_id' => $data['parent_reply_id'] ?? null
    ];
    
    $replyId = insertData('forum_replies', $replyData);
    
    if ($replyId) {
        // Update discussion reply count
        updateData('forum_discussions', ['replies_count' => 'replies_count + 1'], 'id = ?', [$discussionId]);
        
        logActivity($userId, 'forum_reply_added', "Reply added to discussion $discussionId", getClientIP());
        
        return ['success' => true, 'message' => 'Reply added successfully', 'reply_id' => $replyId];
    }
    
    return ['success' => false, 'message' => 'Failed to add reply'];
}

/**
 * Get discussion replies
 */
function getDiscussionReplies($discussionId, $page = 1, $limit = 10) {
    $offset = ($page - 1) * $limit;
    
    $replies = getRows(
        "SELECT fr.*, u.first_name, u.last_name, u.profile_picture, u.role 
         FROM forum_replies fr 
         JOIN users u ON fr.user_id = u.id 
         WHERE fr.discussion_id = ? AND fr.deleted_at IS NULL 
         ORDER BY fr.is_solution DESC, fr.created_at ASC 
         LIMIT ? OFFSET ?",
        [$discussionId, $limit, $offset],
        'iii'
    );
    
    $total = getRow(
        "SELECT COUNT(*) as count FROM forum_replies WHERE discussion_id = ? AND deleted_at IS NULL",
        [$discussionId],
        'i'
    );
    
    return [
        'replies' => $replies,
        'total' => $total['count'] ?? 0,
        'page' => $page,
        'limit' => $limit
    ];
}

/**
 * Like forum reply
 */
function likeReply($replyId, $userId) {
    $existingLike = getRow(
        "SELECT id FROM likes WHERE user_id = ? AND target_type = 'reply' AND target_id = ?",
        [$userId, $replyId],
        'ii'
    );
    
    if ($existingLike) {
        return ['success' => false, 'message' => 'Already liked'];
    }
    
    $likeData = [
        'user_id' => $userId,
        'target_type' => 'reply',
        'target_id' => $replyId
    ];
    
    $likeId = insertData('likes', $likeData);
    
    if ($likeId) {
        updateData('forum_replies', ['likes_count' => 'likes_count + 1'], 'id = ?', [$replyId]);
        return ['success' => true, 'message' => 'Reply liked'];
    }
    
    return ['success' => false, 'message' => 'Failed to like reply'];
}

/**
 * Mark reply as solution
 */
function markAsSolution($replyId, $discussionId, $userId) {
    $discussion = getRow("SELECT user_id FROM forum_discussions WHERE id = ?", [$discussionId], 'i');
    
    if (!$discussion || $discussion['user_id'] != $userId) {
        return ['success' => false, 'message' => 'Unauthorized'];
    }
    
    if (updateData('forum_replies', ['is_solution' => 1], 'id = ?', [$replyId])) {
        return ['success' => true, 'message' => 'Marked as solution'];
    }
    
    return ['success' => false, 'message' => 'Failed to mark as solution'];
}

/**
 * Delete discussion
 */
function deleteDiscussion($discussionId, $userId) {
    $discussion = getRow("SELECT user_id FROM forum_discussions WHERE id = ?", [$discussionId], 'i');
    
    if (!$discussion || $discussion['user_id'] != $userId) {
        return ['success' => false, 'message' => 'Unauthorized'];
    }
    
    if (updateData('forum_discussions', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [$discussionId])) {
        logActivity($userId, 'discussion_deleted', "Discussion deleted: $discussionId", getClientIP());
        return ['success' => true, 'message' => 'Discussion deleted successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to delete discussion'];
}

require_once __DIR__ . '/auth.php';
?>
