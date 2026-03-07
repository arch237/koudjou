<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

try {
    // Get paper categories distribution
    $paperCategories = getRows(
        "SELECT category, COUNT(*) as count FROM papers WHERE deleted_at IS NULL GROUP BY category ORDER BY count DESC LIMIT 5",
        [],
        ''
    );
    
    // Get quiz categories distribution
    $quizCategories = getRows(
        "SELECT category, COUNT(*) as count FROM quizzes WHERE deleted_at IS NULL GROUP BY category ORDER BY count DESC LIMIT 5",
        [],
        ''
    );
    
    // Combine for pie chart (showing top content types)
    $labels = ['Papers', 'Quizzes', 'Users', 'Active Papers', 'Published Quizzes'];
    $values = [
        getRow("SELECT COUNT(*) as count FROM papers WHERE deleted_at IS NULL", [], '')['count'] ?? 0,
        getRow("SELECT COUNT(*) as count FROM quizzes WHERE deleted_at IS NULL", [], '')['count'] ?? 0,
        getRow("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL", [], '')['count'] ?? 0,
        getRow("SELECT COUNT(*) as count FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0,
        getRow("SELECT COUNT(*) as count FROM quizzes WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0
    ];
    
    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'values' => $values,
        'paperCategories' => $paperCategories,
        'quizCategories' => $quizCategories
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>