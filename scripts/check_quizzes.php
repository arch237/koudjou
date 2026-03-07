<?php
require __DIR__ . '/../config/database.php';

// Check quiz statistics
$result = $connection->query("
    SELECT 
        COUNT(DISTINCT q.id) as total_quizzes,
        COUNT(DISTINCT qq.id) as total_questions,
        COUNT(DISTINCT qo.id) as total_options,
        GROUP_CONCAT(DISTINCT q.category SEPARATOR ', ') as categories
    FROM quizzes q
    LEFT JOIN quiz_questions qq ON q.id = qq.quiz_id
    LEFT JOIN quiz_options qo ON qq.id = qo.question_id
    WHERE q.user_id = 1
");

if ($result) {
    $stats = $result->fetch_assoc();
    echo "=== Quiz Database Statistics ===\n";
    echo "Total Quizzes: " . $stats['total_quizzes'] . "\n";
    echo "Total Questions: " . $stats['total_questions'] . "\n";
    echo "Total Options: " . $stats['total_options'] . "\n";
    echo "\nCategories:\n";
    $categories = explode(', ', $stats['categories']);
    foreach ($categories as $idx => $cat) {
        echo ($idx + 1) . ". " . $cat . "\n";
    }
    
    echo "\n=== Quiz Breakdown ===\n";
    $quizzes = getRows("
        SELECT id, title, category, difficulty, total_questions, created_at
        FROM quizzes
        WHERE user_id = 1
        ORDER BY category, created_at
    ", [], '');
    
    $current_cat = '';
    foreach ($quizzes as $q) {
        if ($q['category'] !== $current_cat) {
            echo "\n{$q['category']}:\n";
            $current_cat = $q['category'];
        }
        echo "  • {$q['title']} ({$q['difficulty']}) - {$q['total_questions']} questions\n";
    }
    
    echo "\n✅ All quizzes loaded successfully!\n";
} else {
    echo "Error fetching statistics\n";
}
?>
