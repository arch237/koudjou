<?php
// Dashboard Page - Uses master template
$page_title = 'Dashboard';
$active_menu = 'dashboard';

function render_page_content() {
    global $user_id, $user_name, $user_role;

    // Get recent papers from admins that are published (cached for 10 minutes)
    $papers = getCachedRows(
        "SELECT p.*, u.first_name, u.last_name FROM papers p
         LEFT JOIN users u ON p.user_id = u.id
         WHERE p.status = 'published' AND p.visibility = 'public' AND p.deleted_at IS NULL
         ORDER BY p.created_at DESC LIMIT 6",
        [],
        '',
        600 // 10 minutes
    );

    // Get recent quizzes that are public (cached for 10 minutes)
    $quizzes = getCachedRows(
        "SELECT q.*, u.first_name, u.last_name FROM quizzes q
         LEFT JOIN users u ON q.user_id = u.id
         WHERE q.status = 'published' AND q.is_public = 1 AND q.deleted_at IS NULL
         ORDER BY q.created_at DESC LIMIT 6",
        [],
        '',
        600 // 10 minutes
    );

    // Get recent forum discussions (cached for 5 minutes)
    $discussions = getCachedRows(
        "SELECT d.*, u.first_name, u.last_name FROM forum_discussions d
         LEFT JOIN users u ON d.user_id = u.id
         WHERE d.deleted_at IS NULL
         ORDER BY d.created_at DESC LIMIT 5",
        [],
        '',
        300 // 5 minutes
    );
?>

    <!-- Welcome Section -->
    <section class="welcome-section">
        <div class="welcome-card">
            <h2>Welcome back, <?php echo htmlspecialchars($user_name); ?>! 👋</h2>
            <p>Ready to continue your learning journey? Here's what's new on the platform.</p>
        </div>
    </section>

    <!-- Stats Overview -->
    <section class="stats-section">
        <h2>Your Progress Overview</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($papers); ?></h3>
                    <p>Available Papers</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-brain"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($quizzes); ?></h3>
                    <p>Available Quizzes</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo count($discussions); ?></h3>
                    <p>Forum Discussions</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="stat-content">
                    <h3>0</h3>
                    <p>Achievements</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Recent Content -->
    <div class="content-grid">
        <!-- Recent Papers -->
        <section class="recent-papers">
            <div class="section-header">
                <h2><i class="fas fa-file-alt"></i> Recent Papers</h2>
                <a href="papers.php" class="btn btn-outline btn-sm">View All</a>
            </div>
            <div class="papers-grid">
                <?php if (empty($papers)): ?>
                    <div class="empty-state">
                        <i class="fas fa-file-alt"></i>
                        <h3>No papers available</h3>
                        <p>Check back later for new research papers.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($papers as $paper): ?>
                        <div class="paper-card">
                            <div class="paper-header">
                                <span class="paper-category"><?php echo htmlspecialchars($paper['category'] ?? 'General'); ?></span>
                                <span class="paper-date"><?php echo date('M d', strtotime($paper['created_at'])); ?></span>
                            </div>
                            <h3 class="paper-title"><?php echo htmlspecialchars(substr($paper['title'], 0, 60)); ?><?php echo strlen($paper['title']) > 60 ? '...' : ''; ?></h3>
                            <p class="paper-author">By <?php echo htmlspecialchars($paper['first_name'] . ' ' . $paper['last_name']); ?></p>
                            <div class="paper-stats">
                                <span><i class="fas fa-eye"></i> <?php echo $paper['views_count'] ?? 0; ?></span>
                                <span><i class="fas fa-heart"></i> <?php echo $paper['likes_count'] ?? 0; ?></span>
                                <span><i class="fas fa-comment"></i> <?php echo $paper['comments_count'] ?? 0; ?></span>
                            </div>
                            <a href="papers.php?action=view&id=<?php echo $paper['id']; ?>" class="btn btn-primary btn-sm">Read More</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- Recent Quizzes -->
        <section class="recent-quizzes">
            <div class="section-header">
                <h2><i class="fas fa-brain"></i> Recent Quizzes</h2>
                <a href="quizzes.php" class="btn btn-outline btn-sm">View All</a>
            </div>
            <div class="quizzes-grid">
                <?php if (empty($quizzes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-brain"></i>
                        <h3>No quizzes available</h3>
                        <p>Check back later for new quizzes.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($quizzes as $quiz): ?>
                        <div class="quiz-card">
                            <div class="quiz-header">
                                <span class="quiz-difficulty difficulty-<?php echo $quiz['difficulty']; ?>">
                                    <?php echo ucfirst($quiz['difficulty']); ?>
                                </span>
                                <span class="quiz-questions"><?php echo $quiz['total_questions'] ?? 0; ?> Questions</span>
                            </div>
                            <h3 class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></h3>
                            <p class="quiz-description"><?php echo htmlspecialchars(substr($quiz['description'] ?? '', 0, 100)); ?>...</p>
                            <div class="quiz-meta">
                                <span>By <?php echo htmlspecialchars($quiz['first_name'] . ' ' . $quiz['last_name']); ?></span>
                                <span><?php echo $quiz['duration'] ? $quiz['duration'] . ' min' : 'No limit'; ?></span>
                            </div>
                            <a href="quizzes.php?action=take&id=<?php echo $quiz['id']; ?>" class="btn btn-success btn-sm">Take Quiz</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- Recent Forum Activity -->
    <section class="recent-forum">
        <div class="section-header">
            <h2><i class="fas fa-comments"></i> Recent Forum Activity</h2>
            <a href="forum.php" class="btn btn-outline btn-sm">Visit Forum</a>
        </div>
        <div class="forum-activity">
            <?php if (empty($discussions)): ?>
                <div class="empty-state">
                    <i class="fas fa-comments"></i>
                    <h3>No forum activity yet</h3>
                    <p>Be the first to start a discussion!</p>
                    <a href="forum.php?action=new" class="btn btn-primary">Start Discussion</a>
                </div>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($discussions as $discussion): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-comment"></i>
                            </div>
                            <div class="activity-content">
                                <h4><?php echo htmlspecialchars($discussion['title']); ?></h4>
                                <p>Started by <?php echo htmlspecialchars($discussion['first_name'] . ' ' . $discussion['last_name']); ?> •
                                   <?php echo $discussion['replies_count'] ?? 0; ?> replies •
                                   <?php echo $discussion['views_count'] ?? 0; ?> views</p>
                                <span class="activity-time"><?php echo date('M d, H:i', strtotime($discussion['created_at'])); ?></span>
                            </div>
                            <a href="forum.php?action=view&id=<?php echo $discussion['id']; ?>" class="btn btn-outline btn-sm">View</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

<?php
}

// Include the master template
include 'dashboard-template.php';
