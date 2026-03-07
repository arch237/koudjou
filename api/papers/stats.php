<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

try {
    $totalPapers = getRow("SELECT COUNT(*) as count FROM papers WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
    $publishedPapers = getRow("SELECT COUNT(*) as count FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0;
    $totalAuthors = getRow("SELECT COUNT(DISTINCT user_id) as count FROM papers WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
    $totalViews = getRow("SELECT COALESCE(SUM(views), 0) as total FROM papers WHERE deleted_at IS NULL", [], '')['total'] ?? 0;
    $totalDownloads = getRow("SELECT COALESCE(SUM(downloads), 0) as total FROM papers WHERE deleted_at IS NULL", [], '')['total'] ?? 0;
    
    $weeklyPapers = getRow(
        "SELECT COUNT(*) as count FROM papers WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)",
        [],
        ''
    )['count'] ?? 0;
    
    $lastMonthViews = getRow(
        "SELECT COALESCE(SUM(views), 0) as total FROM papers WHERE deleted_at IS NULL AND created_at BETWEEN DATE_SUB(NOW(), INTERVAL 60 DAY) AND DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [],
        ''
    )['total'] ?? 0;
    
    $thisMonthViews = getRow(
        "SELECT COALESCE(SUM(views), 0) as total FROM papers WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [],
        ''
    )['total'] ?? 0;
    
    $viewsGrowth = $lastMonthViews > 0 ? round((($thisMonthViews - $lastMonthViews) / $lastMonthViews) * 100, 1) : 0;
    
    $lastMonthDownloads = getRow(
        "SELECT COALESCE(SUM(downloads), 0) as total FROM papers WHERE deleted_at IS NULL AND created_at BETWEEN DATE_SUB(NOW(), INTERVAL 60 DAY) AND DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [],
        ''
    )['total'] ?? 0;
    
    $thisMonthDownloads = getRow(
        "SELECT COALESCE(SUM(downloads), 0) as total FROM papers WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [],
        ''
    )['total'] ?? 0;
    
    $downloadsGrowth = $lastMonthDownloads > 0 ? round((($thisMonthDownloads - $lastMonthDownloads) / $lastMonthDownloads) * 100, 1) : 0;
    
    echo json_encode([
        'success' => true,
        'totalPapers' => $totalPapers,
        'publishedPapers' => $publishedPapers,
        'totalAuthors' => $totalAuthors,
        'totalViews' => $totalViews,
        'totalDownloads' => $totalDownloads,
        'weeklyPapers' => $weeklyPapers,
        'viewsGrowth' => $viewsGrowth,
        'downloadsGrowth' => $downloadsGrowth
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>