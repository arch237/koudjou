<?php
/**
 * User Paper Upload API
 * Allows users to upload documents to the platform
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please login']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$userId = $_SESSION['user_id'];
$title = trim($_POST['title'] ?? '');
$description = $_POST['description'] ?? '';
$category = $_POST['category'] ?? '';
$tags = $_POST['tags'] ?? '';
$visibility = $_POST['visibility'] ?? 'public';
$status = $_POST['status'] ?? 'draft';

if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Paper title is required']);
    exit();
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please select a file to upload']);
    exit();
}

$file = $_FILES['file'];

// Validate file
$maxSize = 50 * 1024 * 1024; // 50 MB
$allowedTypes = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'text/plain'
];
$allowedExtensions = ['pdf', 'doc', 'docx', 'txt'];

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'File size exceeds 50MB limit']);
    exit();
}

$fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($fileExt, $allowedExtensions)) {
    echo json_encode(['success' => false, 'message' => 'File type not allowed. Accepted: PDF, DOC, DOCX, TXT']);
    exit();
}

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type']);
    exit();
}

try {
    // Create uploads directory if it doesn't exist
    $uploadsDir = __DIR__ . '/../../uploads/papers';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
    }
    
    // Generate unique filename
    $fileName = uniqid('paper_' . $userId . '_') . '.' . $fileExt;
    $filePath = 'uploads/papers/' . $fileName;
    $fullPath = __DIR__ . '/../../' . $filePath;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
        exit();
    }
    
    $fileSize = $file['size'];
    
    // Create paper record with file
    $paperData = [
        'user_id' => $userId,
        'title' => $title,
        'description' => $description,
        'category' => $category,
        'tags' => $tags,
        'visibility' => $visibility,
        'status' => $status,
        'file_path' => $filePath,
        'file_size' => $fileSize,
        'views_count' => 0,
        'likes_count' => 0,
        'comments_count' => 0,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    $paperId = insertData('papers', $paperData);
    
    if ($paperId) {
        echo json_encode([
            'success' => true,
            'message' => 'Paper uploaded successfully',
            'id' => $paperId,
            'file_path' => $filePath,
            'file_size' => formatBytes($fileSize)
        ]);
    } else {
        // Clean up file on database error
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
        echo json_encode(['success' => false, 'message' => 'Failed to save paper to database']);
    }
} catch (Exception $e) {
    // Clean up file on error
    if (isset($fullPath) && file_exists($fullPath)) {
        unlink($fullPath);
    }
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

/**
 * Format bytes to human readable format
 */
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}
?>
