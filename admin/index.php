<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Get basic stats (still load these initially for quick display)
$totalUsers = getRow("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
$totalPapers = getRow("SELECT COUNT(*) as count FROM papers WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
$totalQuizzes = getRow("SELECT COUNT(*) as count FROM quizzes WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
$activePapers = getRow("SELECT COUNT(*) as count FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0;

// Handle theme from session
$theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Koudjou Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preload" href="../assets/css/unified.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="../assets/css/unified.css"></noscript>
    <!-- Chart.js for beautiful charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
            --warning: #dd6b20;
            --info: #3182ce;
            --text-dark: #1a202c;
            --text-light: #4a5568;
            --border: #e2e8f0;
            --light: #f7fafc;
            --dark: #0f0f1a;
            --gradient-1: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            --gradient-2: linear-gradient(135deg, #2D1B69 0%, #667EEA 100%);
            --card-shadow: 0 10px 30px rgba(0,0,0,0.05);
            --card-hover-shadow: 0 20px 40px rgba(107,71,181,0.15);
            --sidebar-width: 280px;
        }

        body {
            background: #ffffff;
            color: var(--text-dark);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            line-height: 1.5;
            min-height: 100vh;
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

        /* ----- DASHBOARD LAYOUT ----- */
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* ----- MODERN SIDEBAR (matching index.php aesthetic) ----- */
        .sidebar {
            width: var(--sidebar-width);
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border-right: 1px solid var(--border);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0,0,0,0.02);
            padding: 2rem 1rem;
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            margin-bottom: 2rem;
            padding: 0 1rem;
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

        .admin-badge {
            display: inline-block;
            margin-top: 0.5rem;
            padding: 0.25rem 1rem;
            background: var(--gradient-1);
            color: white;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .sidebar-menu {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .menu-group {
            margin-bottom: 1.5rem;
        }

        .menu-group h3 {
            color: var(--text-light);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 0 1rem;
            margin-bottom: 0.75rem;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.875rem 1rem;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .menu-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--gradient-1);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .menu-item i {
            width: 24px;
            font-size: 1.2rem;
            color: var(--primary);
            transition: all 0.3s ease;
        }

        .menu-item span {
            font-size: 0.95rem;
            font-weight: 500;
        }

        .menu-item:hover {
            background: rgba(107,71,181,0.05);
            transform: translateX(5px);
        }

        .menu-item:hover::before {
            opacity: 1;
        }

        .menu-item:hover i {
            color: var(--primary);
            transform: scale(1.1);
        }

        .menu-item.active {
            background: var(--gradient-1);
            box-shadow: 0 10px 20px -8px rgba(107,71,181,0.4);
        }

        .menu-item.active i,
        .menu-item.active span {
            color: white;
        }

        .menu-item.active::before {
            opacity: 0;
        }

        .menu-badge {
            margin-left: auto;
            background: rgba(255,255,255,0.2);
            padding: 0.2rem 0.6rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            color: white;
        }

        .sidebar-footer {
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: rgba(107,71,181,0.05);
            border-radius: 12px;
            margin-bottom: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
        }

        .user-details h4 {
            font-size: 0.95rem;
            margin-bottom: 0.2rem;
        }

        .user-details p {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            border-radius: 12px;
            text-decoration: none;
            color: var(--danger);
            transition: all 0.3s ease;
            width: 100%;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 0.95rem;
        }

        .logout-btn i {
            width: 24px;
            font-size: 1.2rem;
        }

        .logout-btn:hover {
            background: rgba(229, 62, 62, 0.1);
            transform: translateX(5px);
        }

        /* ----- MAIN CONTENT ----- */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
            position: relative;
        }

        /* ----- HEADER ACTIONS ----- */
        .header-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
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

        .btn-secondary {
            background: var(--light);
            color: var(--text-dark);
            border: 2px solid var(--border);
        }

        .btn-secondary:hover {
            background: var(--border);
        }

        .btn-sm {
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
        }

        /* ----- WELCOME SECTION ----- */
        .welcome-section {
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 2rem;
            margin-bottom: 2.5rem;
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: var(--card-shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .welcome-text h1 {
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .welcome-text p {
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .date-badge {
            background: var(--gradient-1);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* ----- STATS GRID ----- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
            gap: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(107,71,181,0.05) 0%, transparent 70%);
            animation: statPulse 4s ease-in-out infinite;
        }

        @keyframes statPulse {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(10px, -10px); }
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--card-hover-shadow);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            background: var(--gradient-1);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            position: relative;
            z-index: 2;
            box-shadow: 0 10px 20px -5px rgba(107,71,181,0.4);
        }

        .stat-content {
            flex: 1;
            position: relative;
            z-index: 2;
        }

        .stat-content h3 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
            margin-bottom: 0.25rem;
        }

        .stat-content p {
            color: var(--text-light);
            margin: 0;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .stat-trend {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            background: rgba(56,161,105,0.1);
            color: var(--success);
        }

        /* ----- CHARTS SECTION ----- */
        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .chart-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .chart-header h3 {
            font-size: 1.2rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .chart-header h3 i {
            color: var(--primary);
        }

        .chart-container {
            height: 250px;
            position: relative;
        }

        .chart-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 250px;
            color: var(--text-light);
        }

        .chart-loading i {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--primary);
            animation: spin 2s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .filter-select {
            padding: 0.5rem 2rem 0.5rem 1rem;
            border: 2px solid var(--border);
            border-radius: 50px;
            background: white;
            font-size: 0.9rem;
            color: var(--text-dark);
            cursor: pointer;
            transition: all 0.3s ease;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%234a5568' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.8rem center;
            background-size: 1rem;
        }

        .filter-select:hover,
        .filter-select:focus {
            border-color: var(--primary);
            outline: none;
        }

        /* ----- RECENT ACTIVITY ----- */
        .activity-section {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
            margin-bottom: 3rem;
        }

        .activity-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .activity-header h3 {
            font-size: 1.2rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .activity-header h3 i {
            color: var(--primary);
        }

        .view-all {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--light);
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            transform: translateX(5px);
            background: rgba(107,71,181,0.05);
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .activity-content {
            flex: 1;
        }

        .activity-content h4 {
            font-size: 0.95rem;
            margin-bottom: 0.25rem;
        }

        .activity-content p {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .activity-time {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        /* ----- QUICK ACTIONS ----- */
        .quick-actions {
            margin-top: 3rem;
        }

        .quick-actions h2 {
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quick-actions h2 i {
            color: var(--primary);
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .action-card {
            background: white;
            padding: 2rem 1.5rem;
            border-radius: 20px;
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.3s ease;
            box-shadow: var(--card-shadow);
            border: 2px solid transparent;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            text-align: center;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--gradient-1);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: var(--card-hover-shadow);
        }

        .action-card:hover::before {
            transform: scaleX(1);
        }

        .action-card i {
            font-size: 2.5rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            transition: all 0.3s ease;
        }

        .action-card:hover i {
            transform: scale(1.1);
        }

        .action-card h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin: 0;
        }

        .action-card p {
            font-size: 0.9rem;
            color: var(--text-light);
            margin: 0;
        }

        /* ----- MODAL STYLES ----- */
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
            max-width: 500px;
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

        .modal-header h3 {
            font-size: 1.8rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
            border: none;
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
            border-radius: 12px;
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

        /* ----- DARK MODE ----- */
        html.dark-mode body {
            background: var(--dark);
            color: #f7fafc;
        }

        html.dark-mode .sidebar {
            background: rgba(15, 15, 26, 0.95);
            border-right-color: #2d3748;
        }

        html.dark-mode .welcome-section,
        html.dark-mode .stat-card,
        html.dark-mode .chart-card,
        html.dark-mode .activity-section,
        html.dark-mode .action-card,
        html.dark-mode .modal-content {
            background: #1a1a2e;
            border-color: #2d3748;
            color: #f7fafc;
        }

        html.dark-mode .activity-item {
            background: #2d3748;
        }

        html.dark-mode .form-control,
        html.dark-mode .filter-select {
            background: #2d3748;
            border-color: #4a5568;
            color: #f7fafc;
        }

        html.dark-mode .modal-close {
            background: #2d3748;
            color: #cbd5e0;
        }

        html.dark-mode .modal-close:hover {
            background: var(--primary);
            color: white;
        }

        html.dark-mode .menu-item {
            color: #cbd5e0;
        }

        html.dark-mode .menu-item:hover {
            background: rgba(107,71,181,0.2);
        }

        html.dark-mode .menu-group h3 {
            color: #718096;
        }

        html.dark-mode .user-info {
            background: rgba(107,71,181,0.2);
        }

        html.dark-mode .file-upload-area {
            background: #2d3748;
            border-color: #4a5568;
        }

        html.dark-mode canvas {
            filter: brightness(0.8) contrast(1.2);
        }

        /* ----- RESPONSIVE ----- */
        @media (max-width: 1024px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                position: fixed;
                z-index: 1000;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .welcome-section {
                flex-direction: column;
                text-align: center;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .action-grid {
                grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .modal-content {
                padding: 1.5rem;
            }

            .menu-toggle {
                display: block !important;
            }
        }

        .menu-toggle {
            display: none;
            background: var(--gradient-1);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(107,71,181,0.3);
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="animated-bg">
        <div class="animated-shape shape1"></div>
        <div class="animated-shape shape2"></div>
        <div class="animated-shape shape3"></div>
    </div>

    <div class="dashboard-wrapper">
        <!-- Modern Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <a href="index.php" class="logo">
                    <i class="fas fa-graduation-cap"></i> Koudjou
                </a>
                <span class="admin-badge">Administrator</span>
            </div>

            <nav class="sidebar-menu">
                <div class="menu-group">
                    <h3>Main</h3>
                    <a href="index.php" class="menu-item active">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </div>

                <div class="menu-group">
                    <h3>Academic</h3>
                    <a href="academic/papers/index.php" class="menu-item">
                        <i class="fas fa-file-alt"></i>
                        <span>Papers</span>
                        <span class="menu-badge" id="papers-count"><?php echo $totalPapers; ?></span>
                    </a>
                    <a href="academic/quizzes/index.php" class="menu-item">
                        <i class="fas fa-question-circle"></i>
                        <span>Quizzes</span>
                        <span class="menu-badge" id="quizzes-count"><?php echo $totalQuizzes; ?></span>
                    </a>
                </div>

                <div class="menu-group">
                    <h3>Management</h3>
                    <a href="users/index.php" class="menu-item">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                        <span class="menu-badge" id="users-count"><?php echo $totalUsers; ?></span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['name'] ?? 'A', 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h4><?php echo htmlspecialchars($_SESSION['name'] ?? 'Admin User'); ?></h4>
                        <p>Administrator</p>
                    </div>
                </div>

                <a href="../api/auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header Actions -->
            <div class="header-actions">
                <button class="menu-toggle btn-icon" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <button id="theme-toggle" class="btn-icon" title="Toggle Theme">
                    <i class="fas fa-<?php echo $theme === 'dark' ? 'sun' : 'moon'; ?>"></i>
                </button>
            </div>

            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Admin'); ?>! 👋</h1>
                    <p>Here's what's happening with your platform today.</p>
                </div>
                <div class="date-badge">
                    <i class="fas fa-calendar-alt"></i>
                    <?php echo date('l, F j, Y'); ?>
                </div>
            </div>

            <!-- Statistics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-users"><?php echo number_format($totalUsers); ?></h3>
                        <p>Total Users</p>
                    </div>
                    <span class="stat-trend" id="users-trend">Loading...</span>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-papers"><?php echo number_format($totalPapers); ?></h3>
                        <p>Total Papers</p>
                    </div>
                    <span class="stat-trend" id="papers-trend">Loading...</span>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-quizzes"><?php echo number_format($totalQuizzes); ?></h3>
                        <p>Total Quizzes</p>
                    </div>
                    <span class="stat-trend" id="quizzes-trend">Loading...</span>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="active-content"><?php echo number_format($activePapers); ?></h3>
                        <p>Published Content</p>
                    </div>
                    <span class="stat-trend" id="active-trend">Loading...</span>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-line"></i> Platform Activity (Last 7 Days)</h3>
                        <select id="activity-range" class="filter-select" onchange="loadActivityChart()">
                            <option value="7">Last 7 days</option>
                            <option value="30">Last 30 days</option>
                            <option value="90">Last 3 months</option>
                        </select>
                    </div>
                    <div class="chart-container">
                        <div id="activity-chart-loading" class="chart-loading">
                            <i class="fas fa-spinner"></i>
                            <p>Loading chart data...</p>
                        </div>
                        <canvas id="activity-chart" style="display: none; width:100%; height:250px;"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-pie-chart"></i> Content Distribution</h3>
                    </div>
                    <div class="chart-container">
                        <div id="distribution-chart-loading" class="chart-loading">
                            <i class="fas fa-spinner"></i>
                            <p>Loading chart data...</p>
                        </div>
                        <canvas id="distribution-chart" style="display: none; width:100%; height:250px;"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="activity-section">
                <div class="activity-header">
                    <h3><i class="fas fa-clock"></i> Recent Activity</h3>
                    <a href="#" class="view-all">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="activity-list" id="activity-list">
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-spinner fa-spin"></i>
                        </div>
                        <div class="activity-content">
                            <h4>Loading recent activity...</h4>
                            <p>Please wait</p>
                        </div>
                        <div class="activity-time">Just now</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
                <div class="action-grid">
                    <div class="action-card" onclick="openModal('create-paper-modal')">
                        <i class="fas fa-file-alt"></i>
                        <h3>Add Paper</h3>
                        <p>Create and publish a new research paper</p>
                    </div>
                    
                    <div class="action-card" onclick="openModal('create-quiz-modal')">
                        <i class="fas fa-question-circle"></i>
                        <h3>Add Quiz</h3>
                        <p>Create an interactive quiz for users</p>
                    </div>
                    
                    <a href="users/index.php" class="action-card">
                        <i class="fas fa-users"></i>
                        <h3>Manage Users</h3>
                        <p>View, edit, and manage user accounts</p>
                    </a>
                    
                    <a href="../user/dashboard.php" class="action-card">
                        <i class="fas fa-arrow-left"></i>
                        <h3>User Dashboard</h3>
                        <p>Switch to the regular user view</p>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <!-- Create Paper Modal -->
    <div id="create-paper-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-file-alt"></i> Create New Paper</h3>
                <button class="modal-close" onclick="closeModal('create-paper-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="create-paper-form" onsubmit="createPaper(event)">
                    <div class="form-group">
                        <label for="paper-title">Paper Title *</label>
                        <input type="text" id="paper-title" name="title" class="form-control" placeholder="Enter paper title" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="paper-description">Description *</label>
                        <textarea id="paper-description" name="description" class="form-control" rows="4" placeholder="Provide a brief description of the paper..." required></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="paper-category">Category *</label>
                        <select id="paper-category" name="category" class="form-control" required>
                            <option value="">Select Category</option>
                            <option value="research">Research</option>
                            <option value="review">Review</option>
                            <option value="case-study">Case Study</option>
                            <option value="technical">Technical</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Upload Document *</label>
                        <div class="file-upload-area" onclick="document.getElementById('paper-file').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Click to browse or drag and drop</p>
                            <span class="file-name" id="paper-file-name">No file chosen</span>
                            <input type="file" id="paper-file" name="file" accept=".pdf,.doc,.docx,.txt" style="display: none;" required>
                        </div>
                        <span class="form-hint">Accepted formats: PDF, DOC, DOCX, TXT (Max 50MB)</span>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-primary-light" onclick="closeModal('create-paper-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Paper</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Create Quiz Modal -->
    <div id="create-quiz-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-question-circle"></i> Create New Quiz</h3>
                <button class="modal-close" onclick="closeModal('create-quiz-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="create-quiz-form" onsubmit="createQuiz(event)">
                    <div class="form-group">
                        <label for="quiz-title">Quiz Title *</label>
                        <input type="text" id="quiz-title" name="title" class="form-control" placeholder="Enter quiz title" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="quiz-description">Description *</label>
                        <textarea id="quiz-description" name="description" class="form-control" rows="3" placeholder="Describe what this quiz covers..." required></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="quiz-category">Category *</label>
                            <select id="quiz-category" name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option value="general">General</option>
                                <option value="technical">Technical</option>
                                <option value="academic">Academic</option>
                                <option value="professional">Professional</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="quiz-difficulty">Difficulty *</label>
                            <select id="quiz-difficulty" name="difficulty" class="form-control" required>
                                <option value="easy">Easy</option>
                                <option value="medium">Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="quiz-duration">Duration (minutes) *</label>
                        <input type="number" id="quiz-duration" name="duration" class="form-control" min="5" max="180" value="30" required>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-primary-light" onclick="closeModal('create-quiz-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Quiz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // Chart instances
        let activityChart = null;
        let distributionChart = null;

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

        // Sidebar toggle for mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('show');
        }

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
            document.body.style.overflow = 'hidden';
            
            // Reset file input display for paper modal
            if (modalId === 'create-paper-modal') {
                document.getElementById('paper-file-name').textContent = 'No file chosen';
            }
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

        // File input handling for paper modal
        document.getElementById('paper-file')?.addEventListener('change', function(e) {
            const fileName = e.target.files[0] ? e.target.files[0].name : 'No file chosen';
            document.getElementById('paper-file-name').textContent = fileName;
        });

        // Create paper function
        async function createPaper(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Creating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../api/papers/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Paper created successfully!', 'success');
                    closeModal('create-paper-modal');
                    event.target.reset();
                    // Refresh dashboard data
                    loadDashboardData();
                    setTimeout(() => {
                        document.getElementById('paper-file-name').textContent = 'No file chosen';
                    }, 500);
                } else {
                    showToast(result.message || 'Failed to create paper', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while creating the paper', 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        // Create quiz function
        async function createQuiz(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Creating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../api/quizzes/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Quiz created successfully!', 'success');
                    closeModal('create-quiz-modal');
                    event.target.reset();
                    // Refresh dashboard data
                    loadDashboardData();
                } else {
                    showToast(result.message || 'Failed to create quiz', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while creating the quiz', 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        // Load all dashboard data via AJAX
        async function loadDashboardData() {
            try {
                // Load analytics data
                const analyticsResponse = await fetch('../api/analytics/dashboard.php');
                const analytics = await analyticsResponse.json();
                
                if (analytics.success) {
                    updateStats(analytics.data);
                    updateSidebarCounts(analytics.data);
                }
                
                // Load activity chart data
                await loadActivityChart();
                
                // Load distribution chart data
                await loadDistributionChart();
                
                // Load recent activity
                await loadRecentActivity();
                
            } catch (error) {
                console.error('Error loading dashboard data:', error);
                showToast('Error loading dashboard data', 'error');
            }
        }

        // Update statistics with AJAX data
        function updateStats(data) {
            document.getElementById('total-users').textContent = data.totalUsers?.toLocaleString() || '0';
            document.getElementById('total-papers').textContent = data.totalPapers?.toLocaleString() || '0';
            document.getElementById('total-quizzes').textContent = data.totalQuizzes?.toLocaleString() || '0';
            document.getElementById('active-content').textContent = data.activeContent?.toLocaleString() || '0';
            
            document.getElementById('users-trend').textContent = data.usersTrend || 'Loading...';
            document.getElementById('papers-trend').textContent = data.papersTrend || 'Loading...';
            document.getElementById('quizzes-trend').textContent = data.quizzesTrend || 'Loading...';
            document.getElementById('active-trend').textContent = data.activeTrend || 'Loading...';
        }

        // Update sidebar counts
        function updateSidebarCounts(data) {
            document.getElementById('users-count').textContent = data.totalUsers || '0';
            document.getElementById('papers-count').textContent = data.totalPapers || '0';
            document.getElementById('quizzes-count').textContent = data.totalQuizzes || '0';
        }

        // Load activity chart
        async function loadActivityChart() {
            const days = document.getElementById('activity-range').value;
            
            try {
                const response = await fetch(`../api/analytics/activity.php?days=${days}`);
                const data = await response.json();
                
                if (data.success) {
                    // Hide loading, show chart
                    document.getElementById('activity-chart-loading').style.display = 'none';
                    const canvas = document.getElementById('activity-chart');
                    canvas.style.display = 'block';
                    
                    // Destroy existing chart if it exists
                    if (activityChart) {
                        activityChart.destroy();
                    }
                    
                    // Create new chart
                    const ctx = canvas.getContext('2d');
                    activityChart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: data.labels,
                            datasets: [
                                {
                                    label: 'Users',
                                    data: data.users,
                                    borderColor: '#6b47b5',
                                    backgroundColor: 'rgba(107,71,181,0.1)',
                                    tension: 0.4,
                                    fill: true
                                },
                                {
                                    label: 'Papers',
                                    data: data.papers,
                                    borderColor: '#f6ad55',
                                    backgroundColor: 'rgba(246,173,85,0.1)',
                                    tension: 0.4,
                                    fill: true
                                },
                                {
                                    label: 'Quizzes',
                                    data: data.quizzes,
                                    borderColor: '#38a169',
                                    backgroundColor: 'rgba(56,161,105,0.1)',
                                    tension: 0.4,
                                    fill: true
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'bottom'
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: 'rgba(0,0,0,0.05)'
                                    }
                                }
                            }
                        }
                    });
                }
            } catch (error) {
                console.error('Error loading activity chart:', error);
            }
        }

        // Load distribution chart
        async function loadDistributionChart() {
            try {
                const response = await fetch('../api/analytics/distribution.php');
                const data = await response.json();
                
                if (data.success) {
                    // Hide loading, show chart
                    document.getElementById('distribution-chart-loading').style.display = 'none';
                    const canvas = document.getElementById('distribution-chart');
                    canvas.style.display = 'block';
                    
                    // Destroy existing chart if it exists
                    if (distributionChart) {
                        distributionChart.destroy();
                    }
                    
                    // Create new chart
                    const ctx = canvas.getContext('2d');
                    distributionChart = new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: data.labels,
                            datasets: [{
                                data: data.values,
                                backgroundColor: [
                                    '#6b47b5',
                                    '#f6ad55',
                                    '#38a169',
                                    '#9f7aea',
                                    '#e53e3e'
                                ],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                }
                            },
                            cutout: '60%'
                        }
                    });
                }
            } catch (error) {
                console.error('Error loading distribution chart:', error);
            }
        }

        // Load recent activity
        async function loadRecentActivity() {
            try {
                const response = await fetch('../api/analytics/recent-activity.php');
                const data = await response.json();
                
                if (data.success) {
                    const activityList = document.getElementById('activity-list');
                    
                    if (data.activities.length === 0) {
                        activityList.innerHTML = `
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-info-circle"></i>
                                </div>
                                <div class="activity-content">
                                    <h4>No recent activity</h4>
                                    <p>Activities will appear here</p>
                                </div>
                                <div class="activity-time">-</div>
                            </div>
                        `;
                    } else {
                        activityList.innerHTML = data.activities.map(activity => `
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-${activity.icon}"></i>
                                </div>
                                <div class="activity-content">
                                    <h4>${escapeHtml(activity.title)}</h4>
                                    <p>${escapeHtml(activity.description)}</p>
                                </div>
                                <div class="activity-time">${escapeHtml(activity.time)}</div>
                            </div>
                        `).join('');
                    }
                }
            } catch (error) {
                console.error('Error loading recent activity:', error);
            }
        }

        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Theme Toggle
        const themeToggle = document.getElementById('theme-toggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', function() {
                const html = document.documentElement;
                const isDark = html.classList.contains('dark-mode');
                
                if (isDark) {
                    html.classList.remove('dark-mode');
                    this.innerHTML = '<i class="fas fa-moon"></i>';
                    fetch('../api/theme.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ theme: 'light' })
                    });
                    
                    // Update chart colors if they exist
                    if (activityChart) {
                        activityChart.options.scales.y.grid.color = 'rgba(0,0,0,0.05)';
                        activityChart.update();
                    }
                } else {
                    html.classList.add('dark-mode');
                    this.innerHTML = '<i class="fas fa-sun"></i>';
                    fetch('../api/theme.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ theme: 'dark' })
                    });
                    
                    // Update chart colors if they exist
                    if (activityChart) {
                        activityChart.options.scales.y.grid.color = 'rgba(255,255,255,0.1)';
                        activityChart.update();
                    }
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

        // Auto-refresh dashboard data every 60 seconds
        setInterval(loadDashboardData, 60000);

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Load all dashboard data
            loadDashboardData();
            
            // Animate elements on scroll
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

            document.querySelectorAll('.stat-card, .action-card, .activity-item').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'all 0.6s ease';
                observer.observe(el);
            });

            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(e) {
                const sidebar = document.getElementById('sidebar');
                const toggle = document.querySelector('.menu-toggle');
                
                if (window.innerWidth <= 768) {
                    if (!sidebar.contains(e.target) && !toggle.contains(e.target) && sidebar.classList.contains('show')) {
                        sidebar.classList.remove('show');
                    }
                }
            });
        });
    </script>
</body>
</html>