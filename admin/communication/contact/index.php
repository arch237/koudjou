<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../../assets/css/animations-enhanced.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fa fa-envelope"></i> Contact Messages</h2>
            </div>
            <nav class="sidebar-menu">
                <a href="../../index.php" class="menu-item">Dashboard</a>
                <a href="../../users/index.php" class="menu-item">Users</a>
                <a href="../../academic/papers/index.php" class="menu-item">Papers</a>
                <a href="../../academic/quizzes/index.php" class="menu-item">Quizzes</a>
                <a href="../contact/index.php" class="menu-item active">Contact</a>
            </nav>
        </aside>
        <main style="margin-left:280px;padding:2rem;">
            <h1>Contact Messages</h1>
            <p>View and respond to contact form messages here.</p>
        </main>
    </div>
</body>
</html>
