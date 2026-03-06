<?php
/**
 * Delete Quiz or Question
 */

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

$action = $_GET['action'] ?? 'delete_quiz';

// Handle question deletion
if ($action === 'delete_question') {
    $id = intval($_POST['id'] ?? 0);
    
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Question ID is required']);
        exit();
    }

    try {
        // Get quiz_id before deleting question
        $question = getRow("SELECT quiz_id FROM quiz_questions WHERE id = ?", [$id], '');
        $quiz_id = $question ? $question['quiz_id'] : 0;
        
        // Delete question (hard delete since no deleted_at column)
        deleteData('quiz_questions', 'id = ?', [$id]);
        
        if ($quiz_id) {
            // Update quiz total_questions count
            $count = getRow(
                "SELECT COUNT(id) as count FROM quiz_questions WHERE quiz_id = ?",
                [$quiz_id],
                ''
            );
            $total = is_array($count) ? ($count['count'] ?? 0) : 0;
            updateData('quizzes', ['total_questions' => $total], 'id = ?', [$quiz_id]);
            
            echo json_encode(['success' => true, 'message' => 'Question deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete question']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit();
}

// Handle quiz deletion (default action)
$id = intval($_POST['id'] ?? 0);

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Quiz ID is required']);
    exit();
}

try {
    // Soft delete by setting deleted_at
    $result = updateData('quizzes', ['deleted_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Quiz deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to delete quiz']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
