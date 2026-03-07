<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$user_id = $_SESSION['user_id'];
$quiz_id = intval($_POST['quiz_id'] ?? 0);
$attempt_id = intval($_POST['attempt_id'] ?? 0);

if (!$quiz_id || !$attempt_id) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

try {
    // Verify the attempt belongs to this user and get the quiz passing score
    $attempt = getRow(
        "SELECT qa.* FROM quiz_attempts qa WHERE qa.id = ? AND qa.user_id = ? AND qa.status = 'in_progress'",
        [$attempt_id, $user_id],
        'ii'
    );
    
    if (!$attempt) {
        echo json_encode(['success' => false, 'message' => 'Invalid attempt']);
        exit();
    }
    
    // Get quiz passing score
    $quiz = getRow(
        "SELECT passing_score FROM quizzes WHERE id = ?",
        [$quiz_id],
        'i'
    );
    
    if (!$quiz) {
        echo json_encode(['success' => false, 'message' => 'Quiz not found']);
        exit();
    }
    
    $passing_score = $quiz['passing_score'] ?? 70;
    
    // Get all questions for this quiz
    $questions = getRows(
        "SELECT id FROM quiz_questions WHERE quiz_id = ? AND deleted_at IS NULL",
        [$quiz_id],
        'i'
    );
    
    $total_questions = count($questions);
    $correct_answers = 0;
    
    // Calculate score based on selected answers
    foreach ($questions as $question) {
        $user_answer = getRow(
            "SELECT selected_option_id FROM quiz_user_answers WHERE attempt_id = ? AND question_id = ?",
            [$attempt_id, $question['id']],
            'ii'
        );
        
        if ($user_answer) {
            // Check if the selected option is correct
            $correct_option = getRow(
                "SELECT id FROM quiz_options WHERE id = ? AND is_correct = 1",
                [$user_answer['selected_option_id']],
                'i'
            );
            
            if ($correct_option) {
                $correct_answers++;
                // Mark answer as correct in database
                executeQuery(
                    "UPDATE quiz_user_answers SET is_correct = 1, points_earned = 1 WHERE attempt_id = ? AND question_id = ?",
                    [$attempt_id, $question['id']],
                    'ii'
                );
            } else {
                // Mark answer as incorrect
                executeQuery(
                    "UPDATE quiz_user_answers SET is_correct = 0, points_earned = 0 WHERE attempt_id = ? AND question_id = ?",
                    [$attempt_id, $question['id']],
                    'ii'
                );
            }
        }
    }
    
    $percentage = $total_questions > 0 ? round(($correct_answers / $total_questions) * 100, 2) : 0;
    $passed = $percentage >= $passing_score ? 1 : 0;
    
    // Update attempt with results
    executeQuery(
        "UPDATE quiz_attempts SET completed_at = NOW(), score = ?, percentage = ?, passed = ?, status = 'completed' WHERE id = ?",
        [$correct_answers, $percentage, $passed, $attempt_id],
        'idii'
    );
    
    echo json_encode([
        'success' => true,
        'attempt_id' => $attempt_id,
        'score' => $correct_answers,
        'percentage' => $percentage,
        'passed' => $passed,
        'total' => $total_questions,
        'passing_score' => $passing_score
    ]);
} catch (Exception $e) {
    error_log('Submit quiz error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>