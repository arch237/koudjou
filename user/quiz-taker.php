<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

$quiz_id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];

if (!$quiz_id) {
    $_SESSION['error'] = 'Invalid quiz ID';
    header('Location: quizzes.php');
    exit();
}

// Check if required tables exist
if (!tableExists('quiz_user_answers')) {
    $_SESSION['error'] = 'Database setup incomplete. Please run fix_database.php';
    header('Location: quizzes.php');
    exit();
}

// Get quiz details
$quiz = getRow("SELECT * FROM quizzes WHERE id = ? AND deleted_at IS NULL", [$quiz_id], 'i');

if (!$quiz) {
    $_SESSION['error'] = 'Quiz not found';
    header('Location: quizzes.php');
    exit();
}

// Check if user has already completed this quiz
$existing_attempt = getRow(
    "SELECT id FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND completed_at IS NOT NULL",
    [$quiz_id, $user_id],
    'ii'
);

if ($existing_attempt) {
    header('Location: quiz-results.php?id=' . $existing_attempt['id']);
    exit();
}

// Check if there's an incomplete attempt
$incomplete_attempt = getRow(
    "SELECT id FROM quiz_attempts WHERE quiz_id = ? AND user_id = ? AND completed_at IS NULL",
    [$quiz_id, $user_id],
    'ii'
);

// Get quiz questions with options
$questions = getRows(
    "SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY order_num ASC",
    [$quiz_id],
    'i'
);

if (empty($questions)) {
    $_SESSION['error'] = 'This quiz has no questions yet.';
    header('Location: quizzes.php');
    exit();
}

// Get options for each question
$quizOptions = [];
foreach ($questions as $question) {
    if ($question['question_type'] === 'multiple_choice') {
        $options = getRows(
            "SELECT * FROM quiz_options WHERE question_id = ? ORDER BY order_num ASC",
            [$question['id']],
            'i'
        );
        $quizOptions[$question['id']] = $options;
    }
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
        $_SESSION['error'] = 'Could not start quiz. Please try again.';
        header('Location: quizzes.php');
        exit();
    }
}

// Get saved answers if any
$saved_answers = [];
if ($attempt_id) {
    $answers_data = getRows(
        "SELECT qa.*, qq.question_type 
         FROM quiz_user_answers qa
         JOIN quiz_questions qq ON qa.question_id = qq.id
         WHERE qa.attempt_id = ?",
        [$attempt_id],
        'i'
    );
    
    foreach ($answers_data as $answer) {
        $saved_answers[$answer['question_id']] = $answer['answer'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz['title']); ?> - Quiz</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/animations-enhanced.css">
</head>
<body>
    <!-- Your existing HTML here -->
    
    <script>
        const questions = <?php echo json_encode($questions); ?>;
        const quizOptions = <?php echo json_encode($quizOptions); ?>;
        const savedAnswers = <?php echo json_encode($saved_answers); ?>;
        const attemptId = <?php echo $attempt_id; ?>;
        const quizId = <?php echo $quiz_id; ?>;
        
        let currentIndex = 0;
        let answers = {...savedAnswers};
        const totalQuestions = questions.length;
        let timerInterval;
        let timeLeft = <?php echo $quiz['duration'] ? $quiz['duration'] * 60 : 0; ?>;

        document.addEventListener('DOMContentLoaded', function() {
            renderQuestions();
            renderNavigation();
            showQuestion(0);
            updateAnsweredCount();
            
            if (timeLeft > 0) {
                startTimer();
            }

            document.getElementById('prevBtn').addEventListener('click', () => changeQuestion(-1));
            document.getElementById('nextBtn').addEventListener('click', () => changeQuestion(1));
            document.getElementById('submitBtn').addEventListener('click', showConfirmModal);
        });

        function renderQuestions() {
            const container = document.getElementById('questions-container');
            
            questions.forEach((question, index) => {
                const div = document.createElement('div');
                div.className = 'question-container';
                div.id = `question-${index}`;
                div.style.display = 'none';

                let optionsHtml = '';
                
                if (question.question_type === 'multiple_choice') {
                    const options = quizOptions[question.id] || [];
                    optionsHtml = '<div class="options-group">';
                    options.forEach(option => {
                        const isChecked = savedAnswers[question.id] == option.id ? 'checked' : '';
                        optionsHtml += `
                            <label class="option ${isChecked ? 'selected' : ''}">
                                <input type="radio" name="q${question.id}" value="${option.id}" ${isChecked} onchange="saveAnswer(${question.id}, '${option.id}', this)">
                                <span>${escapeHtml(option.option_text)}</span>
                            </label>
                        `;
                    });
                    optionsHtml += '</div>';
                } else if (question.question_type === 'true_false') {
                    const trueChecked = savedAnswers[question.id] === 'true' ? 'checked' : '';
                    const falseChecked = savedAnswers[question.id] === 'false' ? 'checked' : '';
                    optionsHtml = `
                        <div class="options-group">
                            <label class="option ${trueChecked ? 'selected' : ''}">
                                <input type="radio" name="q${question.id}" value="true" ${trueChecked} onchange="saveAnswer(${question.id}, 'true', this)">
                                <span>True</span>
                            </label>
                            <label class="option ${falseChecked ? 'selected' : ''}">
                                <input type="radio" name="q${question.id}" value="false" ${falseChecked} onchange="saveAnswer(${question.id}, 'false', this)">
                                <span>False</span>
                            </label>
                        </div>
                    `;
                } else if (question.question_type === 'short_answer') {
                    optionsHtml = `
                        <div class="short-answer">
                            <input type="text" id="q${question.id}" value="${escapeHtml(savedAnswers[question.id] || '')}" placeholder="Type your answer here..." oninput="saveAnswer(${question.id}, this.value, this)">
                        </div>
                    `;
                } else if (question.question_type === 'essay') {
                    optionsHtml = `
                        <div class="short-answer">
                            <textarea id="q${question.id}" rows="5" placeholder="Write your answer here..." oninput="saveAnswer(${question.id}, this.value, this)">${escapeHtml(savedAnswers[question.id] || '')}</textarea>
                        </div>
                    `;
                }

                div.innerHTML = `
                    <div class="question-header">
                        <span class="question-number">${index + 1}</span>
                        <span class="question-points">${question.points || 1} pts</span>
                    </div>
                    <div class="question-text">${escapeHtml(question.question_text)}</div>
                    ${optionsHtml}
                `;

                container.appendChild(div);
            });
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function renderNavigation() {
            const nav = document.getElementById('question-nav');
            
            for (let i = 0; i < totalQuestions; i++) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'nav-btn';
                if (savedAnswers[questions[i].id]) {
                    btn.classList.add('answered');
                }
                btn.textContent = i + 1;
                btn.onclick = () => showQuestion(i);
                nav.appendChild(btn);
            }
        }

        function showQuestion(index) {
            document.querySelectorAll('[id^="question-"]').forEach(el => {
                el.style.display = 'none';
            });
            
            const currentEl = document.getElementById(`question-${index}`);
            if (currentEl) {
                currentEl.style.display = 'block';
            }

            document.querySelectorAll('.nav-btn').forEach((btn, i) => {
                btn.classList.toggle('active', i === index);
            });

            document.getElementById('current-q').textContent = index + 1;
            
            const progress = ((index + 1) / totalQuestions) * 100;
            document.getElementById('progress-fill').style.width = progress + '%';

            document.getElementById('prevBtn').disabled = index === 0;
            
            const nextBtn = document.getElementById('nextBtn');
            const submitBtn = document.getElementById('submitBtn');
            
            if (index === totalQuestions - 1) {
                nextBtn.style.display = 'none';
                submitBtn.style.display = 'inline-block';
            } else {
                nextBtn.style.display = 'inline-flex';
                submitBtn.style.display = 'none';
            }

            currentIndex = index;
        }

        function changeQuestion(direction) {
            const newIndex = currentIndex + direction;
            if (newIndex >= 0 && newIndex < totalQuestions) {
                showQuestion(newIndex);
            }
        }

        function saveAnswer(questionId, answer, element) {
            answers[questionId] = answer;
            
            const questionIndex = questions.findIndex(q => q.id == questionId);
            if (questionIndex !== -1) {
                document.querySelectorAll('.nav-btn')[questionIndex].classList.add('answered');
            }
            
            if (element && element.tagName === 'INPUT' && element.type === 'radio') {
                document.querySelectorAll(`input[name="q${questionId}"]`).forEach(radio => {
                    radio.closest('.option').classList.remove('selected');
                });
                element.closest('.option').classList.add('selected');
            }
            
            updateAnsweredCount();
            autoSaveAnswer(questionId, answer);
        }

        async function autoSaveAnswer(questionId, answer) {
            // Clear any existing timeout for this question
            if (window.saveTimeouts && window.saveTimeouts[questionId]) {
                clearTimeout(window.saveTimeouts[questionId]);
            }
            
            // Set a new timeout to save after 1 second of no typing
            if (!window.saveTimeouts) window.saveTimeouts = {};
            window.saveTimeouts[questionId] = setTimeout(async () => {
                try {
                    await fetch('../api/quizzes/save-answer.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            attempt_id: attemptId,
                            question_id: questionId,
                            answer: answer
                        })
                    });
                } catch (error) {
                    console.error('Auto-save failed:', error);
                }
            }, 1000);
        }

        function updateAnsweredCount() {
            const count = Object.keys(answers).length;
            document.getElementById('answered-count').textContent = count;
            document.getElementById('answered-modal').textContent = count;
        }

        function startTimer() {
            const timerDisplay = document.getElementById('timer-display');
            const timerElement = document.getElementById('timer');
            
            timerInterval = setInterval(() => {
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    alert('Time is up! Your quiz will be submitted automatically.');
                    submitQuiz();
                    return;
                }

                timeLeft--;
                
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerDisplay.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft < 300) {
                    timerElement.classList.add('warning');
                }
            }, 1000);
        }

        function showConfirmModal() {
            document.getElementById('confirmModal').classList.add('show');
        }

        function closeModal() {
            document.getElementById('confirmModal').classList.remove('show');
        }

        async function submitQuiz() {
            closeModal();
            
            if (timerInterval) {
                clearInterval(timerInterval);
            }

            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

            try {
                const response = await fetch('../api/quizzes/submit.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        attempt_id: attemptId,
                        quiz_id: quizId,
                        answers: answers
                    })
                });

                const result = await response.json();

                if (result.success) {
                    window.location.href = `quiz-results.php?id=${result.data.attempt_id}`;
                } else {
                    alert('Error submitting quiz: ' + (result.error || 'Unknown error'));
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Submit Quiz';
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error submitting quiz. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Submit Quiz';
            }
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
    </script>
    <script src="../assets/js/quizzes.js"></script>
</body>
</html>