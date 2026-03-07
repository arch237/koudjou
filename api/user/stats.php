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
    // Papers read
    $papersRead = getRow(
        "SELECT COUNT(*) as count FROM user_history WHERE user_id = ? AND action = 'view_paper'",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    // Quizzes taken
    $quizzesTaken = getRow(
        "SELECT COUNT(*) as count FROM quiz_results WHERE user_id = ? AND completed_at IS NOT NULL",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    // Forum posts
    $forumPosts = getRow(
        "SELECT COUNT(*) as count FROM forum_discussions WHERE user_id = ? AND deleted_at IS NULL",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    // Calculate trends (compare with last month)
    $lastMonthPapers = getRow(
        "SELECT COUNT(*) as count FROM user_history 
         WHERE user_id = ? AND action = 'view_paper' 
         AND created_at BETWEEN DATE_SUB(NOW(), INTERVAL 60 DAY) AND DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $thisMonthPapers = getRow(
        "SELECT COUNT(*) as count FROM user_history 
         WHERE user_id = ? AND action = 'view_paper' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $paperTrend = $lastMonthPapers > 0 ? round((($thisMonthPapers - $lastMonthPapers) / $lastMonthPapers) * 100, 1) : 0;
    
    $lastMonthQuizzes = getRow(
        "SELECT COUNT(*) as count FROM quiz_results 
         WHERE user_id = ? AND completed_at IS NOT NULL 
         AND completed_at BETWEEN DATE_SUB(NOW(), INTERVAL 60 DAY) AND DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $thisMonthQuizzes = getRow(
        "SELECT COUNT(*) as count FROM quiz_results 
         WHERE user_id = ? AND completed_at IS NOT NULL 
         AND completed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $quizTrend = $lastMonthQuizzes > 0 ? round((($thisMonthQuizzes - $lastMonthQuizzes) / $lastMonthQuizzes) * 100, 1) : 0;
    
    $lastMonthForum = getRow(
        "SELECT COUNT(*) as count FROM forum_discussions 
         WHERE user_id = ? AND deleted_at IS NULL 
         AND created_at BETWEEN DATE_SUB(NOW(), INTERVAL 60 DAY) AND DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $thisMonthForum = getRow(
        "SELECT COUNT(*) as count FROM forum_discussions 
         WHERE user_id = ? AND deleted_at IS NULL 
         AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $forumTrend = $lastMonthForum > 0 ? round((($thisMonthForum - $lastMonthForum) / $lastMonthForum) * 100, 1) : 0;
    
    echo json_encode([
        'success' => true,
        'data' => [
            'papersRead' => $papersRead,
            'quizzesTaken' => $quizzesTaken,
            'forumPosts' => $forumPosts,
            'achievements' => 0,
            'papersTrend' => ($paperTrend > 0 ? '+' : '') . $paperTrend . '%',
            'quizzesTrend' => ($quizTrend > 0 ? '+' : '') . $quizTrend . '%',
            'forumTrend' => ($forumTrend > 0 ? '+' : '') . $forumTrend . '%',
            'achievementsTrend' => '+0%'
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>