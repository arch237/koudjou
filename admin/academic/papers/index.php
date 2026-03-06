<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../functions/papers.php';

// Get all papers (admin view)
$papers = getRows(
    "SELECT p.*, u.first_name, u.last_name FROM papers p 
     LEFT JOIN users u ON p.user_id = u.id 
     WHERE p.deleted_at IS NULL
     ORDER BY p.created_at DESC LIMIT 100",
    [],
    ''
);

// Handle theme from session
$theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Papers - Koudjou Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preload" href="../../../assets/css/unified.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="../../../assets/css/unified.css"></noscript>
    <style>
        /* ----- RESET & GLOBAL (matching index.php) ----- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #6b47b5;
            --secondary: #9f7aea;
            --accent: #f6ad55;
            --success: #38a169;
            --danger: #e53e3e;
            --text-dark: #1a202c;
            --text-light: #4a5568;
            --border: #e2e8f0;
            --light: #f7fafc;
            --dark: #0f0f1a;
            --gradient-1: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            --gradient-2: linear-gradient(135deg, #2D1B69 0%, #667EEA 100%);
            --card-shadow: 0 10px 30px rgba(0,0,0,0.05);
            --card-hover-shadow: 0 20px 40px rgba(107,71,181,0.15);
        }

        body {
            background: #ffffff;
            color: var(--text-dark);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            line-height: 1.5;
            min-height: 100vh;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* ----- ANIMATED BACKGROUND (from index.php) ----- */
        .animated-bg {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: -1;
            pointer-events: none;
            overflow: hidden;
        }
        
        .animated-shape {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            opacity: 0.5;
            animation: float 20s infinite alternate ease-in-out;
        }
        
        .shape1 {
            width: 500px; height: 500px;
            top: -150px; left: -100px;
            background: rgba(107,71,181,0.2);
        }
        
        .shape2 {
            width: 450px; height: 450px;
            bottom: 0; right: -100px;
            background: rgba(159,122,234,0.2);
            animation-delay: -5s;
        }
        
        .shape3 {
            width: 600px; height: 600px;
            top: 30%; left: 40%;
            background: rgba(246,173,85,0.15);
            animation-duration: 25s;
            animation-delay: -2s;
        }

        @keyframes float {
            0% { transform: translate(0,0) scale(1); }
            100% { transform: translate(4%, 6%) scale(1.05); }
        }

        /* ----- HEADER STYLE (matching index.php) ----- */
        .admin-header {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(12px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.02);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--border);
        }

        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 2rem;
            max-width: 1600px;
            margin: 0 auto;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo i {
            color: var(--accent);
            font-size: 2rem;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn-icon {
            background: none;
            border: 2px solid var(--primary);
            color: var(--primary);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
        }

        .btn-icon:hover {
            background: var(--primary);
            color: white;
            transform: scale(1.05);
        }

        .btn {
            display: inline-block;
            padding: 0.8rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-align: center;
            cursor: pointer;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: var(--gradient-1);
            color: white;
            box-shadow: 0 10px 20px -8px rgba(107,71,181,0.4);
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 25px -10px rgba(107,71,181,0.5);
        }

        .btn-primary-light {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-primary-light:hover {
            background: var(--primary);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
            color: white;
            border: none;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -8px rgba(229,62,62,0.4);
        }

        .btn-sm {
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
        }

        /* ----- MAIN LAYOUT ----- */
        .admin-main {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* ----- PAGE HEADER ----- */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 600;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .page-title i {
            color: var(--accent);
            font-size: 2rem;
        }

        /* ----- SEARCH BAR (matching index.php style) ----- */
        .search-wrapper {
            margin-bottom: 2.5rem;
        }

        .search-container {
            max-width: 500px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1.5rem 1rem 3rem;
            border: 2px solid var(--border);
            border-radius: 50px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(5px);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(107,71,181,0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 1.2rem;
        }

        /* ----- STATS CARDS (matching benefits section) ----- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-hover-shadow);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .stat-content h3 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
        }

        .stat-content p {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        /* ----- PAPERS GRID (matching pricing cards) ----- */
        .papers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .paper-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            border: 2px solid transparent;
            transition: all 0.3s ease;
            position: relative;
            animation: scaleIn 0.6s ease;
            display: flex;
            flex-direction: column;
        }

        .paper-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: var(--card-hover-shadow);
        }

        .paper-category {
            position: absolute;
            top: -10px;
            right: 20px;
            background: var(--gradient-1);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .paper-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: linear-gradient(135deg, rgba(107,71,181,0.1), rgba(159,122,234,0.1));
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .paper-icon i {
            font-size: 2rem;
            color: var(--primary);
        }

        .paper-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
            line-height: 1.4;
        }

        .paper-author {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            font-size: 0.95rem;
            margin-bottom: 1rem;
        }

        .paper-author i {
            color: var(--accent);
            font-size: 0.9rem;
        }

        .paper-meta {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            padding: 1rem 0;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .meta-item i {
            color: var(--accent);
        }

        .paper-description {
            color: var(--text-light);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            flex-grow: 1;
        }

        .paper-actions {
            display: flex;
            gap: 0.8rem;
            margin-top: auto;
            flex-wrap: wrap;
        }

        .paper-actions .btn {
            flex: 1;
            padding: 0.6rem;
            font-size: 0.9rem;
        }

        /* ----- MODAL STYLES (matching index.php elegance) ----- */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal.show {
            display: flex;
            opacity: 1;
        }

        .modal-content {
            background: white;
            border-radius: 30px;
            padding: 2.5rem;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
            animation: modalSlideIn 0.4s ease;
        }

        @keyframes modalSlideIn {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .modal-header h2 {
            font-size: 1.8rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .modal-close {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1.5rem;
            color: var(--text-light);
        }

        .modal-close:hover {
            background: var(--primary);
            color: white;
            transform: rotate(90deg);
        }

        /* ----- FORM STYLES ----- */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1.2rem;
            border: 2px solid var(--border);
            border-radius: 15px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(107,71,181,0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%234a5568' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }

        .file-upload-area {
            border: 2px dashed var(--border);
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--light);
        }

        .file-upload-area:hover {
            border-color: var(--primary);
            background: rgba(107,71,181,0.05);
        }

        .file-upload-area i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .file-name {
            display: block;
            margin-top: 1rem;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        .form-hint {
            display: block;
            margin-top: 0.5rem;
            color: var(--text-light);
            font-size: 0.85rem;
        }

        /* ----- EMPTY STATE ----- */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: rgba(255,255,255,0.8);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .empty-state i {
            font-size: 5rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.8rem;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .empty-state p {
            color: var(--text-light);
            margin-bottom: 2rem;
        }

        /* ----- TOAST NOTIFICATIONS ----- */
        .toast-container {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 2000;
        }

        .toast {
            background: white;
            border-radius: 15px;
            padding: 1rem 1.5rem;
            margin-top: 1rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: toastSlideIn 0.3s ease;
            border-left: 4px solid var(--success);
        }

        .toast.error {
            border-left-color: var(--danger);
        }

        .toast i {
            font-size: 1.5rem;
        }

        .toast.success i {
            color: var(--success);
        }

        .toast.error i {
            color: var(--danger);
        }

        @keyframes toastSlideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* ----- DARK MODE (matching index.php) ----- */
        html.dark-mode body {
            background: var(--dark);
            color: #f7fafc;
        }

        html.dark-mode .admin-header {
            background: rgba(15, 15, 26, 0.95);
        }

        html.dark-mode .paper-card,
        html.dark-mode .stat-card,
        html.dark-mode .modal-content {
            background: #1a1a2e;
            border-color: #2d3748;
            color: #f7fafc;
        }

        html.dark-mode .paper-title,
        html.dark-mode .modal-header h2 {
            color: #f7fafc;
        }

        html.dark-mode .paper-author,
        html.dark-mode .paper-meta span,
        html.dark-mode .meta-item,
        html.dark-mode .paper-description,
        html.dark-mode .form-hint {
            color: #cbd5e0;
        }

        html.dark-mode .search-input,
        html.dark-mode .form-control {
            background: #2d3748;
            border-color: #4a5568;
            color: #f7fafc;
        }

        html.dark-mode .search-input:focus,
        html.dark-mode .form-control:focus {
            border-color: var(--primary);
        }

        html.dark-mode .file-upload-area {
            background: #2d3748;
            border-color: #4a5568;
        }

        html.dark-mode .modal-close {
            background: #2d3748;
            color: #cbd5e0;
        }

        html.dark-mode .modal-close:hover {
            background: var(--primary);
            color: white;
        }

        /* ----- RESPONSIVE ----- */
        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }

            .papers-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .paper-actions {
                flex-direction: column;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .modal-content {
                padding: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .header-content {
                padding: 1rem;
            }

            .admin-main {
                padding: 0 1rem;
            }
        }

        /* Animations */
        @keyframes scaleIn {
            from {
                transform: scale(0.9);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background (from index.php) -->
    <div class="animated-bg">
        <div class="animated-shape shape1"></div>
        <div class="animated-shape shape2"></div>
        <div class="animated-shape shape3"></div>
    </div>

    <!-- Header (matching index.php style) -->
    <header class="admin-header">
        <div class="header-content">
            <a href="../../index.php" class="logo">
                <i class="fas fa-graduation-cap"></i> Koudjou<span style="font-size: 1rem; margin-left: 0.5rem; color: var(--text-light);">Admin</span>
            </a>
            
            <div class="header-actions">
                <button id="theme-toggle" class="btn-icon" title="Toggle Theme">
                    <i class="fas fa-<?php echo $theme === 'dark' ? 'sun' : 'moon'; ?>"></i>
                </button>
                
                <a href="../../../api/auth/logout.php" class="btn btn-primary-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </header>

    <main class="admin-main">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-file-pdf"></i> Manage Papers
            </h1>
            <button class="btn btn-primary" onclick="openAddModal()">
                <i class="fas fa-plus-circle"></i> Add New Paper
            </button>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($papers); ?></h3>
                    <p>Total Papers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count(array_unique(array_column($papers, 'user_id'))); ?></h3>
                    <p>Contributors</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo array_sum(array_column($papers, 'views')); ?></h3>
                    <p>Total Views</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-content">
                    <h3><?php 
                        $lastWeek = date('Y-m-d', strtotime('-7 days'));
                        $recent = array_filter($papers, function($p) use ($lastWeek) {
                            return $p['created_at'] >= $lastWeek;
                        });
                        echo count($recent);
                    ?></h3>
                    <p>This Week</p>
                </div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="search-wrapper">
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="search-papers" class="search-input" placeholder="Search papers by title or author...">
            </div>
        </div>

        <!-- Papers Grid -->
        <?php if (empty($papers)): ?>
            <div class="empty-state">
                <i class="fas fa-file-alt"></i>
                <h3>No Papers Yet</h3>
                <p>Get started by adding your first paper to the platform</p>
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i> Add Your First Paper
                </button>
            </div>
        <?php else: ?>
            <div class="papers-grid" id="papers-grid">
                <?php foreach ($papers as $paper): ?>
                    <div class="paper-card" data-paper-id="<?php echo $paper['id']; ?>" data-title="<?php echo strtolower(htmlspecialchars($paper['title'])); ?>" data-author="<?php echo strtolower(htmlspecialchars($paper['first_name'] . ' ' . $paper['last_name'])); ?>">
                        <span class="paper-category"><?php echo htmlspecialchars($paper['category'] ?? 'General'); ?></span>
                        
                        <div class="paper-icon">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        
                        <h3 class="paper-title"><?php echo htmlspecialchars($paper['title']); ?></h3>
                        
                        <div class="paper-author">
                            <i class="fas fa-user-circle"></i>
                            <?php echo htmlspecialchars($paper['first_name'] . ' ' . $paper['last_name']); ?>
                        </div>
                        
                        <div class="paper-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date('M d, Y', strtotime($paper['created_at'])); ?>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-eye"></i>
                                <?php echo number_format($paper['views'] ?? 0); ?> views
                            </div>
                        </div>
                        
                        <p class="paper-description">
                            <?php echo htmlspecialchars(substr($paper['description'] ?? 'No description provided', 0, 120)) . '...'; ?>
                        </p>
                        
                        <div class="paper-actions">
                            <button class="btn btn-primary-light btn-sm" onclick="viewPaper(<?php echo $paper['id']; ?>)">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button class="btn btn-primary btn-sm" onclick="editPaper(<?php echo $paper['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deletePaper(<?php echo $paper['id']; ?>)">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Add Paper Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Add New Paper</h2>
                <span class="modal-close" onclick="closeModal('addModal')">&times;</span>
            </div>
            
            <form id="addPaperForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Paper Title *</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="Enter paper title" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" class="form-control">
                            <option value="General">General</option>
                            <option value="Research">Research</option>
                            <option value="Thesis">Thesis</option>
                            <option value="Review">Review</option>
                            <option value="Case Study">Case Study</option>
                            <option value="Technical">Technical</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" placeholder="Provide a brief description of the paper..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Upload Document *</label>
                    <div class="file-upload-area" onclick="document.getElementById('file').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to browse or drag and drop</p>
                        <span class="file-name" id="addFileName">No file chosen</span>
                        <input type="file" id="file" name="file" accept=".pdf,.doc,.docx,.txt" style="display: none;" required>
                    </div>
                    <span class="form-hint">Accepted formats: PDF, DOC, DOCX, TXT (Max 50MB)</span>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-primary-light" onclick="closeModal('addModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Paper</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Paper Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Paper</h2>
                <span class="modal-close" onclick="closeModal('editModal')">&times;</span>
            </div>
            
            <form id="editPaperForm" enctype="multipart/form-data">
                <input type="hidden" id="editId" name="id">
                
                <div class="form-group">
                    <label for="editTitle">Paper Title *</label>
                    <input type="text" id="editTitle" name="title" class="form-control" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="editCategory">Category</label>
                        <select id="editCategory" name="category" class="form-control">
                            <option value="General">General</option>
                            <option value="Research">Research</option>
                            <option value="Thesis">Thesis</option>
                            <option value="Review">Review</option>
                            <option value="Case Study">Case Study</option>
                            <option value="Technical">Technical</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="editStatus">Status</label>
                        <select id="editStatus" name="status" class="form-control">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="editDescription">Description</label>
                    <textarea id="editDescription" name="description" class="form-control" rows="4"></textarea>
                </div>
                
                <div class="form-group">
                    <label>Update Document (Optional)</label>
                    <div class="file-upload-area" onclick="document.getElementById('editFile').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to browse or drag and drop</p>
                        <span class="file-name" id="editFileName">No new file chosen</span>
                        <input type="file" id="editFile" name="file" accept=".pdf,.doc,.docx,.txt" style="display: none;">
                    </div>
                    <span class="form-hint">Leave empty to keep current file</span>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-primary-light" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // Store all papers data
        const allPapers = <?php echo json_encode($papers); ?>;

        // Toast notification function
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'toastSlideIn 0.3s reverse';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Modal functions
        function openAddModal() {
            document.getElementById('addPaperForm').reset();
            document.getElementById('addFileName').textContent = 'No file chosen';
            document.getElementById('addModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                closeModal(e.target.id);
            }
        });

        // File input handling
        document.getElementById('file').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'No file chosen';
            document.getElementById('addFileName').textContent = fileName;
        });

        document.getElementById('editFile').addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'No new file chosen';
            document.getElementById('editFileName').textContent = fileName;
        });

        // Form submissions
        document.getElementById('addPaperForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Creating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../../api/papers/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Paper created successfully!', 'success');
                    closeModal('addModal');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to create paper', 'error');
                }
            } catch (error) {
                showToast('Error creating paper: ' + error.message, 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        });

        document.getElementById('editPaperForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Saving...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../../api/papers/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Paper updated successfully!', 'success');
                    closeModal('editModal');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to update paper', 'error');
                }
            } catch (error) {
                showToast('Error updating paper: ' + error.message, 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        });

        // View Paper
        function viewPaper(id) {
            window.open(`../../../api/papers/download.php?id=${id}`, '_blank');
        }

        // Edit Paper
        function editPaper(id) {
            const paper = allPapers.find(p => p.id == id);
            if (!paper) return;

            document.getElementById('editId').value = paper.id;
            document.getElementById('editTitle').value = paper.title;
            document.getElementById('editCategory').value = paper.category || 'General';
            document.getElementById('editStatus').value = paper.status || 'published';
            document.getElementById('editDescription').value = paper.description || '';
            document.getElementById('editFileName').textContent = paper.file_path ? 'Current: ' + paper.file_path.split('/').pop() : 'No file';

            openEditModal();
        }

        function openEditModal() {
            document.getElementById('editModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        // Delete Paper
        function deletePaper(id) {
            if (confirm('Are you sure you want to delete this paper? This action cannot be undone.')) {
                fetch(`../../../api/papers/delete.php?id=${id}`, {
                    method: 'DELETE'
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showToast('Paper deleted successfully!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast(result.message || 'Failed to delete paper', 'error');
                    }
                })
                .catch(error => {
                    showToast('Error deleting paper: ' + error.message, 'error');
                });
            }
        }

        // Search functionality
        document.getElementById('search-papers').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const cards = document.querySelectorAll('.paper-card');
            let visibleCount = 0;
            
            cards.forEach(card => {
                const title = card.dataset.title;
                const author = card.dataset.author;
                const matches = title.includes(searchTerm) || author.includes(searchTerm);
                card.style.display = matches ? 'flex' : 'none';
                if (matches) visibleCount++;
            });
            
            // Show message if no results
            const existingMessage = document.getElementById('no-results-message');
            if (visibleCount === 0 && cards.length > 0) {
                if (!existingMessage) {
                    const message = document.createElement('div');
                    message.id = 'no-results-message';
                    message.className = 'empty-state';
                    message.style.marginTop = '2rem';
                    message.innerHTML = `
                        <i class="fas fa-search"></i>
                        <h3>No papers found</h3>
                        <p>Try adjusting your search terms</p>
                    `;
                    document.getElementById('papers-grid').after(message);
                }
            } else if (existingMessage) {
                existingMessage.remove();
            }
        });

        // Theme Toggle
        const themeToggle = document.getElementById('theme-toggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', function() {
                const html = document.documentElement;
                const isDark = html.classList.contains('dark-mode');
                
                if (isDark) {
                    html.classList.remove('dark-mode');
                    this.innerHTML = '<i class="fas fa-moon"></i>';
                    fetch('../../../api/theme.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ theme: 'light' })
                    });
                } else {
                    html.classList.add('dark-mode');
                    this.innerHTML = '<i class="fas fa-sun"></i>';
                    fetch('../../../api/theme.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ theme: 'dark' })
                    });
                }
            });
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.show').forEach(modal => {
                    closeModal(modal.id);
                });
            }
        });

        // Animate stats cards on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        document.querySelectorAll('.stat-card, .paper-card').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.6s ease';
            observer.observe(el);
        });
    </script>
</body>
</html>