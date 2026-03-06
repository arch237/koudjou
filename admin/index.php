<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';

// Get admin statistics
$totalUsers = getRow("SELECT COUNT(*) as count FROM users WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
$totalPapers = getRow("SELECT COUNT(*) as count FROM papers WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
$totalQuizzes = getRow("SELECT COUNT(*) as count FROM quizzes WHERE deleted_at IS NULL", [], '')['count'] ?? 0;
$activePapers = getRow("SELECT COUNT(*) as count FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Koudjou Platform</title>
    <link rel="stylesheet" href="../assets/css/dashboard-header.css">
    <link rel="stylesheet" href="../assets/css/dashboard-navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-sidebar.css">
    <link rel="stylesheet" href="../assets/css/modals-components.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #6b47b5;
            --secondary: #0f3460;
            --accent: #FFB347;
            --success: #4caf50;
            --danger: #f56565;
            --border: #e0e0e0;
            --bg-light: #f8f9fa;
            --text-dark: #1a1a1a;
            --text-light: #666;
            --gradient-primary: linear-gradient(135deg, #6b47b5 0%, #0f3460 100%);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .dashboard-wrapper {
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
        }

        .sidebar {
            background: white;
            border-right: 1px solid var(--border);
            padding: 2rem 1rem;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        }

        .sidebar-header {
            margin-bottom: 2rem;
        }

        .sidebar-header h2 {
            color: var(--primary);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }

        .menu-group h3 {
            color: var(--text-light);
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            padding: 1rem 0.75rem;
            letter-spacing: 0.5px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-light);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .menu-item:hover,
        .menu-item.active {
            background: var(--gradient-primary);
            color: white;
        }

        .sidebar-footer {
            padding-top: 2rem;
            border-top: 1px solid var(--border);
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            border-radius: 10px;
            text-decoration: none;
            color: var(--danger);
            transition: all 0.3s ease;
            width: 100%;
            border: none;
            background: none;
            cursor: pointer;
        }

        .logout-btn:hover {
            background: rgba(245, 101, 101, 0.1);
        }

        .main-content {
            padding: 2rem;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .page-header p {
            color: var(--text-light);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
        }

        .stat-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }

        .stat-content h3 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .stat-content p {
            color: var(--text-light);
            margin: 0;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }

        .action-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            text-align: center;
        }

        .action-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
        }

        .action-card i {
            font-size: 2.5rem;
            color: var(--primary);
        }

        .action-card h3 {
            font-size: 1.1rem;
            margin: 0;
        }

        .action-card p {
            font-size: 0.85rem;
            color: var(--text-light);
            margin: 0;
        }

        @media (max-width: 768px) {
            .dashboard-wrapper {
                grid-template-columns: 1fr;
            }

            .sidebar {
                display: none;
            }

            .main-content {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> Admin Panel</h2>
            </div>

            <nav class="sidebar-menu">
                <a href="index.php" class="menu-item active">
                    <i class="fas fa-home"></i> Dashboard
                </a>

                <div class="menu-group">
                    <h3>Academic</h3>
                    <a href="academic/papers/index.php" class="menu-item">
                        <i class="fas fa-file"></i> Papers
                    </a>
                    <a href="academic/quizzes/index.php" class="menu-item">
                        <i class="fas fa-quiz"></i> Quizzes
                    </a>
                </div>

                <div class="menu-group">
                    <h3>Management</h3>
                    <a href="users/index.php" class="menu-item">
                        <i class="fas fa-users"></i> Users
                    </a>
                </div>
            </nav>

            <div class="sidebar-footer">
                <a href="../api/auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1>Admin Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['name'] ?? 'Admin'); ?>! Here's your platform overview.</p>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalUsers; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalPapers; ?></h3>
                        <p>Total Papers</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-quiz"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalQuizzes; ?></h3>
                        <p>Total Quizzes</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $activePapers; ?></h3>
                        <p>Published Papers</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div style="margin-top: 3rem;">
                <h2 style="margin-bottom: 1.5rem;">Quick Actions</h2>
                <div class="action-grid">
                    <div class="action-card" onclick="openModal('create-paper-modal')">
                        <i class="fas fa-plus-circle"></i>
                        <h3>Add Paper</h3>
                        <p>Create a new paper</p>
                    </div>
                    <div class="action-card" onclick="openModal('create-quiz-modal')">
                        <i class="fas fa-plus-circle"></i>
                        <h3>Add Quiz</h3>
                        <p>Create a new quiz</p>
                    </div>
                    <a href="users/index.php" class="action-card">
                        <i class="fas fa-user-check"></i>
                        <h3>Manage Users</h3>
                        <p>View and manage users</p>
                    </a>
                    <a href="../user/dashboard.php" class="action-card">
                        <i class="fas fa-arrow-left"></i>
                        <h3>Back to User</h3>
                        <p>Switch to user view</p>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Containers -->
    <div id="create-paper-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Paper</h3>
                <span class="modal-close" onclick="closeModal('create-paper-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="create-paper-form" onsubmit="createPaper(event)">
                    <div class="form-group">
                        <label for="paper-title">Title</label>
                        <input type="text" id="paper-title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="paper-description">Description</label>
                        <textarea id="paper-description" name="description" rows="4" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="paper-category">Category</label>
                        <select id="paper-category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="research">Research</option>
                            <option value="review">Review</option>
                            <option value="case-study">Case Study</option>
                            <option value="technical">Technical</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="paper-file">Upload File</label>
                        <input type="file" id="paper-file" name="file" accept=".pdf,.doc,.docx,.txt" required>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('create-paper-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Paper</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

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

    <!-- Scripts -->
    <script src="../assets/js/dashboard.js"></script>
    <script src="../assets/js/quizzes.js"></script>
    <script src="../assets/js/forum.js"></script>
    <script src="../assets/js/messages.js"></script>
    <script src="../assets/js/papers.js"></script>
    <script>
        // Admin-specific functions
        async function createPaper(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Creating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../api/papers/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Paper created successfully!', 'success');
                    closeModal('create-paper-modal');
                    event.target.reset();
                    // Refresh page to show new paper
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to create paper', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while creating the paper', 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        async function createQuiz(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Creating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../api/quizzes/save.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Quiz created successfully!', 'success');
                    closeModal('create-quiz-modal');
                    event.target.reset();
                    // Refresh page to show new quiz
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
    </script>
</body>
</html>
