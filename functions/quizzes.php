<?php
/**
 * Quiz Management Functions
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Create a new quiz
 */
function createQuiz($userId, $data) {
    if (empty($data['title'])) {
        return ['success' => false, 'message' => 'Quiz title is required'];
    }
    
    $quizData = [
        'user_id' => $userId,
        'title' => $data['title'],
        'description' => $data['description'] ?? '',
        'category' => $data['category'] ?? '',
        'difficulty' => $data['difficulty'] ?? 'intermediate',
        'duration' => $data['duration'] ?? 30,
        'passing_score' => $data['passing_score'] ?? 70,
        'status' => $data['status'] ?? 'draft',
        'is_public' => $data['is_public'] ?? 1
    ];
    
    $quizId = insertData('quizzes', $quizData);
    
    if ($quizId) {
        logActivity($userId, 'quiz_created', "Quiz created: {$data['title']}", getClientIP());
        return ['success' => true, 'message' => 'Quiz created successfully', 'quiz_id' => $quizId];
    }
    
    return ['success' => false, 'message' => 'Failed to create quiz'];
}

/**
 * Get quiz by ID
 */
function getQuiz($quizId) {
    return getRow("SELECT * FROM quizzes WHERE id = ? AND deleted_at IS NULL", [$quizId], 'i');
}

/**
 * Get quiz questions
 */
function getQuizQuestions($quizId) {
    return getRows(
        "SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY order_num",
        [$quizId],
        'i'
    );
}

/**
 * Get question options
 */
function getQuestionOptions($questionId) {
    return getRows(
        "SELECT id, option_text, is_correct, order_num FROM quiz_options WHERE question_id = ? ORDER BY order_num",
        [$questionId],
        'i'
    );
}

/**
 * Add question to quiz
 */
function addQuizQuestion($quizId, $userId, $data) {
    $quiz = getQuiz($quizId);
    
    if (!$quiz || $quiz['user_id'] != $userId) {
        return ['success' => false, 'message' => 'Unauthorized'];
    }
    
    if (empty($data['question_text'])) {
        return ['success' => false, 'message' => 'Question text is required'];
    }
    
    $questionData = [
        'quiz_id' => $quizId,
        'question_text' => $data['question_text'],
        'question_type' => $data['question_type'] ?? 'multiple_choice',
        'points' => $data['points'] ?? 1,
        'order_num' => ($data['order_num'] ?? 0)
    ];
    
    $questionId = insertData('quiz_questions', $questionData);
    
    if ($questionId) {
        // Add options if provided
        if (isset($data['options']) && is_array($data['options'])) {
            foreach ($data['options'] as $index => $option) {
                $optionData = [
                    'question_id' => $questionId,
                    'option_text' => $option['text'],
                    'is_correct' => $option['is_correct'] ?? 0,
                    'order_num' => $index
                ];
                insertData('quiz_options', $optionData);
            }
        }
        
        // Update quiz question count
        updateData('quizzes', ['total_questions' => 'total_questions + 1'], 'id = ?', [$quizId]);
        
        return ['success' => true, 'message' => 'Question added successfully', 'question_id' => $questionId];
    }
    
    return ['success' => false, 'message' => 'Failed to add question'];
}

/**
 * Start quiz attempt
 */
function startQuizAttempt($quizId, $userId) {
    $quiz = getQuiz($quizId);
    
    if (!$quiz) {
        return ['success' => false, 'message' => 'Quiz not found'];
    }
    
    $attemptData = [
        'user_id' => $userId,
        'quiz_id' => $quizId,
        'status' => 'in_progress',
        'started_at' => date('Y-m-d H:i:s')
    ];
    
    $attemptId = insertData('quiz_attempts', $attemptData);
    
    if ($attemptId) {
        return ['success' => true, 'message' => 'Quiz started', 'attempt_id' => $attemptId];
    }
    
    return ['success' => false, 'message' => 'Failed to start quiz'];
}

/**
 * Submit quiz answers
 */
function submitQuizAnswers($attemptId, $userId, $answers) {
    $attempt = getRow("SELECT * FROM quiz_attempts WHERE id = ? AND user_id = ?", [$attemptId, $userId], 'ii');
    
    if (!$attempt) {
        return ['success' => false, 'message' => 'Attempt not found'];
    }
    
    $quiz = getQuiz($attempt['quiz_id']);
    $questions = getQuizQuestions($attempt['quiz_id']);
    
    $score = 0;
    $totalPoints = 0;
    
    foreach ($questions as $question) {
        $totalPoints += $question['points'];
        $options = getQuestionOptions($question['id']);
        
        $userAnswer = $answers[$question['id']] ?? null;
        
        // Check if answer is correct
        foreach ($options as $option) {
            if ($option['id'] == $userAnswer && $option['is_correct']) {
                $score += $question['points'];
                break;
            }
        }
    }
    
    $percentage = ($totalPoints > 0) ? ($score / $totalPoints) * 100 : 0;
    $passed = $percentage >= $quiz['passing_score'];
    
    // Update attempt
    updateData('quiz_attempts', [
        'score' => $score,
        'percentage' => $percentage,
        'status' => 'completed',
        'completed_at' => date('Y-m-d H:i:s')
    ], 'id = ?', [$attemptId]);
    
    // Award achievement if applicable
    checkQuizAchievements($userId);
    
    return [
        'success' => true,
        'message' => 'Quiz completed',
        'score' => $score,
        'total' => $totalPoints,
        'percentage' => round($percentage, 2),
        'passed' => $passed
    ];
}

/**
 * Get user quiz results
 */
function getUserQuizResults($userId, $page = 1, $limit = 10) {
    $offset = ($page - 1) * $limit;
    
    $results = getRows(
        "SELECT qa.*, q.title, q.total_questions 
         FROM quiz_attempts qa 
         JOIN quizzes q ON qa.quiz_id = q.id 
         WHERE qa.user_id = ? AND qa.status = 'completed' 
         ORDER BY qa.completed_at DESC 
         LIMIT ? OFFSET ?",
        [$userId, $limit, $offset],
        'iii'
    );
    
    $total = getRow(
        "SELECT COUNT(*) as count FROM quiz_attempts WHERE user_id = ? AND status = 'completed'",
        [$userId],
        'i'
    );
    
    return [
        'results' => $results,
        'total' => $total['count'] ?? 0,
        'page' => $page,
        'limit' => $limit
    ];
}

/**
 * Check quiz achievements
 */
function checkQuizAchievements($userId) {
    // Check if user completed 10 quizzes
    $completedCount = getRow(
        "SELECT COUNT(*) as count FROM quiz_attempts WHERE user_id = ? AND status = 'completed'",
        [$userId],
        'i'
    );
    
    if ($completedCount['count'] >= 10) {
        $achievement = getRow("SELECT id FROM achievements WHERE criteria = 'completed_10_quizzes'", [], '');
        
        if ($achievement) {
            $existing = getRow(
                "SELECT id FROM user_achievements WHERE user_id = ? AND achievement_id = ?",
                [$userId, $achievement['id']],
                'ii'
            );
            
            if (!$existing) {
                insertData('user_achievements', [
                    'user_id' => $userId,
                    'achievement_id' => $achievement['id']
                ]);
            }
        }
    }
}

require_once __DIR__ . '/auth.php';
?>
