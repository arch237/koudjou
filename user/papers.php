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

// Get user papers
$user_papers = getRows(
    "SELECT * FROM papers WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT ? OFFSET ?",
    [$user_id, $limit, $offset],
    'iii'
);

// Get all papers count
$papers_count = getRow(
    "SELECT COUNT(*) as count FROM papers WHERE user_id = ? AND deleted_at IS NULL",
    [$user_id],
    'i'
)['count'] ?? 0;

// Get categories
$categories = getRows("SELECT DISTINCT category FROM papers WHERE user_id = ? AND deleted_at IS NULL", [$user_id], 'i');

$page_title = __('papers');
$active_menu = 'papers';

function render_page_content() {
    global $user_id, $user_papers, $papers_count, $categories, $search, $category, $limit, $page;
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

        .papers-hero {
            background: var(--gradient-1);
            color: white;
            padding: 4rem 2rem;
            border-radius: 20px;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
        }

        .papers-hero::before {
            content: '';
            position: absolute;
            top: 0; right: -100px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .papers-hero-content {
            position: relative;
            z-index: 2;
        }

        .papers-hero h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .papers-hero p {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 2rem;
        }

        .papers-actions {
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

        .papers-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .papers-header h2 {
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

        .papers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .paper-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
        }

        html.dark-mode .paper-card {
            background: #1a202c;
            border-color: #2d3748;
        }

        .paper-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(107,71,181,0.15);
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
            top: -50%; right: -50%;
            width: 200px; height: 200px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        }

        .paper-category {
            display: inline-block;
            background: rgba(255,255,255,0.3);
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .paper-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: white;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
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
        }

        .paper-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border);
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .paper-stats {
            display: flex;
            gap: 1.5rem;
        }

        .stat {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .paper-actions {
            display: flex;
            gap: 0.5rem;
        }

        .icon-btn {
            background: none;
            border: none;
            color: var(--primary);
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s;
            padding: 0.5rem;
        }

        .icon-btn:hover {
            color: var(--accent);
            transform: scale(1.2);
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

        .empty-state p {
            margin-bottom: 2rem;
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

        .page-link:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .page-link.active {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        @media (max-width: 768px) {
            .papers-hero {
                padding: 2rem;
            }

            .papers-hero h1 {
                font-size: 1.8rem;
            }

            .papers-header {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                min-width: auto;
                flex-direction: column;
            }

            .papers-grid {
                grid-template-columns: 1fr;
            }

            .papers-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <div class="papers-hero">
        <div class="papers-hero-content">
            <h1><i class="fas fa-file-alt"></i> <?php echo __('papers'); ?></h1>
            <p><?php echo __('manage_your_research'); ?></p>
            <div class="papers-actions">
                <a href="javascript:openUploadModal()" class="btn btn-primary">
                    <i class="fas fa-upload"></i> <?php echo __('upload_paper'); ?>
                </a>
                <a href="#" class="btn btn-outline">
                    <i class="fas fa-book"></i> <?php echo __('browse_papers'); ?>
                </a>
            </div>
        </div>
    </div>

    <div class="papers-header">
        <h2><?php echo __('my_papers'); ?> (<?php echo $papers_count; ?>)</h2>
        <div class="search-box">
            <input type="text" placeholder="<?php echo __('search_papers'); ?>" value="<?php echo htmlspecialchars($search); ?>">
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

    <?php if (!empty($user_papers)): ?>
        <div class="papers-grid">
            <?php foreach ($user_papers as $paper): ?>
                <div class="paper-card">
                    <div class="paper-header">
                        <span class="paper-category"><?php echo htmlspecialchars($paper['category']); ?></span>
                        <h3 class="paper-title"><?php echo htmlspecialchars($paper['title']); ?></h3>
                    </div>
                    <div class="paper-body">
                        <p class="paper-desc"><?php echo htmlspecialchars(substr($paper['description'], 0, 100)) . '...'; ?></p>
                        <div class="paper-meta">
                            <div class="paper-stats">
                                <span class="stat">
                                    <i class="fas fa-eye"></i>
                                    <?php echo $paper['views'] ?? 0; ?>
                                </span>
                                <span class="stat">
                                    <i class="fas fa-download"></i>
                                    <?php echo $paper['downloads'] ?? 0; ?>
                                </span>
                            </div>
                            <div class="paper-actions">
                                <button class="icon-btn" onclick="editPaper(<?php echo $paper['id']; ?>)" title="<?php echo __('edit'); ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="icon-btn" onclick="deletePaper(<?php echo $paper['id']; ?>)" title="<?php echo __('delete'); ?>">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($papers_count > $limit): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= ceil($papers_count / $limit); $i++): ?>
                    <a href="?page=<?php echo $i; ?>" class="page-link <?php echo $page === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-file-alt"></i>
            <h3><?php echo __('no_papers'); ?></h3>
            <p><?php echo __('upload_first_paper'); ?></p>
            <a href="javascript:openUploadModal()" class="btn btn-primary">
                <i class="fas fa-upload"></i> <?php echo __('upload_paper'); ?>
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

        function editPaper(id) {
            alert('Edit paper ' + id);
        }

        function deletePaper(id) {
            if (confirm('Are you sure?')) {
                alert('Delete paper ' + id);
            }
        }

        function openUploadModal() {
            openModal('upload-paper-modal');
        }
    </script>
    <script src="../assets/js/papers.js"></script>

    <!-- Upload Paper Modal -->
    <div id="upload-paper-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?php echo __('upload_paper') ?? 'Upload Paper'; ?></h2>
                <button class="modal-close" onclick="closeModal('upload-paper-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="upload-paper-form" onsubmit="uploadPaper(event)">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="paper-title"><?php echo __('title') ?? 'Title'; ?> *</label>
                        <input type="text" id="paper-title" name="title" required placeholder="Enter paper title">
                    </div>
                    <div class="form-group">
                        <label for="paper-description"><?php echo __('description') ?? 'Description'; ?></label>
                        <textarea id="paper-description" name="description" placeholder="Describe your paper..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="paper-category"><?php echo __('category') ?? 'Category'; ?></label>
                        <select id="paper-category" name="category">
                            <option value="">Select a category</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>"><?php echo ucfirst($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="paper-file"><?php echo __('file') ?? 'File'; ?> *</label>
                        <input type="file" id="paper-file" name="file" accept=".pdf,.doc,.docx,.txt" required>
                        <small>Accepted formats: PDF, DOC, DOCX, TXT (Max 10MB)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('upload-paper-modal')">
                        <?php echo __('cancel') ?? 'Cancel'; ?>
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload"></i> <?php echo __('upload') ?? 'Upload'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php
}

include 'dashboard-template.php';
?>