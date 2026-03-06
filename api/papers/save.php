<?php
/**
 * Save or Update Paper with File Upload Support
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$id = $_POST['id'] ?? null;
$title = trim($_POST['title'] ?? '');
$description = $_POST['description'] ?? '';
$category = $_POST['category'] ?? '';
$tags = $_POST['tags'] ?? '';
$visibility = $_POST['visibility'] ?? 'public';
$status = $_POST['status'] ?? 'draft';

// Check if user has permission (admin or user uploading own paper)
$isAdmin = $_SESSION['role'] === 'admin';
$userId = $_SESSION['user_id'];

if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Paper title is required']);
    exit();
}

// Handle file upload
$filePath = null;
$fileSize = 0;

if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['file'];
    
    // Validate file
    $maxSize = 50 * 1024 * 1024; // 50 MB
    $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'];
    
    if ($file['size'] > $maxSize) {
        echo json_encode(['success' => false, 'message' => 'File size exceeds 50MB limit']);
        exit();
    }
    
    if (!in_array($file['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'File type not allowed. Accepted: PDF, DOC, DOCX, TXT']);
        exit();
    }
    
    // Create uploads directory if it doesn't exist
    $uploadsDir = __DIR__ . '/../../uploads/papers';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
    }
    
    // Generate unique filename
    $fileExt = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = uniqid('paper_' . $userId . '_') . '.' . $fileExt;
    $filePath = 'uploads/papers/' . $fileName;
    $fullPath = __DIR__ . '/../../' . $filePath;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
        exit();
    }
    
    $fileSize = $file['size'];
}

try {
    if ($id) {
        // Update existing paper
        $updateData = [
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'tags' => $tags,
            'visibility' => $visibility,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Add file info if new file uploaded
        if ($filePath) {
            // Delete old file if exists
            $oldPaper = getRow("SELECT file_path FROM papers WHERE id = ?", [$id], 'i');
            if ($oldPaper && $oldPaper['file_path']) {
                $oldFilePath = __DIR__ . '/../../' . $oldPaper['file_path'];
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
            }
            
            $updateData['file_path'] = $filePath;
            $updateData['file_size'] = $fileSize;
        }
        
        $result = updateData('papers', $updateData, 'id = ?', [$id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Paper updated successfully', 'id' => $id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update paper']);
        }
    } else {
        // Create new paper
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
            echo json_encode(['success' => true, 'message' => 'Paper created successfully', 'id' => $paperId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create paper']);
        }
    }
} catch (Exception $e) {
    // Clean up uploaded file if database insert failed
    if ($filePath) {
        $fullPath = __DIR__ . '/../../' . $filePath;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
