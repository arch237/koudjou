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

// Get user quizzes
$user_quizzes = getRows(
    "SELECT q.*, COUNT(DISTINCT qa.id) as total_attempts
     FROM quizzes q
     LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id AND qa.user_id = ?
     WHERE q.user_id = ? AND q.deleted_at IS NULL
     GROUP BY q.id
     ORDER BY q.created_at DESC
     LIMIT ? OFFSET ?",
    [$user_id, $user_id, $limit, $offset],
    'iiii'
);

// Get quizzes count
$quizzes_count = getRow(
    "SELECT COUNT(*) as count FROM quizzes WHERE user_id = ? AND deleted_at IS NULL",
    [$user_id],
    'i'
)['count'] ?? 0;

// Get available quizzes to take
$available_quizzes = getRows(
    "SELECT * FROM quizzes WHERE user_id != ? AND status = 'published' LIMIT 12",
    [$user_id],
    'i'
);

$page_title = __('quizzes');
$active_menu = 'quizzes';

function render_page_content() {
    global $user_id, $user_quizzes, $quizzes_count, $available_quizzes, $limit, $page;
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

        .quizzes-hero {
            background: var(--gradient-1);
            color: white;
            padding: 4rem 2rem;
            border-radius: 20px;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
        }

        .quizzes-hero::before {
            content: '';
            position: absolute;
            top: 0; right: -100px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .quizzes-hero-content {
            position: relative;
            z-index: 2;
        }

        .quizzes-hero h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .quizzes-hero p {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 2rem;
        }

        .quizzes-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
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
            background: white;
            color: var(--primary);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
        }

        .btn-outline:hover {
            background: rgba(255,255,255,0.1);
        }

        .section-header {
            margin-bottom: 2rem;
        }

        .section-header h2 {
            font-size: 2rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .section-header p {
            color: var(--text-light);
        }

        .quiz-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .quiz-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
        }

        html.dark-mode .quiz-card {
            background: #1a202c;
            border-color: #2d3748;
        }

        .quiz-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(107,71,181,0.15);
        }

        .quiz-header {
            background: var(--gradient-1);
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .quiz-header::after {
            content: '';
            position: absolute;
            top: -50%; right: -50%;
            width: 250px; height: 250px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        }

        .quiz-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
        }

        .quiz-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .quiz-description {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.8);
            position: relative;
            z-index: 1;
        }

        .quiz-body {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .quiz-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .quiz-stat {
            background: rgba(107,71,181,0.1);
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
        }

        html.dark-mode .quiz-stat {
            background: rgba(107,71,181,0.2);
        }

        .quiz-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        .quiz-stat-label {
            font-size: 0.8rem;
            color: var(--text-light);
            margin-top: 0.25rem;
        }

        .quiz-difficulty {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .quiz-difficulty.easy {
            background: rgba(56,161,105,0.2);
            color: var(--success);
        }

        .quiz-difficulty.medium {
            background: rgba(237,137,54,0.2);
            color: var(--accent);
        }

        .quiz-difficulty.hard {
            background: rgba(245,101,101,0.2);
            color: #f56565;
        }

        .quiz-footer {
            padding-top: 1rem;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 0.5rem;
        }

        .quiz-footer button {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-take {
            background: var(--primary);
            color: white;
        }

        .btn-take:hover {
            background: var(--secondary);
        }

        .btn-manage {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--text-dark);
        }

        html.dark-mode .btn-manage {
            color: var(--text-light);
        }

        .btn-manage:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-light);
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
            .quizzes-hero {
                padding: 2rem;
            }

            .quizzes-hero h1 {
                font-size: 1.8rem;
            }

            .quiz-grid {
                grid-template-columns: 1fr;
            }

            .quizzes-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <div class="quizzes-hero">
        <div class="quizzes-hero-content">
            <h1><i class="fas fa-graduation-cap"></i> <?php echo __('quizzes'); ?></h1>
            <p><?php echo __('test_your_knowledge'); ?></p>
            <div class="quizzes-actions">
                <a href="javascript:createQuiz()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> <?php echo __('create_quiz'); ?>
                </a>
                <a href="#available" class="btn btn-outline">
                    <i class="fas fa-play"></i> <?php echo __('take_quiz'); ?>
                </a>
            </div>
        </div>
    </div>

    <div class="section-header">
        <h2><?php echo __('my_quizzes'); ?> (<?php echo $quizzes_count; ?>)</h2>
        <p><?php echo __('quizzes_you_created'); ?></p>
    </div>

    <?php if (!empty($user_quizzes)): ?>
        <div class="quiz-grid">
            <?php foreach ($user_quizzes as $quiz): ?>
                <div class="quiz-card">
                    <div class="quiz-header">
                        <div class="quiz-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                        <p class="quiz-description"><?php echo htmlspecialchars(substr($quiz['description'], 0, 60)); ?>...</p>
                    </div>
                    <div class="quiz-body">
                        <span class="quiz-difficulty <?php echo strtolower($quiz['difficulty']); ?>">
                            <?php echo ucfirst($quiz['difficulty']); ?>
                        </span>
                        <div class="quiz-stats">
                            <div class="quiz-stat">
                                <div class="quiz-stat-value"><?php echo $quiz['question_count'] ?? 0; ?></div>
                                <div class="quiz-stat-label"><?php echo __('questions'); ?></div>
                            </div>
                            <div class="quiz-stat">
                                <div class="quiz-stat-value"><?php echo $quiz['total_attempts']; ?></div>
                                <div class="quiz-stat-label"><?php echo __('attempts'); ?></div>
                            </div>
                        </div>
                        <div class="quiz-footer">
                            <button class="btn-manage" onclick="editQuiz(<?php echo $quiz['id']; ?>)">
                                <i class="fas fa-edit"></i> <?php echo __('edit'); ?>
                            </button>
                            <button class="btn-manage" onclick="deleteQuiz(<?php echo $quiz['id']; ?>)">
                                <i class="fas fa-trash"></i> <?php echo __('delete'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($quizzes_count > 12): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= ceil($quizzes_count / 12); $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-graduation-cap"></i>
            <h3><?php echo __('no_quizzes'); ?></h3>
            <p><?php echo __('create_first_quiz'); ?></p>
            <a href="javascript:createQuiz()" class="btn btn-primary">
                <i class="fas fa-plus"></i> <?php echo __('create_quiz'); ?>
            </a>
        </div>
    <?php endif; ?>

    <hr style="margin: 4rem 0; border: none; border-top: 1px solid var(--border);">

    <div id="available" class="section-header">
        <h2><?php echo __('available_quizzes'); ?></h2>
        <p><?php echo __('take_quiz_from_community'); ?></p>
    </div>

    <?php if (!empty($available_quizzes)): ?>
        <div class="quiz-grid">
            <?php foreach ($available_quizzes as $quiz): ?>
                <div class="quiz-card">
                    <div class="quiz-header">
                        <div class="quiz-icon">
                            <i class="fas fa-pencil-alt"></i>
                        </div>
                        <h3 class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                        <p class="quiz-description"><?php echo htmlspecialchars(substr($quiz['description'], 0, 60)); ?>...</p>
                    </div>
                    <div class="quiz-body">
                        <span class="quiz-difficulty <?php echo strtolower($quiz['difficulty']); ?>">
                            <?php echo ucfirst($quiz['difficulty']); ?>
                        </span>
                        <div class="quiz-stats">
                            <div class="quiz-stat">
                                <div class="quiz-stat-value"><?php echo $quiz['question_count'] ?? 0; ?></div>
                                <div class="quiz-stat-label"><?php echo __('questions'); ?></div>
                            </div>
                            <div class="quiz-stat">
                                <div class="quiz-stat-value"><?php echo $quiz['time_limit'] ?? 0; ?></div>
                                <div class="quiz-stat-label"><?php echo __('minutes'); ?></div>
                            </div>
                        </div>
                        <div class="quiz-footer">
                            <button class="btn-take" onclick="takeQuiz(<?php echo $quiz['id']; ?>)">
                                <i class="fas fa-play"></i> <?php echo __('start_quiz'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <script>
        function createQuiz() {
            alert('Create quiz');
        }

        function editQuiz(id) {
            alert('Edit quiz ' + id);
        }

        function deleteQuiz(id) {
            if (confirm('Are you sure?')) {
                alert('Delete quiz ' + id);
            }
        }

        function takeQuiz(id) {
            startQuiz(id);
        }
    </script>
    <script src="../assets/js/quizzes.js"></script>

<?php
}

include 'dashboard-template.php';
?>