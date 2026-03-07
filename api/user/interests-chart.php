<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$user_id = $_SESSION['user_id'];

try {
    // Get user's interests from their activity
    $interests = getRows(
        "SELECT category, COUNT(*) as count 
         FROM (
             SELECT category FROM user_history uh
             JOIN papers p ON uh.item_id = p.id
             WHERE uh.user_id = ? AND uh.action = 'view_paper' AND p.category IS NOT NULL
             UNION ALL
             SELECT category FROM quiz_results qr
             JOIN quizzes q ON qr.quiz_id = q.id
             WHERE qr.user_id = ? AND q.category IS NOT NULL
         ) as interests
         GROUP BY category
         ORDER BY count DESC
         LIMIT 5",
        [$user_id, $user_id],
        'ii'
    );
    
    if (empty($interests)) {
        // Default interests if no activity yet
        $labels = ['Science', 'Technology', 'Mathematics', 'Literature', 'History'];
        $values = [5, 5, 5, 5, 5];
    } else {
        $labels = [];
        $values = [];
        foreach ($interests as $interest) {
            $labels[] = $interest['category'];
            $values[] = $interest['count'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'values' => $values
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>