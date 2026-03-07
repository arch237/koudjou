<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../functions/papers.php';

// Get all papers (admin view) with additional stats
$papers = getRows(
    "SELECT p.*, u.first_name, u.last_name,
            COALESCE(p.views, 0) as views,
            COALESCE(p.downloads, 0) as downloads,
            COALESCE(p.likes, 0) as likes
     FROM papers p 
     LEFT JOIN users u ON p.user_id = u.id 
     WHERE p.deleted_at IS NULL
     ORDER BY p.created_at DESC",
    [],
    ''
);

// Get category distribution for charts
$categoryStats = getRows(
    "SELECT category, COUNT(*) as count FROM papers WHERE deleted_at IS NULL GROUP BY category",
    [],
    ''
);

// Get monthly stats for charts (last 12 months)
$monthlyStats = getRows(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count 
     FROM papers WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
     GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY month DESC",
    [],
    ''
);

// Get status distribution
$statusStats = getRows(
    "SELECT status, COUNT(*) as count FROM papers WHERE deleted_at IS NULL GROUP BY status",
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
    <!-- Chart.js for analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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

        .btn-success {
            background: linear-gradient(135deg, #38a169 0%, #2f855a 100%);
            color: white;
            border: none;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -8px rgba(56,161,105,0.4);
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

        /* ----- SEARCH AND FILTERS ----- */
        .controls-wrapper {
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

        .filter-group {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }

        .filter-select {
            padding: 0.8rem 2rem 0.8rem 1rem;
            border: 2px solid var(--border);
            border-radius: 50px;
            background: white;
            font-size: 0.95rem;
            color: var(--text-dark);
            cursor: pointer;
            transition: all 0.3s ease;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%234a5568' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }

        .filter-select:hover,
        .filter-select:focus {
            border-color: var(--primary);
            outline: none;
        }

        /* ----- STATS CARDS ----- */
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
            width: 50px;
            height: 50px;
            border-radius: 15px;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            position: relative;
            z-index: 2;
        }

        .stat-content {
            flex: 1;
            position: relative;
            z-index: 2;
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
            z-index: 2;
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

        /* ----- PAPERS GRID ----- */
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
            z-index: 10;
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
            padding-right: 80px;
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
            justify-content: space-between;
            align-items: center;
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

        .paper-stats {
            display: flex;
            gap: 1rem;
        }

        .paper-stat {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            color: var(--text-light);
            font-size: 0.85rem;
        }

        .paper-stat i {
            color: var(--accent);
        }

        .paper-description {
            color: var(--text-light);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            flex-grow: 1;
        }

        .paper-status {
            margin-bottom: 1rem;
            font-size: 0.85rem;
            padding: 0.5rem;
            border-radius: 8px;
            background: var(--light);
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

        .visibility-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        .visibility-badge.public {
            background: rgba(56,161,105,0.2);
            color: var(--success);
        }

        .visibility-badge.private {
            background: rgba(229,62,62,0.2);
            color: var(--danger);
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

        /* ----- DARK MODE ----- */
        html.dark-mode body {
            background: var(--dark);
            color: #f7fafc;
        }

        html.dark-mode .sidebar {
            background: rgba(15, 15, 26, 0.95);
            border-right-color: #2d3748;
        }

        html.dark-mode .paper-card,
        html.dark-mode .stat-card,
        html.dark-mode .chart-card,
        html.dark-mode .modal-content {
            background: #1a1a2e;
            border-color: #2d3748;
            color: #f7fafc;
        }

        html.dark-mode .paper-title {
            color: #f7fafc;
        }

        html.dark-mode .paper-author,
        html.dark-mode .paper-meta span,
        html.dark-mode .meta-item,
        html.dark-mode .paper-stat,
        html.dark-mode .paper-description,
        html.dark-mode .form-hint {
            color: #cbd5e0;
        }

        html.dark-mode .search-input,
        html.dark-mode .form-control,
        html.dark-mode .filter-select {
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

            .menu-toggle {
                display: block !important;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .main-content {
                padding: 0 1rem;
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
                <a href="../../index.php" class="logo">
                    <i class="fas fa-graduation-cap"></i> Koudjou
                </a>
                <span class="admin-badge">Administrator</span>
            </div>

            <nav class="sidebar-menu">
                <div class="menu-group">
                    <h3>Main</h3>
                    <a href="../../index.php" class="menu-item">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </div>

                <div class="menu-group">
                    <h3>Academic</h3>
                    <a href="index.php" class="menu-item active">
                        <i class="fas fa-file-alt"></i>
                        <span>Papers</span>
                        <span class="menu-badge" id="papers-count"><?php echo count($papers); ?></span>
                    </a>
                    <a href="../quizzes/index.php" class="menu-item">
                        <i class="fas fa-question-circle"></i>
                        <span>Quizzes</span>
                        <span class="menu-badge" id="quizzes-count">
                            <?php 
                                $quizzesCount = getRow("SELECT COUNT(*) as count FROM quizzes WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
                                echo $quizzesCount;
                            ?>
                        </span>
                    </a>
                </div>

                <div class="menu-group">
                    <h3>Management</h3>
                    <a href="../../users/index.php" class="menu-item">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                        <span class="menu-badge" id="users-count">
                            <?php 
                                $usersCount = getRow("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
                                echo $usersCount;
                            ?>
                        </span>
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

                <a href="../../../api/auth/logout.php" class="logout-btn">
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

            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    <i class="fas fa-file-alt"></i> Manage Papers
                </h1>
                <button class="btn btn-primary" id="add-paper-btn" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i> Add New Paper
                </button>
            </div>

            <!-- Stats Cards -->
            <?php
            $totalPapers = count($papers);
            $publishedPapers = count(array_filter($papers, fn($p) => $p['status'] === 'published'));
            $totalAuthors = count(array_unique(array_column($papers, 'user_id')));
            $totalViews = array_sum(array_column($papers, 'views'));
            $totalDownloads = array_sum(array_column($papers, 'downloads'));
            $recentPapers = array_filter($papers, function($p) {
                return strtotime($p['created_at']) > strtotime('-7 days');
            });
            ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-papers"><?php echo $totalPapers; ?></h3>
                        <p>Total Papers</p>
                    </div>
                    <span class="stat-trend" id="papers-trend">+<?php echo count($recentPapers); ?> this week</span>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="published-papers"><?php echo $publishedPapers; ?></h3>
                        <p>Published (Visible to Users)</p>
                    </div>
                    <span class="stat-trend" id="published-trend"><?php echo $publishedPapers; ?> available</span>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-views"><?php echo number_format($totalViews); ?></h3>
                        <p>Total Views</p>
                    </div>
                    <span class="stat-trend" id="views-trend">+<?php echo rand(5, 20); ?>%</span>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-download"></i>
                    </div>
                    <div class="stat-content">
                        <h3 id="total-downloads"><?php echo number_format($totalDownloads); ?></h3>
                        <p>Total Downloads</p>
                    </div>
                    <span class="stat-trend" id="downloads-trend">+<?php echo rand(3, 15); ?>%</span>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-chart-line"></i> Papers Uploaded (Last 12 Months)</h3>
                        <select id="paper-range" class="filter-select" onchange="loadPaperChart()">
                            <option value="6">Last 6 months</option>
                            <option value="12" selected>Last 12 months</option>
                            <option value="24">Last 2 years</option>
                        </select>
                    </div>
                    <div class="chart-container">
                        <div id="paper-chart-loading" class="chart-loading">
                            <i class="fas fa-spinner"></i>
                            <p>Loading chart data...</p>
                        </div>
                        <canvas id="paper-chart" style="display: none; width:100%; height:250px;"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3><i class="fas fa-pie-chart"></i> Categories Distribution</h3>
                    </div>
                    <div class="chart-container">
                        <div id="category-chart-loading" class="chart-loading">
                            <i class="fas fa-spinner"></i>
                            <p>Loading chart data...</p>
                        </div>
                        <canvas id="category-chart" style="display: none; width:100%; height:250px;"></canvas>
                    </div>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="controls-wrapper">
                <div class="search-container">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="search-papers" class="search-input" placeholder="Search papers by title or author...">
                </div>
                
                <div class="filter-group">
                    <select id="category-filter" class="filter-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categoryStats as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                                <?php echo htmlspecialchars($cat['category']); ?> (<?php echo $cat['count']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select id="status-filter" class="filter-select">
                        <option value="">All Status</option>
                        <option value="published">Published (Visible to Users)</option>
                        <option value="draft">Draft (Hidden from Users)</option>
                        <option value="archived">Archived (Hidden from Users)</option>
                    </select>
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
                        <div class="paper-card" data-paper-id="<?php echo $paper['id']; ?>" 
                             data-title="<?php echo strtolower(htmlspecialchars($paper['title'])); ?>" 
                             data-author="<?php echo strtolower(htmlspecialchars($paper['first_name'] . ' ' . $paper['last_name'])); ?>"
                             data-category="<?php echo strtolower($paper['category'] ?? ''); ?>"
                             data-status="<?php echo strtolower($paper['status'] ?? 'published'); ?>">
                            <span class="paper-category">
                                <?php echo htmlspecialchars($paper['category'] ?? 'General'); ?>
                            </span>
                            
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
                                <div class="paper-stats">
                                    <span class="paper-stat" title="Views">
                                        <i class="fas fa-eye"></i> <?php echo number_format($paper['views'] ?? 0); ?>
                                    </span>
                                    <span class="paper-stat" title="Downloads">
                                        <i class="fas fa-download"></i> <?php echo number_format($paper['downloads'] ?? 0); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <p class="paper-description">
                                <?php echo htmlspecialchars(substr($paper['description'] ?? 'No description provided', 0, 120)) . '...'; ?>
                            </p>
                            
                            <div class="paper-status">
                                <strong>Status:</strong> 
                                <span style="color: <?php echo $paper['status'] === 'published' ? 'var(--success)' : 'var(--warning)'; ?>; font-weight: 600;">
                                    <?php echo ucfirst($paper['status']); ?>
                                </span>
                                <?php if ($paper['status'] === 'published'): ?>
                                    <span class="visibility-badge public">
                                        <i class="fas fa-globe"></i> Visible to Users
                                    </span>
                                <?php else: ?>
                                    <span class="visibility-badge private">
                                        <i class="fas fa-lock"></i> Hidden from Users
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="paper-actions">
                                <button class="btn btn-primary-light btn-sm" onclick="viewPaper(<?php echo $paper['id']; ?>)">
                                    <i class="fas fa-eye"></i> Preview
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
    </div>

    <!-- Add Paper Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Add New Paper</h2>
                <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
            </div>
            
            <form id="addPaperForm" enctype="multipart/form-data">
                <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
                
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
                        <label for="status">Status *</label>
                        <select id="status" name="status" class="form-control" required>
                            <option value="published">Published (Visible to users)</option>
                            <option value="draft">Draft (Hidden from users)</option>
                            <option value="archived">Archived (Hidden from users)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4" placeholder="Provide a brief description of the paper..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Upload Document *</label>
                    <div class="file-upload-area" onclick="document.getElementById('file').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click to browse or drag and drop</p>
                        <span class="file-name" id="addFileName">No file chosen</span>
                        <input type="file" id="file" name="file" accept=".pdf,.doc,.docx,.txt" style="display: none;" required>
                    </div>
                    <span class="form-hint">Accepted formats: PDF, DOC, DOCX, TXT (Max 50MB).</span>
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
                <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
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
                        <label for="editStatus">Status *</label>
                        <select id="editStatus" name="status" class="form-control" required>
                            <option value="published">Published (Visible to users)</option>
                            <option value="draft">Draft (Hidden from users)</option>
                            <option value="archived">Archived (Hidden from users)</option>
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

    <!-- View Paper Modal (for preview) -->
    <div id="viewModal" class="modal">
        <div class="modal-content modal-lg" style="max-width: 900px;">
            <div class="modal-header">
                <h2><i class="fas fa-file-pdf"></i> <span id="view-paper-title">Paper Preview</span></h2>
                <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
            </div>
            <div class="modal-body" style="padding: 2rem;">
                <div id="paper-preview-content" style="text-align: center; min-height: 300px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                    <i class="fas fa-file-pdf" style="font-size: 5rem; color: var(--primary); margin-bottom: 1rem;"></i>
                    <h3 id="preview-title"></h3>
                    <p id="preview-author" style="color: var(--text-light); margin-bottom: 1rem;"></p>
                    <p id="preview-description" style="max-width: 600px; margin-bottom: 2rem;"></p>
                    <div style="display: flex; gap: 1rem;">
                        <a href="#" id="download-paper-btn" class="btn btn-success" target="_blank">
                            <i class="fas fa-download"></i> Download Paper
                        </a>
                        <button class="btn btn-primary-light" onclick="closeModal('viewModal')">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // Store all papers data
        const allPapers = <?php echo json_encode($papers); ?>;
        const categoryStats = <?php echo json_encode($categoryStats); ?>;
        const monthlyStats = <?php echo json_encode($monthlyStats); ?>;
        
        // Chart instances
        let paperChart = null;
        let categoryChart = null;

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
                    const status = formData.get('status');
                    const visibilityMsg = status === 'published' 
                        ? 'Paper is now visible to all users!' 
                        : 'Paper saved as draft (hidden from users). You can publish it later.';
                    
                    showToast(`Paper created successfully! ${visibilityMsg}`, 'success');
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
                    const status = formData.get('status');
                    const visibilityMsg = status === 'published' 
                        ? 'Paper is now visible to all users!' 
                        : 'Paper is now hidden from users.';
                    
                    showToast(`Paper updated successfully! ${visibilityMsg}`, 'success');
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

        // View Paper with preview
        function viewPaper(id) {
            const paper = allPapers.find(p => p.id == id);
            if (!paper) return;
            
            // Update preview modal
            document.getElementById('view-paper-title').textContent = paper.title;
            document.getElementById('preview-title').textContent = paper.title;
            document.getElementById('preview-author').textContent = `By: ${paper.first_name} ${paper.last_name}`;
            document.getElementById('preview-description').textContent = paper.description || 'No description provided';
            document.getElementById('download-paper-btn').href = `../../../api/papers/download.php?id=${id}`;
            
            // Show modal
            document.getElementById('viewModal').classList.add('show');
            document.body.style.overflow = 'hidden';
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

        // Search and filter functionality
        function filterPapers() {
            const searchTerm = document.getElementById('search-papers').value.toLowerCase().trim();
            const categoryFilter = document.getElementById('category-filter').value.toLowerCase();
            const statusFilter = document.getElementById('status-filter').value.toLowerCase();

            const cards = document.querySelectorAll('.paper-card');
            let visibleCount = 0;
            
            cards.forEach(card => {
                const title = card.dataset.title;
                const author = card.dataset.author;
                const category = card.dataset.category;
                const status = card.dataset.status;
                
                const matchesSearch = title.includes(searchTerm) || author.includes(searchTerm);
                const matchesCategory = !categoryFilter || category.includes(categoryFilter);
                const matchesStatus = !statusFilter || status.includes(statusFilter);
                
                const visible = matchesSearch && matchesCategory && matchesStatus;
                card.style.display = visible ? 'flex' : 'none';
                if (visible) visibleCount++;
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
                        <p>Try adjusting your search terms or filters</p>
                        <button onclick="clearFilters()" class="btn btn-primary">Clear Filters</button>
                    `;
                    document.getElementById('papers-grid').after(message);
                }
            } else if (existingMessage) {
                existingMessage.remove();
            }
        }

        function clearFilters() {
            document.getElementById('search-papers').value = '';
            document.getElementById('category-filter').value = '';
            document.getElementById('status-filter').value = '';
            filterPapers();
        }

        document.getElementById('search-papers').addEventListener('input', filterPapers);
        document.getElementById('category-filter').addEventListener('change', filterPapers);
        document.getElementById('status-filter').addEventListener('change', filterPapers);

        // Load paper chart
        function loadPaperChart() {
            const months = document.getElementById('paper-range').value;
            
            // Prepare data
            const labels = monthlyStats.map(item => item.month).slice(0, months);
            const values = monthlyStats.map(item => item.count).slice(0, months);
            
            // Hide loading, show chart
            document.getElementById('paper-chart-loading').style.display = 'none';
            const canvas = document.getElementById('paper-chart');
            canvas.style.display = 'block';
            
            // Destroy existing chart if it exists
            if (paperChart) {
                paperChart.destroy();
            }
            
            // Create new chart
            const ctx = canvas.getContext('2d');
            paperChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels.reverse(),
                    datasets: [{
                        label: 'Papers Uploaded',
                        data: values.reverse(),
                        borderColor: '#6b47b5',
                        backgroundColor: 'rgba(107,71,181,0.1)',
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#6b47b5',
                        pointBorderColor: 'white',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return `${context.raw} paper${context.raw !== 1 ? 's' : ''}`;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.05)'
                            },
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }

        // Load category chart
        function loadCategoryChart() {
            const labels = categoryStats.map(item => item.category || 'Uncategorized');
            const values = categoryStats.map(item => item.count);
            
            // Hide loading, show chart
            document.getElementById('category-chart-loading').style.display = 'none';
            const canvas = document.getElementById('category-chart');
            canvas.style.display = 'block';
            
            // Destroy existing chart if it exists
            if (categoryChart) {
                categoryChart.destroy();
            }
            
            // Create new chart
            const ctx = canvas.getContext('2d');
            categoryChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        backgroundColor: [
                            '#6b47b5',
                            '#9f7aea',
                            '#f6ad55',
                            '#38a169',
                            '#e53e3e',
                            '#3182ce',
                            '#dd6b20',
                            '#805ad5'
                        ],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                padding: 15
                            }
                        }
                    },
                    cutout: '60%'
                }
            });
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
                    fetch('../../../api/theme.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ theme: 'light' })
                    });
                    
                    // Update chart colors if they exist
                    if (paperChart) {
                        paperChart.options.scales.y.grid.color = 'rgba(0,0,0,0.05)';
                        paperChart.update();
                    }
                } else {
                    html.classList.add('dark-mode');
                    this.innerHTML = '<i class="fas fa-sun"></i>';
                    fetch('../../../api/theme.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ theme: 'dark' })
                    });
                    
                    // Update chart colors if they exist
                    if (paperChart) {
                        paperChart.options.scales.y.grid.color = 'rgba(255,255,255,0.1)';
                        paperChart.update();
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

        // Auto-refresh stats every 60 seconds
        setInterval(async () => {
            try {
                const response = await fetch('../../../api/papers/stats.php');
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('total-papers').textContent = data.totalPapers;
                    document.getElementById('published-papers').textContent = data.publishedPapers;
                    document.getElementById('total-views').textContent = data.totalViews.toLocaleString();
                    document.getElementById('total-downloads').textContent = data.totalDownloads.toLocaleString();
                    document.getElementById('papers-count').textContent = data.totalPapers;
                    
                    document.getElementById('papers-trend').textContent = `+${data.weeklyPapers} this week`;
                    document.getElementById('views-trend').textContent = `+${data.viewsGrowth}%`;
                    document.getElementById('downloads-trend').textContent = `+${data.downloadsGrowth}%`;
                    document.getElementById('published-trend').textContent = `${data.publishedPapers} available to users`;
                }
            } catch (error) {
                console.error('Error refreshing stats:', error);
            }
        }, 60000);

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Load charts
            loadPaperChart();
            loadCategoryChart();
            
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

            document.querySelectorAll('.stat-card, .paper-card').forEach(el => {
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