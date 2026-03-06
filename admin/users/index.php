<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../auth/login.php');
    exit();
}

require_once __DIR__ . '/../../config/database.php';

// Get all users
$users = getRows(
    "SELECT id, first_name, last_name, email, role, status, created_at FROM users 
     WHERE deleted_at IS NULL
     ORDER BY created_at DESC LIMIT 100",
    [],
    ''
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/dashboard-header.css">
    <link rel="stylesheet" href="../../assets/css/dashboard-navbar.css">
    <link rel="stylesheet" href="../../assets/css/dashboard-sidebar.css">
    <link rel="stylesheet" href="../../assets/css/modals-components.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/animations-enhanced.css">
    <style>
        :root {
            --primary: #6b47b5;
            --primary-dark: #0f3460;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --light-bg: #f9fafb;
            --border: #e5e7eb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            min-height: 100vh;
        }

        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            padding: 2rem 1rem;
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 15px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            margin-bottom: 2rem;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.875rem 1rem;
            color: #ccc;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
            margin-bottom: 0.5rem;
        }

        .menu-item:hover,
        .menu-item.active {
            background: var(--primary);
            color: white;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .top-bar h1 {
            font-size: 2rem;
            color: #1a1a2e;
        }

        .content-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .search-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .search-input {
            flex: 1;
            padding: 1rem;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(107, 71, 181, 0.1);
        }

        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .user-card {
            background: white;
            border: 2px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
        }

        .user-card:hover {
            border-color: var(--primary);
            box-shadow: 0 8px 25px rgba(107, 71, 181, 0.15);
            transform: translateY(-4px);
        }

        .user-header {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .user-avatar {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .user-info h3 {
            margin: 0;
            font-size: 1.05rem;
            color: #1a1a2e;
        }

        .user-info p {
            margin: 0.25rem 0 0 0;
            font-size: 0.85rem;
            color: #666;
        }

        .user-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            padding: 1rem 0;
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            margin-bottom: 1rem;
        }

        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .meta-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            color: #999;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .role-badge {
            display: inline-block;
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            text-align: center;
        }

        .role-admin {
            background: #fee2e2;
            color: #991b1b;
        }

        .role-user {
            background: #dbeafe;
            color: #1e40af;
        }

        .role-moderator {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge {
            display: inline-block;
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            text-align: center;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-inactive {
            background: #f3f4f6;
            color: #374151;
        }

        .status-suspended {
            background: #fed7aa;
            color: #92400e;
        }

        .status-banned {
            background: #fee2e2;
            color: #991b1b;
        }

        .user-footer {
            font-size: 0.85rem;
            color: #999;
            margin-bottom: 1rem;
        }

        .user-actions {
            display: flex;
            gap: 0.75rem;
            margin-top: auto;
        }

        .action-btn {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .action-btn.edit {
            background: #f0fdf4;
            color: #166534;
        }

        .action-btn.edit:hover {
            background: #dcfce7;
        }

        .action-btn.delete {
            background: #fef2f2;
            color: #991b1b;
        }

        .action-btn.delete:hover {
            background: #fee2e2;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            overflow-y: auto;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            width: 100%;
            max-width: 550px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 2rem;
            border-bottom: 2px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: #1a1a2e;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.8rem;
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
            flex-shrink: 0;
        }

        .modal-close:hover {
            color: var(--primary);
        }

        .modal-footer {
            padding: 2rem;
            border-top: 2px solid var(--border);
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .form-group {
            padding: 0 2rem;
            margin-bottom: 1.5rem;
        }

        .form-group:first-of-type {
            padding-top: 2rem;
        }

        .form-group label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.75rem;
            font-weight: 600;
            color: #1a1a2e;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: var(--primary);
            width: 18px;
            text-align: center;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.875rem;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(107, 71, 181, 0.1);
        }

        .form-group input:disabled {
            background: var(--light-bg);
            color: #999;
            cursor: not-allowed;
        }

        .btn {
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(107, 71, 181, 0.3);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #666;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        .logout-btn {
            padding: 0.875rem 1.25rem;
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: auto;
        }

        .logout-btn:hover {
            background: rgba(239, 68, 68, 0.2);
        }

        .sidebar-footer {
            display: flex;
            flex-direction: column;
            margin-top: auto;
        }

        .menu-group {
            margin-bottom: 1.5rem;
        }

        .menu-group h3 {
            font-size: 0.85rem;
            text-transform: uppercase;
            color: #999;
            margin-bottom: 0.75rem;
            letter-spacing: 1px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .users-grid {
                grid-template-columns: 1fr;
            }

            .modal-content {
                max-width: 100%;
                margin: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> Admin Panel</h2>
            </div>
            <nav class="sidebar-menu">
                <a href="../index.php" class="menu-item">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <div class="menu-group">
                    <h3>Academic</h3>
                    <a href="../academic/papers/index.php" class="menu-item">
                        <i class="fas fa-file"></i> Papers
                    </a>
                    <a href="../academic/quizzes/index.php" class="menu-item">
                        <i class="fas fa-quiz"></i> Quizzes
                    </a>
                </div>
                <div class="menu-group">
                    <h3>Management</h3>
                    <a href="./index.php" class="menu-item active">
                        <i class="fas fa-users"></i> Users
                    </a>
                </div>
            </nav>
            <div class="sidebar-footer">
                <a href="../../api/auth/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </aside>

        <main class="main-content">
            <header class="top-bar">
                <h1><i class="fas fa-users-cog"></i> Manage Users</h1>
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="openModal('create-user-modal')">
                        <i class="fas fa-plus"></i> Create User
                    </button>
                </div>
            </header>

            <section class="content-section">
                <div class="search-bar">
                    <input type="text" id="search-users" class="search-input" placeholder="Search users by name or email...">
                </div>

                <div class="users-grid" id="users-grid">
                    <?php foreach ($users as $user): ?>
                    <div class="user-card" data-user-id="<?php echo $user['id']; ?>" data-name="<?php echo strtolower(htmlspecialchars($user['first_name'] . ' ' . $user['last_name'])); ?>" data-email="<?php echo strtolower(htmlspecialchars($user['email'])); ?>" data-user='<?php echo json_encode($user); ?>'>
                        <div class="user-header">
                            <div class="user-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="user-info">
                                <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                                <p><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                        </div>

                        <div class="user-meta">
                            <div class="meta-item">
                                <span class="meta-label">Role</span>
                                <span class="role-badge role-<?php echo strtolower($user['role']); ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Status</span>
                                <span class="status-badge status-<?php echo strtolower($user['status']); ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="user-footer">
                            <small>Joined <?php echo date('M d, Y', strtotime($user['created_at'])); ?></small>
                        </div>

                        <div class="user-actions">
                            <button class="action-btn edit" onclick="editUser(<?php echo $user['id']; ?>)" title="Edit user">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="action-btn delete" onclick="deleteUser(<?php echo $user['id']; ?>)" title="Delete user">
                                <i class="fas fa-trash-alt"></i> Delete
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </main>
    </div>

    <!-- Edit User Modal -->
    <div class="modal" id="user-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Edit User</h2>
                <button class="modal-close" onclick="closeUserModal()">&times;</button>
            </div>
            <form id="user-form">
                <div class="form-group">
                    <label for="user-first-name">
                        <i class="fas fa-user"></i> First Name
                    </label>
                    <input type="text" id="user-first-name" disabled>
                </div>
                <div class="form-group">
                    <label for="user-last-name">
                        <i class="fas fa-user"></i> Last Name
                    </label>
                    <input type="text" id="user-last-name" disabled>
                </div>
                <div class="form-group">
                    <label for="user-email">
                        <i class="fas fa-envelope"></i> Email
                    </label>
                    <input type="email" id="user-email" disabled>
                </div>
                <div class="form-group">
                    <label for="user-role">
                        <i class="fas fa-briefcase"></i> Role
                    </label>
                    <select id="user-role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                        <option value="moderator">Moderator</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="user-status">
                        <i class="fas fa-circle"></i> Status
                    </label>
                    <select id="user-status" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                        <option value="banned">Banned</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeUserModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentUserId = null;

        function closeUserModal() {
            document.getElementById('user-modal').classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        document.getElementById('user-modal').addEventListener('click', (e) => {
            if (e.target.id === 'user-modal') {
                closeUserModal();
            }
        });

        document.getElementById('user-form').addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData();
            formData.append('id', currentUserId);
            formData.append('role', document.getElementById('user-role').value);
            formData.append('status', document.getElementById('user-status').value);

            try {
                const response = await fetch('../../api/auth/admin-update-user.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    alert('User updated successfully!');
                    closeUserModal();
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to update user'));
                }
            } catch (error) {
                alert('Connection error: ' + error.message);
            }
        });

        function editUser(id) {
            const users = <?php echo json_encode($users); ?>;
            const user = users.find(u => u.id == id);
            if (user) {
                currentUserId = id;
                document.getElementById('user-first-name').value = user.first_name;
                document.getElementById('user-last-name').value = user.last_name;
                document.getElementById('user-email').value = user.email;
                document.getElementById('user-role').value = user.role;
                document.getElementById('user-status').value = user.status;
                document.getElementById('user-modal').classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }

        function deleteUser(id) {
            if (confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                fetch('../../api/auth/admin-delete-user.php', {
                    method: 'POST',
                    body: new URLSearchParams({ id })
                }).then(r => r.json()).then(data => {
                    if (data.success) {
                        alert('User deleted successfully!');
                        const card = document.querySelector(`[data-user-id="${id}"]`);
                        if (card) card.remove();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to delete'));
                    }
                }).catch(e => alert('Error: ' + e.message));
            }
        }

        // Search users
        document.getElementById('search-users').addEventListener('keyup', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('.user-card');
            
            cards.forEach(card => {
                const name = card.dataset.name;
                const email = card.dataset.email;
                const matches = name.includes(searchTerm) || email.includes(searchTerm);
                card.style.display = matches ? '' : 'none';
            });
        });
    </script>

    <!-- Modal Containers -->
    <div id="create-user-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New User</h3>
                <span class="modal-close" onclick="closeModal('create-user-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="create-user-form" onsubmit="createUser(event)">
                    <div class="form-group">
                        <label for="user-first-name">First Name</label>
                        <input type="text" id="user-first-name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="user-last-name">Last Name</label>
                        <input type="text" id="user-last-name" name="last_name" required>
                    </div>
                    <div class="form-group">
                        <label for="user-email">Email</label>
                        <input type="email" id="user-email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="user-password">Password</label>
                        <input type="password" id="user-password" name="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="user-role">Role</label>
                        <select id="user-role" name="role" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('create-user-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="edit-user-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit User</h3>
                <span class="modal-close" onclick="closeModal('edit-user-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="edit-user-form" onsubmit="updateUser(event)">
                    <input type="hidden" id="edit-user-id" name="user_id">
                    <div class="form-group">
                        <label for="edit-user-first-name">First Name</label>
                        <input type="text" id="edit-user-first-name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-user-last-name">Last Name</label>
                        <input type="text" id="edit-user-last-name" name="last_name" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-user-email">Email</label>
                        <input type="email" id="edit-user-email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-user-role">Role</label>
                        <select id="edit-user-role" name="role" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-user-status">Status</label>
                        <select id="edit-user-status" name="status" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('edit-user-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../../assets/js/dashboard.js"></script>
    <script src="../../assets/js/quizzes.js"></script>
    <script src="../../assets/js/forum.js"></script>
    <script src="../../assets/js/messages.js"></script>
    <script src="../../assets/js/papers.js"></script>
    <script>
        // Admin user management functions
        async function createUser(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Creating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../api/auth/register.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('User created successfully!', 'success');
                    closeModal('create-user-modal');
                    event.target.reset();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to create user', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while creating the user', 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        function editUser(userId) {
            // Find user data and populate edit modal
            const userCard = document.querySelector(`[data-user-id="${userId}"]`);
            if (userCard) {
                const userData = JSON.parse(userCard.dataset.user);
                document.getElementById('edit-user-id').value = userData.id;
                document.getElementById('edit-user-first-name').value = userData.first_name;
                document.getElementById('edit-user-last-name').value = userData.last_name;
                document.getElementById('edit-user-email').value = userData.email;
                document.getElementById('edit-user-role').value = userData.role;
                document.getElementById('edit-user-status').value = userData.status;
                openModal('edit-user-modal');
            }
        }

        async function updateUser(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Updating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../api/auth/admin-update-user.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('User updated successfully!', 'success');
                    closeModal('edit-user-modal');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to update user', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while updating the user', 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        async function deleteUser(userId) {
            if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
                return;
            }
            
            try {
                const response = await fetch('../../api/auth/admin-delete-user.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ user_id: userId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('User deleted successfully!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(result.message || 'Failed to delete user', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while deleting the user', 'error');
            }
        }
    </script>
</body>
</html>
