<?php
/**
 * Papers Management Functions
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Create a new paper
 */
function createPaper($userId, $data) {
    if (empty($data['title'])) {
        return ['success' => false, 'message' => 'Title is required'];
    }
    
    $paperData = [
        'user_id' => $userId,
        'title' => $data['title'],
        'description' => $data['description'] ?? '',
        'content' => $data['content'] ?? '',
        'category' => $data['category'] ?? '',
        'tags' => $data['tags'] ?? '',
        'status' => $data['status'] ?? 'draft',
        'visibility' => $data['visibility'] ?? 'public'
    ];
    
    $paperId = insertData('papers', $paperData);
    
    if ($paperId) {
        logActivity($userId, 'paper_created', "Paper created: {$data['title']}", getClientIP());
        return ['success' => true, 'message' => 'Paper created successfully', 'paper_id' => $paperId];
    }
    
    return ['success' => false, 'message' => 'Failed to create paper'];
}

/**
 * Get user papers
 */
function getUserPapers($userId, $page = 1, $limit = 10) {
    $offset = ($page - 1) * $limit;
    
    $papers = getRows(
        "SELECT * FROM papers WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT ? OFFSET ?",
        [$userId, $limit, $offset],
        'iii'
    );
    
    $total = getRow("SELECT COUNT(*) as count FROM papers WHERE user_id = ? AND deleted_at IS NULL", [$userId], 'i');
    
    return [
        'papers' => $papers,
        'total' => $total['count'] ?? 0,
        'page' => $page,
        'limit' => $limit
    ];
}

/**
 * Get paper by ID
 */
function getPaper($paperId) {
    return getRow("SELECT * FROM papers WHERE id = ? AND deleted_at IS NULL", [$paperId], 'i');
}

/**
 * Update paper
 */
function updatePaper($paperId, $userId, $data) {
    $paper = getPaper($paperId);
    
    if (!$paper || $paper['user_id'] != $userId) {
        return ['success' => false, 'message' => 'Unauthorized'];
    }
    
    $updateData = [];
    $allowedFields = ['title', 'description', 'content', 'category', 'tags', 'status', 'visibility'];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updateData[$field] = $data[$field];
        }
    }
    
    if (empty($updateData)) {
        return ['success' => false, 'message' => 'No valid fields to update'];
    }
    
    if (updateData('papers', $updateData, 'id = ?', [$paperId])) {
        logActivity($userId, 'paper_updated', "Paper updated: {$paper['title']}", getClientIP());
        return ['success' => true, 'message' => 'Paper updated successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to update paper'];
}

/**
 * Delete paper
 */
function deletePaper($paperId, $userId) {
    $paper = getPaper($paperId);
    
    if (!$paper || $paper['user_id'] != $userId) {
        return ['success' => false, 'message' => 'Unauthorized'];
    }
    
    if (updateData('papers', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [$paperId])) {
        logActivity($userId, 'paper_deleted', "Paper deleted: {$paper['title']}", getClientIP());
        return ['success' => true, 'message' => 'Paper deleted successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to delete paper'];
}

/**
 * Get public papers
 */
function getPublicPapers($page = 1, $limit = 10, $searchTerm = '') {
    $offset = ($page - 1) * $limit;
    
    if ($searchTerm) {
        $papers = getRows(
            "SELECT * FROM papers WHERE visibility = 'public' AND status = 'published' AND deleted_at IS NULL 
             AND (MATCH(title, description) AGAINST(? IN BOOLEAN MODE)) 
             ORDER BY published_at DESC LIMIT ? OFFSET ?",
            [$searchTerm, $limit, $offset],
            'sii'
        );
        
        $total = getRow(
            "SELECT COUNT(*) as count FROM papers WHERE visibility = 'public' AND status = 'published' AND deleted_at IS NULL 
             AND (MATCH(title, description) AGAINST(? IN BOOLEAN MODE))",
            [$searchTerm],
            's'
        );
    } else {
        $papers = getRows(
            "SELECT * FROM papers WHERE visibility = 'public' AND status = 'published' AND deleted_at IS NULL 
             ORDER BY published_at DESC LIMIT ? OFFSET ?",
            [$limit, $offset],
            'ii'
        );
        
        $total = getRow(
            "SELECT COUNT(*) as count FROM papers WHERE visibility = 'public' AND status = 'published' AND deleted_at IS NULL",
            [],
            ''
        );
    }
    
    return [
        'papers' => $papers,
        'total' => $total['count'] ?? 0,
        'page' => $page,
        'limit' => $limit
    ];
}

/**
 * Increment paper views
 */
function incrementPaperViews($paperId) {
    return updateData('papers', ['views_count' => 'views_count + 1'], 'id = ?', [$paperId]);
}

/**
 * Like a paper
 */
function likePaper($paperId, $userId) {
    // Check if already liked
    $existingLike = getRow(
        "SELECT id FROM likes WHERE user_id = ? AND target_type = 'paper' AND target_id = ?",
        [$userId, $paperId],
        'ii'
    );
    
    if ($existingLike) {
        return ['success' => false, 'message' => 'Already liked'];
    }
    
    $likeData = [
        'user_id' => $userId,
        'target_type' => 'paper',
        'target_id' => $paperId
    ];
    
    $likeId = insertData('likes', $likeData);
    
    if ($likeId) {
        updateData('papers', ['likes_count' => 'likes_count + 1'], 'id = ?', [$paperId]);
        return ['success' => true, 'message' => 'Paper liked'];
    }
    
    return ['success' => false, 'message' => 'Failed to like paper'];
}

/**
 * Unlike a paper
 */
function unlikePaper($paperId, $userId) {
    $like = getRow(
        "SELECT id FROM likes WHERE user_id = ? AND target_type = 'paper' AND target_id = ?",
        [$userId, $paperId],
        'ii'
    );
    
    if (!$like) {
        return ['success' => false, 'message' => 'Not liked'];
    }
    
    if (deleteData('likes', 'id = ?', [$like['id']])) {
        updateData('papers', ['likes_count' => 'likes_count - 1'], 'id = ?', [$paperId]);
        return ['success' => true, 'message' => 'Like removed'];
    }
    
    return ['success' => false, 'message' => 'Failed to remove like'];
}

/**
 * Upload paper file
 */
function uploadPaperFile($file, $paperId, $userId) {
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'No file uploaded'];
    }
    
    // Validate file
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size too large'];
    }
    
    // Create uploads directory if not exists
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    
    // Generate unique filename
    $filename = 'paper_' . $paperId . '_' . time() . '.' . $ext;
    $filepath = UPLOAD_DIR . '/papers/' . $filename;
    
    if (!is_dir(UPLOAD_DIR . '/papers')) {
        mkdir(UPLOAD_DIR . '/papers', 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        updateData('papers', [
            'file_path' => '/uploads/papers/' . $filename,
            'file_size' => $file['size']
        ], 'id = ? AND user_id = ?', [$paperId, $userId]);
        
        return ['success' => true, 'message' => 'File uploaded successfully'];
    }
    
    return ['success' => false, 'message' => 'Failed to upload file'];
}

/**
 * Get required auth functions
 */
require_once __DIR__ . '/auth.php';
?>
