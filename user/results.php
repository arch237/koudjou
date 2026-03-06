<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/translations.php';

$user_id = $_SESSION['user_id'];
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Get quiz attempts
$attempts = getRows(
    "SELECT qa.*, q.title, q.total_questions, u.first_name, u.last_name
     FROM quiz_attempts qa
     JOIN quizzes q ON qa.quiz_id = q.id
     LEFT JOIN users u ON q.user_id = u.id
     WHERE qa.user_id = ?
     ORDER BY qa.completed_at DESC
     LIMIT ? OFFSET ?",
    [$user_id, $limit, $offset],
    'iii'
);

// Get total attempts
$total_attempts = getRow(
    "SELECT COUNT(*) as count FROM quiz_attempts WHERE user_id = ?",
    [$user_id],
    'i'
)['count'] ?? 0;

// Get overall stats
$overall_stats = getRow(
    "SELECT 
     COUNT(*) as total_quizzes,
     AVG(percentage) as avg_percentage,
     MAX(percentage) as best_score,
     MIN(percentage) as worst_score,
     SUM(CASE WHEN percentage >= 80 THEN 1 ELSE 0 END) as excellent_count,
     SUM(CASE WHEN percentage >= 70 AND percentage < 80 THEN 1 ELSE 0 END) as good_count,
     SUM(CASE WHEN percentage >= 60 AND percentage < 70 THEN 1 ELSE 0 END) as fair_count,
     SUM(CASE WHEN percentage < 60 THEN 1 ELSE 0 END) as poor_count
     FROM quiz_attempts
     WHERE user_id = ?",
    [$user_id],
    'i'
);

$page_title = __('results');
$active_menu = 'results';

function render_page_content() {
    global $user_id, $attempts, $total_attempts, $overall_stats, $limit, $page;
?>

    <style>
        :root {
            --primary: #6b47b5;
            --secondary: #9f7aea;
            --accent: #f6ad55;
            --success: #38a169;
            --text-dark: #1a202c;
            --text-light: #4a5568;
            --border: #e2e8f0;
            --light: #f7fafc;
            --gradient-1: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            --gradient-2: linear-gradient(135deg, #2D1B69 0%, #667EEA 100%);
        }

        html.dark-mode {
            --text-dark: #f7fafc;
            --text-light: #cbd5e0;
            --border: #2d3748;
            --light: #1a202c;
            --dark-bg: #0f0f1a;
        }

        .results-hero {
            background: var(--gradient-1);
            color: white;
            padding: 4rem 2rem;
            border-radius: 20px;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
        }

        .results-hero::before {
            content: '';
            position: absolute;
            top: 0; right: -100px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .results-hero-content {
            position: relative;
            z-index: 2;
        }

        .results-hero h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .results-hero p {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
        }

        html.dark-mode .stat-card {
            background: #1a202c;
            border-color: #2d3748;
        }

        .stat-card-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-light);
            font-weight: 600;
        }

        .performance-header {
            margin-bottom: 2rem;
        }

        .performance-header h2 {
            font-size: 1.8rem;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .performance-breakdown {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .performance-item {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            text-align: center;
            border: 2px solid var(--border);
        }

        html.dark-mode .performance-item {
            background: #1a202c;
            border-color: #2d3748;
        }

        .performance-item.excellent {
            border-color: var(--success);
            background: rgba(56,161,105,0.05);
        }

        .performance-item.good {
            border-color: var(--accent);
            background: rgba(246,173,85,0.05);
        }

        .performance-item.fair {
            border-color: #ed8936;
            background: rgba(237,137,54,0.05);
        }

        .performance-item.poor {
            border-color: #f56565;
            background: rgba(245,101,101,0.05);
        }

        .performance-count {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .performance-label {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .attempts-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .attempt-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }

        html.dark-mode .attempt-card {
            background: #1a202c;
            border-color: #2d3748;
        }

        .attempt-card:hover {
            transform: translateX(8px);
            box-shadow: 0 20px 40px rgba(107,71,181,0.15);
        }

        .attempt-info h3 {
            margin: 0 0 0.5rem;
            color: var(--text-dark);
        }

        .attempt-meta {
            display: flex;
            gap: 2rem;
            color: var(--text-light);
            font-size: 0.9rem;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .attempt-score {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .score-badge {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            background: var(--gradient-1);
            color: white;
        }

        .score-number {
            font-size: 2rem;
        }

        .score-label {
            font-size: 0.8rem;
        }

        .score-actions {
            display: flex;
            gap: 0.5rem;
        }

        .icon-btn {
            background: none;
            border: none;
            color: var(--primary);
            cursor: pointer;
            font-size: 1.2rem;
            padding: 0.5rem;
            transition: all 0.3s;
        }

        .icon-btn:hover {
            color: var(--accent);
            transform: scale(1.2);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        html.dark-mode .empty-state {
            background: #1a202c;
            border-color: #2d3748;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 3rem;
        }

        .page-link {
            padding: 0.5rem 0.8rem;
            border: 2px solid var(--border);
            border-radius: 50px;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s;
        }

        .page-link.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        @media (max-width: 768px) {
            .results-hero {
                padding: 2rem;
            }

            .results-hero h1 {
                font-size: 1.8rem;
            }

            .attempt-card {
                flex-direction: column;
                align-items: flex-start;
            }

            .attempt-score {
                width: 100%;
                justify-content: space-between;
            }

            .score-badge {
                width: 60px;
                height: 60px;
            }

            .score-number {
                font-size: 1.5rem;
            }
        }
    </style>

    <div class="results-hero">
        <div class="results-hero-content">
            <h1><i class="fas fa-chart-bar"></i> <?php echo __('results'); ?></h1>
            <p><?php echo __('track_quiz_performance'); ?></p>
        </div>
    </div>

    <?php if ($total_attempts > 0): ?>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-icon">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-value"><?php echo $overall_stats['total_quizzes']; ?></div>
                <div class="stat-label"><?php echo __('quizzes_taken'); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon">
                    <i class="fas fa-percent"></i>
                </div>
                <div class="stat-value"><?php echo round($overall_stats['avg_percentage']); ?>%</div>
                <div class="stat-label"><?php echo __('average_score'); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-value"><?php echo $overall_stats['best_score']; ?>%</div>
                <div class="stat-label"><?php echo __('best_score'); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="stat-value"><?php echo $overall_stats['excellent_count']; ?></div>
                <div class="stat-label"><?php echo __('excellent_scores'); ?></div>
            </div>
        </div>

        <div class="performance-header">
            <h2><?php echo __('performance_breakdown'); ?></h2>
            <div class="performance-breakdown">
                <div class="performance-item excellent">
                    <div class="performance-count"><?php echo $overall_stats['excellent_count']; ?></div>
                    <div class="performance-label"><?php echo __('excellent'); ?> (80%+)</div>
                </div>
                <div class="performance-item good">
                    <div class="performance-count"><?php echo $overall_stats['good_count']; ?></div>
                    <div class="performance-label"><?php echo __('good'); ?> (70-79%)</div>
                </div>
                <div class="performance-item fair">
                    <div class="performance-count"><?php echo $overall_stats['fair_count']; ?></div>
                    <div class="performance-label"><?php echo __('fair'); ?> (60-69%)</div>
                </div>
                <div class="performance-item poor">
                    <div class="performance-count"><?php echo $overall_stats['poor_count']; ?></div>
                    <div class="performance-label"><?php echo __('needs_improvement'); ?> (<60%)</div>
                </div>
            </div>
        </div>

        <h2 style="margin-bottom: 1.5rem; color: var(--text-dark);"><?php echo __('recent_attempts'); ?></h2>
        <div class="attempts-list">
            <?php foreach ($attempts as $attempt): ?>
                <div class="attempt-card">
                    <div class="attempt-info">
                        <h3><?php echo htmlspecialchars($attempt['title']); ?></h3>
                        <div class="attempt-meta">
                            <span class="meta-item">
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($attempt['first_name'] . ' ' . $attempt['last_name']); ?>
                            </span>
                            <span class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('M d, Y', strtotime($attempt['completed_at'])); ?>
                            </span>
                            <span class="meta-item">
                                <i class="fas fa-clock"></i>
                                <?php echo date('H:i', strtotime($attempt['completed_at'])); ?>
                            </span>
                            <span class="meta-item">
                                <i class="fas fa-question-circle"></i>
                                <?php echo $attempt['total_questions']; ?> <?php echo __('questions'); ?>
                            </span>
                        </div>
                    </div>
                    <div class="attempt-score">
                        <div class="score-badge">
                            <div class="score-number"><?php echo $attempt['percentage']; ?>%</div>
                            <div class="score-label"><?php echo __('score'); ?></div>
                        </div>
                        <div class="score-actions">
                            <button class="icon-btn" onclick="viewDetails(<?php echo $attempt['id']; ?>)" title="<?php echo __('view_details'); ?>">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="icon-btn" onclick="downloadResult(<?php echo $attempt['id']; ?>)" title="<?php echo __('download'); ?>">
                                <i class="fas fa-download"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($total_attempts > $limit): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= ceil($total_attempts / $limit); $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-chart-bar"></i>
            <h3><?php echo __('no_quiz_results'); ?></h3>
            <p><?php echo __('take_quiz_to_see_results'); ?></p>
            <a href="quizzes.php" class="btn btn-primary">
                <i class="fas fa-graduation-cap"></i> <?php echo __('take_quiz'); ?>
            </a>
        </div>
    <?php endif; ?>

    <script>
        function viewDetails(id) {
            alert('View details for result ' + id);
        }

        function downloadResult(id) {
            alert('Download result ' + id);
        }
    </script>

<?php
}

include 'dashboard-template.php';
?>