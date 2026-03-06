<?php
// api/quizzes/save-answer.php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

$attempt_id = intval($data['attempt_id'] ?? 0);
$question_id = intval($data['question_id'] ?? 0);
$answer = $data['answer'] ?? '';

if (!$attempt_id || !$question_id) {
    echo json_encode(['error' => 'Invalid data']);
    exit();
}

// Verify attempt belongs to user and is not completed
$attempt = getRow(
    "SELECT id FROM quiz_attempts WHERE id = ? AND user_id = ? AND completed_at IS NULL",
    [$attempt_id, $user_id],
    'ii'
);

if (!$attempt) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid attempt']);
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
    executeStatement(
        "UPDATE quiz_user_answers SET answer = ? WHERE attempt_id = ? AND question_id = ?",
        [$answer, $attempt_id, $question_id],
        'sii'
    );
} else {
    // Insert new answer
    insertAndGetId(
        "INSERT INTO quiz_user_answers (attempt_id, question_id, answer) VALUES (?, ?, ?)",
        [$attempt_id, $question_id, $answer],
        'iis'
    );
}

echo json_encode(['success' => true]);
?>