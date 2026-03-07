<?php
// Dashboard Page - Uses master template
$page_title = 'Dashboard';
$active_menu = 'dashboard';

function render_page_content() {
    global $user_id, $user_name, $user_role;

    // Get user-specific stats for initial load
    $userStats = getUserStats($user_id);
    
    // Get recent papers from admins that are published (cached for 10 minutes)
    $papers = getCachedRows(
        "SELECT p.*, u.first_name, u.last_name, 
                COALESCE(p.views_count, 0) as views_count,
                COALESCE(p.likes_count, 0) as likes_count,
                COALESCE(p.comments_count, 0) as comments_count
         FROM papers p
         LEFT JOIN users u ON p.user_id = u.id
         WHERE p.status = 'published' AND p.visibility = 'public' AND p.deleted_at IS NULL
         ORDER BY p.created_at DESC LIMIT 6",
        [],
        '',
        600 // 10 minutes
    );

    // Get ongoing quiz attempts (incomplete quizzes) - NOT CACHED for real-time progress
    $ongoing_quizzes = getRows(
        "SELECT qa.id as attempt_id, qa.status, qa.started_at, q.*, u.first_name, u.last_name,
                COALESCE(q.total_questions, 0) as total_questions,
                COUNT(DISTINCT qua.id) as answered_count
         FROM quiz_attempts qa
         JOIN quizzes q ON qa.quiz_id = q.id
         LEFT JOIN users u ON q.user_id = u.id
         LEFT JOIN quiz_user_answers qua ON qa.id = qua.attempt_id
         WHERE qa.user_id = ? AND qa.status = 'in_progress' AND q.deleted_at IS NULL
         GROUP BY qa.id
         ORDER BY qa.started_at DESC LIMIT 5",
        [$user_id],
        'i'
    );
    
    // Get recent quizzes that are public (cached for 10 minutes)
    $quizzes = getCachedRows(
        "SELECT q.*, u.first_name, u.last_name,
                COALESCE(q.total_questions, 0) as total_questions
         FROM quizzes q
         LEFT JOIN users u ON q.user_id = u.id
         WHERE q.status = 'published' AND q.is_public = 1 AND q.deleted_at IS NULL
         ORDER BY q.created_at DESC LIMIT 6",
        [],
        '',
        600 // 10 minutes
    );

    // Get recent forum discussions (cached for 5 minutes)
    $discussions = getCachedRows(
        "SELECT d.*, u.first_name, u.last_name,
                COALESCE(d.replies_count, 0) as replies_count,
                COALESCE(d.views_count, 0) as views_count
         FROM forum_discussions d
         LEFT JOIN users u ON d.user_id = u.id
         WHERE d.deleted_at IS NULL
         ORDER BY d.created_at DESC LIMIT 5",
        [],
        '',
        300 // 5 minutes
    );

    // Get user's recent activity (cached for 5 minutes)
    $userActivity = getCachedRows(
        "SELECT * FROM (
            SELECT 'paper' as type, 'Viewed' as action, p.title as item, uh.created_at 
            FROM user_history uh
            JOIN papers p ON uh.item_id = p.id
            WHERE uh.user_id = ? AND uh.action = 'view_paper'
            UNION ALL
            SELECT 'quiz' as type, 'Completed' as action, q.title as item, qr.completed_at as created_at
            FROM quiz_results qr
            JOIN quizzes q ON qr.quiz_id = q.id
            WHERE qr.user_id = ? AND qr.completed_at IS NOT NULL
            UNION ALL
            SELECT 'forum' as type, 'Posted' as action, fd.title as item, fd.created_at
            FROM forum_discussions fd
            WHERE fd.user_id = ?
            ORDER BY created_at DESC LIMIT 10
        ) as activity ORDER BY created_at DESC LIMIT 5",
        [$user_id, $user_id, $user_id],
        'iii',
        300
    );

    // Get recommended content based on user interests (cached for 15 minutes)
    $recommended = getCachedRows(
        "SELECT p.*, u.first_name, u.last_name,
                'paper' as content_type, p.category as interest_match
         FROM papers p
         LEFT JOIN users u ON p.user_id = u.id
         WHERE p.status = 'published' AND p.visibility = 'public' AND p.deleted_at IS NULL
         AND p.category IN (
            SELECT category FROM user_interests WHERE user_id = ?
         )
         ORDER BY p.created_at DESC LIMIT 3",
        [$user_id],
        'i',
        900
    );
?>

    <!-- Chart.js for analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        /* Additional dashboard-specific styles */
        :root {
            --primary: #6b47b5;
            --secondary: #9f7aea;
            --accent: #f6ad55;
            --success: #38a169;
            --danger: #e53e3e;
            --info: #3182ce;
            --warning: #dd6b20;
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

        /* Welcome Section */
        .welcome-section {
            margin-bottom: 2.5rem;
        }

        .welcome-card {
            background: linear-gradient(135deg, rgba(107,71,181,0.1) 0%, rgba(159,122,234,0.1) 100%);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 2.5rem;
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }

        .welcome-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(107,71,181,0.1) 0%, transparent 70%);
            animation: welcomePulse 10s ease-in-out infinite;
        }

        @keyframes welcomePulse {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(5%, 5%); }
        }

        .welcome-card h2 {
            font-size: 2.2rem;
            margin-bottom: 1rem;
            background: var(--gradient-1);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            position: relative;
            z-index: 2;
        }

        .welcome-card p {
            color: var(--text-light);
            font-size: 1.1rem;
            max-width: 600px;
            position: relative;
            z-index: 2;
        }

        /* Stats Section */
        .stats-section {
            margin-bottom: 3rem;
        }

        .stats-section h2 {
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .stats-section h2 i {
            color: var(--primary);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 2px solid transparent;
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
            border-color: var(--primary);
            box-shadow: var(--card-hover-shadow);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 18px;
            background: var(--gradient-1);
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
            z-index: 2;
        }

        /* Charts Section */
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

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-header h2 {
            font-size: 1.5rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-header h2 i {
            color: var(--primary);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
        }

        .btn-success {
            background: linear-gradient(135deg, #38a169 0%, #2f855a 100%);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -8px rgba(56,161,105,0.4);
        }

        /* Papers Grid */
        .papers-grid,
        .quizzes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .paper-card,
        .quiz-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 2px solid transparent;
            transition: all 0.3s ease;
            position: relative;
            display: flex;
            flex-direction: column;
        }

        .paper-card:hover,
        .quiz-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: var(--card-hover-shadow);
        }

        .paper-header,
        .quiz-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .paper-category,
        .quiz-difficulty {
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            background: rgba(107,71,181,0.1);
            color: var(--primary);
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

        .paper-date,
        .quiz-questions {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .paper-title,
        .quiz-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            color: var(--text-dark);
            line-height: 1.4;
        }

        .paper-author,
        .quiz-description,
        .quiz-meta {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 1rem;
        }

        .paper-stats {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .paper-stats i {
            color: var(--accent);
            margin-right: 0.3rem;
        }

        .quiz-meta {
            display: flex;
            justify-content: space-between;
            border-top: 1px solid var(--border);
            padding-top: 1rem;
        }

        /* Ongoing Quiz Card Styles */
        .ongoing-quiz-card {
            border-left: 4px solid var(--warning);
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.05) 0%, rgba(251, 146, 60, 0.05) 100%);
        }

        .ongoing-quiz-card:hover {
            border-left-color: var(--primary);
            background: linear-gradient(135deg, rgba(107, 71, 181, 0.05) 0%, rgba(159, 122, 234, 0.05) 100%);
        }

        .quiz-status {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .quiz-status.in-progress {
            background: #fef3c7;
            color: #92400e;
        }

        .quiz-progress-info {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 0.75rem;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--border);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 1rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 10px;
            transition: width 0.3s ease;
        }

        /* Forum Activity */
        .recent-forum {
            margin-bottom: 3rem;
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
            padding: 1.5rem;
            background: white;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            transform: translateX(5px);
            border-color: var(--primary);
        }

        .activity-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .activity-content {
            flex: 1;
        }

        .activity-content h4 {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .activity-content p {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }

        .activity-time {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .recommendation-section {
            margin-bottom: 3rem;
        }

        .recommendation-section h2 {
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .recommendation-section h2 i {
            color: var(--primary);
        }

        .recommendation-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .recommendation-card {
            background: linear-gradient(135deg, rgba(107,71,181,0.05) 0%, rgba(159,122,234,0.05) 100%);
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .recommendation-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: var(--card-hover-shadow);
        }

        .recommendation-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            background: var(--accent);
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .recommendation-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .recommendation-card h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .recommendation-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .recommendation-meta i {
            color: var(--accent);
            margin-right: 0.3rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            background: rgba(255,255,255,0.8);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            border: 1px solid var(--border);
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.3rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: var(--text-light);
            margin-bottom: 1.5rem;
        }

        /* Toast Notifications */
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

        /* Dark Mode */
        html.dark-mode .stat-card,
        html.dark-mode .chart-card,
        html.dark-mode .paper-card,
        html.dark-mode .quiz-card,
        html.dark-mode .activity-item,
        html.dark-mode .recommendation-card {
            background: #1a1a2e;
            border-color: #2d3748;
            color: #f7fafc;
        }

        html.dark-mode .paper-title,
        html.dark-mode .quiz-title,
        html.dark-mode .activity-content h4,
        html.dark-mode .section-header h2,
        html.dark-mode .stats-section h2 {
            color: #f7fafc;
        }

        html.dark-mode .paper-author,
        html.dark-mode .paper-stats,
        html.dark-mode .quiz-description,
        html.dark-mode .activity-content p,
        html.dark-mode .activity-time,
        html.dark-mode .paper-date,
        html.dark-mode .quiz-questions {
            color: #cbd5e0;
        }

        html.dark-mode .filter-select {
            background: #2d3748;
            border-color: #4a5568;
            color: #f7fafc;
        }

        html.dark-mode canvas {
            filter: brightness(0.8) contrast(1.2);
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card,
        .paper-card,
        .quiz-card,
        .activity-item,
        .recommendation-card {
            animation: fadeInUp 0.6s ease forwards;
        }
    </style>

    <!-- Welcome Section -->
    <section class="welcome-section">
        <div class="welcome-card">
            <h2>Welcome back, <?php echo htmlspecialchars($user_name); ?>! 👋</h2>
            <p>Ready to continue your learning journey? Here's what's new on the platform.</p>
        </div>
    </section>

    <!-- Stats Overview with AJAX Updates -->
    <section class="stats-section">
        <h2><i class="fas fa-chart-line"></i> Your Progress Overview</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-content">
                    <h3 id="papers-read"><?php echo $userStats['papers_read'] ?? 0; ?></h3>
                    <p>Papers Read</p>
                </div>
                <span class="stat-trend" id="papers-trend">Loading...</span>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-brain"></i>
                </div>
                <div class="stat-content">
                    <h3 id="quizzes-taken"><?php echo $userStats['quizzes_taken'] ?? 0; ?></h3>
                    <p>Quizzes Taken</p>
                </div>
                <span class="stat-trend" id="quizzes-trend">Loading...</span>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-content">
                    <h3 id="forum-posts"><?php echo $userStats['forum_posts'] ?? 0; ?></h3>
                    <p>Forum Posts</p>
                </div>
                <span class="stat-trend" id="forum-trend">Loading...</span>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="stat-content">
                    <h3 id="achievements"><?php echo $userStats['achievements'] ?? 0; ?></h3>
                    <p>Achievements</p>
                </div>
                <span class="stat-trend" id="achievements-trend">+0%</span>
            </div>
        </div>
    </section>

    <!-- Charts Section -->
    <div class="charts-section">
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-line"></i> Learning Activity</h3>
                <select id="activity-range" class="filter-select" onchange="loadActivityChart()">
                    <option value="7">Last 7 days</option>
                    <option value="30">Last 30 days</option>
                    <option value="90">Last 3 months</option>
                </select>
            </div>
            <div class="chart-container">
                <div id="activity-chart-loading" class="chart-loading">
                    <i class="fas fa-spinner"></i>
                    <p>Loading your activity data...</p>
                </div>
                <canvas id="activity-chart" style="display: none; width:100%; height:250px;"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-pie-chart"></i> Your Interests</h3>
            </div>
            <div class="chart-container">
                <div id="interests-chart-loading" class="chart-loading">
                    <i class="fas fa-spinner"></i>
                    <p>Loading your interests...</p>
                </div>
                <canvas id="interests-chart" style="display: none; width:100%; height:250px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Recommended Content -->
    <?php if (!empty($recommended)): ?>
    <section class="recommendation-section">
        <h2><i class="fas fa-star"></i> Recommended For You</h2>
        <div class="recommendation-grid">
            <?php foreach ($recommended as $rec): ?>
                <div class="recommendation-card">
                    <span class="recommendation-badge">
                        <i class="fas fa-<?php echo $rec['content_type'] === 'paper' ? 'file-alt' : 'brain'; ?>"></i>
                        <?php echo ucfirst($rec['content_type']); ?>
                    </span>
                    <div class="recommendation-icon">
                        <i class="fas fa-<?php echo $rec['content_type'] === 'paper' ? 'file-alt' : 'brain'; ?>"></i>
                    </div>
                    <h3><?php echo htmlspecialchars(substr($rec['title'], 0, 50)); ?><?php echo strlen($rec['title']) > 50 ? '...' : ''; ?></h3>
                    <div class="recommendation-meta">
                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($rec['first_name'] . ' ' . $rec['last_name']); ?></span>
                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($rec['category'] ?? 'General'); ?></span>
                    </div>
                    <div class="recommendation-meta">
                        <span><i class="fas fa-eye"></i> <?php echo $rec['views_count'] ?? 0; ?></span>
                        <span><i class="fas fa-heart"></i> <?php echo $rec['likes_count'] ?? 0; ?></span>
                    </div>
                    <a href="<?php echo $rec['content_type'] === 'paper' ? 'papers.php?action=view&id=' . $rec['id'] : 'quizzes.php?action=take&id=' . $rec['id']; ?>" 
                       class="btn btn-outline btn-sm" style="margin-top: 1rem; width: 100%;">
                        View <?php echo ucfirst($rec['content_type']); ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Recent Content -->
    <div class="content-grid">
        <!-- Recent Papers -->
        <section class="recent-papers">
            <div class="section-header">
                <h2><i class="fas fa-file-alt"></i> Recent Papers</h2>
                <a href="papers.php" class="btn btn-outline btn-sm">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="papers-grid">
                <?php if (empty($papers)): ?>
                    <div class="empty-state">
                        <i class="fas fa-file-alt"></i>
                        <h3>No papers available</h3>
                        <p>Check back later for new research papers.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($papers as $paper): ?>
                        <div class="paper-card">
                            <div class="paper-header">
                                <span class="paper-category"><?php echo htmlspecialchars($paper['category'] ?? 'General'); ?></span>
                                <span class="paper-date"><?php echo date('M d', strtotime($paper['created_at'])); ?></span>
                            </div>
                            <h3 class="paper-title"><?php echo htmlspecialchars(substr($paper['title'], 0, 60)); ?><?php echo strlen($paper['title']) > 60 ? '...' : ''; ?></h3>
                            <p class="paper-author">By <?php echo htmlspecialchars($paper['first_name'] . ' ' . $paper['last_name']); ?></p>
                            <div class="paper-stats">
                                <span><i class="fas fa-eye"></i> <?php echo $paper['views_count'] ?? 0; ?></span>
                                <span><i class="fas fa-heart"></i> <?php echo $paper['likes_count'] ?? 0; ?></span>
                                <span><i class="fas fa-comment"></i> <?php echo $paper['comments_count'] ?? 0; ?></span>
                            </div>
                            <a href="papers.php?action=view&id=<?php echo $paper['id']; ?>" class="btn btn-outline btn-sm">Read More</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Ongoing Quiz Attempts - In Progress -->
        <section class="ongoing-quizzes" id="ongoing-quizzes-section">
            <div class="section-header">
                <h2><i class="fas fa-hourglass-half"></i> Resume Your Quizzes</h2>
            </div>
            <div class="quizzes-grid">
                <?php if (empty($ongoing_quizzes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
                        <h3>All caught up!</h3>
                        <p>You have no quizzes in progress. Start a new one when you're ready!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($ongoing_quizzes as $attempt): ?>
                        <?php
                            $progress_percent = $attempt['total_questions'] > 0 
                                ? round(($attempt['answered_count'] / $attempt['total_questions']) * 100) 
                                : 0;
                            $time_elapsed = time() - strtotime($attempt['started_at']);
                            $hours = floor($time_elapsed / 3600);
                            $minutes = floor(($time_elapsed % 3600) / 60);
                            $time_display = ($hours > 0 ? $hours . 'h ' : '') . $minutes . 'm ago';
                        ?>
                        <div class="quiz-card ongoing-quiz-card">
                            <div class="quiz-header">
                                <span class="quiz-difficulty difficulty-<?php echo $attempt['difficulty']; ?>">
                                    <?php echo ucfirst($attempt['difficulty']); ?>
                                </span>
                                <span class="quiz-status in-progress">
                                    <i class="fas fa-spinner fa-spin"></i> In Progress
                                </span>
                            </div>
                            <h3 class="quiz-title"><?php echo htmlspecialchars($attempt['title']); ?></h3>
                            <p class="quiz-progress-info">
                                Progress: <strong><?php echo $attempt['answered_count']; ?>/<?php echo $attempt['total_questions']; ?></strong> questions answered
                            </p>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $progress_percent; ?>%;"></div>
                            </div>
                            <div class="quiz-meta">
                                <span><i class="fas fa-hourglass-start"></i> Started <?php echo $time_display; ?></span>
                                <span><i class="fas fa-clock"></i> <?php echo $attempt['duration'] ? $attempt['duration'] . ' min' : 'No limit'; ?></span>
                            </div>
                            <a href="quiz-taker.php?id=<?php echo $attempt['quiz_id']; ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-play"></i> Resume Quiz
                                Intermediate
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Recent Quizzes -->
        <section class="recent-quizzes">
            <div class="section-header">
                <h2><i class="fas fa-brain"></i> Recent Quizzes</h2>
                <a href="quizzes.php" class="btn btn-outline btn-sm">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="quizzes-grid">
                <?php if (empty($quizzes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-brain"></i>
                        <h3>No quizzes available</h3>
                        <p>Check back later for new quizzes.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($quizzes as $quiz): ?>
                        <div class="quiz-card">
                            <div class="quiz-header">
                                <span class="quiz-difficulty difficulty-<?php echo $quiz['difficulty']; ?>">
                                    <?php echo ucfirst($quiz['difficulty']); ?>
                                </span>
                                <span class="quiz-questions"><?php echo $quiz['total_questions'] ?? 0; ?> Questions</span>
                            </div>
                            <h3 class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                            <p class="quiz-description"><?php echo htmlspecialchars(substr($quiz['description'] ?? '', 0, 100)); ?>...</p>
                            <div class="quiz-meta">
                                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($quiz['first_name'] . ' ' . $quiz['last_name']); ?></span>
                                <span><i class="fas fa-clock"></i> <?php echo $quiz['duration'] ? $quiz['duration'] . ' min' : 'No limit'; ?></span>
                            </div>
                            <a href="quizzes.php?action=take&id=<?php echo $quiz['id']; ?>" class="btn btn-success btn-sm">Take Quiz</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- Recent Activity & Forum -->
    <section class="recent-forum">
        <div class="section-header">
            <h2><i class="fas fa-history"></i> Your Recent Activity</h2>
            <a href="profile.php?tab=activity" class="btn btn-outline btn-sm">View All Activity</a>
        </div>
        <div class="activity-list" id="activity-list">
            <?php if (empty($userActivity)): ?>
                <div class="empty-state">
                    <i class="fas fa-history"></i>
                    <h3>No recent activity</h3>
                    <p>Start reading papers or taking quizzes to see your activity here.</p>
                    <div style="display: flex; gap: 1rem; justify-content: center;">
                        <a href="papers.php" class="btn btn-outline btn-sm">Browse Papers</a>
                        <a href="quizzes.php" class="btn btn-outline btn-sm">Browse Quizzes</a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($userActivity as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-<?php 
                                echo $activity['type'] === 'paper' ? 'file-alt' : 
                                    ($activity['type'] === 'quiz' ? 'brain' : 'comment'); 
                            ?>"></i>
                        </div>
                        <div class="activity-content">
                            <h4><?php echo htmlspecialchars($activity['action'] . ': ' . $activity['item']); ?></h4>
                            <p><?php echo ucfirst($activity['type']); ?> activity recorded</p>
                            <span class="activity-time"><?php echo timeAgo($activity['created_at']); ?></span>
                        </div>
                        <span class="activity-type"><?php echo ucfirst($activity['type']); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Forum Discussions -->
    <section class="recent-forum" style="margin-top: 2rem;">
        <div class="section-header">
            <h2><i class="fas fa-comments"></i> Recent Forum Discussions</h2>
            <a href="forum.php" class="btn btn-outline btn-sm">Visit Forum <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="forum-activity">
            <?php if (empty($discussions)): ?>
                <div class="empty-state">
                    <i class="fas fa-comments"></i>
                    <h3>No forum activity yet</h3>
                    <p>Be the first to start a discussion!</p>
                    <a href="forum.php?action=new" class="btn btn-primary">Start Discussion</a>
                </div>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($discussions as $discussion): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-comment"></i>
                            </div>
                            <div class="activity-content">
                                <h4><?php echo htmlspecialchars($discussion['title']); ?></h4>
                                <p>
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($discussion['first_name'] . ' ' . $discussion['last_name']); ?> • 
                                    <i class="fas fa-reply"></i> <?php echo $discussion['replies_count'] ?? 0; ?> replies • 
                                    <i class="fas fa-eye"></i> <?php echo $discussion['views_count'] ?? 0; ?> views
                                </p>
                                <span class="activity-time"><?php echo timeAgo($discussion['created_at']); ?></span>
                            </div>
                            <a href="forum.php?action=view&id=<?php echo $discussion['id']; ?>" class="btn btn-outline btn-sm">View</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // Chart instances
        let activityChart = null;
        let interestsChart = null;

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

        // Time ago function
        function timeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);
            
            if (seconds < 60) return 'Just now';
            
            const minutes = Math.floor(seconds / 60);
            if (minutes < 60) return minutes + ' minute' + (minutes > 1 ? 's' : '') + ' ago';
            
            const hours = Math.floor(minutes / 60);
            if (hours < 24) return hours + ' hour' + (hours > 1 ? 's' : '') + ' ago';
            
            const days = Math.floor(hours / 24);
            if (days < 7) return days + ' day' + (days > 1 ? 's' : '') + ' ago';
            
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        }

        // Load all dashboard data via AJAX
        async function loadDashboardData() {
            try {
                // Load user stats
                const statsResponse = await fetch('../api/user/stats.php');
                const stats = await statsResponse.json();
                
                if (stats.success) {
                    updateStats(stats.data);
                }
                
                // Load activity chart data
                await loadActivityChart();
                
                // Load interests chart data
                await loadInterestsChart();
                
            } catch (error) {
                console.error('Error loading dashboard data:', error);
                showToast('Error loading dashboard data', 'error');
            }
        }

        // Update statistics with AJAX data
        function updateStats(data) {
            document.getElementById('papers-read').textContent = data.papersRead?.toLocaleString() || '0';
            document.getElementById('quizzes-taken').textContent = data.quizzesTaken?.toLocaleString() || '0';
            document.getElementById('forum-posts').textContent = data.forumPosts?.toLocaleString() || '0';
            document.getElementById('achievements').textContent = data.achievements?.toLocaleString() || '0';
            
            document.getElementById('papers-trend').textContent = data.papersTrend || '+0%';
            document.getElementById('quizzes-trend').textContent = data.quizzesTrend || '+0%';
            document.getElementById('forum-trend').textContent = data.forumTrend || '+0%';
            document.getElementById('achievements-trend').textContent = data.achievementsTrend || '+0%';
        }

        // Load activity chart
        async function loadActivityChart() {
            const days = document.getElementById('activity-range').value;
            
            try {
                const response = await fetch(`../api/user/activity-chart.php?days=${days}`);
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
                                    label: 'Papers Read',
                                    data: data.papers,
                                    borderColor: '#6b47b5',
                                    backgroundColor: 'rgba(107,71,181,0.1)',
                                    tension: 0.4,
                                    fill: true
                                },
                                {
                                    label: 'Quizzes Taken',
                                    data: data.quizzes,
                                    borderColor: '#f6ad55',
                                    backgroundColor: 'rgba(246,173,85,0.1)',
                                    tension: 0.4,
                                    fill: true
                                },
                                {
                                    label: 'Forum Posts',
                                    data: data.forum,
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

        // Load interests chart
        async function loadInterestsChart() {
            try {
                const response = await fetch('../api/user/interests-chart.php');
                const data = await response.json();
                
                if (data.success) {
                    // Hide loading, show chart
                    document.getElementById('interests-chart-loading').style.display = 'none';
                    const canvas = document.getElementById('interests-chart');
                    canvas.style.display = 'block';
                    
                    // Destroy existing chart if it exists
                    if (interestsChart) {
                        interestsChart.destroy();
                    }
                    
                    // Create new chart
                    const ctx = canvas.getContext('2d');
                    interestsChart = new Chart(ctx, {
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
                                    '#e53e3e',
                                    '#3182ce'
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
                console.error('Error loading interests chart:', error);
            }
        }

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

            document.querySelectorAll('.stat-card, .paper-card, .quiz-card, .activity-item, .recommendation-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'all 0.6s ease';
                observer.observe(el);
            });
        });
    </script>

<?php
}

// Helper function to get user stats
function getUserStats($user_id) {
    $stats = [];
    
    // Papers read
    $stats['papers_read'] = getRow(
        "SELECT COUNT(*) as count FROM user_history WHERE user_id = ? AND action = 'view_paper'",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    // Quizzes taken
    $stats['quizzes_taken'] = getRow(
        "SELECT COUNT(*) as count FROM quiz_results WHERE user_id = ? AND completed_at IS NOT NULL",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    // Forum posts
    $stats['forum_posts'] = getRow(
        "SELECT COUNT(*) as count FROM forum_discussions WHERE user_id = ? AND deleted_at IS NULL",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    // Achievements (placeholder)
    $stats['achievements'] = 0;
    
    // Calculate trends (compare with last month)
    $lastMonthPapers = getRow(
        "SELECT COUNT(*) as count FROM user_history 
         WHERE user_id = ? AND action = 'view_paper' 
         AND created_at BETWEEN DATE_SUB(NOW(), INTERVAL 60 DAY) AND DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $thisMonthPapers = getRow(
        "SELECT COUNT(*) as count FROM user_history 
         WHERE user_id = ? AND action = 'view_paper' 
         AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $paperTrend = $lastMonthPapers > 0 ? round((($thisMonthPapers - $lastMonthPapers) / $lastMonthPapers) * 100, 1) : 0;
    $stats['papersTrend'] = ($paperTrend > 0 ? '+' : '') . $paperTrend . '%';
    
    // Similar for quizzes
    $lastMonthQuizzes = getRow(
        "SELECT COUNT(*) as count FROM quiz_results 
         WHERE user_id = ? AND completed_at IS NOT NULL 
         AND completed_at BETWEEN DATE_SUB(NOW(), INTERVAL 60 DAY) AND DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $thisMonthQuizzes = getRow(
        "SELECT COUNT(*) as count FROM quiz_results 
         WHERE user_id = ? AND completed_at IS NOT NULL 
         AND completed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $quizTrend = $lastMonthQuizzes > 0 ? round((($thisMonthQuizzes - $lastMonthQuizzes) / $lastMonthQuizzes) * 100, 1) : 0;
    $stats['quizzesTrend'] = ($quizTrend > 0 ? '+' : '') . $quizTrend . '%';
    
    // Forum trend
    $lastMonthForum = getRow(
        "SELECT COUNT(*) as count FROM forum_discussions 
         WHERE user_id = ? AND deleted_at IS NULL 
         AND created_at BETWEEN DATE_SUB(NOW(), INTERVAL 60 DAY) AND DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $thisMonthForum = getRow(
        "SELECT COUNT(*) as count FROM forum_discussions 
         WHERE user_id = ? AND deleted_at IS NULL 
         AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)",
        [$user_id],
        'i'
    )['count'] ?? 0;
    
    $forumTrend = $lastMonthForum > 0 ? round((($thisMonthForum - $lastMonthForum) / $lastMonthForum) * 100, 1) : 0;
    $stats['forumTrend'] = ($forumTrend > 0 ? '+' : '') . $forumTrend . '%';
    
    $stats['achievementsTrend'] = '+0%';
    
    return $stats;
}

// Time ago function for PHP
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
        return date('M d', $time);
    }
}

// Include the master template
include 'dashboard-template.php';
?>