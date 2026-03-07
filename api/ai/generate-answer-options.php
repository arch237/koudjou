<?php
/**
 * API Endpoint for AI Answer Options Generation
 * POST /api/ai/generate-answer-options.php
 */

session_start();
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/ai.php';
require_once __DIR__ . '/../../functions/ai_quiz_helper.php';

try {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    
    $question = trim($data['question'] ?? '');
    $correct_answer = trim($data['correct_answer'] ?? '');
    $total_options = intval($data['total_options'] ?? 4);
    
    // Validate inputs
    if (empty($question) || strlen($question) < 5) {
        throw new Exception('Question must be at least 5 characters');
    }
    
    if (empty($correct_answer) || strlen($correct_answer) < 2) {
        throw new Exception('Correct answer must be provided');
    }
    
    if ($total_options < 3 || $total_options > 5) {
        throw new Exception('Total options must be between 3 and 5');
    }
    
    // Generate answer options
    $ai = new AIQuizHelper();
    $options = $ai->generateAnswerOptions($question, $correct_answer, $total_options);
    
    if (empty($options)) {
        throw new Exception('Failed to generate options');
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'question' => $question,
            'options' => $options,
            'count' => count($options)
        ],
        'message' => 'Options generated successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
