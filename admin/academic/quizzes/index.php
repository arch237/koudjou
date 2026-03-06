<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../functions/quizzes.php';

// Get all quizzes with question counts
$quizzes = getRows(
    "SELECT q.*, COUNT(qq.id) as question_count FROM quizzes q 
     LEFT JOIN quiz_questions qq ON q.id = qq.quiz_id
     WHERE q.deleted_at IS NULL
     GROUP BY q.id
     ORDER BY q.created_at DESC LIMIT 100",
    [],
    ''
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes - Admin Dashboard</title>
    <link rel="stylesheet" href="../../../assets/css/dashboard-header.css">
    <link rel="stylesheet" href="../../../assets/css/dashboard-navbar.css">
    <link rel="stylesheet" href="../../../assets/css/dashboard-sidebar.css">
    <link rel="stylesheet" href="../../../assets/css/modals-components.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../../assets/css/animations-enhanced.css">
    <style>
        * { box-sizing: border-box; }
        body { background: #f8f9fa; margin: 0; padding: 0; }

        /* Dashboard Layout */
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
            background: #f8f9fa;
        }

        .sidebar {
            width: 260px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header h2 {
            margin: 0 0 2rem 0;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: rgba(255, 255, 255, 0.8);
            border-radius: 6px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .menu-item:hover,
        .menu-item.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .menu-group h3 {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 1rem 0 0.5rem 0;
            padding: 0 1rem;
        }

        .sidebar-footer {
            margin-top: auto;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            padding-top: 1rem;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: rgba(255, 255, 255, 0.8);
            border-radius: 6px;
            transition: all 0.3s ease;
            text-decoration: none;
            width: 100%;
            background: rgba(255, 255, 255, 0.1);
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 2rem;
            overflow: auto;
        }

        .content-section {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        /* Header Styles */
        .top-bar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }

        .top-bar h1 { margin: 0; font-size: 2rem; }

        /* Search and Filter */
        .controls-section {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .search-box i {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }

        .filter-group {
            display: flex;
            gap: 0.75rem;
        }

        .filter-select {
            padding: 0.75rem;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-select:hover {
            border-color: #667eea;
        }

        /* Quizzes Grid */
        .quizzes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .quiz-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .quiz-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
        }

        .quiz-card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .quiz-card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(10px, 10px); }
        }

        .quiz-card-header h3 {
            margin: 0 0 0.5rem 0;
            font-size: 1.25rem;
            position: relative;
            z-index: 1;
        }

        .quiz-card-meta {
            display: flex;
            gap: 1rem;
            margin-top: 0.75rem;
            position: relative;
            z-index: 1;
        }

        .meta-item {
            font-size: 0.85rem;
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .quiz-card-body {
            padding: 1.5rem;
            flex: 1;
        }

        .quiz-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .info-box {
            background: #f8f9fa;
            padding: 0.75rem;
            border-radius: 6px;
            text-align: center;
        }

        .info-label {
            font-size: 0.75rem;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 0.25rem;
            font-weight: 600;
        }

        .info-value {
            font-size: 1.5rem;
            color: #667eea;
            font-weight: 700;
        }

        .quiz-status {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .status-draft {
            background: #fef3c7;
            color: #92400e;
        }

        .status-published {
            background: #d1fae5;
            color: #065f46;
        }

        .status-archived {
            background: #e5e7eb;
            color: #374151;
        }

        .quiz-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .quiz-card-footer {
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 0.75rem;
        }

        .btn {
            padding: 0.6rem 1rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            flex: 1;
            justify-content: center;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
        }

        .btn-secondary {
            background: #6ee7b7;
            color: #065f46;
        }

        .btn-secondary:hover {
            background: #5ed3a1;
        }

        .btn-danger {
            background: #f87171;
            color: white;
        }

        .btn-danger:hover {
            background: #ef4444;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid #e0e0e0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: white;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .modal-close:hover {
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        /* Question Management */
        .questions-section {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e0e0e0;
        }

        .questions-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .questions-header h3 {
            margin: 0;
            color: #333;
        }

        .question-item {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 0.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .question-info {
            flex: 1;
        }

        .question-item strong {
            display: block;
            margin-bottom: 0.25rem;
            color: #333;
        }

        .question-meta {
            font-size: 0.85rem;
            color: #666;
        }

        .question-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-small {
            padding: 0.5rem 0.75rem;
            font-size: 0.8rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-edit {
            background: #3b82f6;
            color: white;
        }

        .btn-delete {
            background: #ef4444;
            color: white;
        }

        .message {
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }

        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #999;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state p {
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> Admin Panel</h2>
            </div>
            <nav class="sidebar-menu">
                <a href="../../index.php" class="menu-item">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <div class="menu-group">
                    <h3>Academic</h3>
                    <a href="../papers/index.php" class="menu-item">
                        <i class="fas fa-file"></i> Papers
                    </a>
                    <a href="../quizzes/index.php" class="menu-item active">
                        <i class="fas fa-question-circle"></i> Quizzes
                    </a>
                </div>
                <div class="menu-group">
                    <h3>Management</h3>
                    <a href="../../users/index.php" class="menu-item">
                        <i class="fas fa-users"></i> Users
                    </a>
                </div>
            </nav>
            <div class="sidebar-footer">
                <a href="../../../api/auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1><i class="fas fa-question-circle"></i> Manage Quizzes</h1>
                <button class="btn btn-primary" id="add-quiz-btn" onclick="openModal('create-quiz-modal')">
                    <i class="fas fa-plus"></i> New Quiz
                </button>
            </div>

            <section class="content-section">
                <div class="controls-section">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="search-input" placeholder="Search quizzes by title...">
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
                    </div>
                </div>

                <?php if (empty($quizzes)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No quizzes found</p>
                    <p style="font-size: 0.9rem; margin-top: 1rem;">Create your first quiz by clicking "New Quiz"</p>
                </div>
                <?php else: ?>
                <div class="quizzes-grid" id="quizzes-container">
                    <?php foreach ($quizzes as $quiz): ?>
                    <div class="quiz-card" data-quiz-id="<?php echo $quiz['id']; ?>" data-difficulty="<?php echo $quiz['difficulty']; ?>" data-status="<?php echo $quiz['status']; ?>" data-quiz='<?php echo json_encode($quiz); ?>'>
                        <div class="quiz-card-header">
                            <h3><?php echo htmlspecialchars($quiz['title']); ?></h3>
                            <div class="quiz-card-meta">
                                <div class="meta-item">
                                    <i class="fas fa-book"></i>
                                    <?php echo $quiz['question_count']; ?> questions
                                </div>
                                <div class="meta-item">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $quiz['duration'] ?? 0; ?> mins
                                </div>
                            </div>
                        </div>

                        <div class="quiz-card-body">
                            <div class="quiz-status status-<?php echo $quiz['status']; ?>">
                                <?php echo ucfirst($quiz['status']); ?>
                            </div>

                            <div class="quiz-info">
                                <div class="info-box">
                                    <div class="info-label">Difficulty</div>
                                    <div class="info-value"><?php echo ucfirst(substr($quiz['difficulty'], 0, 1)); ?></div>
                                </div>
                                <div class="info-box">
                                    <div class="info-label">Pass Score</div>
                                    <div class="info-value"><?php echo $quiz['passing_score'] ?? 70; ?>%</div>
                                </div>
                            </div>

                            <?php if (!empty($quiz['description'])): ?>
                            <p class="quiz-description"><?php echo htmlspecialchars(substr($quiz['description'], 0, 100)) . (strlen($quiz['description']) > 100 ? '...' : ''); ?></p>
                            <?php endif; ?>

                            <p style="font-size: 0.85rem; color: #999; margin: 0;">
                                <i class="fas fa-calendar"></i> 
                                Created: <?php echo date('M d, Y', strtotime($quiz['created_at'])); ?>
                            </p>
                        </div>

                        <div class="quiz-card-footer">
                            <button class="btn btn-secondary" onclick="manageQuestions(<?php echo $quiz['id']; ?>, '<?php echo htmlspecialchars($quiz['title']); ?>')">
                                <i class="fas fa-tasks"></i> Questions
                            </button>
                            <button class="btn btn-primary" onclick="editQuiz(<?php echo $quiz['id']; ?>)">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-danger" onclick="deleteQuiz(<?php echo $quiz['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <!-- Add/Edit Quiz Modal -->
    <div class="modal" id="quiz-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add/Edit Quiz</h2>
                <button class="modal-close" onclick="closeModal('quiz-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="quiz-form">
                    <div class="form-group">
                        <label>Quiz Title *</label>
                        <input type="text" id="quiz-title" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Category *</label>
                            <select id="quiz-category" required>
                                <option value="">Select Category</option>
                                <option value="Science">Science</option>
                                <option value="Mathematics">Mathematics</option>
                                <option value="Literature">Literature</option>
                                <option value="History">History</option>
                                <option value="Technology">Technology</option>
                                <option value="Languages">Languages</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Difficulty *</label>
                            <select id="quiz-difficulty" required>
                                <option value="beginner">Beginner</option>
                                <option value="intermediate">Intermediate</option>
                                <option value="advanced">Advanced</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea id="quiz-description" rows="3" placeholder="Describe what this quiz covers..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Duration (minutes)</label>
                            <input type="number" id="quiz-duration" min="5" max="180" value="30">
                        </div>
                        <div class="form-group">
                            <label>Passing Score (%)</label>
                            <input type="number" id="quiz-passing-score" min="0" max="100" value="70">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Status *</label>
                            <select id="quiz-status" required>
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>
                                <input type="checkbox" id="quiz-is-public" checked>
                                Make Public
                            </label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('quiz-modal')" style="background: #e5e7eb; color: #374151;">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveQuiz()">Save Quiz</button>
            </div>
        </div>
    </div>

    <!-- Manage Questions Modal -->
    <div class="modal" id="questions-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Manage Questions: <span id="modal-quiz-title"></span></h2>
                <button class="modal-close" onclick="closeModal('questions-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div id="questions-list"></div>
                <button class="btn btn-secondary" id="add-question-btn" style="width: 100%; margin-top: 1rem;">
                    <i class="fas fa-plus"></i> Add Question
                </button>
            </div>
        </div>
    </div>

    <!-- Add/Edit Question Modal -->
    <div class="modal" id="question-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Add/Edit Question</h2>
                <button class="modal-close" onclick="closeModal('question-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="question-form">
                    <div class="form-group">
                        <label>Question Type *</label>
                        <select id="question-type" required onchange="updateQuestionUI()">
                            <option value="multiple_choice">Multiple Choice</option>
                            <option value="true_false">True/False</option>
                            <option value="short_answer">Short Answer</option>
                            <option value="essay">Essay</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Question Text *</label>
                        <textarea id="question-text" required rows="3"></textarea>
                    </div>

                    <div id="options-section">
                        <label>Options *</label>
                        <div id="options-container"></div>
                    </div>

                    <div class="form-group">
                        <label>Points</label>
                        <input type="number" id="question-points" min="1" max="100" value="1">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('question-modal')" style="background: #e5e7eb; color: #374151;">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveQuestion()">Save Question</button>
            </div>
        </div>
    </div>

    <script>
        let currentQuizId = null;
        let currentQuestionId = null;
        let quizzesData = <?php echo json_encode($quizzes); ?>;

        // Initialize
        initializeEventListeners();

        function initializeEventListeners() {
            document.getElementById('add-quiz-btn').addEventListener('click', () => {
                currentQuizId = null;
                document.getElementById('quiz-form').reset();
                document.getElementById('quiz-modal').classList.add('active');
            });

            document.getElementById('search-input').addEventListener('input', filterQuizzes);
            document.getElementById('difficulty-filter').addEventListener('change', filterQuizzes);
            document.getElementById('status-filter').addEventListener('change', filterQuizzes);
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function filterQuizzes() {
            const searchTerm = document.getElementById('search-input').value.toLowerCase();
            const difficultyFilter = document.getElementById('difficulty-filter').value;
            const statusFilter = document.getElementById('status-filter').value;

            const cards = document.querySelectorAll('.quiz-card');
            cards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const difficulty = card.dataset.difficulty;
                const status = card.dataset.status;

                const matchesSearch = title.includes(searchTerm);
                const matchesDifficulty = !difficultyFilter || difficulty === difficultyFilter;
                const matchesStatus = !statusFilter || status === statusFilter;

                card.style.display = (matchesSearch && matchesDifficulty && matchesStatus) ? '' : 'none';
            });
        }

        function editQuiz(id) {
            const quiz = quizzesData.find(q => q.id == id);
            if (quiz) {
                currentQuizId = id;
                document.getElementById('quiz-title').value = quiz.title;
                document.getElementById('quiz-description').value = quiz.description || '';
                document.getElementById('quiz-category').value = quiz.category || '';
                document.getElementById('quiz-difficulty').value = quiz.difficulty;
                document.getElementById('quiz-duration').value = quiz.duration || 30;
                document.getElementById('quiz-passing-score').value = quiz.passing_score || 70;
                document.getElementById('quiz-is-public').checked = quiz.is_public == 1;
                document.getElementById('quiz-status').value = quiz.status;
                document.getElementById('quiz-modal').classList.add('active');
            }
        }

        async function saveQuiz() {
            const formData = new FormData();
            if (currentQuizId) {
                formData.append('id', currentQuizId);
            }
            formData.append('title', document.getElementById('quiz-title').value);
            formData.append('description', document.getElementById('quiz-description').value);
            formData.append('category', document.getElementById('quiz-category').value);
            formData.append('difficulty', document.getElementById('quiz-difficulty').value);
            formData.append('duration', document.getElementById('quiz-duration').value);
            formData.append('passing_score', document.getElementById('quiz-passing-score').value);
            formData.append('is_public', document.getElementById('quiz-is-public').checked ? 1 : 0);
            formData.append('status', document.getElementById('quiz-status').value);

            try {
                const response = await fetch('../../../api/quizzes/save.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    closeModal('quiz-modal');
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to save quiz'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        function deleteQuiz(id) {
            if (confirm('Are you sure? This will delete the quiz and all its questions.')) {
                fetch('../../../api/quizzes/delete.php', {
                    method: 'POST',
                    body: new URLSearchParams({ id })
                }).then(r => r.json()).then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to delete'));
                    }
                }).catch(e => alert('Error: ' + e.message));
            }
        }

        async function manageQuestions(quizId, quizTitle) {
            currentQuizId = quizId;
            document.getElementById('modal-quiz-title').textContent = quizTitle;
            document.getElementById('questions-modal').classList.add('active');
            await loadQuestions();

            document.getElementById('add-question-btn').onclick = () => {
                currentQuestionId = null;
                document.getElementById('question-form').reset();
                document.getElementById('question-type').value = 'multiple_choice';
                updateQuestionUI();
                document.getElementById('question-modal').classList.add('active');
            };
        }

        async function loadQuestions() {
            try {
                const response = await fetch(`../../../api/quizzes/index.php?quiz_id=${currentQuizId}&action=get_questions`);
                const data = await response.json();

                const list = document.getElementById('questions-list');
                if (data.questions && data.questions.length > 0) {
                    list.innerHTML = data.questions.map(q => `
                        <div class="question-item">
                            <div class="question-info">
                                <strong>${q.question_text}</strong>
                                <div class="question-meta">
                                    Type: ${q.question_type} | Points: ${q.points || 1}
                                </div>
                            </div>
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
                } else {
                    list.innerHTML = '<div style="padding: 2rem; text-align: center; color: #999;">No questions yet. Add one to get started!</div>';
                }
            } catch (error) {
                console.error('Error loading questions:', error);
            }
        }

        function updateQuestionUI() {
            const type = document.getElementById('question-type').value;
            const optionsSection = document.getElementById('options-section');

            if (type === 'multiple_choice' || type === 'true_false') {
                const optionCount = type === 'true_false' ? 2 : 4;
                let html = '<label>Options *</label><div id="options-container">';

                for (let i = 0; i < optionCount; i++) {
                    html += `
                        <div style="margin-bottom: 0.75rem;">
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <input type="text" class="option-text" placeholder="Option ${i + 1}" style="flex: 1;">
                                <label style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
                                    <input type="checkbox" class="option-correct"> Correct
                                </label>
                            </div>
                        </div>
                    `;
                }

                html += '</div>';
                optionsSection.innerHTML = html;
            } else {
                optionsSection.innerHTML = '';
            }
        }

        async function saveQuestion() {
            const formData = new FormData();
            formData.append('quiz_id', currentQuizId);
            if (currentQuestionId) {
                formData.append('id', currentQuestionId);
            }
            formData.append('question_text', document.getElementById('question-text').value);
            formData.append('question_type', document.getElementById('question-type').value);
            formData.append('points', document.getElementById('question-points').value);

            const type = document.getElementById('question-type').value;
            if (type === 'multiple_choice' || type === 'true_false') {
                const options = [];
                document.querySelectorAll('.option-text').forEach((input, idx) => {
                    const correct = document.querySelectorAll('.option-correct')[idx];
                    if (input.value) {
                        options.push({
                            text: input.value,
                            is_correct: correct.checked ? 1 : 0
                        });
                    }
                });
                formData.append('options', JSON.stringify(options));
            }

            try {
                const response = await fetch('../../../api/quizzes/save.php?action=save_question', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    closeModal('question-modal');
                    await loadQuestions();
                } else {
                    alert('Error: ' + (data.message || 'Failed to save question'));
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        function editQuestion(id) {
            // Load question details and populate form
            currentQuestionId = id;
            // TODO: Implement question loading
        }

        function deleteQuestion(id) {
            if (confirm('Delete this question?')) {
                fetch(`../../../api/quizzes/delete.php?action=delete_question`, {
                    method: 'POST',
                    body: new URLSearchParams({ id })
                }).then(r => r.json()).then(data => {
                    if (data.success) {
                        loadQuestions();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to delete'));
                    }
                });
            }
        }
    </script>

    <!-- Modal Containers -->
    <div id="create-quiz-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Quiz</h3>
                <span class="modal-close" onclick="closeModal('create-quiz-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="create-quiz-form" onsubmit="createQuiz(event)">
                    <div class="form-group">
                        <label for="quiz-title">Title</label>
                        <input type="text" id="quiz-title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="quiz-description">Description</label>
                        <textarea id="quiz-description" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="quiz-category">Category</label>
                        <select id="quiz-category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="general">General</option>
                            <option value="technical">Technical</option>
                            <option value="academic">Academic</option>
                            <option value="professional">Professional</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="quiz-difficulty">Difficulty</label>
                        <select id="quiz-difficulty" name="difficulty" required>
                            <option value="easy">Easy</option>
                            <option value="medium">Medium</option>
                            <option value="hard">Hard</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="quiz-duration">Duration (minutes)</label>
                        <input type="number" id="quiz-duration" name="duration" min="5" max="180" value="30" required>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('create-quiz-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Quiz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="edit-quiz-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Quiz</h3>
                <span class="modal-close" onclick="closeModal('edit-quiz-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="edit-quiz-form" onsubmit="updateQuiz(event)">
                    <input type="hidden" id="edit-quiz-id" name="quiz_id">
                    <div class="form-group">
                        <label for="edit-quiz-title">Title</label>
                        <input type="text" id="edit-quiz-title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-quiz-description">Description</label>
                        <textarea id="edit-quiz-description" name="description" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-quiz-category">Category</label>
                        <select id="edit-quiz-category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="general">General</option>
                            <option value="technical">Technical</option>
                            <option value="academic">Academic</option>
                            <option value="professional">Professional</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-quiz-difficulty">Difficulty</label>
                        <select id="edit-quiz-difficulty" name="difficulty" required>
                            <option value="easy">Easy</option>
                            <option value="medium">Medium</option>
                            <option value="hard">Hard</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-quiz-duration">Duration (minutes)</label>
                        <input type="number" id="edit-quiz-duration" name="duration" min="5" max="180" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-quiz-status">Status</label>
                        <select id="edit-quiz-status" name="status" required>
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('edit-quiz-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Quiz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../../../assets/js/dashboard.js"></script>
    <script src="../../../assets/js/quizzes.js"></script>
    <script src="../../../assets/js/forum.js"></script>
    <script src="../../../assets/js/messages.js"></script>
    <script src="../../../assets/js/papers.js"></script>
    <script>
        // Admin quiz management functions
        async function createQuiz(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Creating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../../api/quizzes/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Quiz created successfully!', 'success');
                    closeModal('create-quiz-modal');
                    event.target.reset();
                    setTimeout(() => location.reload(), 1500);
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

        function editQuiz(quizId) {
            // Find quiz data and populate edit modal
            const quizCard = document.querySelector(`[data-quiz-id="${quizId}"]`);
            if (quizCard) {
                const quizData = JSON.parse(quizCard.dataset.quiz);
                document.getElementById('edit-quiz-id').value = quizData.id;
                document.getElementById('edit-quiz-title').value = quizData.title;
                document.getElementById('edit-quiz-description').value = quizData.description;
                document.getElementById('edit-quiz-category').value = quizData.category;
                document.getElementById('edit-quiz-difficulty').value = quizData.difficulty;
                document.getElementById('edit-quiz-duration').value = quizData.duration_minutes;
                document.getElementById('edit-quiz-status').value = quizData.status;
                openModal('edit-quiz-modal');
            }
        }

        async function updateQuiz(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Updating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../../api/quizzes/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Quiz updated successfully!', 'success');
                    closeModal('edit-quiz-modal');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to update quiz', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while updating the quiz', 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        async function deleteQuiz(quizId) {
            if (!confirm('Are you sure you want to delete this quiz? This action cannot be undone.')) {
                return;
            }
            
            try {
                const response = await fetch('../../../api/quizzes/delete.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ quiz_id: quizId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Quiz deleted successfully!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to delete quiz', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while deleting the quiz', 'error');
            }
        }
    </script>
</body>
</html>
