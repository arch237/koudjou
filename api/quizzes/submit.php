<?php
// api/quizzes/submit.php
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
$quiz_id = intval($data['quiz_id'] ?? 0);
$answers = $data['answers'] ?? [];

if (!$attempt_id || !$quiz_id) {
    echo json_encode(['error' => 'Invalid submission data']);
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

// Get quiz details
$quiz = getRow(
    "SELECT * FROM quizzes WHERE id = ? AND deleted_at IS NULL",
    [$quiz_id],
    'i'
);

if (!$quiz) {
    echo json_encode(['error' => 'Quiz not found']);
    exit();
}

// Get all questions with correct answers
$questions = getRows(
    "SELECT q.*, 
            (SELECT GROUP_CONCAT(id) FROM quiz_options WHERE question_id = q.id AND is_correct = 1) as correct_options
     FROM quiz_questions q 
     WHERE q.quiz_id = ?",
    [$quiz_id],
    'i'
);

// Calculate score
$total_points = 0;
$earned_points = 0;

foreach ($questions as $question) {
    $points = intval($question['points'] ?? 1);
    $total_points += $points;
    
    $user_answer = $answers[$question['id']] ?? null;
    
    if ($user_answer) {
        if ($question['question_type'] === 'multiple_choice') {
            $correct_options = explode(',', $question['correct_options'] ?? '');
            if (in_array($user_answer, $correct_options)) {
                $earned_points += $points;
            }
        } elseif ($question['question_type'] === 'true_false') {
            if (strtolower($user_answer) === strtolower($question['correct_answer'] ?? '')) {
                $earned_points += $points;
            }
        } elseif ($question['question_type'] === 'short_answer') {
            if (strtolower(trim($user_answer)) === strtolower(trim($question['correct_answer'] ?? ''))) {
                $earned_points += $points;
            }
        }
    }
}

$percentage = $total_points > 0 ? round(($earned_points / $total_points) * 100, 2) : 0;
$passed = $percentage >= intval($quiz['passing_score'] ?? 70);

// Update attempt with final score
executeStatement(
    "UPDATE quiz_attempts 
     SET score = ?, percentage = ?, passed = ?, completed_at = NOW(), status = 'completed' 
     WHERE id = ?",
    [$earned_points, $percentage, $passed ? 1 : 0, $attempt_id],
    'ddii'
);

echo json_encode([
    'success' => true,
    'data' => [
        'attempt_id' => $attempt_id,
        'score' => $earned_points,
        'total_points' => $total_points,
        'percentage' => $percentage,
        'passed' => $passed
    ]
]);
?>