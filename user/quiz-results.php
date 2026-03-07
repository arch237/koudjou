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
$attempt_id = intval($_GET['id'] ?? 0);
$lang = $_SESSION['lang'] ?? 'en';

if (!$attempt_id) {
    $_SESSION['error'] = $lang === 'fr' ? 'ID de tentative invalide' : 'Invalid attempt ID';
    header('Location: quizzes.php');
    exit();
}

// Get the completed attempt with quiz details
$attempt = getRow(
    "SELECT qa.*, q.id as quiz_id, q.title, q.description, q.category, q.difficulty, q.duration, q.passing_score
     FROM quiz_attempts qa
     JOIN quizzes q ON qa.quiz_id = q.id
     WHERE qa.id = ? AND qa.user_id = ? AND qa.status = 'completed'",
    [$attempt_id, $user_id],
    'ii'
);

if (!$attempt) {
    $_SESSION['error'] = $lang === 'fr' ? 'Tentative non trouvée ou non complétée' : 'Attempt not found or not completed';
    header('Location: quizzes.php');
    exit();
}

// Get all questions and user's answers
$questions = getRows(
    "SELECT * FROM quiz_questions WHERE quiz_id = ? AND deleted_at IS NULL ORDER BY order_num ASC",
    [$attempt['quiz_id']],
    'i'
);

// Get user's answers with correctness
$user_answers = getRows(
    "SELECT qua.*, qo.is_correct as option_is_correct, qo.option_text
     FROM quiz_user_answers qua
     JOIN quiz_options qo ON qua.selected_option_id = qo.id
     WHERE qua.attempt_id = ?
     ORDER BY qua.question_id",
    [$attempt_id],
    'i'
);

$answers_by_question = [];
foreach ($user_answers as $answer) {
    $answers_by_question[$answer['question_id']] = $answer;
}

// Get options for each question
$question_options = [];
foreach ($questions as $question) {
    $options = getRows(
        "SELECT * FROM quiz_options WHERE question_id = ? ORDER BY order_num ASC",
        [$question['id']],
        'i'
    );
    $question_options[$question['id']] = $options;
}

$page_title = htmlspecialchars($attempt['title']) . ' - Results';
$active_menu = 'quizzes';
$theme = $_SESSION['theme'] ?? 'light';

?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($attempt['title']) . ' - Results'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preload" href="../assets/css/unified.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <style>
        :root {
            --primary: #6b47b5;
            --secondary: #9f7aea;
            --accent: #f6ad55;
            --success: #38a169;
            --danger: #e53e3e;
            --warning: #dd6b20;
            --text-dark: #1a202c;
            --text-light: #4a5568;
            --border: #e2e8f0;
            --light: #f7fafc;
            --gradient-1: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            --gradient-2: linear-gradient(135deg, #2D1B69 0%, #667EEA 100%);
            --card-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }

        html.dark-mode {
            --text-dark: #f7fafc;
            --text-light: #cbd5e0;
            --border: #2d3748;
            --light: #1a202c;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--light);
            color: var(--text-dark);
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
        }

        .results-header {
            text-align: center;
            margin-bottom: 3rem;
            padding: 2rem;
            background: linear-gradient(135deg, rgba(107,71,181,0.1) 0%, rgba(159,122,234,0.1) 100%);
            border-radius: 20px;
            border: 1px solid var(--border);
        }

        .score-badge {
            width: 150px;
            height: 150px;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            color: white;
            position: relative;
        }

        .score-badge.passed {
            background: linear-gradient(135deg, var(--success) 0%, #27ae60 100%);
        }

        .score-badge.failed {
            background: linear-gradient(135deg, var(--danger) 0%, #c0392b 100%);
        }

        .results-header h1 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .results-header p {
            color: var(--text-light);
            margin-bottom: 1rem;
        }

        .stats-row {
            display: flex;
            gap: 2rem;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 1.5rem;
        }

        .stat {
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
        }

        .stat-label {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-top: 0.3rem;
        }

        .questions-review {
            margin-bottom: 2rem;
        }

        .questions-review h2 {
            margin-bottom: 1.5rem;
            color: var(--text-dark);
        }

        .question-item {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid var(--border);
        }

        html.dark-mode .question-item {
            background: rgba(255,255,255,0.05);
        }

        .question-item.correct {
            border-left-color: var(--success);
        }

        .question-item.incorrect {
            border-left-color: var(--danger);
        }

        .question-number {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }

        .question-text {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .answer-result {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 0.75rem;
        }

        .answer-result i {
            font-size: 1.2rem;
            margin-top: 0.1rem;
            flex-shrink: 0;
        }

        .answer-result.correct i {
            color: var(--success);
        }

        .answer-result.incorrect i {
            color: var(--danger);
        }

        .answer-text {
            flex: 1;
        }

        .your-answer {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .correct-answer {
            color: var(--success);
            font-weight: 600;
            font-size: 0.9rem;
            margin-top: 0.3rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border);
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        .btn-outline {
            border: 2px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Results Header -->
        <div class="results-header">
            <div class="score-badge <?php echo $attempt['passed'] ? 'passed' : 'failed'; ?>">
                <?php echo intval($attempt['percentage']); ?>%
            </div>
            <h1><?php echo htmlspecialchars($attempt['title']); ?></h1>
            <p><?php echo $attempt['passed'] ? '✓ Quiz Passed' : '✗ Quiz Not Passed'; ?></p>
            
            <div class="stats-row">
                <div class="stat">
                    <div class="stat-value"><?php echo intval($attempt['score']); ?>/<?php echo count($questions); ?></div>
                    <div class="stat-label">Correct Answers</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?php echo intval($attempt['percentage']); ?>%</div>
                    <div class="stat-label">Score</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?php echo $attempt['passing_score']; ?>%</div>
                    <div class="stat-label">Passing Score</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?php echo date('M d, Y', strtotime($attempt['completed_at'])); ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>
        </div>

        <!-- Question Review -->
        <div class="questions-review">
            <h2><i class="fas fa-list-check"></i> Question Review</h2>
            
            <?php foreach ($questions as $idx => $question): ?>
                <?php 
                    $user_answer = $answers_by_question[$question['id']] ?? null;
                    $is_correct = $user_answer && $user_answer['is_correct'];
                ?>
                <div class="question-item <?php echo $is_correct ? 'correct' : 'incorrect'; ?>">
                    <div class="question-number">Question <?php echo $idx + 1; ?> of <?php echo count($questions); ?></div>
                    <div class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></div>
                    
                    <?php if ($user_answer): ?>
                        <div class="answer-result <?php echo $is_correct ? 'correct' : 'incorrect'; ?>">
                            <i class="fas fa-<?php echo $is_correct ? 'check-circle' : 'times-circle'; ?>"></i>
                            <div>
                                <div class="your-answer">
                                    <strong>Your answer:</strong> <?php echo htmlspecialchars($user_answer['option_text']); ?>
                                </div>
                                <?php if ($is_correct): ?>
                                    <div class="correct-answer">✓ Correct!</div>
                                <?php else: ?>
                                    <div class="correct-answer">
                                        <strong>Correct answer:</strong>
                                        <?php 
                                            $correct_option = array_filter(
                                                $question_options[$question['id']] ?? [],
                                                fn($opt) => $opt['is_correct'] == 1
                                            );
                                            if (!empty($correct_option)) {
                                                $correct_opt = array_values($correct_option)[0];
                                                echo htmlspecialchars($correct_opt['option_text']);
                                            }
                                        ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="answer-result incorrect">
                            <i class="fas fa-times-circle"></i>
                            <div>
                                <div class="your-answer">
                                    <strong>Not answered</strong>
                                </div>
                                <div class="correct-answer">
                                    <strong>Correct answer:</strong>
                                    <?php 
                                        $correct_option = array_filter(
                                            $question_options[$question['id']] ?? [],
                                            fn($opt) => $opt['is_correct'] == 1
                                        );
                                        if (!empty($correct_option)) {
                                            $correct_opt = array_values($correct_option)[0];
                                            echo htmlspecialchars($correct_opt['option_text']);
                                        }
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="quizzes.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Quizzes
            </a>
            <a href="quiz-taker.php?id=<?php echo $attempt['quiz_id']; ?>" class="btn btn-primary">
                <i class="fas fa-redo"></i> Retake Quiz
            </a>
            <a href="results.php" class="btn btn-outline">
                <i class="fas fa-chart-bar"></i> View All Results
            </a>
        </div>
    </div>
</body>
</html>
