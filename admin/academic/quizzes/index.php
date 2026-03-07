<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../functions/quizzes.php';

// Get all PUBLISHED quizzes with question counts and creator info (same as students see)
$quizzes = getRows(
    "SELECT q.*, 
            COUNT(qq.id) as question_count, 
            COALESCE(AVG(qa.percentage), 0) as avg_score,
            COUNT(DISTINCT qa.user_id) as attempt_count,
            u.first_name, u.last_name
     FROM quizzes q 
     LEFT JOIN quiz_questions qq ON q.id = qq.quiz_id
     LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id AND qa.status = 'completed'
     LEFT JOIN users u ON q.user_id = u.id
     WHERE q.status = 'published' AND q.deleted_at IS NULL
     GROUP BY q.id
     ORDER BY q.created_at DESC LIMIT 100",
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
    <title>Manage Quizzes - Koudjou Admin</title>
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
            margin-bottom: 1.5rem;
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

        /* ----- QUIZZES GRID (matching pricing cards) ----- */
        .quizzes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .quiz-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 2px solid transparent;
            transition: all 0.3s ease;
            position: relative;
            animation: scaleIn 0.6s ease;
            display: flex;
            flex-direction: column;
        }

        .quiz-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: var(--card-hover-shadow);
        }

        .quiz-header {
            background: var(--gradient-1);
            color: white;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .quiz-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            animation: headerPulse 4s ease-in-out infinite;
        }

        @keyframes headerPulse {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(10px, 10px); }
        }

        .quiz-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            z-index: 2;
        }

        .badge-draft {
            background: rgba(254, 243, 199, 0.9);
            color: #92400e;
        }

        .badge-published {
            background: rgba(209, 250, 229, 0.9);
            color: #065f46;
        }

        .badge-archived {
            background: rgba(229, 231, 235, 0.9);
            color: #374151;
        }

        .quiz-header h3 {
            font-size: 1.4rem;
            margin: 0.5rem 0 1rem 0;
            position: relative;
            z-index: 2;
            padding-right: 80px;
        }

        .quiz-meta {
            display: flex;
            gap: 1.5rem;
            position: relative;
            z-index: 2;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .quiz-body {
            padding: 1.5rem;
            flex: 1;
        }

        .quiz-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: var(--light);
            border-radius: 15px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
        }

        .stat-label {
            font-size: 0.75rem;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .difficulty-badge {
            display: inline-block;
            padding: 0.35rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .difficulty-beginner {
            background: #d1fae5;
            color: #065f46;
        }

        .difficulty-intermediate {
            background: #fef3c7;
            color: #92400e;
        }

        .difficulty-advanced {
            background: #fee2e2;
            color: #991b1b;
        }

        .quiz-description {
            color: var(--text-light);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }

        .quiz-footer {
            padding: 1rem 1.5rem;
            background: var(--light);
            border-top: 1px solid var(--border);
            display: flex;
            gap: 0.75rem;
        }

        .quiz-footer .btn {
            flex: 1;
            padding: 0.6rem;
            font-size: 0.9rem;
        }

        /* ----- QUESTION MANAGEMENT MODAL ----- */
        .questions-container {
            max-height: 400px;
            overflow-y: auto;
            padding: 0.5rem;
        }

        .question-item {
            background: var(--light);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }

        .question-item:hover {
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(107,71,181,0.1);
        }

        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .question-type {
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            background: rgba(107,71,181,0.1);
            color: var(--primary);
        }

        .question-points {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .question-text {
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
        }

        .question-options {
            margin: 0.75rem 0;
            padding-left: 1rem;
        }

        .option-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.3rem 0;
            font-size: 0.9rem;
        }

        .option-correct {
            color: var(--success);
            font-weight: 600;
        }

        .question-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
            margin-top: 0.75rem;
            padding-top: 0.75rem;
            border-top: 1px dashed var(--border);
        }

        .btn-small {
            padding: 0.4rem 0.8rem;
            border: none;
            border-radius: 6px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .btn-small:hover {
            transform: translateY(-1px);
        }

        .btn-edit {
            background: var(--info);
            color: white;
        }

        .btn-delete {
            background: var(--danger);
            color: white;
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

        .modal-lg {
            max-width: 800px;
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

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .checkbox-group label {
            margin: 0;
            cursor: pointer;
        }

        /* ----- OPTIONS CONTAINER ----- */
        .options-container {
            margin-top: 1rem;
        }

        .option-row {
            display: flex;
            gap: 1rem;
            align-items: center;
            margin-bottom: 0.75rem;
            padding: 0.5rem;
            background: var(--light);
            border-radius: 10px;
        }

        .option-row input[type="text"] {
            flex: 1;
            padding: 0.6rem;
            border: 2px solid var(--border);
            border-radius: 8px;
            font-size: 0.95rem;
        }

        .option-row input[type="radio"],
        .option-row input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }

        .remove-option {
            background: none;
            border: none;
            color: var(--danger);
            cursor: pointer;
            font-size: 1.2rem;
            padding: 0.2rem 0.5rem;
            border-radius: 5px;
            transition: all 0.2s ease;
        }

        .remove-option:hover {
            background: rgba(229,62,62,0.1);
        }

        .add-option-btn {
            background: none;
            border: 2px dashed var(--primary);
            color: var(--primary);
            padding: 0.6rem;
            border-radius: 10px;
            width: 100%;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .add-option-btn:hover {
            background: rgba(107,71,181,0.1);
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

        html.dark-mode .quiz-card,
        html.dark-mode .stat-card,
        html.dark-mode .modal-content {
            background: #1a1a2e;
            border-color: #2d3748;
            color: #f7fafc;
        }

        html.dark-mode .quiz-body,
        html.dark-mode .quiz-footer {
            background: #1a1a2e;
        }

        html.dark-mode .quiz-stats {
            background: #2d3748;
        }

        html.dark-mode .stat-label,
        html.dark-mode .quiz-description,
        html.dark-mode .question-points {
            color: #cbd5e0;
        }

        html.dark-mode .question-item {
            background: #2d3748;
            border-color: #4a5568;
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

        html.dark-mode .option-row {
            background: #2d3748;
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

        /* ----- RESPONSIVE ----- */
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

            .quizzes-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .quiz-footer {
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
                    <a href="../papers/index.php" class="menu-item">
                        <i class="fas fa-file-alt"></i>
                        <span>Papers</span>
                        <span class="menu-badge">
                            <?php 
                                $papersCount = getRow("SELECT COUNT(*) as count FROM papers WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
                                echo $papersCount;
                            ?>
                        </span>
                    </a>
                    <a href="index.php" class="menu-item active">
                        <i class="fas fa-question-circle"></i>
                        <span>Quizzes</span>
                        <span class="menu-badge"><?php echo count($quizzes); ?></span>
                    </a>
                </div>

                <div class="menu-group">
                    <h3>Management</h3>
                    <a href="../../users/index.php" class="menu-item">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                        <span class="menu-badge">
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
                    <i class="fas fa-question-circle"></i> Manage Quizzes
                </h1>
                <div style="display: flex; gap: 0.75rem;">
                    <!-- Create with AI button hidden but functionality maintained -->
                    <a href="create.php" class="btn btn-primary" style="display: none; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);">
                        <i class="fas fa-sparkles"></i> Create with AI
                    </a>
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus-circle"></i> Create New Quiz
                    </button>
                </div>
            </div>

            <!-- Stats Cards -->
            <?php
            $totalQuizzes = count($quizzes);
            $totalQuestions = array_sum(array_column($quizzes, 'question_count'));
            $totalAttempts = array_sum(array_column($quizzes, 'attempt_count'));
            $avgScore = $totalAttempts > 0 ? round(array_sum(array_column($quizzes, 'avg_score')) / $totalQuizzes, 1) : 0;
            ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalQuizzes; ?></h3>
                        <p>Total Quizzes</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalQuestions; ?></h3>
                        <p>Total Questions</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalAttempts; ?></h3>
                        <p>Total Attempts</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $avgScore; ?>%</h3>
                        <p>Avg. Score</p>
                    </div>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="controls-wrapper">
                <div class="search-container">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="search-input" class="search-input" placeholder="Search quizzes by title...">
                </div>
                
                <div class="filter-group">
                    <select id="difficulty-filter" class="filter-select">
                        <option value="">All Difficulties</option>
                        <option value="beginner">Beginner</option>
                        <option value="intermediate">Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                    
                    <select id="status-filter" class="filter-select">
                        <option value="">All Status</option>
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                        <option value="archived">Archived</option>
                    </select>
                    
                    <select id="category-filter" class="filter-select">
                        <option value="">All Categories</option>
                        <option value="Science">Science</option>
                        <option value="Mathematics">Mathematics</option>
                        <option value="Literature">Literature</option>
                        <option value="History">History</option>
                        <option value="Technology">Technology</option>
                        <option value="Languages">Languages</option>
                    </select>
                </div>
            </div>

            <!-- Quizzes Grid -->
            <?php if (empty($quizzes)): ?>
                <div class="empty-state">
                    <i class="fas fa-question-circle"></i>
                    <h3>No Quizzes Yet</h3>
                    <p>Get started by creating your first quiz</p>
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus-circle"></i> Create Your First Quiz
                    </button>
                </div>
            <?php else: ?>
                <div class="quizzes-grid" id="quizzes-container">
                    <?php foreach ($quizzes as $quiz): ?>
                    <div class="quiz-card" data-quiz-id="<?php echo $quiz['id']; ?>" data-difficulty="<?php echo $quiz['difficulty']; ?>" data-status="<?php echo $quiz['status']; ?>" data-category="<?php echo $quiz['category']; ?>" data-title="<?php echo strtolower(htmlspecialchars($quiz['title'])); ?>">
                        <div class="quiz-header">
                            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                                <div class="quiz-badge badge-<?php echo $quiz['status']; ?>">
                                    <?php echo ucfirst($quiz['status']); ?>
                                </div>
                                <?php if ($quiz['status'] === 'published'): ?>
                                    <span style="background: #4CAF50; color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">
                                        <i class="fas fa-eye"></i> LIVE for Students
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                            
                            <div style="font-size: 0.85rem; color: var(--text-light); margin-top: 0.25rem;">
                                <i class="fas fa-user"></i> By: <?php echo htmlspecialchars($quiz['first_name'] . ' ' . $quiz['last_name']); ?>
                            </div>
                            
                            <div class="quiz-meta">
                                <div class="meta-item">
                                    <i class="fas fa-list"></i>
                                    <?php echo $quiz['question_count']; ?> questions
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $quiz['duration'] ?? 0; ?> min
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-trophy"></i>
                                    <?php echo $quiz['passing_score'] ?? 70; ?>% pass
                                </div>
                            </div>
                        </div>

                        <div class="quiz-body">
                            <div class="difficulty-badge difficulty-<?php echo $quiz['difficulty']; ?>">
                                <?php echo ucfirst($quiz['difficulty']); ?>
                            </div>

                            <div class="quiz-stats">
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $quiz['attempt_count']; ?></div>
                                    <div class="stat-label">Attempts</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo round($quiz['avg_score'], 1); ?>%</div>
                                    <div class="stat-label">Avg Score</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $quiz['category'] ?? 'General'; ?></div>
                                    <div class="stat-label">Category</div>
                                </div>
                            </div>

                            <?php if (!empty($quiz['description'])): ?>
                            <p class="quiz-description">
                                <?php echo htmlspecialchars(substr($quiz['description'], 0, 120)) . (strlen($quiz['description']) > 120 ? '...' : ''); ?>
                            </p>
                            <?php endif; ?>

                            <div style="font-size: 0.85rem; color: var(--text-light);">
                                <i class="fas fa-calendar-alt"></i> 
                                Created: <?php echo date('M d, Y', strtotime($quiz['created_at'])); ?>
                                <?php if ($quiz['updated_at'] !== $quiz['created_at']): ?>
                                    <span style="margin-left: 1rem;">
                                        <i class="fas fa-sync-alt"></i> Updated: <?php echo date('M d, Y H:i', strtotime($quiz['updated_at'])); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="quiz-footer">
                            <button class="btn btn-success btn-sm" onclick="manageQuestions(<?php echo $quiz['id']; ?>, '<?php echo htmlspecialchars(addslashes($quiz['title'])); ?>')">
                                <i class="fas fa-tasks"></i> Questions
                            </button>
                            <button class="btn btn-primary-light btn-sm" onclick="editQuiz(<?php echo $quiz['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <?php if ($quiz['status'] === 'draft'): ?>
                                <button class="btn btn-warning btn-sm" onclick="togglePublish(<?php echo $quiz['id']; ?>, 'Publish this quiz?')">
                                    <i class="fas fa-arrow-circle-up"></i> Publish
                                </button>
                            <?php else: ?>
                                <button class="btn btn-warning btn-sm" onclick="togglePublish(<?php echo $quiz['id']; ?>, 'Unpublish this quiz and hide from students?')">
                                    <i class="fas fa-arrow-circle-down"></i> Unpublish
                                </button>
                            <?php endif; ?>
                            <button class="btn btn-danger btn-sm" onclick="deleteQuiz(<?php echo $quiz['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Add/Edit Quiz Modal -->
    <div id="quiz-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> <span id="modal-quiz-title">Create New Quiz</span></h2>
                <button class="modal-close" onclick="closeModal('quiz-modal')">&times;</button>
            </div>
            
            <form id="quiz-form">
                <input type="hidden" id="quiz-id" name="id">
                
                <div class="form-group">
                    <label for="quiz-title">Quiz Title *</label>
                    <input type="text" id="quiz-title" name="title" class="form-control" placeholder="Enter quiz title" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="quiz-category">Category *</label>
                        <select id="quiz-category" name="category" class="form-control" required>
                            <option value="">Select Category</option>
                            <option value="Science">Science</option>
                            <option value="Mathematics">Mathematics</option>
                            <option value="Literature">Literature</option>
                            <option value="History">History</option>
                            <option value="Technology">Technology</option>
                            <option value="Languages">Languages</option>
                            <option value="General">General</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quiz-difficulty">Difficulty *</label>
                        <select id="quiz-difficulty" name="difficulty" class="form-control" required>
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="advanced">Advanced</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="quiz-description">Description</label>
                    <textarea id="quiz-description" name="description" class="form-control" rows="3" placeholder="Describe what this quiz covers..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="quiz-duration">Duration (minutes)</label>
                        <input type="number" id="quiz-duration" name="duration" class="form-control" min="5" max="180" value="30">
                    </div>
                    
                    <div class="form-group">
                        <label for="quiz-passing-score">Passing Score (%)</label>
                        <input type="number" id="quiz-passing-score" name="passing_score" class="form-control" min="0" max="100" value="70">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="quiz-status">Status *</label>
                        <select id="quiz-status" name="status" class="form-control" required>
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="quiz-is-public" name="is_public" checked>
                        <label for="quiz-is-public">Make Public</label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-primary-light" onclick="closeModal('quiz-modal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Quiz</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Manage Questions Modal -->
    <div id="questions-modal" class="modal">
        <div class="modal-content modal-lg">
            <div class="modal-header">
                <h2><i class="fas fa-tasks"></i> Questions: <span id="modal-questions-title"></span></h2>
                <button class="modal-close" onclick="closeModal('questions-modal')">&times;</button>
            </div>
            
            <div class="modal-body">
                <div style="background: #e3f2fd; border-left: 4px solid #6b47b5; padding: 1rem; margin-bottom: 1.5rem; border-radius: 4px;">
                    <p style="margin: 0; color: #1565c0; font-size: 0.95rem;">
                        <i class="fas fa-info-circle"></i> <strong>MCQ Standard Format:</strong> Each question should have multiple choice options with one marked as correct.
                    </p>
                </div>

                <div id="questions-container" class="questions-container"></div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button class="btn btn-primary" id="add-question-btn" style="flex: 1;" onclick="openQuestionModal()">
                        <i class="fas fa-plus-circle"></i> Add New Question
                    </button>
                    <button class="btn btn-success" id="publish-quiz-btn" style="flex: 1;" onclick="publishQuiz()" title="Publish quiz so students can take it">
                        <i class="fas fa-check-circle"></i> Publish Quiz
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Question Modal -->
    <div id="question-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-question-circle"></i> <span id="modal-question-title">Add Question</span></h2>
                <button class="modal-close" onclick="closeModal('question-modal')">&times;</button>
            </div>
            
            <form id="question-form">
                <input type="hidden" id="question-id" name="id">
                <input type="hidden" id="question-quiz-id" name="quiz_id">
                
                <div class="form-group">
                    <label for="question-type">Question Type *</label>
                    <select id="question-type" name="question_type" class="form-control" required onchange="updateQuestionUI()">
                        <option value="multiple_choice">Multiple Choice</option>
                        <option value="true_false">True/False</option>
                        <option value="short_answer">Short Answer</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="question-text">Question Text *</label>
                    <textarea id="question-text" name="question_text" class="form-control" rows="3" required placeholder="Enter your question"></textarea>
                </div>

                <div id="options-section">
                    <label>Answer Options *</label>
                    <div id="options-container" class="options-container"></div>
                    <button type="button" class="add-option-btn" onclick="addOption()">
                        <i class="fas fa-plus"></i> Add Option
                    </button>
                </div>

                <div class="form-group">
                    <label for="question-points">Points</label>
                    <input type="number" id="question-points" name="points" class="form-control" min="1" max="100" value="1">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-primary-light" onclick="closeModal('question-modal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Question</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // Store data
        const allQuizzes = <?php echo json_encode($quizzes); ?>;
        let currentQuizId = null;
        let currentQuestionId = null;
        let questions = [];

        // Toast notification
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
            currentQuizId = null;
            document.getElementById('quiz-form').reset();
            document.getElementById('quiz-id').value = '';
            document.getElementById('modal-quiz-title').textContent = 'Create New Quiz';
            document.getElementById('quiz-modal').classList.add('show');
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

        // Quiz form submission
        document.getElementById('quiz-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Saving...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../../api/quizzes/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const quizId = result.quiz_id;
                    const quizTitle = formData.get('title');
                    
                    showToast('Quiz created! Now add MCQ questions...', 'success');
                    
                    // Close quiz modal and open manage questions modal
                    closeModal('quiz-modal');
                    
                    // Give a brief moment for modal to close, then open questions modal
                    setTimeout(() => {
                        currentQuizId = quizId;
                        document.getElementById('modal-questions-title').textContent = quizTitle;
                        document.getElementById('questions-modal').classList.add('show');
                        // Initialize empty questions array for new quiz
                        questions = [];
                        displayQuestions();
                    }, 300);
                } else {
                    showToast(result.message || 'Failed to save quiz', 'error');
                }
            } catch (error) {
                showToast('Error saving quiz: ' + error.message, 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        });

        // Edit quiz
        function editQuiz(id) {
            const quiz = allQuizzes.find(q => q.id == id);
            if (quiz) {
                currentQuizId = id;
                document.getElementById('quiz-id').value = quiz.id;
                document.getElementById('quiz-title').value = quiz.title;
                document.getElementById('quiz-description').value = quiz.description || '';
                document.getElementById('quiz-category').value = quiz.category || '';
                document.getElementById('quiz-difficulty').value = quiz.difficulty;
                document.getElementById('quiz-duration').value = quiz.duration || 30;
                document.getElementById('quiz-passing-score').value = quiz.passing_score || 70;
                document.getElementById('quiz-status').value = quiz.status;
                document.getElementById('quiz-is-public').checked = quiz.is_public == 1;
                document.getElementById('modal-quiz-title').textContent = 'Edit Quiz';
                document.getElementById('quiz-modal').classList.add('show');
            }
        }

        // Delete quiz
        function deleteQuiz(id) {
            if (confirm('Are you sure you want to delete this quiz? This will also delete all questions and results.')) {
                fetch('../../../api/quizzes/delete.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showToast('Quiz deleted successfully!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast(result.message || 'Failed to delete quiz', 'error');
                    }
                })
                .catch(error => {
                    showToast('Error deleting quiz: ' + error.message, 'error');
                });
            }
        }

        // Toggle publish/unpublish quiz
        function togglePublish(id, confirmMessage) {
            if (confirm(confirmMessage)) {
                const quizCard = document.querySelector(`.quiz-card[data-quiz-id="${id}"]`);
                const currentStatus = quizCard.getAttribute('data-status');
                const newStatus = currentStatus === 'published' ? 'draft' : 'published';

                const formData = new FormData();
                formData.append('id', id);
                formData.append('status', newStatus);

                fetch('../../../api/quizzes/save.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showToast(newStatus === 'published' ? 'Quiz published! Students can now take it.' : 'Quiz unpublished. Students can no longer see it.', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast(result.message || 'Failed to update quiz status', 'error');
                    }
                })
                .catch(error => {
                    showToast('Error updating quiz: ' + error.message, 'error');
                });
            }
        }

        // Question management
        async function manageQuestions(quizId, quizTitle) {
            currentQuizId = quizId;
            document.getElementById('modal-questions-title').textContent = quizTitle;
            document.getElementById('questions-modal').classList.add('show');
            await loadQuestions();
        }

        async function loadQuestions() {
            try {
                const response = await fetch(`../../../api/quizzes/index.php?quiz_id=${currentQuizId}&action=get_questions`);
                const data = await response.json();
                
                if (data.success) {
                    questions = data.questions || [];
                    displayQuestions();
                } else {
                    console.error('API Error:', data.message);
                    showToast(data.message || 'Failed to load questions', 'error');
                }
            } catch (error) {
                console.error('Error loading questions:', error);
                showToast('Error loading questions: ' + error.message, 'error');
            }
        }

        function displayQuestions() {
            const container = document.getElementById('questions-container');
            
            if (questions.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 2rem; color: var(--text-light);">
                        <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                        <p>No questions yet. Add your first question!</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = questions.map(q => `
                <div class="question-item" data-question-id="${q.id}">
                    <div class="question-header">
                        <span class="question-type">${formatQuestionType(q.question_type)}</span>
                        <span class="question-points">${q.points || 1} points</span>
                    </div>
                    <div class="question-text">${escapeHtml(q.question_text)}</div>
                    
                    ${q.options ? `
                        <div class="question-options">
                            ${JSON.parse(q.options).map(opt => `
                                <div class="option-item">
                                    ${opt.is_correct ? '<i class="fas fa-check-circle option-correct"></i>' : '<i class="far fa-circle"></i>'}
                                    <span>${escapeHtml(opt.text)}</span>
                                </div>
                            `).join('')}
                        </div>
                    ` : ''}
                    
                    <div class="question-actions">
                        <button class="btn-small btn-edit" onclick="editQuestion(${q.id})">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button class="btn-small btn-delete" onclick="deleteQuestion(${q.id})">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            `).join('');
        }

        function formatQuestionType(type) {
            const types = {
                'multiple_choice': 'Multiple Choice',
                'true_false': 'True/False',
                'short_answer': 'Short Answer'
            };
            return types[type] || type;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function openQuestionModal() {
            currentQuestionId = null;
            document.getElementById('question-form').reset();
            document.getElementById('question-id').value = '';
            document.getElementById('question-quiz-id').value = currentQuizId;
            document.getElementById('question-type').value = 'multiple_choice';
            document.getElementById('modal-question-title').textContent = 'Add Question';
            updateQuestionUI();
            document.getElementById('question-modal').classList.add('show');
        }

        function editQuestion(id) {
            const question = questions.find(q => q.id == id);
            if (question) {
                currentQuestionId = id;
                document.getElementById('question-id').value = question.id;
                document.getElementById('question-quiz-id').value = currentQuizId;
                document.getElementById('question-type').value = question.question_type;
                document.getElementById('question-text').value = question.question_text;
                document.getElementById('question-points').value = question.points || 1;
                
                updateQuestionUI();
                
                // Load options if they exist
                if (question.options) {
                    const options = JSON.parse(question.options);
                    const container = document.getElementById('options-container');
                    container.innerHTML = '';
                    
                    options.forEach((opt, index) => {
                        addOption(opt.text, opt.is_correct);
                    });
                }
                
                document.getElementById('modal-question-title').textContent = 'Edit Question';
                document.getElementById('question-modal').classList.add('show');
            }
        }

        function updateQuestionUI() {
            const type = document.getElementById('question-type').value;
            const optionsSection = document.getElementById('options-section');
            const container = document.getElementById('options-container');
            
            if (type === 'multiple_choice' || type === 'true_false') {
                optionsSection.style.display = 'block';
                container.innerHTML = '';
                
                if (type === 'true_false') {
                    // Add True/False options
                    addOption('True', false);
                    addOption('False', false);
                } else {
                    // Start with 4 empty options for multiple choice
                    for (let i = 0; i < 4; i++) {
                        addOption('', false);
                    }
                }
            } else {
                optionsSection.style.display = 'none';
            }
        }

        function addOption(text = '', isCorrect = false) {
            const container = document.getElementById('options-container');
            const optionCount = container.children.length;
            const type = document.getElementById('question-type').value;
            
            const optionDiv = document.createElement('div');
            optionDiv.className = 'option-row';
            
            const input = document.createElement('input');
            input.type = 'text';
            input.placeholder = `Option ${optionCount + 1}`;
            input.value = text;
            input.required = true;
            
            const correctInput = document.createElement('input');
            correctInput.type = type === 'multiple_choice' ? 'radio' : 'checkbox';
            correctInput.name = type === 'multiple_choice' ? 'correct_option' : 'correct_options';
            correctInput.checked = isCorrect;
            
            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'remove-option';
            removeBtn.innerHTML = '<i class="fas fa-times"></i>';
            removeBtn.onclick = function() {
                if (container.children.length > 2) {
                    optionDiv.remove();
                } else {
                    showToast('Minimum 2 options required', 'error');
                }
            };
            
            optionDiv.appendChild(input);
            optionDiv.appendChild(correctInput);
            optionDiv.appendChild(removeBtn);
            
            container.appendChild(optionDiv);
        }

        // Question form submission
        document.getElementById('question-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('action', 'save_question');
            formData.append('quiz_id', currentQuizId);
            
            if (currentQuestionId) {
                formData.append('id', currentQuestionId);
            }
            
            formData.append('question_text', document.getElementById('question-text').value);
            formData.append('question_type', document.getElementById('question-type').value);
            formData.append('points', document.getElementById('question-points').value);
            
            // Collect options for multiple choice and true/false
            const type = document.getElementById('question-type').value;
            if (type === 'multiple_choice' || type === 'true_false') {
                const options = [];
                const optionRows = document.querySelectorAll('.option-row');
                
                optionRows.forEach(row => {
                    const text = row.querySelector('input[type="text"]').value;
                    const isCorrect = row.querySelector('input[type="radio"], input[type="checkbox"]').checked;
                    
                    if (text.trim()) {
                        options.push({
                            text: text,
                            is_correct: isCorrect ? 1 : 0
                        });
                    }
                });
                
                // Validate that at least one correct answer is selected
                if (!options.some(opt => opt.is_correct)) {
                    showToast('Please select at least one correct answer', 'error');
                    return;
                }
                
                formData.append('options', JSON.stringify(options));
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Saving...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../../api/quizzes/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Question saved successfully!', 'success');
                    closeModal('question-modal');
                    await loadQuestions();
                } else {
                    showToast(result.message || 'Failed to save question', 'error');
                }
            } catch (error) {
                showToast('Error saving question: ' + error.message, 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        });

        // Delete question
        function deleteQuestion(id) {
            if (confirm('Delete this question?')) {
                fetch('../../../api/quizzes/delete.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        action: 'delete_question',
                        id: id 
                    })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showToast('Question deleted successfully!', 'success');
                        loadQuestions();
                    } else {
                        showToast(result.message || 'Failed to delete question', 'error');
                    }
                })
                .catch(error => {
                    showToast('Error deleting question: ' + error.message, 'error');
                });
            }
        }

        // Publish Quiz - Update status to published so students can see it
        async function publishQuiz() {
            // Check if quiz has at least one question
            if (questions.length === 0) {
                showToast('Please add at least one MCQ question before publishing', 'error');
                return;
            }

            if (confirm(`Publish this quiz? It will be available for students to take.`)) {
                try {
                    const formData = new FormData();
                    formData.append('id', currentQuizId);
                    formData.append('status', 'published');
                    
                    const response = await fetch('../../../api/quizzes/save.php', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        showToast('Quiz published successfully! Students can now take it.', 'success');
                        closeModal('questions-modal');
                        // Reload the quizzes list
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showToast(result.message || 'Failed to publish quiz', 'error');
                    }
                } catch (error) {
                    showToast('Error publishing quiz: ' + error.message, 'error');
                }
            }
        }

        // Search and filter
        document.getElementById('search-input').addEventListener('input', filterQuizzes);
        document.getElementById('difficulty-filter').addEventListener('change', filterQuizzes);
        document.getElementById('status-filter').addEventListener('change', filterQuizzes);
        document.getElementById('category-filter').addEventListener('change', filterQuizzes);

        function filterQuizzes() {
            const searchTerm = document.getElementById('search-input').value.toLowerCase();
            const difficultyFilter = document.getElementById('difficulty-filter').value;
            const statusFilter = document.getElementById('status-filter').value;
            const categoryFilter = document.getElementById('category-filter').value;

            const cards = document.querySelectorAll('.quiz-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const title = card.dataset.title || '';
                const difficulty = card.dataset.difficulty;
                const status = card.dataset.status;
                const category = card.dataset.category;

                const matchesSearch = title.includes(searchTerm);
                const matchesDifficulty = !difficultyFilter || difficulty === difficultyFilter;
                const matchesStatus = !statusFilter || status === statusFilter;
                const matchesCategory = !categoryFilter || category === categoryFilter;

                const visible = matchesSearch && matchesDifficulty && matchesStatus && matchesCategory;
                card.style.display = visible ? 'flex' : 'none';
                if (visible) visibleCount++;
            });

            // Show/hide no results message
            const existingMessage = document.getElementById('no-results-message');
            if (visibleCount === 0 && cards.length > 0) {
                if (!existingMessage) {
                    const message = document.createElement('div');
                    message.id = 'no-results-message';
                    message.className = 'empty-state';
                    message.innerHTML = `
                        <i class="fas fa-search"></i>
                        <h3>No quizzes found</h3>
                        <p>Try adjusting your filters</p>
                    `;
                    document.getElementById('quizzes-container').after(message);
                }
            } else if (existingMessage) {
                existingMessage.remove();
            }
        }

        // Theme toggle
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

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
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

            document.querySelectorAll('.stat-card, .quiz-card').forEach(el => {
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