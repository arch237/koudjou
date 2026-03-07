<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$user_id = $_SESSION['user_id'];
$question_id = intval($_POST['question_id'] ?? 0);
$selected_option_id = intval($_POST['selected_option_id'] ?? 0);
$attempt_id = intval($_POST['attempt_id'] ?? 0);

if (!$question_id || !$selected_option_id || !$attempt_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

try {
    // Verify the attempt belongs to this user
    $attempt = getRow(
        "SELECT id FROM quiz_attempts WHERE id = ? AND user_id = ? AND completed_at IS NULL",
        [$attempt_id, $user_id],
        'ii'
    );
    
    if (!$attempt) {
        echo json_encode(['success' => false, 'message' => 'Invalid attempt']);
        exit();
    }
    
    // Check if answer already exists
    $existing = getRow(
        "SELECT id FROM quiz_user_answers WHERE attempt_id = ? AND question_id = ?",
        [$attempt_id, $question_id],
        'ii'
    );
    
    if ($existing) {
        // Update existing answer
        executeQuery(
            "UPDATE quiz_user_answers SET selected_option_id = ?, updated_at = NOW() WHERE attempt_id = ? AND question_id = ?",
            [$selected_option_id, $attempt_id, $question_id],
            'iii'
        );
    } else {
        // Insert new answer
        executeQuery(
            "INSERT INTO quiz_user_answers (attempt_id, question_id, selected_option_id, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())",
            [$attempt_id, $question_id, $selected_option_id],
            'iii'
        );
    }
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>