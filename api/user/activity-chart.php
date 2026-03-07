<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$user_id = $_SESSION['user_id'];
$days = isset($_GET['days']) ? intval($_GET['days']) : 7;

try {
    $labels = [];
    $papers = [];
    $quizzes = [];
    $forum = [];
    
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('M d', strtotime($date));
        
        // Papers read on this day
        $paperCount = getRow(
            "SELECT COUNT(*) as count FROM user_history 
             WHERE user_id = ? AND action = 'view_paper' 
             AND DATE(created_at) = ?",
            [$user_id, $date],
            'is'
        )['count'] ?? 0;
        $papers[] = $paperCount;
        
        // Quizzes taken on this day
        $quizCount = getRow(
            "SELECT COUNT(*) as count FROM quiz_results 
             WHERE user_id = ? AND completed_at IS NOT NULL 
             AND DATE(completed_at) = ?",
            [$user_id, $date],
            'is'
        )['count'] ?? 0;
        $quizzes[] = $quizCount;
        
        // Forum posts on this day
        $forumCount = getRow(
            "SELECT COUNT(*) as count FROM forum_discussions 
             WHERE user_id = ? AND deleted_at IS NULL 
             AND DATE(created_at) = ?",
            [$user_id, $date],
            'is'
        )['count'] ?? 0;
        $forum[] = $forumCount;
    }
    
    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'papers' => $papers,
        'quizzes' => $quizzes,
        'forum' => $forum
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>