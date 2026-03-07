<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

$days = isset($_GET['days']) ? intval($_GET['days']) : 7;

try {
    $labels = [];
    $users = [];
    $papers = [];
    $quizzes = [];
    
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('M d', strtotime($date));
        
        // Get users created on this day
        $userCount = getRow("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = ? AND deleted_at IS NULL", [$date], 's')['count'] ?? 0;
        $users[] = $userCount;
        
        // Get papers created on this day
        $paperCount = getRow("SELECT COUNT(*) as count FROM papers WHERE DATE(created_at) = ? AND deleted_at IS NULL", [$date], 's')['count'] ?? 0;
        $papers[] = $paperCount;
        
        // Get quizzes created on this day
        $quizCount = getRow("SELECT COUNT(*) as count FROM quizzes WHERE DATE(created_at) = ? AND deleted_at IS NULL", [$date], 's')['count'] ?? 0;
        $quizzes[] = $quizCount;
    }
    
    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'users' => $users,
        'papers' => $papers,
        'quizzes' => $quizzes
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>