<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

try {
    // Get current counts
    $totalUsers = getRow("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
    $totalPapers = getRow("SELECT COUNT(*) as count FROM papers WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
    $totalQuizzes = getRow("SELECT COUNT(*) as count FROM quizzes WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
    $activePapers = getRow("SELECT COUNT(*) as count FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0;
    
    // Get last week's counts for trends
    $lastWeekUsers = getRow("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY) AND deleted_at IS NULL", [], '')['count'] ?? 0;
    $thisWeekUsers = getRow("SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND deleted_at IS NULL", [], '')['count'] ?? 0;
    
    $lastWeekPapers = getRow("SELECT COUNT(*) as count FROM papers WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY) AND deleted_at IS NULL", [], '')['count'] ?? 0;
    $thisWeekPapers = getRow("SELECT COUNT(*) as count FROM papers WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND deleted_at IS NULL", [], '')['count'] ?? 0;
    
    $lastWeekQuizzes = getRow("SELECT COUNT(*) as count FROM quizzes WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY) AND deleted_at IS NULL", [], '')['count'] ?? 0;
    $thisWeekQuizzes = getRow("SELECT COUNT(*) as count FROM quizzes WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND deleted_at IS NULL", [], '')['count'] ?? 0;
    
    // Calculate trends
    $usersTrend = $lastWeekUsers > 0 ? round((($thisWeekUsers - $lastWeekUsers) / $lastWeekUsers) * 100, 1) : 0;
    $papersTrend = $lastWeekPapers > 0 ? round((($thisWeekPapers - $lastWeekPapers) / $lastWeekPapers) * 100, 1) : 0;
    $quizzesTrend = $lastWeekQuizzes > 0 ? round((($thisWeekQuizzes - $lastWeekQuizzes) / $lastWeekQuizzes) * 100, 1) : 0;
    
    echo json_encode([
        'success' => true,
        'data' => [
            'totalUsers' => $totalUsers,
            'totalPapers' => $totalPapers,
            'totalQuizzes' => $totalQuizzes,
            'activeContent' => $activePapers,
            'usersTrend' => ($usersTrend > 0 ? '+' : '') . $usersTrend . '%',
            'papersTrend' => ($papersTrend > 0 ? '+' : '') . $papersTrend . '%',
            'quizzesTrend' => ($quizzesTrend > 0 ? '+' : '') . $quizzesTrend . '%',
            'activeTrend' => 'Active',
            'thisWeekUsers' => $thisWeekUsers,
            'thisWeekPapers' => $thisWeekPapers,
            'thisWeekQuizzes' => $thisWeekQuizzes
        ]
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>