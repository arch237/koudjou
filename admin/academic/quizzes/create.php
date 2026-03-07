<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/ai.php';

$theme = $_SESSION['theme'] ?? 'light';
$quiz_id = intval($_GET['id'] ?? 0);
$edit_mode = $quiz_id > 0;

$quiz = null;
if ($edit_mode) {
    $quiz = getRow("SELECT * FROM quizzes WHERE id = ? AND user_id = ?", [$quiz_id, $_SESSION['user_id']], 'ii');
    if (!$quiz) {
        $_SESSION['error'] = 'Quiz not found';
        header('Location: index.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit' : 'Create'; ?> Quiz with AI - Koudjou Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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
        }

        html.dark-mode {
            --text-dark: #f7fafc;
            --text-light: #cbd5e0;
            --border: #2d3748;
            --light: #1a202c;
        }

        body {
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: var(--light);
            color: var(--text-dark);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .header h1 {
            font-size: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header a {
            padding: 0.75rem 1.5rem;
            background: var(--border);
            border: none;
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-dark);
            cursor: pointer;
            transition: all 0.3s;
        }

        .header a:hover {
            background: var(--primary);
            color: white;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 2rem;
        }

        .ai-panel {
            background: white;
            border: 2px solid var(--primary);
            border-radius: 12px;
            padding: 1.5rem;
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        html.dark-mode .ai-panel {
            background: #1a202c;
            border-color: var(--secondary);
        }

        .ai-panel h3 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            color: var(--primary);
            font-size: 1.1rem;
        }

        .ai-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: white;
            color: var(--text-dark);
            font-family: inherit;
        }

        html.dark-mode .form-group input,
        html.dark-mode .form-group select,
        html.dark-mode .form-group textarea {
            background: #2d3748;
            border-color: #4a5568;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(107,71,181,0.1);
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: var(--border);
            color: var(--text-dark);
        }

        .btn-secondary:hover {
            background: var(--primary);
            color: white;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 1rem;
            color: var(--primary);
        }

        .loading.active {
            display: block;
        }

        .spinner {
            display: inline-block;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .questions-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
        }

        html.dark-mode .questions-section {
            background: #1a202c;
        }

        .question-card {
            background: var(--light);
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        html.dark-mode .question-card {
            background: #2d3748;
        }

        .question-card.new {
            border-color: var(--success);
            background: rgba(56,161,105,0.05);
        }

        .question-number {
            font-size: 0.9rem;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }

        .question-text {
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }

        .options-list {
            margin-bottom: 1rem;
        }

        .option {
            display: grid;
            grid-template-columns: 30px 1fr 50px;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
            padding: 0.75rem;
            background: var(--light);
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        html.dark-mode .option {
            background: rgba(255,255,255,0.05);
        }

        .option input[type="radio"] {
            cursor: pointer;
        }

        .option-text {
            color: var(--text-dark);
        }

        .option-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-icon {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: var(--text-light);
            transition: all 0.3s;
        }

        .btn-icon:hover {
            color: var(--primary);
            transform: scale(1.2);
        }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }

        .alert-success {
            background: rgba(56,161,105,0.1);
            border: 1px solid var(--success);
            color: var(--success);
        }

        .alert-error {
            background: rgba(229,62,62,0.1);
            border: 1px solid var(--danger);
            color: var(--danger);
        }

        .alert-info {
            background: rgba(49,130,206,0.1);
            border: 1px solid var(--info);
            color: var(--info);
        }

        @media (max-width: 768px) {
            .main-grid {
                grid-template-columns: 1fr;
            }

            .ai-panel {
                position: static;
            }

            .header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-robot"></i>
                <?php echo $edit_mode ? 'Edit Quiz' : 'Create Quiz'; ?> with AI
            </h1>
            <a href="index.php"><i class="fas fa-arrow-left"></i> Back</a>
        </div>

        <div class="main-grid">
            <!-- Main Content -->
            <div>
                <!-- Quiz Info Section -->
                <div class="questions-section">
                    <h2 style="margin-bottom: 1.5rem;">Quiz Information</h2>
                    
                    <form id="quizForm">
                        <div class="form-group">
                            <label for="title">Quiz Title <span style="color: var(--danger);">*</span></label>
                            <input type="text" id="title" name="title" required placeholder="e.g., Advanced JavaScript Concepts"
                                   value="<?php echo $quiz['title'] ?? ''; ?>" maxlength="255">
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="3" 
                                      placeholder="Describe what this quiz covers..."><?php echo $quiz['description'] ?? ''; ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="category">Category</label>
                            <input type="text" id="category" name="category" placeholder="e.g., Programming"
                                   value="<?php echo $quiz['category'] ?? ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="difficulty">Difficulty Level</label>
                            <select id="difficulty" name="difficulty">
                                <option value="beginner" <?php echo ($quiz['difficulty'] ?? '') === 'beginner' ? 'selected' : ''; ?>>Beginner</option>
                                <option value="intermediate" <?php echo ($quiz['difficulty'] ?? '') === 'intermediate' ? 'selected' : ''; ?>>Intermediate</option>
                                <option value="advanced" <?php echo ($quiz['difficulty'] ?? '') === 'advanced' ? 'selected' : ''; ?>>Advanced</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="duration">Duration (minutes)</label>
                            <input type="number" id="duration" name="duration" min="1" max="480"
                                   value="<?php echo $quiz['duration'] ?? 30; ?>">
                        </div>

                        <div class="form-group">
                            <label for="passing_score">Passing Score (%)</label>
                            <input type="number" id="passing_score" name="passing_score" min="0" max="100"
                                   value="<?php echo $quiz['passing_score'] ?? 70; ?>">
                        </div>

                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status">
                                <option value="draft" <?php echo ($quiz['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                                <option value="published" <?php echo ($quiz['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Published</option>
                            </select>
                        </div>
                    </form>
                </div>

                <!-- Questions Section -->
                <div class="questions-section" style="margin-top: 2rem;">
                    <h2 style="margin-bottom: 1.5rem;">Questions</h2>
                    <div id="questionsList"></div>
                </div>
            </div>

            <!-- AI Sidebar -->
            <div class="ai-panel">
                <h3>
                    <i class="fas fa-magic"></i>
                    <span>AI Assistant</span>
                    <span class="ai-badge">NEW</span>
                </h3>

                <div class="form-group">
                    <label for="ai_topic">Topic <span style="color: var(--danger);">*</span></label>
                    <input type="text" id="ai_topic" placeholder="e.g., JavaScript Async/Await" 
                           maxlength="500">
                    <small style="color: var(--text-light); display: block; margin-top: 0.25rem;">
                        <i class="fas fa-lightbulb"></i> Describe what questions you need
                    </small>
                </div>

                <div class="form-group">
                    <label for="ai_count">Number of Questions</label>
                    <select id="ai_count">
                        <option value="1">1 Question</option>
                        <option value="2">2 Questions</option>
                        <option value="3">3 Questions</option>
                        <option value="5" selected>5 Questions</option>
                        <option value="8">8 Questions</option>
                        <option value="10">10 Questions</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ai_difficulty">Difficulty</label>
                    <select id="ai_difficulty">
                        <option value="beginner">Beginner</option>
                        <option value="intermediate" selected>Intermediate</option>
                        <option value="advanced">Advanced</option>
                    </select>
                </div>

                <button class="btn btn-primary" id="generateBtn" onclick="generateQuestions()">
                    <i class="fas fa-sparkles"></i>
                    Generate Questions
                </button>

                <div class="loading" id="loadingIndicator">
                    <div class="spinner">
                        <i class="fas fa-spinner"></i>
                    </div>
                    <p style="margin-top: 0.5rem;">Generating questions...</p>
                </div>

                <div id="alerts"></div>

                <div style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--border);">
                    <button class="btn btn-primary" style="width: 100%;" onclick="saveQuiz()">
                        <i class="fas fa-save"></i>
                        Save Quiz
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let generatedQuestions = [];

        function generateQuestions() {
            const topic = document.getElementById('ai_topic').value.trim();
            const count = parseInt(document.getElementById('ai_count').value);
            const difficulty = document.getElementById('ai_difficulty').value;

            // Validation
            if (!topic) {
                showAlert('Please enter a topic', 'error');
                return;
            }

            if (topic.length < 3) {
                showAlert('Topic must be at least 3 characters', 'error');
                return;
            }

            // Disable button and show loading
            const btn = document.getElementById('generateBtn');
            btn.disabled = true;
            document.getElementById('loadingIndicator').classList.add('active');

            // Call API
            fetch('../../../api/ai/generate-quiz-questions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    topic: topic,
                    count: count,
                    difficulty: difficulty
                })
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('loadingIndicator').classList.remove('active');
                btn.disabled = false;

                if (data.success) {
                    generatedQuestions = data.data.questions;
                    displayQuestions();
                    showAlert(`✓ Generated ${data.data.count} questions successfully!`, 'success');
                } else {
                    showAlert(data.error || 'Failed to generate questions', 'error');
                }
            })
            .catch(error => {
                document.getElementById('loadingIndicator').classList.remove('active');
                btn.disabled = false;
                showAlert('Network error: ' + error.message, 'error');
            });
        }

        function displayQuestions() {
            const container = document.getElementById('questionsList');
            container.innerHTML = '';

            generatedQuestions.forEach((q, idx) => {
                const card = document.createElement('div');
                card.className = 'question-card new';
                card.innerHTML = `
                    <div class="question-number">Question ${idx + 1}</div>
                    <div class="question-text">${escapeHtml(q.question)}</div>
                    <div class="options-list">
                        ${q.options.map((opt, optIdx) => `
                            <label class="option">
                                <input type="radio" name="q${idx}" ${opt.is_correct ? 'checked' : ''} 
                                       data-question="${idx}" data-correct="${opt.is_correct}">
                                <span class="option-text">${escapeHtml(opt.text)}</span>
                                ${opt.is_correct ? '<i class="fas fa-check" style="color: var(--success);"></i>' : ''}
                            </label>
                        `).join('')}
                    </div>
                    ${q.explanation ? `<small style="color: var(--text-light);">💡 ${escapeHtml(q.explanation)}</small>` : ''}
                `;
                container.appendChild(card);
            });
        }

        function showAlert(message, type) {
            const alertsDiv = document.getElementById('alerts');
            const alert = document.createElement('div');
            alert.className = `alert alert-${type}`;
            alert.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <span>${message}</span>
            `;
            alertsDiv.innerHTML = '';
            alertsDiv.appendChild(alert);

            // Auto-remove success alerts
            if (type === 'success') {
                setTimeout(() => alert.remove(), 4000);
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function saveQuiz() {
            const title = document.getElementById('title').value.trim();
            
            if (!title) {
                showAlert('Please enter a quiz title', 'error');
                return;
            }

            if (generatedQuestions.length === 0) {
                showAlert('Please generate at least one question', 'error');
                return;
            }

            // Prepare form data
            const formData = new FormData();
            formData.append('title', title);
            formData.append('description', document.getElementById('description').value);
            formData.append('category', document.getElementById('category').value);
            formData.append('difficulty', document.getElementById('difficulty').value);
            formData.append('duration', document.getElementById('duration').value);
            formData.append('passing_score', document.getElementById('passing_score').value);
            formData.append('status', document.getElementById('status').value);
            formData.append('questions', JSON.stringify(generatedQuestions));

            // Save to server
            fetch('save-quiz.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Quiz saved successfully!', 'success');
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 2000);
                } else {
                    showAlert(data.error || 'Failed to save quiz', 'error');
                }
            })
            .catch(error => {
                showAlert('Network error: ' + error.message, 'error');
            });
        }
    </script>
</body>
</html>
