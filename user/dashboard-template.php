<?php
// Master Dashboard Template for Koudjou Platform
// This file serves as the base template for all user dashboard pages

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/translations.php';

// Handle language switching
if (isset($_GET['lang'])) {
    set_language($_GET['lang']);
}

// Handle theme switching
if (isset($_GET['theme'])) {
    set_theme($_GET['theme']);
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$user_email = $_SESSION['email'] ?? '';
$user_role = $_SESSION['role'] ?? 'user';
$user_profile_picture = $_SESSION['profile_picture'] ?? null;
$current_language = get_language();
$current_theme = get_theme();

// Get user stats
$user_stats = getRow(
    "SELECT
        (SELECT COUNT(*) FROM papers WHERE user_id = ? AND deleted_at IS NULL) as papers_count,
        (SELECT COUNT(*) FROM quiz_attempts WHERE user_id = ? AND completed_at IS NOT NULL) as quizzes_completed,
        (SELECT COUNT(*) FROM forum_discussions WHERE user_id = ?) as discussions_count,
        (SELECT COUNT(*) FROM likes WHERE user_id = ?) as likes_given
     FROM dual",
    [$user_id, $user_id, $user_id, $user_id],
    'iiii'
);

// Set page title and active menu
$page_title = $page_title ?? __('dashboard');
$active_menu = $active_menu ?? 'dashboard';

// Function to render sidebar menu
function render_sidebar($active_menu = 'dashboard') {
    global $user_role;
    ?>
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-graduation-cap"></i> Koudjou</h2>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item <?php echo $active_menu === 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i> <?php echo __('dashboard'); ?>
            </a>
            <a href="papers.php" class="menu-item <?php echo $active_menu === 'papers' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> <?php echo __('papers'); ?>
            </a>
            <a href="quizzes.php" class="menu-item <?php echo $active_menu === 'quizzes' ? 'active' : ''; ?>">
                <i class="fas fa-brain"></i> <?php echo __('quizzes'); ?>
            </a>
            <a href="forum.php" class="menu-item <?php echo $active_menu === 'forum' ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i> <?php echo __('forum'); ?>
            </a>
            <a href="messages.php" class="menu-item <?php echo $active_menu === 'messages' ? 'active' : ''; ?>">
                <i class="fas fa-envelope"></i> <?php echo __('messages'); ?>
            </a>
            <a href="profile.php" class="menu-item <?php echo $active_menu === 'profile' ? 'active' : ''; ?>">
                <i class="fas fa-user"></i> <?php echo __('profile'); ?>
            </a>
            <a href="results.php" class="menu-item <?php echo $active_menu === 'results' ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i> <?php echo __('results'); ?>
            </a>
            <?php if ($user_role === 'admin' || $user_role === 'moderator'): ?>
            <div class="menu-group">
                <h3><?php echo __('administration'); ?></h3>
                <a href="../admin/index.php" class="menu-item">
                    <i class="fas fa-cog"></i> <?php echo __('admin_panel'); ?>
                </a>
            </div>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="user-info">
                <img src="<?php echo $GLOBALS['user_profile_picture'] ? '../uploads/profile-pictures/' . $GLOBALS['user_profile_picture'] : 'https://via.placeholder.com/32x32?text=U'; ?>"
                     alt="Profile" class="user-avatar" loading="lazy">
                <span class="user-name"><?php echo htmlspecialchars($GLOBALS['user_name']); ?></span>
            </div>
            <a href="../auth/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> <?php echo __('logout'); ?>
            </a>
        </div>
    </aside>
    <?php
}

// Function to render top bar
function render_top_bar($title = 'Dashboard') {
    $current_theme = get_theme();
    $current_language = get_language();
    ?>
    <header class="top-bar">
        <h1><i class="fas fa-tachometer-alt"></i> <?php echo htmlspecialchars($title); ?></h1>
        <div class="top-bar-actions">
            <!-- Language Switcher -->
            <div class="language-switcher">
                <button class="lang-btn" onclick="toggleLanguageMenu()">
                    <i class="fas fa-globe"></i>
                    <span><?php echo strtoupper($current_language); ?></span>
                </button>
                <div id="language-menu" class="language-menu" style="display: none;">
                    <a href="?lang=en" class="lang-option <?php echo $current_language === 'en' ? 'active' : ''; ?>">
                        <span>English</span>
                    </a>
                    <a href="?lang=fr" class="lang-option <?php echo $current_language === 'fr' ? 'active' : ''; ?>">
                        <span>Français</span>
                    </a>
                </div>
            </div>

            <!-- Theme Toggle -->
            <button class="theme-toggle-btn" onclick="toggleTheme()" title="<?php echo __('theme'); ?>">
                <i class="fas fa-<?php echo $current_theme === 'dark' ? 'sun' : 'moon'; ?>"></i>
                <span class="theme-label"><?php echo $current_theme === 'dark' ? __('light_mode') : __('dark_mode'); ?></span>
            </button>

            <!-- Notifications -->
            <button class="btn btn-outline" id="notifications-btn">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">3</span>
            </button>
            <div class="user-menu">
                <img src="<?php echo $GLOBALS['user_profile_picture'] ? '../uploads/profile-pictures/' . $GLOBALS['user_profile_picture'] : 'https://via.placeholder.com/32x32?text=U'; ?>"
                     alt="Profile" class="user-avatar-sm" loading="lazy">
                <span><?php echo htmlspecialchars($GLOBALS['user_name']); ?></span>
            </div>
        </div>
    </header>
    <?php
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Koudjou Platform</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/unified.css">
    <link rel="stylesheet" href="../assets/css/dashboard-header.css">
    <link rel="stylesheet" href="../assets/css/dashboard-navbar.css">
    <link rel="stylesheet" href="../assets/css/dashboard-sidebar.css">
    <link rel="stylesheet" href="../assets/css/animations-enhanced.css">
    <link rel="stylesheet" href="../assets/css/modals-components.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Animated Background -->
    <div class="animated-bg">
        <div class="animated-shape shape1"></div>
        <div class="animated-shape shape2"></div>
        <div class="animated-shape shape3"></div>
    </div>

    <div class="dashboard-wrapper">
        <?php render_sidebar($active_menu); ?>

        <main class="main-content">
            <?php render_top_bar($page_title); ?>

            <div class="content-wrapper">
                <!-- Page content will be inserted here by child templates -->
                <?php if (function_exists('render_page_content')): ?>
                    <?php render_page_content(); ?>
                <?php else: ?>
                    <!-- Default dashboard content -->
                    <section class="stats-section">
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $user_stats['papers_count'] ?? 0; ?></h3>
                                    <p>Papers Published</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-brain"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $user_stats['quizzes_completed'] ?? 0; ?></h3>
                                    <p>Quizzes Completed</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-comments"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $user_stats['discussions_count'] ?? 0; ?></h3>
                                    <p>Forum Posts</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-heart"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $user_stats['likes_given'] ?? 0; ?></h3>
                                    <p>Likes Given</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="recent-activity">
                        <h2>Recent Activity</h2>
                        <div class="activity-list">
                            <div class="activity-item">
                                <i class="fas fa-file-alt"></i>
                                <div class="activity-content">
                                    <p>Welcome to Koudjou Platform! Start by exploring papers and taking quizzes.</p>
                                    <span class="activity-time">Just now</span>
                                </div>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Notification Modal -->
    <div id="notifications-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-bell"></i> Notifications</h2>
                <button class="close-btn" onclick="closeModal('notifications-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="notification-list">
                    <div class="notification-item unread">
                        <i class="fas fa-user-plus"></i>
                        <div class="notification-content">
                            <p><strong>John Doe</strong> started following you</p>
                            <span class="notification-time">2 hours ago</span>
                        </div>
                    </div>
                    <div class="notification-item unread">
                        <i class="fas fa-thumbs-up"></i>
                        <div class="notification-content">
                            <p>Your paper received a like</p>
                            <span class="notification-time">1 day ago</span>
                        </div>
                    </div>
                    <div class="notification-item">
                        <i class="fas fa-comment"></i>
                        <div class="notification-content">
                            <p>New reply to your forum post</p>
                            <span class="notification-time">2 days ago</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Initialize theme on page load
        function initializeTheme() {
            const currentTheme = '<?php echo get_theme(); ?>';
            if (currentTheme === 'dark') {
                document.documentElement.classList.add('dark-mode');
            } else {
                document.documentElement.classList.remove('dark-mode');
            }
        }

        // Toggle theme
        function toggleTheme() {
            const html = document.documentElement;
            const isDarkMode = html.classList.contains('dark-mode');
            const newTheme = isDarkMode ? 'light' : 'dark';
            
            if (isDarkMode) {
                html.classList.remove('dark-mode');
            } else {
                html.classList.add('dark-mode');
            }
            
            // Update server-side theme preference
            fetch(window.location.pathname + '?theme=' + newTheme);
            
            // Update button
            const btn = document.querySelector('.theme-toggle-btn');
            btn.innerHTML = newTheme === 'dark' 
                ? '<i class="fas fa-sun"></i><span class="theme-label">Light Mode</span>'
                : '<i class="fas fa-moon"></i><span class="theme-label">Dark Mode</span>';
        }

        // Toggle language menu
        function toggleLanguageMenu() {
            const menu = document.getElementById('language-menu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Close language menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.language-switcher')) {
                const menu = document.getElementById('language-menu');
                if (menu) menu.style.display = 'none';
            }
        });

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                closeModal(e.target.id);
            }
        });

        // Notifications
        document.getElementById('notifications-btn').addEventListener('click', function() {
            openModal('notifications-modal');
        });

        // Mark notifications as read
        document.querySelectorAll('.notification-item.unread').forEach(item => {
            item.addEventListener('click', function() {
                this.classList.remove('unread');
            });
        });

        // Initialize theme on page load
        initializeTheme();
    </script>
</body>
</html>