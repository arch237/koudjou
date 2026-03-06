<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_role = $_SESSION['role'] ?? '';
if ($user_role !== 'moderator' && $user_role !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

// redirect to dashboard, which itself delegates to user code
header('Location: dashboard.php');
exit();
