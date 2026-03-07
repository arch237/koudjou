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
    // Check if user already liked
    $existing = getRow(
        "SELECT id FROM user_likes WHERE user_id = ? AND item_id = ? AND item_type = 'paper'",
        [$user_id, $paper_id],
        'ii'
    );
    
    if ($existing) {
        // Unlike
        executeQuery(
            "DELETE FROM user_likes WHERE user_id = ? AND item_id = ? AND item_type = 'paper'",
            [$user_id, $paper_id],
            'ii'
        );
        
        executeQuery(
            "UPDATE papers SET likes = GREATEST(COALESCE(likes, 0) - 1, 0) WHERE id = ?",
            [$paper_id],
            'i'
        );
    } else {
        // Like
        executeQuery(
            "INSERT INTO user_likes (user_id, item_id, item_type, created_at) VALUES (?, ?, 'paper', NOW())",
            [$user_id, $paper_id],
            'ii'
        );
        
        executeQuery(
            "UPDATE papers SET likes = COALESCE(likes, 0) + 1 WHERE id = ?",
            [$paper_id],
            'i'
        );
    }
    
    // Get new count
    $new_count = getRow("SELECT likes FROM papers WHERE id = ?", [$paper_id], 'i')['likes'] ?? 0;
    
    echo json_encode([
        'success' => true,
        'liked' => !$existing,
        'new_count' => $new_count
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>