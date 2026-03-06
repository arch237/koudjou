<?php
// user/quiz-results.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$attempt_id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// If no attempt ID provided, redirect to quizzes page
if (!$attempt_id) {
    $_SESSION['error'] = 'No attempt specified. Please select a quiz attempt from your results.';
    header('Location: results.php');
    exit();
}

// Get attempt details with quiz information
$attempt = getRow(
    "SELECT qa.*, 
            q.title as quiz_title, 
            q.description as quiz_description,
            q.difficulty,
            q.duration,
            q.passing_score,
            q.total_questions,
            u.first_name,
            u.last_name,
            u.username
     FROM quiz_attempts qa
     JOIN quizzes q ON qa.quiz_id = q.id
     JOIN users u ON q.user_id = u.id
     WHERE qa.id = ? AND qa.user_id = ?",
    [$attempt_id, $user_id],
    'ii'
);

if (!$attempt) {
    $_SESSION['error'] = 'Quiz attempt not found or you do not have permission to view it.';
    header('Location: results.php');
    exit();
}

// Get all questions and user's answers for this attempt
$answers = getRows(
    "SELECT qq.id as question_id,
            qq.question_text,
            qq.question_type,
            qq.points,
            qq.correct_answer,
            ua.answer as user_answer,
            ua.is_correct,
            ua.points_earned,
            (SELECT GROUP_CONCAT(CONCAT(id, ':::', option_text) SEPARATOR '||') 
             FROM quiz_options 
             WHERE question_id = qq.id ORDER BY order_num) as all_options,
            (SELECT GROUP_CONCAT(option_text SEPARATOR '||') 
             FROM quiz_options 
             WHERE question_id = qq.id AND is_correct = 1) as correct_options_text
     FROM quiz_questions qq
     LEFT JOIN quiz_user_answers ua ON qq.id = ua.question_id AND ua.attempt_id = ?
     WHERE qq.quiz_id = ?
     ORDER BY qq.order_num ASC",
    [$attempt_id, $attempt['quiz_id']],
    'ii'
);

// Calculate statistics
$total_questions = count($answers);
$answered_questions = 0;
$correct_answers = 0;
$total_points = 0;
$earned_points = 0;

foreach ($answers as $answer) {
    if (!empty($answer['user_answer'])) {
        $answered_questions++;
    }
    if ($answer['is_correct']) {
        $correct_answers++;
    }
    $total_points += $answer['points'] ?? 1;
    $earned_points += $answer['points_earned'] ?? 0;
}

$score_percentage = $total_points > 0 ? round(($earned_points / $total_points) * 100, 2) : 0;
$passed = $score_percentage >= $attempt['passing_score'];

// Format date
$completed_date = date('F j, Y, g:i a', strtotime($attempt['completed_at']));
$time_taken = '';
if ($attempt['started_at'] && $attempt['completed_at']) {
    $start = new DateTime($attempt['started_at']);
    $end = new DateTime($attempt['completed_at']);
    $interval = $start->diff($end);
    $time_taken = $interval->format('%h hours %i minutes %s seconds');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - <?php echo htmlspecialchars($attempt['quiz_title']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/animations-enhanced.css">
            --primary-dark: #3a0ca3;
            --secondary: #4cc9f0;
            --success: #06d6a0;
            --warning: #ffb703;
            --danger: #ef476f;
            --dark: #2b2d42;
            --light: #f8f9fa;
            --border: #e9ecef;
            --text: #495057;
            --text-light: #6c757d;
            --gradient-primary: linear-gradient(135deg, #4361ee, #3a0ca3);
            --gradient-success: linear-gradient(135deg, #06d6a0, #1b9aaa);
            --gradient-warning: linear-gradient(135deg, #ffb703, #fb8500);
            --gradient-danger: linear-gradient(135deg, #ef476f, #b5179e);
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --shadow-hover: 0 15px 40px rgba(67, 97, 238, 0.15);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f5f7fa;
            color: var(--dark);
            line-height: 1.6;
        }

        .results-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Header */
        .results-header {
            background: var(--gradient-primary);
            color: white;
            padding: 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .results-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .back-link {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            opacity: 0.9;
            transition: opacity 0.3s;
        }

        .back-link:hover {
            opacity: 1;
        }

        .quiz-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .quiz-meta {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
            margin-top: 1rem;
            font-size: 0.95rem;
            opacity: 0.9;
        }

        .quiz-meta span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Score Card */
        .score-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 2rem;
            align-items: center;
        }

        .score-circle {
            width: 200px;
            height: 200px;
            position: relative;
        }

        .score-circle svg {
            width: 100%;
            height: 100%;
            transform: rotate(-90deg);
        }

        .score-circle circle {
            fill: none;
            stroke-width: 20;
            stroke-linecap: round;
        }

        .score-circle .bg-circle {
            stroke: var(--border);
        }

        .score-circle .progress-circle {
            stroke: <?php echo $passed ? 'var(--success)' : 'var(--danger)'; ?>;
            stroke-dasharray: 565.48;
            stroke-dashoffset: <?php echo 565.48 - (565.48 * $score_percentage / 100); ?>;
            transition: stroke-dashoffset 1s ease;
        }

        .score-text {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }

        .score-text .percentage {
            font-size: 3rem;
            font-weight: 700;
            color: <?php echo $passed ? 'var(--success)' : 'var(--danger)'; ?>;
            line-height: 1;
        }

        .score-text .label {
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .score-info {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .score-status {
            display: inline-block;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.2rem;
            width: fit-content;
        }

        .score-status.passed {
            background: rgba(6, 214, 160, 0.15);
            color: var(--success);
        }

        .score-status.failed {
            background: rgba(239, 71, 111, 0.15);
            color: var(--danger);
        }

        .score-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .detail-item {
            text-align: center;
            padding: 1rem;
            background: var(--light);
            border-radius: 12px;
        }

        .detail-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 0.25rem;
        }

        .detail-label {
            color: var(--text-light);
            font-size: 0.9rem;
        }

        /* Questions Review */
        .review-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
        }

        .review-header h2 {
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .filter-btn {
            padding: 0.5rem 1rem;
            border: 2px solid var(--border);
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .filter-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .filter-btn.active {
            background: var(--gradient-primary);
            color: white;
            border-color: transparent;
        }

        .questions-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .question-review {
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s;
        }

        .question-review:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow);
        }

        .question-review.correct {
            border-left: 6px solid var(--success);
        }

        .question-review.incorrect {
            border-left: 6px solid var(--danger);
        }

        .question-review.unanswered {
            border-left: 6px solid var(--warning);
            opacity: 0.8;
        }

        .review-question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .question-number {
            background: var(--primary);
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
        }

        .question-points {
            font-weight: 600;
            padding: 0.25rem 1rem;
            border-radius: 20px;
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
        }

        .question-text {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .answers-container {
            background: var(--light);
            padding: 1rem;
            border-radius: 8px;
            margin-top: 0.5rem;
        }

        .answer-row {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 0.75rem;
            border-radius: 6px;
        }

        .answer-row.correct {
            background: rgba(6, 214, 160, 0.1);
        }

        .answer-row.incorrect {
            background: rgba(239, 71, 111, 0.1);
        }

        .answer-label {
            font-weight: 600;
            min-width: 100px;
            color: var(--text);
        }

        .answer-value {
            flex: 1;
        }

        .answer-icon {
            width: 24px;
            text-align: center;
        }

        .answer-icon.correct {
            color: var(--success);
        }

        .answer-icon.incorrect {
            color: var(--danger);
        }

        .no-answer {
            color: var(--text-light);
            font-style: italic;
        }

        /* Actions */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn {
            padding: 0.875rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .btn-secondary {
            background: white;
            border: 2px solid var(--border);
            color: var(--text);
        }

        .btn-secondary:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .btn-danger {
            background: var(--gradient-danger);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(239, 71, 111, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .results-container {
                padding: 1rem;
            }

            .score-card {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .score-circle {
                margin: 0 auto;
            }

            .score-details {
                grid-template-columns: 1fr;
            }

            .review-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .filter-buttons {
                width: 100%;
            }

            .filter-btn {
                flex: 1;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .answer-row {
                flex-direction: column;
                gap: 0.5rem;
            }

            .answer-label {
                min-width: auto;
            }
        }

        /* Print Styles */
        @media print {
            .action-buttons, .filter-buttons, .back-link {
                display: none;
            }

            .score-card {
                break-inside: avoid;
            }

            .question-review {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="results-container">
        <!-- Header -->
        <div class="results-header">
            <div class="header-content">
                <a href="results.php" class="back-link">
                    <i class="fas fa-arrow-left"></i> Back to Results
                </a>
                <h1 class="quiz-title"><?php echo htmlspecialchars($attempt['quiz_title']); ?></h1>
                <p><?php echo htmlspecialchars($attempt['quiz_description'] ?? ''); ?></p>
                <div class="quiz-meta">
                    <span><i class="fas fa-calendar"></i> Completed: <?php echo $completed_date; ?></span>
                    <span><i class="fas fa-signal"></i> Difficulty: <?php echo ucfirst($attempt['difficulty']); ?></span>
                    <span><i class="fas fa-clock"></i> Time Taken: <?php echo $time_taken ?: 'N/A'; ?></span>
                    <span><i class="fas fa-user"></i> Created by: <?php echo htmlspecialchars($attempt['first_name'] ?? $attempt['username']); ?></span>
                </div>
            </div>
        </div>

        <!-- Score Card -->
        <div class="score-card">
            <div class="score-circle">
                <svg viewBox="0 0 200 200">
                    <circle class="bg-circle" cx="100" cy="100" r="90"></circle>
                    <circle class="progress-circle" cx="100" cy="100" r="90"></circle>
                </svg>
                <div class="score-text">
                    <div class="percentage"><?php echo round($score_percentage); ?>%</div>
                    <div class="label">Final Score</div>
                </div>
            </div>
            <div class="score-info">
                <span class="score-status <?php echo $passed ? 'passed' : 'failed'; ?>">
                    <i class="fas <?php echo $passed ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                    <?php echo $passed ? 'PASSED' : 'FAILED'; ?>
                </span>
                <div class="score-details">
                    <div class="detail-item">
                        <div class="detail-value"><?php echo $earned_points; ?>/<?php echo $total_points; ?></div>
                        <div class="detail-label">Total Points</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-value"><?php echo $correct_answers; ?>/<?php echo $total_questions; ?></div>
                        <div class="detail-label">Correct Answers</div>
                    </div>
                    <div class="detail-item">
                        <div class="detail-value"><?php echo $answered_questions; ?>/<?php echo $total_questions; ?></div>
                        <div class="detail-label">Questions Answered</div>
                    </div>
                </div>
                <div style="margin-top: 1rem;">
                    <strong>Passing Score:</strong> <?php echo $attempt['passing_score']; ?>%
                </div>
            </div>
        </div>

        <!-- Questions Review -->
        <div class="review-section">
            <div class="review-header">
                <h2><i class="fas fa-clipboard-list"></i> Question Review</h2>
                <div class="filter-buttons">
                    <button class="filter-btn active" onclick="filterQuestions('all')">All</button>
                    <button class="filter-btn" onclick="filterQuestions('correct')">Correct</button>
                    <button class="filter-btn" onclick="filterQuestions('incorrect')">Incorrect</button>
                    <button class="filter-btn" onclick="filterQuestions('unanswered')">Unanswered</button>
                </div>
            </div>

            <div class="questions-list" id="questions-list">
                <?php foreach ($answers as $index => $answer): 
                    $status = 'unanswered';
                    $status_class = '';
                    
                    if (!empty($answer['user_answer'])) {
                        if ($answer['is_correct']) {
                            $status = 'correct';
                            $status_class = 'correct';
                        } else {
                            $status = 'incorrect';
                            $status_class = 'incorrect';
                        }
                    } else {
                        $status = 'unanswered';
                        $status_class = 'unanswered';
                    }
                    
                    // Parse options for display
                    $options = [];
                    if (!empty($answer['all_options'])) {
                        $option_pairs = explode('||', $answer['all_options']);
                        foreach ($option_pairs as $pair) {
                            if (strpos($pair, ':::') !== false) {
                                list($opt_id, $opt_text) = explode(':::', $pair, 2);
                                $options[$opt_id] = $opt_text;
                            }
                        }
                    }
                    
                    $correct_options = [];
                    if (!empty($answer['correct_options_text'])) {
                        $correct_options = explode('||', $answer['correct_options_text']);
                    }
                ?>
                <div class="question-review <?php echo $status_class; ?>" data-status="<?php echo $status; ?>">
                    <div class="review-question-header">
                        <span class="question-number"><?php echo $index + 1; ?></span>
                        <span class="question-points">
                            <i class="fas fa-star"></i> <?php echo $answer['points_earned'] ?? 0; ?>/<?php echo $answer['points'] ?? 1; ?> pts
                        </span>
                    </div>
                    
                    <div class="question-text"><?php echo nl2br(htmlspecialchars($answer['question_text'])); ?></div>
                    
                    <div class="answers-container">
                        <!-- User's Answer -->
                        <div class="answer-row <?php echo $status === 'correct' ? 'correct' : ($status === 'incorrect' ? 'incorrect' : ''); ?>">
                            <span class="answer-label">Your Answer:</span>
                            <span class="answer-value">
                                <?php if (!empty($answer['user_answer'])): ?>
                                    <?php if ($answer['question_type'] === 'multiple_choice' && isset($options[$answer['user_answer']])): ?>
                                        <?php echo htmlspecialchars($options[$answer['user_answer']]); ?>
                                        <?php if ($answer['is_correct']): ?>
                                            <i class="fas fa-check-circle correct" style="margin-left: 0.5rem;"></i>
                                        <?php else: ?>
                                            <i class="fas fa-times-circle incorrect" style="margin-left: 0.5rem;"></i>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($answer['user_answer']); ?>
                                        <?php if ($answer['is_correct']): ?>
                                            <i class="fas fa-check-circle correct" style="margin-left: 0.5rem;"></i>
                                        <?php else: ?>
                                            <i class="fas fa-times-circle incorrect" style="margin-left: 0.5rem;"></i>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="no-answer">Not answered</span>
                                    <i class="fas fa-exclamation-circle warning" style="margin-left: 0.5rem; color: var(--warning);"></i>
                                <?php endif; ?>
                            </span>
                        </div>

                        <!-- Correct Answer (if different from user's answer) -->
                        <?php if ($status !== 'correct'): ?>
                            <div class="answer-row correct">
                                <span class="answer-label">Correct Answer:</span>
                                <span class="answer-value">
                                    <?php if (!empty($correct_options)): ?>
                                        <?php foreach ($correct_options as $opt): ?>
                                            <div><?php echo htmlspecialchars($opt); ?></div>
                                        <?php endforeach; ?>
                                    <?php elseif (!empty($answer['correct_answer'])): ?>
                                        <?php echo htmlspecialchars($answer['correct_answer']); ?>
                                    <?php else: ?>
                                        <em>Not available</em>
                                    <?php endif; ?>
                                </span>
                                <span class="answer-icon correct">
                                    <i class="fas fa-check-circle"></i>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="results.php" class="btn btn-secondary">
                <i class="fas fa-chart-bar"></i> All Results
            </a>
            <a href="quiz-taker.php?id=<?php echo $attempt['quiz_id']; ?>" class="btn btn-primary" onclick="return confirm('Start a new attempt? Your previous results will be saved.')">
                <i class="fas fa-redo"></i> Try Again
            </a>
            <button class="btn btn-secondary" onclick="window.print()">
                <i class="fas fa-print"></i> Print Results
            </button>
        </div>
    </div>

    <script>
        // Filter questions by status
        function filterQuestions(status) {
            const questions = document.querySelectorAll('.question-review');
            const buttons = document.querySelectorAll('.filter-btn');
            
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            questions.forEach(question => {
                if (status === 'all') {
                    question.style.display = 'block';
                } else {
                    if (question.dataset.status === status) {
                        question.style.display = 'block';
                    } else {
                        question.style.display = 'none';
                    }
                }
            });
        }

        // Animate score on load
        document.addEventListener('DOMContentLoaded', function() {
            const circle = document.querySelector('.progress-circle');
            if (circle) {
                setTimeout(() => {
                    circle.style.strokeDashoffset = '<?php echo 565.48 - (565.48 * $score_percentage / 100); ?>';
                }, 100);
            }
        });
    </script>
</body>
</html>