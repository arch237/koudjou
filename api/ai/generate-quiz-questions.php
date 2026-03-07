<?php
/**
 * API Endpoint for AI Quiz Question Generation
 * POST /api/ai/generate-quiz-questions.php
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
    // Get POST data
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    
    $topic = trim($data['topic'] ?? '');
    $count = intval($data['count'] ?? 5);
    $difficulty = $data['difficulty'] ?? 'intermediate';
    
    // Validate inputs
    if (empty($topic) || strlen($topic) < 3) {
        throw new Exception('Topic must be at least 3 characters long');
    }
    
    if (strlen($topic) > 500) {
        throw new Exception('Topic must not exceed 500 characters');
    }
    
    if ($count < 1 || $count > 10) {
        throw new Exception('Question count must be between 1 and 10');
    }
    
    if (!in_array($difficulty, ['beginner', 'intermediate', 'advanced'])) {
        throw new Exception('Invalid difficulty level');
    }
    
    // Generate questions
    $ai = new AIQuizHelper();
    $questions = $ai->generateQuestions($topic, $count, $difficulty);
    
    if (empty($questions)) {
        throw new Exception('Failed to generate questions. Please try again.');
    }
    
    // Build response with formatted questions and options
    $formatted_questions = [];
    
    foreach ($questions as $q) {
        // Shuffle incorrect options with correct answer
        $options = array_merge(
            [$q['correct_answer']],
            $q['incorrect_options']
        );
        shuffle($options);
        
        // Get correct option position
        $correct_position = array_search($q['correct_answer'], $options);
        
        // Format options for API
        $formatted_options = [];
        foreach ($options as $idx => $option_text) {
            $formatted_options[] = [
                'text' => $option_text,
                'is_correct' => ($idx === $correct_position)
            ];
        }
        
        $formatted_questions[] = [
            'question' => $q['question'],
            'options' => $formatted_options,
            'explanation' => $q['explanation'] ?? '',
            'difficulty' => $difficulty
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'topic' => $topic,
            'difficulty' => $difficulty,
            'count' => count($formatted_questions),
            'questions' => $formatted_questions
        ],
        'message' => 'Questions generated successfully'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
