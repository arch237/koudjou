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
$discussion_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$discussion_id) {
    header('Location: forum.php');
    exit();
}

// Get discussion
$discussion = getRow(
    "SELECT d.*, u.first_name, u.last_name, u.profile_picture
     FROM discussions d
     LEFT JOIN users u ON d.user_id = u.id
     WHERE d.id = ? AND d.deleted_at IS NULL",
    [$discussion_id],
    'i'
);

if (!$discussion) {
    header('Location: forum.php');
    exit();
}

// Update views
query("UPDATE discussions SET views = views + 1 WHERE id = ?", [$discussion_id], 'i');

// Get replies
$replies = getRows(
    "SELECT dr.*, u.first_name, u.last_name, u.profile_picture, u.id as user_id
     FROM discussion_replies dr
     LEFT JOIN users u ON dr.user_id = u.id
     WHERE dr.discussion_id = ? AND dr.deleted_at IS NULL
     ORDER BY dr.created_at ASC",
    [$discussion_id],
    'i'
);

$page_title = htmlspecialchars($discussion['title']);
$active_menu = 'forum';

function render_page_content() {
    global $user_id, $discussion, $replies, $discussion_id;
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

        .discussion-header {
            background: var(--gradient-1);
            color: white;
            padding: 3rem 2rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .discussion-header::before {
            content: '';
            position: absolute;
            top: 0; right: -100px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .discussion-header-content {
            position: relative;
            z-index: 2;
        }

        .discussion-category-badge {
            display: inline-block;
            background: rgba(255,255,255,0.3);
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .discussion-header h1 {
            font-size: 2.2rem;
            margin-bottom: 1rem;
            color: white;
        }

        .discussion-meta {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
            font-size: 0.95rem;
            color: rgba(255,255,255,0.9);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .discussion-author {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: white;
            border-radius: 15px;
            margin-bottom: 2rem;
        }

        html.dark-mode .discussion-author {
            background: #1a202c;
        }

        .author-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .author-info h3 {
            margin: 0;
            color: var(--text-dark);
            font-size: 1.1rem;
        }

        .author-info p {
            margin: 0.3rem 0 0;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .discussion-content {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 3rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
            line-height: 1.8;
            color: var(--text-dark);
        }

        html.dark-mode .discussion-content {
            background: #1a202c;
            border-color: #2d3748;
            color: var(--text-light);
        }

        .replies-section {
            margin-bottom: 3rem;
        }

        .replies-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .replies-header h2 {
            font-size: 1.8rem;
            color: var(--text-dark);
        }

        .reply-count {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
        }

        .replies-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .reply-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid var(--border);
            display: flex;
            gap: 1.5rem;
            transition: all 0.3s ease;
        }

        html.dark-mode .reply-card {
            background: #1a202c;
            border-color: #2d3748;
        }

        .reply-card:hover {
            box-shadow: 0 10px 30px rgba(107,71,181,0.1);
        }

        .reply-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .reply-body {
            flex-grow: 1;
        }

        .reply-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
        }

        .reply-author {
            font-weight: 600;
            color: var(--text-dark);
        }

        .reply-time {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .reply-content {
            color: var(--text-light);
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .reply-actions {
            display: flex;
            gap: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
        }

        .reply-btn {
            background: none;
            border: none;
            color: var(--primary);
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s;
        }

        .reply-btn:hover {
            color: var(--accent);
            transform: translateX(3px);
        }

        .reply-form {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
        }

        html.dark-mode .reply-form {
            background: #1a202c;
            border-color: #2d3748;
        }

        .reply-form h3 {
            margin-top: 0;
            color: var(--text-dark);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            font-weight: 600;
        }

        .form-group textarea {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-family: inherit;
            font-size: 1rem;
            resize: vertical;
            min-height: 120px;
            background: white;
            color: var(--text-dark);
            transition: border 0.3s;
        }

        html.dark-mode .form-group textarea {
            background: #0f0f1a;
            color: white;
            border-color: #2d3748;
        }

        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(107,71,181,0.1);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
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
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: transparent;
            border: 2px solid var(--border);
            color: var(--text-dark);
        }

        .btn-secondary:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .empty-replies {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-light);
        }

        .empty-replies i {
            font-size: 3rem;
            color: var(--primary);
            opacity: 0.3;
            margin-bottom: 1rem;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 2rem;
            transition: all 0.3s;
        }

        .back-btn:hover {
            gap: 1rem;
        }

        @media (max-width: 768px) {
            .discussion-header {
                padding: 2rem;
            }

            .discussion-header h1 {
                font-size: 1.5rem;
            }

            .discussion-meta {
                gap: 1rem;
                font-size: 0.85rem;
            }

            .discussion-content,
            .reply-form {
                padding: 1rem;
            }

            .reply-card {
                flex-direction: column;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <a href="forum.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> <?php echo __('back_to_forum'); ?>
    </a>

    <div class="discussion-header">
        <div class="discussion-header-content">
            <span class="discussion-category-badge"><?php echo htmlspecialchars($discussion['category']); ?></span>
            <h1><?php echo htmlspecialchars($discussion['title']); ?></h1>
            <div class="discussion-meta">
                <span class="meta-item">
                    <i class="fas fa-user"></i>
                    <?php echo htmlspecialchars($discussion['first_name'] . ' ' . $discussion['last_name']); ?>
                </span>
                <span class="meta-item">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('M d, Y', strtotime($discussion['created_at'])); ?>
                </span>
                <span class="meta-item">
                    <i class="fas fa-eye"></i>
                    <?php echo $discussion['views']; ?> <?php echo __('views'); ?>
                </span>
            </div>
        </div>
    </div>

    <div class="discussion-author">
        <div class="author-avatar">
            <i class="fas fa-user"></i>
        </div>
        <div class="author-info">
            <h3><?php echo htmlspecialchars($discussion['first_name'] . ' ' . $discussion['last_name']); ?></h3>
            <p><?php echo htmlspecialchars($discussion['created_at']); ?></p>
        </div>
    </div>

    <div class="discussion-content">
        <?php echo nl2br(htmlspecialchars($discussion['content'])); ?>
    </div>

    <div class="replies-section">
        <div class="replies-header">
            <h2><?php echo __('replies'); ?></h2>
            <span class="reply-count"><?php echo count($replies); ?> <?php echo __('replies'); ?></span>
        </div>

        <?php if (!empty($replies)): ?>
            <div class="replies-list">
                <?php foreach ($replies as $reply): ?>
                    <div class="reply-card">
                        <div class="reply-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="reply-body">
                            <div class="reply-header">
                                <span class="reply-author"><?php echo htmlspecialchars($reply['first_name'] . ' ' . $reply['last_name']); ?></span>
                                <span class="reply-time"><?php echo date('M d, Y H:i', strtotime($reply['created_at'])); ?></span>
                            </div>
                            <div class="reply-content">
                                <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                            </div>
                            <div class="reply-actions">
                                <button class="reply-btn" onclick="likeReply(<?php echo $reply['id']; ?>)">
                                    <i class="fas fa-thumbs-up"></i> <?php echo __('like'); ?>
                                </button>
                                <?php if ($user_id === $reply['user_id']): ?>
                                    <button class="reply-btn" onclick="editReply(<?php echo $reply['id']; ?>)">
                                        <i class="fas fa-edit"></i> <?php echo __('edit'); ?>
                                    </button>
                                    <button class="reply-btn" onclick="deleteReply(<?php echo $reply['id']; ?>)">
                                        <i class="fas fa-trash"></i> <?php echo __('delete'); ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-replies">
                <i class="fas fa-comments"></i>
                <h3><?php echo __('no_replies'); ?></h3>
                <p><?php echo __('be_first_reply'); ?></p>
            </div>
        <?php endif; ?>
    </div>

    <div class="reply-form">
        <h3><i class="fas fa-comment"></i> <?php echo __('add_reply'); ?></h3>
        <form id="reply-form">
            <div class="form-group">
                <label for="reply-content"><?php echo __('your_reply'); ?></label>
                <textarea id="reply-content" name="content" placeholder="<?php echo __('share_thoughts'); ?>" required></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> <?php echo __('post_reply'); ?>
                </button>
                <button type="reset" class="btn btn-secondary"><?php echo __('clear'); ?></button>
            </div>
        </form>
    </div>

    <script>
        document.getElementById('reply-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const content = document.getElementById('reply-content').value.trim();
            if (!content) return;

            try {
                const response = await fetch('../api/forum/reply.php', {
                    method: 'POST',
                    body: JSON.stringify({
                        discussion_id: <?php echo $discussion_id; ?>,
                        content: content
                    }),
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                const result = await response.json();

                if (result.success) {
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error posting reply: ' + error.message);
            }
        });

        function likeReply(id) {
            alert('Like reply ' + id);
        }

        function editReply(id) {
            alert('Edit reply ' + id);
        }

        function deleteReply(id) {
            if (confirm('Are you sure?')) {
                alert('Delete reply ' + id);
            }
        }
    </script>
    <script src="../assets/js/forum.js"></script>

<?php
}

include 'dashboard-template.php';
?>