<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once __DIR__ . '/../../config/database.php';

try {
    $activities = [];
    
    // Get recent users
    $recentUsers = getRows(
        "SELECT first_name, last_name, created_at FROM users WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 3",
        [],
        ''
    );
    
    foreach ($recentUsers as $user) {
        $activities[] = [
            'icon' => 'user-plus',
            'title' => 'New user registered',
            'description' => $user['first_name'] . ' ' . $user['last_name'] . ' joined the platform',
            'time' => timeAgo($user['created_at'])
        ];
    }
    
    // Get recent papers
    $recentPapers = getRows(
        "SELECT p.title, u.first_name, u.last_name, p.created_at FROM papers p 
         LEFT JOIN users u ON p.user_id = u.id 
         WHERE p.deleted_at IS NULL 
         ORDER BY p.created_at DESC LIMIT 3",
        [],
        ''
    );
    
    foreach ($recentPapers as $paper) {
        $activities[] = [
            'icon' => 'file-alt',
            'title' => 'New paper published',
            'description' => $paper['title'] . ' by ' . $paper['first_name'] . ' ' . $paper['last_name'],
            'time' => timeAgo($paper['created_at'])
        ];
    }
    
    // Get recent quizzes
    $recentQuizzes = getRows(
        "SELECT title, created_at FROM quizzes WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 3",
        [],
        ''
    );
    
    foreach ($recentQuizzes as $quiz) {
        $activities[] = [
            'icon' => 'question-circle',
            'title' => 'New quiz created',
            'description' => $quiz['title'],
            'time' => timeAgo($quiz['created_at'])
        ];
    }
    
    // Sort by time (most recent first)
    usort($activities, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    // Limit to 5 activities
    $activities = array_slice($activities, 0, 5);
    
    echo json_encode([
        'success' => true,
        'activities' => $activities
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}
?>