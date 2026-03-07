<?php
/**
 * Save Quiz with AI-Generated Questions
 * POST /admin/academic/quizzes/save-quiz.php
 */

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../../config/database.php';

try {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $difficulty = $_POST['difficulty'] ?? 'intermediate';
    $duration = intval($_POST['duration'] ?? 30);
    $passing_score = intval($_POST['passing_score'] ?? 70);
    $status = $_POST['status'] ?? 'draft';
    $questions_json = $_POST['questions'] ?? '[]';
    
    $questions = json_decode($questions_json, true);
    
    // Validate
    if (empty($title) || strlen($title) < 5) {
        throw new Exception('Quiz title must be at least 5 characters');
    }
    
    if (!in_array($difficulty, ['beginner', 'intermediate', 'advanced'])) {
        throw new Exception('Invalid difficulty level');
    }
    
    if ($duration < 1 || $duration > 480) {
        throw new Exception('Duration must be between 1 and 480 minutes');
    }
    
    if ($passing_score < 0 || $passing_score > 100) {
        throw new Exception('Passing score must be between 0 and 100');
    }
    
    if (!in_array($status, ['draft', 'published'])) {
        throw new Exception('Invalid status');
    }
    
    if (!is_array($questions) || count($questions) === 0) {
        throw new Exception('No questions provided');
    }
    
    if (count($questions) > 100) {
        throw new Exception('Maximum 100 questions allowed per quiz');
    }
    
    // Validate each question - handle both AI format and manual format
    foreach ($questions as $q) {
        // Get question text from either format
        $q_text = empty($q['question']) ? ($q['question_text'] ?? '') : $q['question'];
        if (empty($q_text) || strlen($q_text) < 5) {
            throw new Exception('Each question must be at least 5 characters');
        }
        
        // Validate AI format (correct_answer + incorrect_options)
        if (isset($q['correct_answer']) && isset($q['incorrect_options'])) {
            if (!is_array($q['incorrect_options']) || count($q['incorrect_options']) < 2) {
                throw new Exception('Each question must have at least 3 total options');
            }
        }
        // Validate manual format (options array)
        elseif (isset($q['options']) && is_array($q['options'])) {
            if (count($q['options']) < 2) {
                throw new Exception('Each question must have at least 2 options');
            }
            
            // Check that at least one option is marked as correct
            $hasCorrect = false;
            foreach ($q['options'] as $opt) {
                if ($opt['is_correct'] ?? false) {
                    $hasCorrect = true;
                    break;
                }
            }
            
            if (!$hasCorrect) {
                throw new Exception('Each question must have at least one correct answer');
            }
        } else {
            throw new Exception('Question must have options in valid format (AI or manual)');
        }
    }
    
    // Start transaction
    mysqli_begin_transaction($connection);
    
    try {
        // Create quiz with AI generation flag
        $quiz_id = insertAndGetId(
            "INSERT INTO quizzes (user_id, title, description, category, difficulty, duration, passing_score, status, is_ai_generated, total_questions)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$_SESSION['user_id'], $title, $description, $category, $difficulty, $duration, $passing_score, $status, 1, count($questions)],
            'issssiisii'
        );
        
        if (!$quiz_id) {
            throw new Exception('Failed to create quiz');
        }
        
        // Add questions - handle both AI format and manual format
        $order_num = 1;
        foreach ($questions as $q) {
            // Get question text from either format
            $question_text = empty($q['question']) ? ($q['question_text'] ?? '') : $q['question'];
            
            $question_id = insertAndGetId(
                "INSERT INTO quiz_questions (quiz_id, question_text, question_type, points, order_num)
                 VALUES (?, ?, ?, ?, ?)",
                [$quiz_id, $question_text, 'multiple_choice', $q['points'] ?? 1, $order_num],
                'issii'
            );
            
            if (!$question_id) {
                throw new Exception('Failed to add question');
            }
            
            // Add options - handle both AI format and manual format
            $option_order = 1;
            
            // Format 1: AI response with correct_answer and incorrect_options
            if (isset($q['correct_answer']) && isset($q['incorrect_options'])) {
                // Add correct answer
                $inserted = executeStatement(
                    "INSERT INTO quiz_options (question_id, option_text, is_correct, order_num)
                     VALUES (?, ?, ?, ?)",
                    [$question_id, $q['correct_answer'], 1, $option_order],
                    'isii'
                );
                if (!$inserted) {
                    throw new Exception('Failed to add correct option');
                }
                $option_order++;
                
                // Add incorrect answers
                foreach ((array)$q['incorrect_options'] as $opt) {
                    $inserted = executeStatement(
                        "INSERT INTO quiz_options (question_id, option_text, is_correct, order_num)
                         VALUES (?, ?, ?, ?)",
                        [$question_id, $opt, 0, $option_order],
                        'isii'
                    );
                    if (!$inserted) {
                        throw new Exception('Failed to add incorrect option');
                    }
                    $option_order++;
                }
            }
            // Format 2: Manual input with options array
            elseif (isset($q['options']) && is_array($q['options'])) {
                foreach ($q['options'] as $opt) {
                    $inserted = executeStatement(
                        "INSERT INTO quiz_options (question_id, option_text, is_correct, order_num)
                         VALUES (?, ?, ?, ?)",
                        [$question_id, $opt['text'], $opt['is_correct'] ? 1 : 0, $option_order],
                        'isii'
                    );
                    if (!$inserted) {
                        throw new Exception('Failed to add option');
                    }
                    $option_order++;
                }
            }
            
            $order_num++;
        }
        
        // Commit transaction
        mysqli_commit($connection);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'quiz_id' => $quiz_id,
                'questions_count' => count($questions),
                'redirect' => 'index.php'
            ],
            'message' => 'Quiz created successfully with ' . count($questions) . ' questions'
        ]);
        
    } catch (Exception $e) {
        mysqli_rollback($connection);
        throw $e;
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
