<?php
/**
 * Forum API Endpoints
 * Handles all forum-related operations
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start session
session_start();

// Required files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/auth.php';
require_once __DIR__ . '/../../functions/forum.php';

// Set headers
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Constants
define('ITEMS_PER_PAGE', 10);
define('MAX_CONTENT_LENGTH', 5000);
define('MAX_TITLE_LENGTH', 200);

/**
 * Send JSON response
 * 
 * @param int $statusCode HTTP status code
 * @param bool $success Success status
 * @param string $message Response message
 * @param array $data Additional data
 */
function sendResponse($statusCode, $success, $message, $data = []) {
    http_response_code($statusCode);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ], $data));
    exit;
}

/**
 * Validate discussion data
 * 
 * @param array $data Discussion data
 * @return array Validation result
 */
function validateDiscussionData($data) {
    $errors = [];
    
    if (empty($data['title'])) {
        $errors[] = 'Title is required.';
    } elseif (strlen($data['title']) > MAX_TITLE_LENGTH) {
        $errors[] = 'Title must not exceed ' . MAX_TITLE_LENGTH . ' characters.';
    }
    
    if (empty($data['content'])) {
        $errors[] = 'Content is required.';
    } elseif (strlen($data['content']) > MAX_CONTENT_LENGTH) {
        $errors[] = 'Content must not exceed ' . MAX_CONTENT_LENGTH . ' characters.';
    }
    
    if (empty($data['category'])) {
        $errors[] = 'Category is required.';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Validate reply data
 * 
 * @param string $content Reply content
 * @return array Validation result
 */
function validateReplyData($content) {
    $errors = [];
    
    if (empty($content)) {
        $errors[] = 'Reply content is required.';
    } elseif (strlen($content) > MAX_CONTENT_LENGTH) {
        $errors[] = 'Reply must not exceed ' . MAX_CONTENT_LENGTH . ' characters.';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

try {
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        sendResponse(401, false, 'You must be logged in to access the forum.');
    }

    $userId = $_SESSION['user_id'];
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    // Rate limiting (simple implementation)
    $rateLimitKey = "forum_rate_limit_{$userId}";
    $rateLimitFile = sys_get_temp_dir() . '/' . $rateLimitKey;
    
    if (in_array($action, ['create', 'reply'])) {
        $lastAction = @filemtime($rateLimitFile);
        if ($lastAction && (time() - $lastAction) < 10) { // 10 seconds between posts
            sendResponse(429, false, 'Please wait a moment before posting again.');
        }
        touch($rateLimitFile);
    }

    switch ($method) {
        case 'POST':
            // Handle POST requests
            switch ($action) {
                case 'create':
                    // Create new discussion
                    $data = [
                        'title' => trim($_POST['title'] ?? ''),
                        'content' => trim($_POST['content'] ?? ''),
                        'category' => trim($_POST['category'] ?? 'General Discussion')
                    ];
                    
                    // Validate data
                    $validation = validateDiscussionData($data);
                    if (!$validation['valid']) {
                        sendResponse(400, false, implode(' ', $validation['errors']));
                    }
                    
                    // Sanitize content (prevent XSS)
                    $data['content'] = htmlspecialchars($data['content'], ENT_QUOTES, 'UTF-8');
                    $data['title'] = htmlspecialchars($data['title'], ENT_QUOTES, 'UTF-8');
                    
                    $result = createDiscussion($userId, $data);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to create discussion.');
                    }
                    
                    error_log("New discussion created by user $userId: {$data['title']}");
                    sendResponse(201, true, 'Discussion created successfully!', [
                        'discussion_id' => $result['discussion_id']
                    ]);
                    break;
                    
                case 'reply':
                    // Add reply to discussion
                    $discussionId = (int)($_POST['discussion_id'] ?? 0);
                    $content = trim($_POST['content'] ?? '');
                    $parentReplyId = isset($_POST['parent_reply_id']) ? (int)$_POST['parent_reply_id'] : null;
                    
                    if ($discussionId <= 0) {
                        sendResponse(400, false, 'Invalid discussion ID.');
                    }
                    
                    // Validate content
                    $validation = validateReplyData($content);
                    if (!$validation['valid']) {
                        sendResponse(400, false, implode(' ', $validation['errors']));
                    }
                    
                    // Sanitize content
                    $content = htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
                    
                    $data = [
                        'content' => $content,
                        'parent_reply_id' => $parentReplyId
                    ];
                    
                    $result = addReply($discussionId, $userId, $data);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to add reply.');
                    }
                    
                    sendResponse(201, true, 'Reply added successfully!', [
                        'reply_id' => $result['reply_id']
                    ]);
                    break;
                    
                case 'like':
                    // Like/unlike a reply
                    $replyId = (int)($_POST['reply_id'] ?? 0);
                    
                    if ($replyId <= 0) {
                        sendResponse(400, false, 'Invalid reply ID.');
                    }
                    
                    $result = likeReply($replyId, $userId);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to like reply.');
                    }
                    
                    sendResponse(200, true, $result['message'], [
                        'likes_count' => $result['likes_count'] ?? 0
                    ]);
                    break;
                    
                case 'mark_solution':
                    // Mark reply as solution
                    $replyId = (int)($_POST['reply_id'] ?? 0);
                    $discussionId = (int)($_POST['discussion_id'] ?? 0);
                    
                    if ($replyId <= 0 || $discussionId <= 0) {
                        sendResponse(400, false, 'Invalid IDs provided.');
                    }
                    
                    $result = markAsSolution($replyId, $discussionId, $userId);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to mark as solution.');
                    }
                    
                    sendResponse(200, true, 'Reply marked as solution!');
                    break;
                    
                default:
                    sendResponse(400, false, 'Invalid action.');
            }
            break;
            
        case 'GET':
            // Handle GET requests
            switch ($action) {
                case 'get':
                    // Get single discussion
                    $discussionId = (int)($_GET['id'] ?? 0);
                    
                    if ($discussionId <= 0) {
                        sendResponse(400, false, 'Invalid discussion ID.');
                    }
                    
                    $discussion = getDiscussion($discussionId);
                    
                    if (!$discussion) {
                        sendResponse(404, false, 'Discussion not found.');
                    }
                    
                    $page = (int)($_GET['page'] ?? 1);
                    $replies = getDiscussionReplies($discussionId, $page, ITEMS_PER_PAGE);
                    
                    // Check if user can edit/delete
                    $discussion['can_edit'] = ($discussion['user_id'] == $userId || isAdmin($userId));
                    $discussion['can_delete'] = ($discussion['user_id'] == $userId || isAdmin($userId));
                    
                    sendResponse(200, true, 'Discussion retrieved successfully.', [
                        'discussion' => $discussion,
                        'replies' => $replies,
                        'pagination' => [
                            'current_page' => $page,
                            'per_page' => ITEMS_PER_PAGE,
                            'total' => $replies['total'] ?? 0
                        ]
                    ]);
                    break;
                    
                case 'list':
                    // List discussions
                    $page = (int)($_GET['page'] ?? 1);
                    $category = isset($_GET['category']) ? trim($_GET['category']) : null;
                    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                    
                    // Sanitize search term
                    if (!empty($search)) {
                        $search = htmlspecialchars($search, ENT_QUOTES, 'UTF-8');
                        $search = substr($search, 0, 100); // Limit search length
                    }
                    
                    $result = getDiscussions($page, ITEMS_PER_PAGE, $category, $search);
                    
                    sendResponse(200, true, 'Discussions retrieved successfully.', [
                        'discussions' => $result['discussions'] ?? [],
                        'pagination' => [
                            'current_page' => $page,
                            'per_page' => ITEMS_PER_PAGE,
                            'total' => $result['total'] ?? 0,
                            'total_pages' => ceil(($result['total'] ?? 0) / ITEMS_PER_PAGE)
                        ]
                    ]);
                    break;
                    
                default:
                    sendResponse(400, false, 'Invalid action.');
            }
            break;
            
        case 'DELETE':
            // Handle DELETE requests
            if ($action === 'delete') {
                $discussionId = (int)($_GET['id'] ?? 0);
                
                if ($discussionId <= 0) {
                    sendResponse(400, false, 'Invalid discussion ID.');
                }
                
                $result = deleteDiscussion($discussionId, $userId);
                
                if (!$result['success']) {
                    sendResponse(403, false, $result['message'] ?? 'Unable to delete discussion.');
                }
                
                error_log("Discussion $discussionId deleted by user $userId");
                sendResponse(200, true, 'Discussion deleted successfully.');
            } else {
                sendResponse(400, false, 'Invalid action.');
            }
            break;
            
        default:
            sendResponse(405, false, 'Method not allowed.');
    }
    
} catch (PDOException $e) {
    error_log("Database error in forum API: " . $e->getMessage());
    sendResponse(500, false, 'A database error occurred. Please try again later.');
} catch (Exception $e) {
    error_log("General error in forum API: " . $e->getMessage());
    sendResponse(500, false, 'An unexpected error occurred. Please try again later.');
}

/**
 * Check if user is admin
 * 
 * @param int $userId User ID
 * @return bool True if admin
 */
function isAdmin($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    return $user && $user['role'] === 'admin';
}
?>