<?php
/**
 * Save or Update Quiz and Questions
 */

// Set JSON header and error handling
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server Error: ' . $errstr]);
    exit();
});

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../functions/quizzes.php';

$action = $_GET['action'] ?? 'save_quiz';

// Handle question saving
if ($action === 'save_question') {
    $quiz_id = intval($_POST['quiz_id'] ?? 0);
    $id = $_POST['id'] ?? null;
    $question_text = trim($_POST['question_text'] ?? '');
    $question_type = $_POST['question_type'] ?? 'multiple_choice';
    $points = intval($_POST['points'] ?? 1);
    $options = json_decode($_POST['options'] ?? '[]', true) ?? [];

    if (empty($question_text) || !$quiz_id) {
        echo json_encode(['success' => false, 'message' => 'Question text and quiz ID are required']);
        exit();
    }

    try {
        // For multiple choice or true/false, we need options
        if (($question_type === 'multiple_choice' || $question_type === 'true_false') && empty($options)) {
            echo json_encode(['success' => false, 'message' => 'Options are required for ' . $question_type]);
            exit();
        }

        if ($id) {
            // Update existing question
            $updateData = [
                'question_text' => $question_text,
                'question_type' => $question_type,
                'points' => $points,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            updateData('quiz_questions', $updateData, 'id = ?', [$id]);

            // Delete old options and add new ones
            deleteData('quiz_options', 'question_id = ?', [$id]);
            
            foreach ($options as $idx => $option) {
                if (!empty($option['text'])) {
                    insertData('quiz_options', [
                        'question_id' => $id,
                        'option_text' => $option['text'],
                        'is_correct' => isset($option['is_correct']) ? intval($option['is_correct']) : 0,
                        'order_num' => $idx + 1,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }

            echo json_encode(['success' => true, 'message' => 'Question updated successfully', 'id' => $id]);
        } else {
            // Create new question
            $questionData = [
                'quiz_id' => $quiz_id,
                'question_text' => $question_text,
                'question_type' => $question_type,
                'points' => $points,
                'order_num' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $questionId = insertData('quiz_questions', $questionData);
            
            if ($questionId) {
                // Add options for this question
                foreach ($options as $idx => $option) {
                    if (!empty($option['text'])) {
                        insertData('quiz_options', [
                            'question_id' => $questionId,
                            'option_text' => $option['text'],
                            'is_correct' => isset($option['is_correct']) ? intval($option['is_correct']) : 0,
                            'order_num' => $idx + 1,
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                }

                // Update quiz total_questions
                $quiz = getRow(
                    "SELECT COUNT(id) as count FROM quiz_questions WHERE quiz_id = ?",
                    [$quiz_id],
                    ''
                );
                $total = is_array($quiz) ? ($quiz['count'] ?? 0) : 0;
                updateData('quizzes', ['total_questions' => $total], 'id = ?', [$quiz_id]);

                echo json_encode(['success' => true, 'message' => 'Question created successfully', 'id' => $questionId]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create question']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// Handle quiz saving (default action)
$id = $_POST['id'] ?? null;
$title = trim($_POST['title'] ?? '');
$description = $_POST['description'] ?? '';
$category = $_POST['category'] ?? '';
$difficulty = $_POST['difficulty'] ?? 'intermediate';
$duration = intval($_POST['duration'] ?? 0);
$passing_score = intval($_POST['passing_score'] ?? 70);
$is_public = isset($_POST['is_public']) ? 1 : 0;
$status = $_POST['status'] ?? 'draft';

// Allow empty title only for status-only updates
if (!$id && empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Quiz title is required']);
    exit();
}

try {
    if ($id) {
        // Handle status-only updates (e.g., publishing a quiz)
        if (empty($title) && !empty($status)) {
            $updateData = [
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s')
            ];
        } else {
            // Full update - require title
            if (empty($title)) {
                echo json_encode(['success' => false, 'message' => 'Quiz title is required']);
                exit();
            }

            // Update existing quiz
            $updateData = [
                'title' => $title,
                'description' => $description,
                'category' => $category,
                'difficulty' => $difficulty,
                'duration' => $duration,
                'passing_score' => $passing_score,
                'is_public' => $is_public,
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s')
            ];
        }
        
        $result = updateData('quizzes', $updateData, 'id = ?', [$id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Quiz updated successfully', 'id' => $id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update quiz']);
        }
    } else {
        // Create new quiz - require title
        if (empty($title)) {
            echo json_encode(['success' => false, 'message' => 'Quiz title is required']);
            exit();
        }

        // Create new quiz
        $quizData = [
            'user_id' => $_SESSION['user_id'],
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'difficulty' => $difficulty,
            'duration' => $duration,
            'passing_score' => $passing_score,
            'is_public' => $is_public,
            'status' => $status,
            'total_questions' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $quizId = insertData('quizzes', $quizData);
        
        if ($quizId) {
            echo json_encode(['success' => true, 'message' => 'Quiz created successfully', 'id' => $quizId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create quiz']);
        }
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
