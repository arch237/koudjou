<?php
/**
 * Papers API Endpoints
 * Handles all research paper operations
 */

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Start session
session_start();

// Required files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/auth.php';
require_once __DIR__ . '/../../functions/papers.php';

// Set headers
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Constants
define('PAPERS_PER_PAGE', 9);
define('MAX_TITLE_LENGTH', 255);
define('MAX_DESCRIPTION_LENGTH', 1000);
define('MAX_CONTENT_LENGTH', 50000);
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_FILE_TYPES', ['pdf', 'doc', 'docx', 'txt']);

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
 * Validate paper data
 * 
 * @param array $data Paper data
 * @return array Validation result
 */
function validatePaperData($data) {
    $errors = [];
    
    if (empty($data['title'])) {
        $errors[] = 'Title is required.';
    } elseif (strlen($data['title']) > MAX_TITLE_LENGTH) {
        $errors[] = 'Title must not exceed ' . MAX_TITLE_LENGTH . ' characters.';
    }
    
    if (empty($data['description'])) {
        $errors[] = 'Description is required.';
    } elseif (strlen($data['description']) > MAX_DESCRIPTION_LENGTH) {
        $errors[] = 'Description must not exceed ' . MAX_DESCRIPTION_LENGTH . ' characters.';
    }
    
    if (!empty($data['content']) && strlen($data['content']) > MAX_CONTENT_LENGTH) {
        $errors[] = 'Content must not exceed ' . MAX_CONTENT_LENGTH . ' characters.';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Validate and process file upload
 * 
 * @param array $file Uploaded file
 * @return array Upload result
 */
function processFileUpload($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize.',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds form MAX_FILE_SIZE.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension.'
        ];
        $message = $errors[$file['error']] ?? 'Unknown upload error.';
        return ['success' => false, 'message' => $message];
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File size must not exceed ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB.'];
    }
    
    // Check file type
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_FILE_TYPES)) {
        return ['success' => false, 'message' => 'File type not allowed. Allowed types: ' . implode(', ', ALLOWED_FILE_TYPES)];
    }
    
    return ['success' => true, 'extension' => $extension];
}

try {
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        sendResponse(401, false, 'You must be logged in to access papers.');
    }

    $userId = $_SESSION['user_id'];
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    // Rate limiting for creating papers
    if ($method === 'POST' && $action === 'create') {
        $rateLimitKey = "paper_rate_limit_{$userId}";
        $rateLimitFile = sys_get_temp_dir() . '/' . $rateLimitKey;
        
        $lastAction = @filemtime($rateLimitFile);
        if ($lastAction && (time() - $lastAction) < 60) { // 1 minute between paper creations
            sendResponse(429, false, 'Please wait a moment before creating another paper.');
        }
        touch($rateLimitFile);
    }

    switch ($method) {
        case 'POST':
            // Handle POST requests
            switch ($action) {
                case 'create':
                    // Create new paper
                    $data = [
                        'title' => trim($_POST['title'] ?? ''),
                        'description' => trim($_POST['description'] ?? ''),
                        'content' => trim($_POST['content'] ?? ''),
                        'category' => trim($_POST['category'] ?? ''),
                        'tags' => trim($_POST['tags'] ?? ''),
                        'status' => trim($_POST['status'] ?? 'draft'),
                        'visibility' => trim($_POST['visibility'] ?? 'public')
                    ];
                    
                    // Validate paper data
                    $validation = validatePaperData($data);
                    if (!$validation['valid']) {
                        sendResponse(400, false, implode(' ', $validation['errors']));
                    }
                    
                    // Sanitize content
                    $data['title'] = htmlspecialchars($data['title'], ENT_QUOTES, 'UTF-8');
                    $data['description'] = htmlspecialchars($data['description'], ENT_QUOTES, 'UTF-8');
                    $data['content'] = htmlspecialchars($data['content'], ENT_QUOTES, 'UTF-8');
                    
                    // Process tags
                    if (!empty($data['tags'])) {
                        $tags = array_map('trim', explode(',', $data['tags']));
                        $tags = array_slice($tags, 0, 10); // Max 10 tags
                        $data['tags'] = implode(',', $tags);
                    }
                    
                    $result = createPaper($userId, $data);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to create paper.');
                    }
                    
                    // Handle file upload if present
                    if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $uploadResult = processFileUpload($_FILES['file']);
                        
                        if (!$uploadResult['success']) {
                            // Paper created but file upload failed
                            error_log("File upload failed for paper {$result['paper_id']}: " . $uploadResult['message']);
                        } else {
                            uploadPaperFile($_FILES['file'], $result['paper_id'], $userId);
                        }
                    }
                    
                    error_log("New paper created by user $userId: {$data['title']}");
                    sendResponse(201, true, 'Paper created successfully!', [
                        'paper_id' => $result['paper_id']
                    ]);
                    break;
                    
                case 'like':
                    // Like a paper
                    $paperId = (int)($_POST['paper_id'] ?? 0);
                    
                    if ($paperId <= 0) {
                        sendResponse(400, false, 'Invalid paper ID.');
                    }
                    
                    $result = likePaper($paperId, $userId);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to like paper.');
                    }
                    
                    sendResponse(200, true, 'Paper liked!', [
                        'likes_count' => $result['likes_count'] ?? 0
                    ]);
                    break;
                    
                case 'unlike':
                    // Unlike a paper
                    $paperId = (int)($_POST['paper_id'] ?? 0);
                    
                    if ($paperId <= 0) {
                        sendResponse(400, false, 'Invalid paper ID.');
                    }
                    
                    $result = unlikePaper($paperId, $userId);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to unlike paper.');
                    }
                    
                    sendResponse(200, true, 'Paper unliked!', [
                        'likes_count' => $result['likes_count'] ?? 0
                    ]);
                    break;
                    
                default:
                    sendResponse(400, false, 'Invalid action.');
            }
            break;
            
        case 'GET':
            // Handle GET requests
            switch ($action) {
                case 'list':
                    // Get user's papers
                    $page = (int)($_GET['page'] ?? 1);
                    
                    $result = getUserPapers($userId, $page, PAPERS_PER_PAGE);
                    
                    sendResponse(200, true, 'Papers retrieved successfully.', [
                        'papers' => $result['papers'] ?? [],
                        'pagination' => [
                            'current_page' => $page,
                            'per_page' => PAPERS_PER_PAGE,
                            'total' => $result['total'] ?? 0,
                            'total_pages' => ceil(($result['total'] ?? 0) / PAPERS_PER_PAGE)
                        ]
                    ]);
                    break;
                    
                case 'public':
                    // Get public papers
                    $page = (int)($_GET['page'] ?? 1);
                    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                    $category = isset($_GET['category']) ? trim($_GET['category']) : '';
                    
                    // Sanitize search
                    if (!empty($search)) {
                        $search = htmlspecialchars($search, ENT_QUOTES, 'UTF-8');
                        $search = substr($search, 0, 100);
                    }
                    
                    $result = getPublicPapers($page, PAPERS_PER_PAGE, $search, $category);
                    
                    sendResponse(200, true, 'Public papers retrieved successfully.', [
                        'papers' => $result['papers'] ?? [],
                        'pagination' => [
                            'current_page' => $page,
                            'per_page' => PAPERS_PER_PAGE,
                            'total' => $result['total'] ?? 0,
                            'total_pages' => ceil(($result['total'] ?? 0) / PAPERS_PER_PAGE)
                        ]
                    ]);
                    break;
                    
                case 'get':
                    // Get single paper
                    $paperId = (int)($_GET['id'] ?? 0);
                    
                    if ($paperId <= 0) {
                        sendResponse(400, false, 'Invalid paper ID.');
                    }
                    
                    $paper = getPaper($paperId);
                    
                    if (!$paper) {
                        sendResponse(404, false, 'Paper not found.');
                    }
                    
                    // Check permissions for private papers
                    if ($paper['visibility'] === 'private' && $paper['user_id'] != $userId) {
                        sendResponse(403, false, 'You do not have permission to view this paper.');
                    }
                    
                    // Increment view count
                    incrementPaperViews($paperId);
                    
                    // Check if user has liked this paper
                    $paper['liked_by_user'] = hasUserLikedPaper($paperId, $userId);
                    
                    // Get author info
                    $paper['author'] = getUserInfo($paper['user_id']);
                    
                    // Format dates
                    $paper['created_at_formatted'] = date('F j, Y', strtotime($paper['created_at']));
                    $paper['updated_at_formatted'] = $paper['updated_at'] ? date('F j, Y', strtotime($paper['updated_at'])) : null;
                    
                    sendResponse(200, true, 'Paper retrieved successfully.', [
                        'paper' => $paper
                    ]);
                    break;
                    
                default:
                    sendResponse(400, false, 'Invalid action.');
            }
            break;
            
        case 'PUT':
            // Handle PUT requests (update paper)
            $paperId = (int)($_GET['id'] ?? 0);
            
            if ($paperId <= 0) {
                sendResponse(400, false, 'Invalid paper ID.');
            }
            
            // Parse PUT data
            parse_str(file_get_contents("php://input"), $_PUT);
            
            $data = [
                'title' => trim($_PUT['title'] ?? ''),
                'description' => trim($_PUT['description'] ?? ''),
                'content' => trim($_PUT['content'] ?? ''),
                'category' => trim($_PUT['category'] ?? ''),
                'tags' => trim($_PUT['tags'] ?? ''),
                'status' => trim($_PUT['status'] ?? 'draft'),
                'visibility' => trim($_PUT['visibility'] ?? 'public')
            ];
            
            // Validate paper data
            $validation = validatePaperData($data);
            if (!$validation['valid']) {
                sendResponse(400, false, implode(' ', $validation['errors']));
            }
            
            $result = updatePaper($paperId, $userId, $data);
            
            if (!$result['success']) {
                sendResponse(403, false, $result['message'] ?? 'Failed to update paper.');
            }
            
            error_log("Paper $paperId updated by user $userId");
            sendResponse(200, true, 'Paper updated successfully!');
            break;
            
        case 'DELETE':
            // Handle DELETE requests
            $paperId = (int)($_GET['id'] ?? 0);
            
            if ($paperId <= 0) {
                sendResponse(400, false, 'Invalid paper ID.');
            }
            
            $result = deletePaper($paperId, $userId);
            
            if (!$result['success']) {
                sendResponse(403, false, $result['message'] ?? 'Failed to delete paper.');
            }
            
            error_log("Paper $paperId deleted by user $userId");
            sendResponse(200, true, 'Paper deleted successfully!');
            break;
            
        default:
            sendResponse(405, false, 'Method not allowed.');
    }
    
} catch (PDOException $e) {
    error_log("Database error in papers API: " . $e->getMessage());
    sendResponse(500, false, 'A database error occurred. Please try again later.');
} catch (Exception $e) {
    error_log("General error in papers API: " . $e->getMessage());
    sendResponse(500, false, 'An unexpected error occurred. Please try again later.');
}

/**
 * Get user info
 * 
 * @param int $userId User ID
 * @return array User info
 */
function getUserInfo($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, avatar, expertise FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $user['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $user['avatar_url'] = $user['avatar'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']);
    }
    
    return $user;
}

/**
 * Check if user has liked a paper
 * 
 * @param int $paperId Paper ID
 * @param int $userId User ID
 * @return bool True if liked
 */
function hasUserLikedPaper($paperId, $userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT 1 FROM paper_likes WHERE paper_id = ? AND user_id = ?");
    $stmt->execute([$paperId, $userId]);
    return $stmt->fetch() !== false;
}
?>