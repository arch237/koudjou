<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$user_id = $_SESSION['user_id'];
$id = $_POST['id'] ?? null;
$title = $_POST['title'] ?? '';
$description = $_POST['description'] ?? '';
$category = $_POST['category'] ?? 'General';
$status = $_POST['status'] ?? 'published';

if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Title is required']);
    exit();
}

try {
    // Handle file upload
    $file_path = null;
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../uploads/papers/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '_' . time() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['file']['tmp_name'], $target_path)) {
            $file_path = $file_name;
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
            exit();
        }
    }
    
    if ($id) {
        // Update existing paper
        if ($file_path) {
            // Get old file to delete
            $old_file = getRow("SELECT file_path FROM papers WHERE id = ?", [$id], 'i')['file_path'] ?? null;
            if ($old_file) {
                $old_path = __DIR__ . '/../../uploads/papers/' . $old_file;
                if (file_exists($old_path)) {
                    unlink($old_path);
                }
            }
            
            executeQuery(
                "UPDATE papers SET title = ?, description = ?, category = ?, status = ?, file_path = ?, updated_at = NOW() WHERE id = ?",
                [$title, $description, $category, $status, $file_path, $id],
                'sssssi'
            );
        } else {
            executeQuery(
                "UPDATE papers SET title = ?, description = ?, category = ?, status = ?, updated_at = NOW() WHERE id = ?",
                [$title, $description, $category, $status, $id],
                'ssssi'
            );
        }
        
        echo json_encode(['success' => true, 'message' => 'Paper updated successfully']);
    } else {
        // Create new paper
        if (!$file_path) {
            echo json_encode(['success' => false, 'message' => 'File is required']);
            exit();
        }
        
        executeQuery(
            "INSERT INTO papers (user_id, title, description, category, status, file_path, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())",
            [$user_id, $title, $description, $category, $status, $file_path],
            'isssss'
        );
        
        echo json_encode(['success' => true, 'message' => 'Paper created successfully']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>