<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$paper_id = $data['paper_id'] ?? 0;
$user_id = $_SESSION['user_id'];

if (!$paper_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid paper ID']);
    exit();
}

try {
    // Start transaction
    beginTransaction();
    
    // Increment paper downloads
    executeQuery(
        "UPDATE papers SET downloads = COALESCE(downloads, 0) + 1 WHERE id = ?",
        [$paper_id],
        'i'
    );
    
    // Record in user history
    executeQuery(
        "INSERT INTO user_history (user_id, item_id, action, created_at) VALUES (?, ?, 'download_paper', NOW())",
        [$user_id, $paper_id],
        'ii'
    );
    
    commitTransaction();
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    rollbackTransaction();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>