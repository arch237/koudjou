<?php
/**
 * Quizzes API Endpoints
 * Handles all quiz operations
 */

// Set headers first
header('Content-Type: application/json');

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', 0);
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server Error: ' . $errstr]);
    exit();
});

// Start session
session_start();

// Required files
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/auth.php';
require_once __DIR__ . '/../../functions/quizzes.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Constants
define('QUIZZES_PER_PAGE', 12);
define('MAX_TITLE_LENGTH', 200);
define('MAX_DESCRIPTION_LENGTH', 1000);
define('MIN_QUESTIONS', 1);
define('MAX_QUESTIONS', 50);
define('MIN_DURATION', 1); // minutes
define('MAX_DURATION', 180); // minutes
define('DIFFICULTY_LEVELS', ['beginner', 'intermediate', 'advanced']);
define('QUESTION_TYPES', ['multiple_choice', 'true_false', 'short_answer']);

/**
 * Send JSON response
 * 
 * @param int $statusCode HTTP status code
 * @param bool $success Success status
 * @param string $message Response message
 * @param array $data Additional data
 */
function sendResponse($statusCode, $success, $message, $data = []) {
    http_response_code($statusCode);
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ], $data));
    exit;
}

/**
 * Validate quiz data
 * 
 * @param array $data Quiz data
 * @return array Validation result
 */
function validateQuizData($data) {
    $errors = [];
    
    if (empty($data['title'])) {
        $errors[] = 'Quiz title is required.';
    } elseif (strlen($data['title']) > MAX_TITLE_LENGTH) {
        $errors[] = 'Quiz title must not exceed ' . MAX_TITLE_LENGTH . ' characters.';
    }
    
    if (empty($data['description'])) {
        $errors[] = 'Quiz description is required.';
    } elseif (strlen($data['description']) > MAX_DESCRIPTION_LENGTH) {
        $errors[] = 'Quiz description must not exceed ' . MAX_DESCRIPTION_LENGTH . ' characters.';
    }
    
    if (empty($data['category'])) {
        $errors[] = 'Category is required.';
    }
    
    if (!in_array($data['difficulty'] ?? '', DIFFICULTY_LEVELS)) {
        $errors[] = 'Valid difficulty level is required.';
    }
    
    $duration = (int)($data['duration'] ?? 0);
    if ($duration < MIN_DURATION || $duration > MAX_DURATION) {
        $errors[] = "Duration must be between $MIN_DURATION and $MAX_DURATION minutes.";
    }
    
    $passingScore = (int)($data['passing_score'] ?? 0);
    if ($passingScore < 0 || $passingScore > 100) {
        $errors[] = 'Passing score must be between 0 and 100.';
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Validate question data
 * 
 * @param array $data Question data
 * @return array Validation result
 */
function validateQuestionData($data) {
    $errors = [];
    
    if (empty($data['question_text'])) {
        $errors[] = 'Question text is required.';
    }
    
    if (!in_array($data['question_type'] ?? '', QUESTION_TYPES)) {
        $errors[] = 'Valid question type is required.';
    }
    
    $points = (int)($data['points'] ?? 0);
    if ($points < 1 || $points > 100) {
        $errors[] = 'Points must be between 1 and 100.';
    }
    
    // Validate options for multiple choice
    if ($data['question_type'] === 'multiple_choice') {
        if (empty($data['options']) || !is_array($data['options']) || count($data['options']) < 2) {
            $errors[] = 'Multiple choice questions must have at least 2 options.';
        }
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}

/**
 * Format time remaining
 * 
 * @param int $seconds Seconds remaining
 * @return string Formatted time
 */
function formatTimeRemaining($seconds) {
    if ($seconds < 60) {
        return $seconds . ' seconds';
    }
    
    $minutes = floor($seconds / 60);
    $remainingSeconds = $seconds % 60;
    
    if ($minutes < 60) {
        return $minutes . ' min ' . $remainingSeconds . ' sec';
    }
    
    $hours = floor($minutes / 60);
    $remainingMinutes = $minutes % 60;
    
    return $hours . ' hr ' . $remainingMinutes . ' min';
}

try {
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        sendResponse(401, false, 'You must be logged in to access quizzes.');
    }

    $userId = $_SESSION['user_id'];
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    // Rate limiting for quiz creation
    if ($method === 'POST' && in_array($action, ['create', 'add_question'])) {
        $rateLimitKey = "quiz_rate_limit_{$userId}";
        $rateLimitFile = sys_get_temp_dir() . '/' . $rateLimitKey;
        
        $lastAction = @filemtime($rateLimitFile);
        if ($lastAction && (time() - $lastAction) < 10) {
            sendResponse(429, false, 'Please wait a moment before performing another action.');
        }
        touch($rateLimitFile);
    }

    switch ($method) {
        case 'POST':
            // Handle POST requests
            switch ($action) {
                case 'create':
                    // Create new quiz
                    $data = [
                        'title' => trim($_POST['title'] ?? ''),
                        'description' => trim($_POST['description'] ?? ''),
                        'category' => trim($_POST['category'] ?? ''),
                        'difficulty' => trim($_POST['difficulty'] ?? 'intermediate'),
                        'duration' => (int)($_POST['duration'] ?? 30),
                        'passing_score' => (int)($_POST['passing_score'] ?? 70),
                        'status' => trim($_POST['status'] ?? 'draft'),
                        'is_public' => isset($_POST['is_public']) ? (int)$_POST['is_public'] : 1
                    ];
                    
                    // Validate quiz data
                    $validation = validateQuizData($data);
                    if (!$validation['valid']) {
                        sendResponse(400, false, implode(' ', $validation['errors']));
                    }
                    
                    // Sanitize content
                    $data['title'] = htmlspecialchars($data['title'], ENT_QUOTES, 'UTF-8');
                    $data['description'] = htmlspecialchars($data['description'], ENT_QUOTES, 'UTF-8');
                    
                    $result = createQuiz($userId, $data);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to create quiz.');
                    }
                    
                    error_log("New quiz created by user $userId: {$data['title']}");
                    sendResponse(201, true, 'Quiz created successfully!', [
                        'quiz_id' => $result['quiz_id']
                    ]);
                    break;
                    
                case 'add_question':
                    // Add question to quiz
                    $quizId = (int)($_POST['quiz_id'] ?? 0);
                    
                    if ($quizId <= 0) {
                        sendResponse(400, false, 'Invalid quiz ID.');
                    }
                    
                    $data = [
                        'question_text' => trim($_POST['question_text'] ?? ''),
                        'question_type' => trim($_POST['question_type'] ?? 'multiple_choice'),
                        'points' => (int)($_POST['points'] ?? 1),
                        'order_num' => (int)($_POST['order_num'] ?? 0),
                        'options' => isset($_POST['options']) ? json_decode($_POST['options'], true) : []
                    ];
                    
                    // Validate question data
                    $validation = validateQuestionData($data);
                    if (!$validation['valid']) {
                        sendResponse(400, false, implode(' ', $validation['errors']));
                    }
                    
                    // Sanitize question text
                    $data['question_text'] = htmlspecialchars($data['question_text'], ENT_QUOTES, 'UTF-8');
                    
                    $result = addQuizQuestion($quizId, $userId, $data);
                    
                    if (!$result['success']) {
                        sendResponse(403, false, $result['message'] ?? 'Failed to add question.');
                    }
                    
                    sendResponse(201, true, 'Question added successfully!', [
                        'question_id' => $result['question_id']
                    ]);
                    break;
                    
                case 'start':
                    // Start quiz attempt
                    $quizId = (int)($_POST['quiz_id'] ?? 0);
                    
                    if ($quizId <= 0) {
                        sendResponse(400, false, 'Invalid quiz ID.');
                    }
                    
                    $result = startQuizAttempt($quizId, $userId);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to start quiz.');
                    }
                    
                    sendResponse(200, true, 'Quiz started!', [
                        'attempt_id' => $result['attempt_id'],
                        'time_limit' => $result['time_limit'],
                        'time_remaining' => formatTimeRemaining($result['time_limit'] * 60),
                        'questions' => $result['questions'] ?? []
                    ]);
                    break;
                    
                case 'submit':
                    // Submit quiz answers
                    $attemptId = (int)($_POST['attempt_id'] ?? 0);
                    $answers = isset($_POST['answers']) ? json_decode($_POST['answers'], true) : [];
                    
                    if ($attemptId <= 0) {
                        sendResponse(400, false, 'Invalid attempt ID.');
                    }
                    
                    if (empty($answers)) {
                        sendResponse(400, false, 'No answers provided.');
                    }
                    
                    $result = submitQuizAnswers($attemptId, $userId, $answers);
                    
                    if (!$result['success']) {
                        sendResponse(400, false, $result['message'] ?? 'Failed to submit quiz.');
                    }
                    
                    sendResponse(200, true, 'Quiz submitted successfully!', [
                        'score' => $result['score'],
                        'percentage' => $result['percentage'],
                        'passed' => $result['passed'],
                        'correct_answers' => $result['correct_answers'],
                        'total_questions' => $result['total_questions'],
                        'time_taken' => formatTimeRemaining($result['time_taken']),
                        'feedback' => $result['feedback'] ?? null
                    ]);
                    break;
                    
                default:
                    sendResponse(400, false, 'Invalid action.');
            }
            break;
            
        case 'GET':
            // Handle GET requests
            switch ($action) {
                case 'get':
                    // Get single quiz
                    $quizId = (int)($_GET['id'] ?? 0);
                    
                    if ($quizId <= 0) {
                        sendResponse(400, false, 'Invalid quiz ID.');
                    }
                    
                    $quiz = getQuiz($quizId);
                    
                    if (!$quiz) {
                        sendResponse(404, false, 'Quiz not found.');
                    }
                    
                    // Check if user has permission to view
                    if ($quiz['status'] === 'draft' && $quiz['created_by'] != $userId && !isAdmin($userId)) {
                        sendResponse(403, false, 'You do not have permission to view this quiz.');
                    }
                    
                    $questions = getQuizQuestions($quizId);
                    
                    // Get options for each question
                    foreach ($questions as &$question) {
                        $question['options'] = getQuestionOptions($question['id']);
                        
                        // Hide correct answers if quiz hasn't been taken
                        if (!hasUserTakenQuiz($quizId, $userId)) {
                            unset($question['correct_answer']);
                        }
                    }
                    
                    // Get stats
                    $stats = getQuizStats($quizId);
                    
                    sendResponse(200, true, 'Quiz retrieved successfully.', [
                        'quiz' => $quiz,
                        'questions' => $questions,
                        'stats' => $stats,
                        'user_can_take' => canUserTakeQuiz($quizId, $userId),
                        'previous_attempts' => getUserQuizAttempts($quizId, $userId)
                    ]);
                    break;
                    
                case 'results':
                    // Get user's quiz results
                    $page = (int)($_GET['page'] ?? 1);
                    
                    $results = getUserQuizResults($userId, $page, QUIZZES_PER_PAGE);
                    
                    foreach ($results['results'] as &$result) {
                        $result['formatted_date'] = date('F j, Y', strtotime($result['completed_at']));
                        $result['time_ago'] = time_elapsed_string($result['completed_at']);
                        $result['status_badge'] = $result['passed'] ? 'success' : 'danger';
                    }
                    
                    sendResponse(200, true, 'Quiz results retrieved successfully.', [
                        'results' => $results['results'] ?? [],
                        'summary' => [
                            'total_attempts' => $results['total'] ?? 0,
                            'average_score' => $results['average_score'] ?? 0,
                            'quizzes_passed' => $results['passed'] ?? 0,
                            'total_time_spent' => formatTimeRemaining($results['total_time'] ?? 0)
                        ],
                        'pagination' => [
                            'current_page' => $page,
                            'per_page' => QUIZZES_PER_PAGE,
                            'total' => $results['total'] ?? 0,
                            'total_pages' => ceil(($results['total'] ?? 0) / QUIZZES_PER_PAGE)
                        ]
                    ]);
                    break;
                    
                default:
                    sendResponse(400, false, 'Invalid action.');
            }
            break;
            
        case 'PUT':
            // Handle PUT requests (update)
            $quizId = (int)($_GET['id'] ?? 0);
            
            if ($quizId <= 0) {
                sendResponse(400, false, 'Invalid quiz ID.');
            }
            
            // Get quiz to verify ownership
            $quiz = getQuiz($quizId);
            if (!$quiz) {
                sendResponse(404, false, 'Quiz not found.');
            }
            
            if ($quiz['user_id'] != $userId) {
                sendResponse(403, false, 'You do not have permission to update this quiz.');
            }
            
            // Parse form data
            parse_str(file_get_contents('php://input'), $data);
            
            $updateData = [
                'title' => trim($data['title'] ?? ''),
                'description' => trim($data['description'] ?? ''),
                'difficulty' => trim($data['difficulty'] ?? ''),
                'duration' => (int)($data['duration'] ?? 0)
            ];
            
            // Update quiz in database using helper function
            if (updateData('quizzes', $updateData, 'id = ? AND user_id = ?', [$quizId, $userId])) {
                sendResponse(200, true, 'Quiz updated successfully.');
            } else {
                sendResponse(400, false, 'Failed to update quiz.');
            }
            break;
            
        case 'DELETE':
            // Handle DELETE requests
            $quizId = (int)($_GET['id'] ?? 0);
            
            if ($quizId <= 0) {
                sendResponse(400, false, 'Invalid quiz ID.');
            }
            
            // Get quiz to verify ownership
            $quiz = getQuiz($quizId);
            if (!$quiz) {
                sendResponse(404, false, 'Quiz not found.');
            }
            
            if ($quiz['user_id'] != $userId) {
                sendResponse(403, false, 'You do not have permission to delete this quiz.');
            }
            
            // Soft delete quiz
            if (updateData('quizzes', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ? AND user_id = ?', [$quizId, $userId])) {
                sendResponse(200, true, 'Quiz deleted successfully.');
            } else {
                sendResponse(400, false, 'Failed to delete quiz.');
            }
            break;
            
        default:
            sendResponse(405, false, 'Method not allowed.');
    }
    
} catch (PDOException $e) {
    error_log("Database error in quizzes API: " . $e->getMessage());
    sendResponse(500, false, 'A database error occurred. Please try again later.');
} catch (Exception $e) {
    error_log("General error in quizzes API: " . $e->getMessage());
    sendResponse(500, false, 'An unexpected error occurred. Please try again later.');
}

/**
 * Check if user is admin
 * 
 * @param int $userId User ID
 * @return bool True if admin
 */
function isAdmin($userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    return $user && $user['role'] === 'admin';
}

/**
 * Check if user has taken quiz
 * 
 * @param int $quizId Quiz ID
 * @param int $userId User ID
 * @return bool True if taken
 */
function hasUserTakenQuiz($quizId, $userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT 1 FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND completed_at IS NOT NULL");
    $stmt->execute([$quizId, $userId]);
    return $stmt->fetch() !== false;
}

/**
 * Check if user can take quiz
 * 
 * @param int $quizId Quiz ID
 * @param int $userId User ID
 * @return bool True if can take
 */
function canUserTakeQuiz($quizId, $userId) {
    global $pdo;
    
    // Check if user has exceeded max attempts
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as attempts, 
               MAX(completed_at) as last_attempt 
        FROM quiz_attempts 
        WHERE quiz_id = ? AND user_id = ?
    ");
    $stmt->execute([$quizId, $userId]);
    $data = $stmt->fetch();
    
    // Get quiz max attempts setting (default 3)
    $stmt = $pdo->prepare("SELECT max_attempts FROM quizzes WHERE id = ?");
    $stmt->execute([$quizId]);
    $quiz = $stmt->fetch();
    
    $maxAttempts = $quiz['max_attempts'] ?? 3;
    
    return $data['attempts'] < $maxAttempts;
}

/**
 * Get user's quiz attempts
 * 
 * @param int $quizId Quiz ID
 * @param int $userId User ID
 * @return array Attempts
 */
function getUserQuizAttempts($quizId, $userId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT id, score, passed, completed_at 
        FROM quiz_attempts 
        WHERE quiz_id = ? AND user_id = ? 
        ORDER BY completed_at DESC
    ");
    $stmt->execute([$quizId, $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get quiz statistics
 * 
 * @param int $quizId Quiz ID
 * @return array Stats
 */
function getQuizStats($quizId) {
    global $pdo;
    
    $stats = [
        'total_attempts' => 0,
        'average_score' => 0,
        'pass_rate' => 0
    ];
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as attempts,
               AVG(score) as avg_score,
               SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed_count
        FROM quiz_attempts 
        WHERE quiz_id = ?
    ");
    $stmt->execute([$quizId]);
    $data = $stmt->fetch();
    
    if ($data && $data['attempts'] > 0) {
        $stats['total_attempts'] = $data['attempts'];
        $stats['average_score'] = round($data['avg_score'], 1);
        $stats['pass_rate'] = round(($data['passed_count'] / $data['attempts']) * 100, 1);
    }
    
    return $stats;
}

/**
 * Format time elapsed
 * 
 * @param string $datetime Timestamp
 * @return string Formatted time
 */
function time_elapsed_string($datetime) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'just now';
}

// Handle get_questions action
if ($_GET['action'] ?? '' === 'get_questions') {
    $quiz_id = intval($_GET['quiz_id'] ?? 0);
    
    if (!$quiz_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Quiz ID is required']);
        exit;
    }
    
    // Get questions with options
    $questions = getRows(
        "SELECT qq.id, qq.question_text, qq.question_type, qq.points 
         FROM quiz_questions qq 
         WHERE qq.quiz_id = ?
         ORDER BY qq.order_num ASC",
        [$quiz_id],
        ''
    );
    
    $questionsWithOptions = [];
    foreach ($questions as $question) {
        $options = getRows(
            "SELECT id, option_text, is_correct FROM quiz_options WHERE question_id = ? ORDER BY order_num",
            [$question['id']],
            ''
        );
        $question['options'] = $options;
        $questionsWithOptions[] = $question;
    }
    
    echo json_encode(['success' => true, 'questions' => $questionsWithOptions]);
    exit;
}
?>
