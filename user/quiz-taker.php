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

$quiz_id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Handle language switching
$lang = $_SESSION['lang'] ?? 'en';

if (!$quiz_id) {
    $_SESSION['error'] = $lang === 'fr' ? 'ID de quiz invalide' : 'Invalid quiz ID';
    header('Location: quizzes.php');
    exit();
}

// Get quiz details
$quiz = getRow(
    "SELECT * FROM quizzes WHERE id = ? AND deleted_at IS NULL",
    [$quiz_id],
    'i'
);

if (!$quiz) {
    $_SESSION['error'] = $lang === 'fr' ? 'Quiz non trouvé' : 'Quiz not found';
    header('Location: quizzes.php');
    exit();
}

// Check if there's an incomplete attempt
$incomplete_attempt = getRow(
    "SELECT id FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND completed_at IS NULL",
    [$quiz_id, $user_id],
    'ii'
);

// Get MCQ questions only
$questions = getRows(
    "SELECT * FROM quiz_questions WHERE quiz_id = ? AND deleted_at IS NULL ORDER BY order_num ASC",
    [$quiz_id],
    'i'
);

if (empty($questions)) {
    $_SESSION['error'] = $lang === 'fr' ? 'Ce quiz n\'a pas de questions' : 'This quiz has no questions';
    header('Location: quizzes.php');
    exit();
}

// Get options for each question
$question_options = [];
foreach ($questions as $question) {
    $options = getRows(
        "SELECT id, option_text, is_correct FROM quiz_options WHERE question_id = ? ORDER BY order_num ASC",
        [$question['id']],
        'i'
    );
    $question_options[$question['id']] = $options;
}

// Create or get attempt record
if ($incomplete_attempt) {
    $attempt_id = $incomplete_attempt['id'];
} else {
    $attempt_id = insertAndGetId(
        "INSERT INTO quiz_attempts (quiz_id, user_id, started_at, status) VALUES (?, ?, NOW(), 'in_progress')",
        [$quiz_id, $user_id],
        'ii'
    );
    
    if (!$attempt_id) {
        $_SESSION['error'] = $lang === 'fr' ? 'Impossible de démarrer le quiz' : 'Could not start quiz';
        header('Location: quizzes.php');
        exit();
    }
}

// Get saved answers
$saved_answers = [];
if ($attempt_id) {
    $user_answers = getRows(
        "SELECT question_id, selected_option_id FROM quiz_user_answers WHERE attempt_id = ?",
        [$attempt_id],
        'i'
    );
    
    foreach ($user_answers as $answer) {
        $saved_answers[$answer['question_id']] = $answer['selected_option_id'];
    }
}

// Handle theme from session
$theme = $_SESSION['theme'] ?? 'light';

$page_title = htmlspecialchars($quiz['title']);
$timer_duration = intval($quiz['duration'] * 60); // Convert to seconds

// Translation helper
$__ = function($key) use ($lang) {
    global $translations;
    return $translations[$lang][$key] ?? $key;
};

?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz['title']); ?> - <?php echo $__('quiz'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preload" href="../assets/css/unified.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="../assets/css/unified.css"></noscript>
    <style>
        /* ----- RESET & GLOBAL ----- */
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
        }

        body {
            background: #ffffff;
            color: var(--text-dark);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            line-height: 1.5;
            min-height: 100vh;
        }

        /* ----- ANIMATED BACKGROUND ----- */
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

        /* ----- HEADER ----- */
        .quiz-header {
            background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            color: white;
            padding: 2rem;
            border-radius: 30px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--card-hover-shadow);
        }

        .quiz-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            border-radius: 50%;
            animation: headerPulse 10s ease-in-out infinite;
        }

        @keyframes headerPulse {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(20px, -20px); }
        }

        .quiz-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .quiz-header p {
            opacity: 0.9;
            font-size: 0.95rem;
            position: relative;
            z-index: 2;
        }

        .quiz-info {
            display: flex;
            gap: 2rem;
            position: relative;
            z-index: 2;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            backdrop-filter: blur(5px);
        }

        /* ----- TIMER ----- */
        .timer-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 1.5rem;
        }

        .timer {
            font-size: 1.5rem;
            font-weight: 700;
            padding: 1rem 2rem;
            background: var(--gradient-1);
            color: white;
            border-radius: 50px;
            font-family: 'Courier New', monospace;
            box-shadow: 0 10px 20px -8px rgba(107,71,181,0.4);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .timer.warning {
            background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
            animation: pulse 1s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .timer i {
            font-size: 1.2rem;
        }

        /* ----- MAIN CONTENT ----- */
        .quiz-content {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
        }

        /* ----- QUESTION NAVIGATOR ----- */
        .question-navigator {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .navigator-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border);
        }

        .navigator-header i {
            color: var(--primary);
            font-size: 1.2rem;
        }

        .navigator-header h3 {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .progress-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: var(--text-light);
        }

        .progress-bar {
            height: 6px;
            background: var(--border);
            border-radius: 3px;
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--gradient-1);
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .question-buttons {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .q-button {
            aspect-ratio: 1;
            border: 2px solid var(--border);
            border-radius: 10px;
            background: white;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .q-button:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        .q-button.answered {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        .q-button.current {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
            box-shadow: 0 5px 15px rgba(107,71,181,0.3);
        }

        .q-button.flagged {
            position: relative;
        }

        .q-button.flagged::after {
            content: '⚑';
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 0.8rem;
            color: var(--accent);
        }

        /* ----- QUESTIONS CONTAINER ----- */
        .questions-container {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 1px solid var(--border);
        }

        .question-card {
            padding: 2rem;
            display: none;
        }

        .question-card.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .question-number {
            background: rgba(107,71,181,0.1);
            color: var(--primary);
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .flag-btn {
            background: none;
            border: 2px solid var(--border);
            border-radius: 50px;
            padding: 0.3rem 1rem;
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .flag-btn:hover {
            border-color: var(--accent);
            color: var(--accent);
        }

        .flag-btn.flagged {
            background: var(--accent);
            border-color: var(--accent);
            color: white;
        }

        .question-text {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        .options-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .option {
            display: flex;
            align-items: center;
            padding: 1.2rem;
            border: 2px solid var(--border);
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .option:hover {
            border-color: var(--primary);
            background: rgba(107,71,181,0.05);
            transform: translateX(5px);
        }

        .option input[type="radio"] {
            cursor: pointer;
            margin-right: 1rem;
            width: 20px;
            height: 20px;
            accent-color: var(--primary);
        }

        .option-text {
            flex: 1;
            font-size: 1.05rem;
        }

        .option.selected {
            background: rgba(107,71,181,0.1);
            border-color: var(--primary);
        }

        .option.correct-answer {
            background: rgba(56,161,105,0.1);
            border-color: var(--success);
        }

        .option.wrong-answer {
            background: rgba(229,62,62,0.1);
            border-color: var(--danger);
        }

        .option-marker {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 1rem;
        }

        .option-marker.correct {
            background: var(--success);
            color: white;
        }

        .option-marker.wrong {
            background: var(--danger);
            color: white;
        }

        /* ----- QUIZ FOOTER ----- */
        .quiz-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            background: var(--light);
            border-top: 1px solid var(--border);
        }

        .nav-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        .btn-secondary {
            background: var(--border);
            color: var(--text-dark);
        }

        .btn-secondary:hover:not(:disabled) {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--gradient-1);
            color: white;
            box-shadow: 0 10px 20px -8px rgba(107,71,181,0.4);
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -8px rgba(107,71,181,0.6);
        }

        .btn-danger {
            background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -8px rgba(229,62,62,0.4);
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* ----- MODALS ----- */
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
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 30px;
            padding: 2.5rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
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

        .modal-icon {
            font-size: 3rem;
            color: var(--warning);
            margin-bottom: 1rem;
        }

        .modal h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .modal p {
            color: var(--text-light);
            margin-bottom: 2rem;
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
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

        html.dark-mode .question-navigator,
        html.dark-mode .questions-container,
        html.dark-mode .modal-content {
            background: #1a1a2e;
            border-color: #2d3748;
            color: #f7fafc;
        }

        html.dark-mode .option {
            background: #1a1a2e;
            border-color: #2d3748;
            color: #cbd5e0;
        }

        html.dark-mode .option:hover {
            background: rgba(107,71,181,0.2);
        }

        html.dark-mode .q-button {
            background: #2d3748;
            border-color: #4a5568;
            color: #cbd5e0;
        }

        html.dark-mode .q-button.answered {
            background: var(--success);
            color: white;
        }

        html.dark-mode .q-button.current {
            background: var(--primary);
            color: white;
        }

        html.dark-mode .quiz-footer {
            background: #1a1a2e;
            border-color: #2d3748;
        }

        html.dark-mode .btn-secondary {
            background: #2d3748;
            color: #cbd5e0;
            border: 1px solid #4a5568;
        }

        /* ----- RESPONSIVE ----- */
        @media (max-width: 1024px) {
            .quiz-content {
                grid-template-columns: 1fr;
            }

            .question-navigator {
                position: static;
                margin-bottom: 1rem;
            }
        }

        @media (max-width: 768px) {
            .quiz-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .quiz-header h1 {
                font-size: 1.5rem;
            }

            .quiz-info {
                flex-direction: column;
                gap: 0.5rem;
                width: 100%;
            }

            .info-item {
                width: 100%;
            }

            .question-buttons {
                grid-template-columns: repeat(5, 1fr);
            }

            .question-text {
                font-size: 1.1rem;
            }

            .quiz-footer {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-buttons {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .question-buttons {
                grid-template-columns: repeat(4, 1fr);
            }

            .btn {
                padding: 0.6rem 1rem;
                font-size: 0.85rem;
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

    <div class="quiz-container">
        <!-- Quiz Header -->
        <div class="quiz-header">
            <div>
                <h1><?php echo htmlspecialchars($quiz['title']); ?></h1>
                <p><?php echo htmlspecialchars(substr($quiz['description'] ?? $__('no_description'), 0, 100)) . '...'; ?></p>
            </div>
            <div class="quiz-info">
                <div class="info-item">
                    <i class="fas fa-question-circle"></i>
                    <span><?php echo count($questions); ?> <?php echo $__('questions'); ?></span>
                </div>
                <div class="info-item">
                    <i class="fas fa-clock"></i>
                    <span><?php echo $quiz['duration']; ?> <?php echo $__('minutes'); ?></span>
                </div>
            </div>
        </div>

        <!-- Timer -->
        <div class="timer-wrapper">
            <div class="timer" id="timer">
                <i class="fas fa-hourglass-half"></i>
                <span id="timer-display"><?php echo sprintf('%02d:%02d', floor($timer_duration / 60), $timer_duration % 60); ?></span>
            </div>
        </div>

        <!-- Main Quiz Content -->
        <div class="quiz-content">
            <!-- Question Navigator -->
            <div class="question-navigator">
                <div class="navigator-header">
                    <i class="fas fa-list"></i>
                    <h3><?php echo $__('question_navigator'); ?></h3>
                </div>
                
                <div class="progress-info">
                    <span id="answered-count">0</span>/<span id="total-questions"><?php echo count($questions); ?></span> <?php echo $__('answered'); ?>
                </div>
                
                <div class="progress-bar">
                    <div class="progress-fill" id="progress-fill" style="width: 0%"></div>
                </div>
                
                <div class="question-buttons" id="questionButtons">
                    <?php for ($i = 0; $i < count($questions); $i++): ?>
                        <button class="q-button <?php echo $i === 0 ? 'current' : ''; ?> <?php echo isset($saved_answers[$questions[$i]['id']]) ? 'answered' : ''; ?>" 
                                onclick="goToQuestion(<?php echo $i; ?>)" 
                                data-question="<?php echo $i; ?>"
                                data-question-id="<?php echo $questions[$i]['id']; ?>">
                            <?php echo $i + 1; ?>
                        </button>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Questions Container -->
            <div class="questions-container">
                <?php foreach ($questions as $index => $question): ?>
                    <div class="question-card <?php echo $index === 0 ? 'active' : ''; ?>" data-question="<?php echo $index; ?>">
                        <div class="question-header">
                            <span class="question-number"><?php echo $__('question'); ?> <?php echo $index + 1; ?> <?php echo $__('of'); ?> <?php echo count($questions); ?></span>
                            <button class="flag-btn" onclick="toggleFlag(<?php echo $index; ?>)">
                                <i class="far fa-flag"></i> <?php echo $__('flag'); ?>
                            </button>
                        </div>
                        
                        <div class="question-text"><?php echo htmlspecialchars($question['question_text']); ?></div>
                        
                        <div class="options-list" id="options-<?php echo $question['id']; ?>">
                            <?php foreach ($question_options[$question['id']] as $option): ?>
                                <label class="option <?php echo isset($saved_answers[$question['id']]) && $saved_answers[$question['id']] == $option['id'] ? 'selected' : ''; ?>">
                                    <input type="radio" 
                                           name="question_<?php echo $question['id']; ?>" 
                                           value="<?php echo $option['id']; ?>"
                                           onchange="saveAnswer(<?php echo $question['id']; ?>, <?php echo $option['id']; ?>)"
                                           <?php echo isset($saved_answers[$question['id']]) && $saved_answers[$question['id']] == $option['id'] ? 'checked' : ''; ?>>
                                    <span class="option-text"><?php echo htmlspecialchars($option['option_text']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Footer with Navigation -->
                <div class="quiz-footer">
                    <div class="nav-buttons">
                        <button class="btn btn-secondary" onclick="previousQuestion()" id="prevBtn" <?php echo count($questions) <= 1 ? 'disabled' : ''; ?>>
                            <i class="fas fa-chevron-left"></i> <?php echo $__('previous'); ?>
                        </button>
                        <button class="btn btn-secondary" onclick="nextQuestion()" id="nextBtn">
                            <?php echo $__('next'); ?> <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <div class="nav-buttons">
                        <button class="btn btn-danger" onclick="confirmQuit()">
                            <i class="fas fa-times"></i> <?php echo $__('quit'); ?>
                        </button>
                        <button class="btn btn-primary" onclick="submitQuiz()" id="submitBtn">
                            <i class="fas fa-check"></i> <?php echo $__('submit_quiz'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quit Confirmation Modal -->
    <div id="quitModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3><?php echo $__('quit_confirmation'); ?></h3>
            <p><?php echo $__('quit_message'); ?></p>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="closeModal('quitModal')"><?php echo $__('continue'); ?></button>
                <button class="btn btn-danger" onclick="quitQuiz()"><?php echo $__('quit'); ?></button>
            </div>
        </div>
    </div>

    <!-- Submit Confirmation Modal -->
    <div id="submitModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-check-circle" style="color: var(--success);"></i>
            </div>
            <h3><?php echo $__('submit_confirmation'); ?></h3>
            <p><?php echo $__('submit_message'); ?></p>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="closeModal('submitModal')"><?php echo $__('review_answers'); ?></button>
                <button class="btn btn-primary" onclick="finalizeSubmit()"><?php echo $__('submit_now'); ?></button>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
        // Translations
        const translations = {
            en: {
                answer_saved: 'Answer saved',
                time_up: 'Time\'s up!',
                warning_5_minutes: 'Less than 5 minutes remaining',
                quiz_submitted: 'Quiz submitted successfully'
            },
            fr: {
                answer_saved: 'Réponse enregistrée',
                time_up: 'Temps écoulé !',
                warning_5_minutes: 'Moins de 5 minutes restantes',
                quiz_submitted: 'Quiz soumis avec succès'
            }
        };

        const currentLang = '<?php echo $lang; ?>';
        const t = translations[currentLang];

        const totalQuestions = <?php echo count($questions); ?>;
        let currentQuestion = 0;
        let attemptId = <?php echo $attempt_id; ?>;
        let quizId = <?php echo $quiz_id; ?>;
        let timerDuration = <?php echo $timer_duration; ?>;
        let timerInterval = null;
        let flaggedQuestions = new Set();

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
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Question navigation
        function goToQuestion(index) {
            const cards = document.querySelectorAll('.question-card');
            const buttons = document.querySelectorAll('.q-button');
            
            cards.forEach(card => card.classList.remove('active'));
            buttons.forEach(btn => btn.classList.remove('current'));
            
            cards[index].classList.add('active');
            buttons[index].classList.add('current');
            
            currentQuestion = index;
            updateNavigationButtons();
        }

        function nextQuestion() {
            if (currentQuestion < totalQuestions - 1) {
                goToQuestion(currentQuestion + 1);
            } else {
                openModal('submitModal');
            }
        }

        function previousQuestion() {
            if (currentQuestion > 0) {
                goToQuestion(currentQuestion - 1);
            }
        }

        function updateNavigationButtons() {
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            const submitBtn = document.getElementById('submitBtn');
            
            prevBtn.disabled = currentQuestion === 0;
            
            if (currentQuestion === totalQuestions - 1) {
                nextBtn.style.display = 'none';
                submitBtn.style.display = 'flex';
            } else {
                nextBtn.style.display = 'flex';
                submitBtn.style.display = 'none';
            }
        }

        // Answer saving
        function saveAnswer(questionId, optionId) {
            const formData = new FormData();
            formData.append('question_id', questionId);
            formData.append('selected_option_id', optionId);
            formData.append('attempt_id', attemptId);

            fetch('../api/quizzes/save-answer.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update button state
                    const button = document.querySelector(`.q-button[data-question-id="${questionId}"]`);
                    if (button) {
                        button.classList.add('answered');
                    }
                    
                    // Update progress
                    updateProgress();
                    
                    // Show toast
                    showToast(t.answer_saved, 'success');
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Update progress bar and counter
        function updateProgress() {
            const answeredButtons = document.querySelectorAll('.q-button.answered');
            const answeredCount = answeredButtons.length;
            
            document.getElementById('answered-count').textContent = answeredCount;
            
            const progressPercentage = (answeredCount / totalQuestions) * 100;
            document.getElementById('progress-fill').style.width = progressPercentage + '%';
        }

        // Flag question
        function toggleFlag(index) {
            const button = document.querySelector(`.q-button[data-question="${index}"]`);
            const flagBtn = document.querySelector(`.question-card[data-question="${index}"] .flag-btn`);
            
            if (flaggedQuestions.has(index)) {
                flaggedQuestions.delete(index);
                button.classList.remove('flagged');
                flagBtn.classList.remove('flagged');
                flagBtn.innerHTML = '<i class="far fa-flag"></i> <?php echo $__('flag'); ?>';
            } else {
                flaggedQuestions.add(index);
                button.classList.add('flagged');
                flagBtn.classList.add('flagged');
                flagBtn.innerHTML = '<i class="fas fa-flag"></i> <?php echo $__('flagged'); ?>';
            }
        }

        // Timer function
        function startTimer() {
            let remaining = timerDuration;
            const timerDisplay = document.getElementById('timer-display');
            const timerElement = document.getElementById('timer');
            
            timerInterval = setInterval(function() {
                remaining--;
                
                if (remaining < 0) {
                    clearInterval(timerInterval);
                    timerDisplay.textContent = '00:00';
                    timerElement.classList.add('warning');
                    showToast(t.time_up, 'error');
                    submitQuiz(true); // Auto-submit when time's up
                    return;
                }
                
                const minutes = Math.floor(remaining / 60);
                const seconds = remaining % 60;
                timerDisplay.textContent = 
                    String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
                
                if (remaining < 300) { // Less than 5 minutes
                    timerElement.classList.add('warning');
                    if (remaining === 299) { // Show once when entering warning zone
                        showToast(t.warning_5_minutes, 'warning');
                    }
                }
            }, 1000);
        }

        // Quiz submission
        function submitQuiz(auto = false) {
            if (auto) {
                finalizeSubmit();
            } else {
                openModal('submitModal');
            }
        }

        function finalizeSubmit() {
            const formData = new FormData();
            formData.append('quiz_id', quizId);
            formData.append('attempt_id', attemptId);

            fetch('../api/quizzes/submit.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(t.quiz_submitted, 'success');
                    setTimeout(() => {
                        window.location.href = 'quiz-results.php?id=' + data.attempt_id;
                    }, 1500);
                } else {
                    showToast(data.message || 'Error submitting quiz', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error submitting quiz', 'error');
            });
        }

        // Quit functions
        function confirmQuit() {
            openModal('quitModal');
        }

        function quitQuiz() {
            window.location.href = 'quizzes.php';
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            updateNavigationButtons();
            updateProgress();
            startTimer();
            
            // Close modals when clicking outside
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal')) {
                    closeModal(e.target.id);
                }
            });

            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('.modal.show').forEach(modal => {
                        closeModal(modal.id);
                    });
                }
                
                if (e.key === 'ArrowRight' && !e.ctrlKey && !e.metaKey) {
                    e.preventDefault();
                    nextQuestion();
                }
                
                if (e.key === 'ArrowLeft' && !e.ctrlKey && !e.metaKey) {
                    e.preventDefault();
                    previousQuestion();
                }
            });
        });
    </script>
</body>
</html>