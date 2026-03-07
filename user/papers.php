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

// Build WHERE clause for search
$where = "p.status = 'published' AND p.deleted_at IS NULL";
$params = [];
$types = '';

if (!empty($search)) {
    $where .= " AND (p.title LIKE ? OR p.description LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    $types .= 'ssss';
}

if (!empty($category)) {
    $where .= " AND p.category = ?";
    $params[] = $category;
    $types .= 's';
}

// Add pagination parameters
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Get published papers only (visible to users)
$papers = getRows(
    "SELECT p.*, u.first_name, u.last_name, 
            COALESCE(p.views, 0) as views,
            COALESCE(p.downloads, 0) as downloads,
            COALESCE(p.likes, 0) as likes
     FROM papers p 
     LEFT JOIN users u ON p.user_id = u.id 
     WHERE $where 
     ORDER BY p.created_at DESC LIMIT ? OFFSET ?",
    $params,
    $types
);

// Get total papers count for pagination
$countWhere = "status = 'published' AND deleted_at IS NULL";
$countParams = [];
$countTypes = '';

if (!empty($search)) {
    $countWhere .= " AND (title LIKE ? OR description LIKE ?)";
    $searchTerm = "%$search%";
    $countParams = [$searchTerm, $searchTerm];
    $countTypes .= 'ss';
}

if (!empty($category)) {
    $countWhere .= " AND category = ?";
    $countParams[] = $category;
    $countTypes .= 's';
}

$papers_count = getRow(
    "SELECT COUNT(*) as count FROM papers WHERE $countWhere",
    $countParams,
    $countTypes
)['count'] ?? 0;

// Get all categories from published papers
$categories = getRows(
    "SELECT DISTINCT category FROM papers WHERE status = 'published' AND deleted_at IS NULL AND category IS NOT NULL ORDER BY category",
    [],
    ''
);

// Get user's reading history for recommendations
$user_interests = getRows(
    "SELECT category, COUNT(*) as interest_count 
     FROM user_history uh
     JOIN papers p ON uh.item_id = p.id
     WHERE uh.user_id = ? AND uh.action = 'view_paper' AND p.category IS NOT NULL
     GROUP BY category
     ORDER BY interest_count DESC
     LIMIT 3",
    [$user_id],
    'i'
);

$page_title = __('papers');
$active_menu = 'papers';

function render_page_content() {
    global $user_id, $papers, $papers_count, $categories, $user_interests, $search, $category, $limit, $page;
?>

    <style>
        :root {
            --primary: #6b47b5;
            --secondary: #9f7aea;
            --accent: #f6ad55;
            --success: #38a169;
            --danger: #e53e3e;
            --text-dark: #1a202c;
            --text-light: #4a5568;
            --border: #e2e8f0;
            --light: #f7fafc;
            --gradient-1: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
            --gradient-2: linear-gradient(135deg, #2D1B69 0%, #667EEA 100%);
            --card-shadow: 0 10px 30px rgba(0,0,0,0.05);
            --card-hover-shadow: 0 20px 40px rgba(107,71,181,0.15);
        }

        html.dark-mode {
            --text-dark: #f7fafc;
            --text-light: #cbd5e0;
            --border: #2d3748;
            --light: #1a202c;
            --dark-bg: #0f0f1a;
        }

        body {
            background: #ffffff;
            color: var(--text-dark);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
            line-height: 1.5;
        }

        /* Papers Hero Section */
        .papers-hero {
            background: var(--gradient-1);
            color: white;
            padding: 4rem 2rem;
            border-radius: 30px;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
            box-shadow: var(--card-hover-shadow);
        }

        .papers-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            border-radius: 50%;
            animation: heroPulse 10s ease-in-out infinite;
        }

        @keyframes heroPulse {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(20px, -20px); }
        }

        .papers-hero-content {
            position: relative;
            z-index: 2;
        }

        .papers-hero h1 {
            font-size: 2.8rem;
            margin-bottom: 1rem;
            color: white;
            font-weight: 700;
        }

        .papers-hero p {
            font-size: 1.2rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 2rem;
            max-width: 600px;
        }

        .stats-badge {
            display: inline-flex;
            align-items: center;
            gap: 2rem;
            background: rgba(255,255,255,0.2);
            padding: 1rem 2rem;
            border-radius: 50px;
            backdrop-filter: blur(10px);
        }

        .stats-badge span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
            font-size: 0.95rem;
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

        .btn-outline-light {
            background: transparent;
            border: 2px solid white;
            color: white;
        }

        .btn-outline-light:hover {
            background: rgba(255,255,255,0.1);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
        }

        /* Search and Filters */
        .controls-section {
            margin-bottom: 2.5rem;
        }

        .papers-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .papers-header h2 {
            font-size: 2rem;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .papers-header h2 i {
            color: var(--primary);
        }

        .search-container {
            max-width: 500px;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1.5rem 1rem 3rem;
            border: 2px solid var(--border);
            border-radius: 50px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
            color: var(--text-dark);
        }

        html.dark-mode .search-input {
            background: #1a202c;
            color: white;
            border-color: #2d3748;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(107,71,181,0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 1.2rem;
        }

        .filter-group {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
            margin-top: 1rem;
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
            font-size: 0.9rem;
        }

        html.dark-mode .filter-btn {
            background: #1a202c;
            border-color: #2d3748;
            color: #cbd5e0;
        }

        .filter-btn.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .filter-btn:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* Interests Pills */
        .interests-section {
            margin-bottom: 2rem;
        }

        .interests-title {
            font-size: 1rem;
            color: var(--text-light);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .interests-pills {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
        }

        .interest-pill {
            background: linear-gradient(135deg, rgba(107,71,181,0.1) 0%, rgba(159,122,234,0.1) 100%);
            border: 1px solid var(--border);
            border-radius: 50px;
            padding: 0.4rem 1.2rem;
            font-size: 0.9rem;
            color: var(--primary);
            cursor: pointer;
            transition: all 0.3s;
        }

        .interest-pill:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        /* Papers Grid */
        .papers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .paper-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            border: 2px solid transparent;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            animation: fadeInUp 0.6s ease forwards;
        }

        html.dark-mode .paper-card {
            background: #1a202c;
        }

        .paper-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary);
            box-shadow: var(--card-hover-shadow);
        }

        .paper-header {
            background: var(--gradient-1);
            padding: 1.5rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .paper-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            animation: headerPulse 4s ease-in-out infinite;
        }

        @keyframes headerPulse {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(10px, -10px); }
        }

        .paper-category {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .paper-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: white;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
            line-height: 1.4;
        }

        .paper-author {
            font-size: 0.9rem;
            opacity: 0.9;
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .paper-author i {
            font-size: 0.8rem;
        }

        .paper-body {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .paper-desc {
            color: var(--text-light);
            margin-bottom: 1rem;
            flex-grow: 1;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        .paper-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
            margin-bottom: 1rem;
        }

        .paper-stats {
            display: flex;
            gap: 1.5rem;
        }

        .stat {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .stat i {
            color: var(--accent);
        }

        .paper-actions {
            display: flex;
            gap: 0.5rem;
        }

        .action-btn {
            flex: 1;
            padding: 0.6rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .action-btn.view {
            background: rgba(107,71,181,0.1);
            color: var(--primary);
        }

        .action-btn.view:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .action-btn.download {
            background: rgba(56,161,105,0.1);
            color: #2f855a;
        }

        .action-btn.download:hover {
            background: #2f855a;
            color: white;
            transform: translateY(-2px);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: rgba(255,255,255,0.8);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            border: 1px solid var(--border);
            grid-column: 1 / -1;
        }

        html.dark-mode .empty-state {
            background: #1a202c;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }

        .empty-state p {
            color: var(--text-light);
            margin-bottom: 2rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 3rem;
            flex-wrap: wrap;
        }

        .page-link {
            padding: 0.6rem 1rem;
            border: 2px solid var(--border);
            border-radius: 10px;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s;
            min-width: 40px;
            text-align: center;
        }

        html.dark-mode .page-link {
            background: #1a202c;
            color: #cbd5e0;
        }

        .page-link:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
        }

        .page-link.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        /* Toast Notifications */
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

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .papers-hero {
                padding: 2rem;
            }

            .papers-hero h1 {
                font-size: 2rem;
            }

            .papers-hero p {
                font-size: 1rem;
            }

            .stats-badge {
                flex-direction: column;
                gap: 1rem;
                width: 100%;
            }

            .papers-header {
                flex-direction: column;
                align-items: stretch;
            }

            .search-container {
                max-width: 100%;
            }

            .papers-grid {
                grid-template-columns: 1fr;
            }

            .paper-actions {
                flex-direction: column;
            }
        }
    </style>

    <!-- Papers Hero Section -->
    <section class="papers-hero">
        <div class="papers-hero-content">
            <h1><i class="fas fa-file-alt"></i> Research Papers</h1>
            <p>Discover cutting-edge research from scholars around the world. Read, learn, and stay updated with the latest findings in your field.</p>
            <div class="stats-badge">
                <span><i class="fas fa-file"></i> <?php echo number_format(getRow("SELECT COUNT(*) as count FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0); ?> Papers</span>
                <span><i class="fas fa-users"></i> <?php echo number_format(getRow("SELECT COUNT(DISTINCT user_id) as count FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0); ?> Authors</span>
                <span><i class="fas fa-eye"></i> <?php echo number_format(getRow("SELECT SUM(views) as total FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['total'] ?? 0); ?> Views</span>
            </div>
        </div>
    </section>

    <!-- Interests Section (if user has reading history) -->
    <?php if (!empty($user_interests)): ?>
    <div class="interests-section">
        <div class="interests-title">
            <i class="fas fa-star" style="color: var(--accent);"></i> Recommended for you based on your reading history
        </div>
        <div class="interests-pills">
            <?php foreach ($user_interests as $interest): ?>
                <span class="interest-pill" onclick="filterBy('<?php echo urlencode($interest['category']); ?>')">
                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($interest['category']); ?>
                </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Search and Filters -->
    <div class="controls-section">
        <div class="papers-header">
            <h2><i class="fas fa-book-open"></i> Browse Papers</h2>
            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="search-input" class="search-input" placeholder="Search papers by title, author, or category..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
        </div>

        <?php if (!empty($categories)): ?>
            <div class="filter-group">
                <button class="filter-btn <?php echo empty($category) ? 'active' : ''; ?>" onclick="filterBy('')">All Categories</button>
                <?php foreach ($categories as $cat): ?>
                    <button class="filter-btn <?php echo $category === $cat['category'] ? 'active' : ''; ?>" 
                            onclick="filterBy('<?php echo urlencode($cat['category']); ?>')">
                        <?php echo htmlspecialchars($cat['category']); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Papers Grid -->
    <?php if (!empty($papers)): ?>
        <div class="papers-grid" id="papers-grid">
            <?php foreach ($papers as $paper): ?>
                <div class="paper-card" data-paper-id="<?php echo $paper['id']; ?>">
                    <div class="paper-header">
                        <span class="paper-category"><?php echo htmlspecialchars($paper['category'] ?? 'General'); ?></span>
                        <h3 class="paper-title"><?php echo htmlspecialchars(substr($paper['title'], 0, 60)) . (strlen($paper['title']) > 60 ? '...' : ''); ?></h3>
                        <div class="paper-author">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($paper['first_name'] . ' ' . $paper['last_name']); ?>
                        </div>
                    </div>
                    <div class="paper-body">
                        <p class="paper-desc"><?php echo htmlspecialchars(substr($paper['description'] ?? 'No description provided', 0, 120)) . '...'; ?></p>
                        <div class="paper-meta">
                            <div class="paper-stats">
                                <span class="stat">
                                    <i class="fas fa-eye"></i> <?php echo number_format($paper['views']); ?>
                                </span>
                                <span class="stat">
                                    <i class="fas fa-download"></i> <?php echo number_format($paper['downloads'] ?? 0); ?>
                                </span>
                                <span class="stat">
                                    <i class="fas fa-heart"></i> <?php echo number_format($paper['likes'] ?? 0); ?>
                                </span>
                            </div>
                            <span class="paper-date">
                                <i class="fas fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($paper['created_at'])); ?>
                            </span>
                        </div>
                        <div class="paper-actions">
                            <a href="javascript:void(0)" onclick="viewPaper(<?php echo $paper['id']; ?>)" class="action-btn view">
                                <i class="fas fa-eye"></i> Read
                            </a>
                            <a href="javascript:void(0)" onclick="downloadPaper(<?php echo $paper['id']; ?>)" class="action-btn download">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($papers_count > $limit): ?>
            <div class="pagination">
                <?php
                $total_pages = ceil($papers_count / $limit);
                for ($i = 1; $i <= $total_pages; $i++):
                ?>
                    <a href="?page=<?php echo $i; ?><?php echo !empty($category) ? '&category=' . urlencode($category) : ''; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                       class="page-link <?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-file-alt"></i>
            <h3>No papers found</h3>
            <p>There are no papers matching your criteria. Try adjusting your filters or check back later for new content.</p>
            <button onclick="clearFilters()" class="btn btn-primary">
                <i class="fas fa-times"></i> Clear Filters
            </button>
        </div>
    <?php endif; ?>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <script>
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

        // Filter functions
        function filterBy(cat) {
            const url = new URL(window.location.href);
            if (cat) {
                url.searchParams.set('category', cat);
            } else {
                url.searchParams.delete('category');
            }
            url.searchParams.set('page', '1');
            window.location.href = url.toString();
        }

        function clearFilters() {
            window.location.href = 'papers.php';
        }

        // Search with debounce
        let searchTimeout;
        document.getElementById('search-input')?.addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const url = new URL(window.location.href);
                if (e.target.value) {
                    url.searchParams.set('search', e.target.value);
                } else {
                    url.searchParams.delete('search');
                }
                url.searchParams.set('page', '1');
                window.location.href = url.toString();
            }, 500);
        });

        // View paper function - increments view count and opens in new tab
        async function viewPaper(id) {
            try {
                // Record view via AJAX (background)
                await fetch('../api/papers/record-view.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ paper_id: id })
                });
                
                // Open in new tab
                window.open(`view-paper.php?id=${id}`, '_blank');
            } catch (error) {
                console.error('Error recording view:', error);
                // Still open the paper even if recording fails
                window.open(`view-paper.php?id=${id}`, '_blank');
            }
        }

        // Download paper function - increments download count and triggers download
        async function downloadPaper(id) {
            try {
                // Record download via AJAX
                await fetch('../api/papers/record-download.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ paper_id: id })
                });
                
                // Trigger download
                window.location.href = `../api/papers/download.php?id=${id}`;
                showToast('Download started', 'success');
            } catch (error) {
                console.error('Error recording download:', error);
                // Still try to download even if recording fails
                window.location.href = `../api/papers/download.php?id=${id}`;
            }
        }

        // Like paper function
        async function likePaper(id) {
            try {
                const response = await fetch('../api/papers/like.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ paper_id: id })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const likeCount = document.querySelector(`.paper-card[data-paper-id="${id}"] .stat .fa-heart`).parentElement;
                    likeCount.innerHTML = `<i class="fas fa-heart"></i> ${result.new_count}`;
                    showToast('Paper liked!', 'success');
                }
            } catch (error) {
                console.error('Error liking paper:', error);
            }
        }

        // Initialize animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate elements on scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.paper-card').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'all 0.6s ease';
                observer.observe(el);
            });
        });
    </script>

    <!-- Load papers.js for any additional functionality -->
    <script src="../assets/js/papers.js"></script>

<?php
}

// Helper function to get total authors
function getTotalAuthors() {
    return getRow("SELECT COUNT(DISTINCT user_id) as count FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['count'] ?? 0;
}

// Helper function to get total views
function getTotalViews() {
    return getRow("SELECT SUM(views) as total FROM papers WHERE status = 'published' AND deleted_at IS NULL", [], '')['total'] ?? 0;
}

include 'dashboard-template.php';
?>