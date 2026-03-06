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
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$limit = 12;
$offset = ($page - 1) * $limit;

// Get discussions
$query = "SELECT d.*, 
         u.first_name, u.last_name, u.profile_picture,
         COUNT(DISTINCT r.id) as reply_count,
         MAX(r.created_at) as last_reply_time
         FROM discussions d
         LEFT JOIN users u ON d.user_id = u.id
         LEFT JOIN discussion_replies r ON d.id = r.discussion_id
         WHERE d.deleted_at IS NULL";

$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (d.title LIKE ? OR d.content LIKE ?)";
    $search_term = "%{$search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ss';
}

if (!empty($category)) {
    $query .= " AND d.category = ?";
    $params[] = $category;
    $types .= 's';
}

$query .= " GROUP BY d.id ORDER BY d.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$discussions = getRows($query, $params, $types);

// Get discussions count
$count_query = "SELECT COUNT(*) as count FROM discussions WHERE deleted_at IS NULL";
if (!empty($search)) {
    $count_query .= " AND (title LIKE ? OR content LIKE ?)";
}
if (!empty($category)) {
    $count_query .= " AND category = ?";
}

$discussions_count = getRow($count_query, array_slice($params, 0, -2), substr($types, 0, -2))['count'] ?? 0;

// Get categories
$categories = getRows("SELECT DISTINCT category FROM discussions WHERE deleted_at IS NULL", [], '');

$page_title = __('forum');
$active_menu = 'forum';

function render_page_content() {
    global $user_id, $discussions, $discussions_count, $categories, $search, $category, $limit, $page;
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

        .forum-hero {
            background: var(--gradient-1);
            color: white;
            padding: 4rem 2rem;
            border-radius: 20px;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
        }

        .forum-hero::before {
            content: '';
            position: absolute;
            top: 0; right: -100px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .forum-hero-content {
            position: relative;
            z-index: 2;
        }

        .forum-hero h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .forum-hero p {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 2rem;
        }

        .forum-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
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
            text-decoration: none;
        }

        .btn-primary {
            background: white;
            color: var(--primary);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid white;
            color: white;
        }

        .btn-outline:hover {
            background: rgba(255,255,255,0.1);
        }

        .forum-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .forum-header h2 {
            font-size: 2rem;
            color: var(--text-dark);
        }

        .search-box {
            display: flex;
            gap: 0.5rem;
            flex: 1;
            min-width: 250px;
        }

        .search-box input {
            flex: 1;
            padding: 0.75rem 1rem;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            background: white;
            color: var(--text-dark);
            transition: border 0.3s;
        }

        html.dark-mode .search-box input {
            background: #1a202c;
            color: white;
            border-color: #2d3748;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(107,71,181,0.1);
        }

        .search-box button {
            padding: 0.75rem 1.5rem;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .search-box button:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        .filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 0.5rem 1.2rem;
            border: 2px solid var(--border);
            border-radius: 50px;
            background: white;
            color: var(--text-dark);
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        html.dark-mode .filter-btn {
            background: #1a202c;
            border-color: #2d3748;
        }

        .filter-btn.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .filter-btn:hover {
            border-color: var(--primary);
        }

        .discussions-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .discussion-item {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid var(--border);
            cursor: pointer;
            display: flex;
            gap: 1.5rem;
            align-items: flex-start;
        }

        html.dark-mode .discussion-item {
            background: #1a202c;
            border-color: #2d3748;
        }

        .discussion-item:hover {
            transform: translateX(8px);
            box-shadow: 0 20px 40px rgba(107,71,181,0.15);
        }

        .discussion-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .discussion-content {
            flex-grow: 1;
        }

        .discussion-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .discussion-excerpt {
            color: var(--text-light);
            margin-bottom: 0.75rem;
            line-height: 1.5;
        }

        .discussion-meta {
            display: flex;
            gap: 1rem;
            align-items: center;
            font-size: 0.9rem;
            color: var(--text-light);
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .discussion-stats {
            display: flex;
            gap: 1rem;
            padding-left: 1rem;
            border-left: 2px solid var(--border);
            align-items: center;
        }

        .stat-box {
            text-align: center;
        }

        .stat-value {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
        }

        .stat-label {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .discussion-category {
            display: inline-block;
            background: rgba(107,71,181,0.1);
            color: var(--primary);
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 3rem;
        }

        .page-link {
            padding: 0.5rem 0.8rem;
            border: 2px solid var(--border);
            border-radius: 50px;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s;
        }

        .page-link.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        @media (max-width: 768px) {
            .forum-hero {
                padding: 2rem;
            }

            .forum-hero h1 {
                font-size: 1.8rem;
            }

            .forum-header {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                min-width: auto;
                flex-direction: column;
            }

            .discussion-item {
                flex-direction: column;
                align-items: center;
            }

            .discussion-stats {
                padding-left: 0;
                border-left: none;
                justify-content: space-around;
                width: 100%;
            }

            .forum-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <div class="forum-hero">
        <div class="forum-hero-content">
            <h1><i class="fas fa-comments"></i> <?php echo __('forum'); ?></h1>
            <p><?php echo __('join_community_discussion'); ?></p>
            <div class="forum-actions">
                <a href="javascript:createDiscussion()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> <?php echo __('start_discussion'); ?>
                </a>
                <a href="#" class="btn btn-outline">
                    <i class="fas fa-search"></i> <?php echo __('explore'); ?>
                </a>
            </div>
        </div>
    </div>

    <div class="forum-header">
        <h2><?php echo __('discussions'); ?> (<?php echo $discussions_count; ?>)</h2>
        <div class="search-box">
            <input type="text" placeholder="<?php echo __('search_discussions'); ?>" value="<?php echo htmlspecialchars($search); ?>">
            <button><i class="fas fa-search"></i> <?php echo __('search'); ?></button>
        </div>
    </div>

    <?php if (!empty($categories)): ?>
        <div class="filters">
            <button class="filter-btn active" onclick="filterBy('')"><?php echo __('all'); ?></button>
            <?php foreach ($categories as $cat): ?>
                <button class="filter-btn <?php echo $category === $cat['category'] ? 'active' : ''; ?>" 
                        onclick="filterBy('<?php echo urlencode($cat['category']); ?>')">
                    <?php echo htmlspecialchars($cat['category']); ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($discussions)): ?>
        <div class="discussions-list">
            <?php foreach ($discussions as $disc): ?>
                <div class="discussion-item" onclick="viewDiscussion(<?php echo $disc['id']; ?>)">
                    <div class="discussion-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="discussion-content">
                        <span class="discussion-category"><?php echo htmlspecialchars($disc['category']); ?></span>
                        <h3 class="discussion-title"><?php echo htmlspecialchars($disc['title']); ?></h3>
                        <p class="discussion-excerpt"><?php echo htmlspecialchars(substr($disc['content'], 0, 100)) . '...'; ?></p>
                        <div class="discussion-meta">
                            <span class="meta-item">
                                <i class="fas fa-user"></i>
                                <?php echo htmlspecialchars($disc['first_name'] . ' ' . $disc['last_name']); ?>
                            </span>
                            <span class="meta-item">
                                <i class="fas fa-clock"></i>
                                <?php echo date('M d, Y', strtotime($disc['created_at'])); ?>
                            </span>
                        </div>
                    </div>
                    <div class="discussion-stats">
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $disc['reply_count']; ?></div>
                            <div class="stat-label"><?php echo __('replies'); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-value"><?php echo $disc['views'] ?? 0; ?></div>
                            <div class="stat-label"><?php echo __('views'); ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($discussions_count > $limit): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= ceil($discussions_count / $limit); $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-comments"></i>
            <h3><?php echo __('no_discussions'); ?></h3>
            <p><?php echo __('be_first_discuss'); ?></p>
            <a href="javascript:createDiscussion()" class="btn btn-primary">
                <i class="fas fa-plus"></i> <?php echo __('start_discussion'); ?>
            </a>
        </div>
    <?php endif; ?>

    <script>
        function filterBy(cat) {
            const url = new URL(window.location);
            if (cat) {
                url.searchParams.set('category', cat);
            } else {
                url.searchParams.delete('category');
            }
            window.location = url.toString();
        }

        function createDiscussion() {
            openCreateDiscussionModal();
        }

        function viewDiscussion(id) {
            window.location = 'discussion-details.php?id=' + id;
        }
    </script>
    <script src="../assets/js/forum.js"></script>

    <!-- Create Discussion Modal -->
    <div id="create-discussion-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?php echo __('create_discussion') ?? 'Start a Discussion'; ?></h2>
                <button class="modal-close" onclick="closeModal('create-discussion-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="create-discussion-form" onsubmit="createDiscussion(event)">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="discussion-title"><?php echo __('title') ?? 'Title'; ?> *</label>
                        <input type="text" id="discussion-title" name="title" required placeholder="What's on your mind?">
                    </div>
                    <div class="form-group">
                        <label for="discussion-category"><?php echo __('category') ?? 'Category'; ?> *</label>
                        <select id="discussion-category" name="category" required>
                            <option value="">Select a category</option>
                            <option value="general">General</option>
                            <option value="academic">Academic</option>
                            <option value="technical">Technical</option>
                            <option value="announcements">Announcements</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="discussion-content"><?php echo __('content') ?? 'Content'; ?> *</label>
                        <textarea id="discussion-content" name="content" required placeholder="Share your thoughts..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('create-discussion-modal')">
                        <?php echo __('cancel') ?? 'Cancel'; ?>
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-comment"></i> <?php echo __('post') ?? 'Post'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php
}

include 'dashboard-template.php';
?>