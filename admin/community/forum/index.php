<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../../../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum - Admin Dashboard</title>
    <link rel="stylesheet" href="../../../assets/css/dashboard-header.css">
    <link rel="stylesheet" href="../../../assets/css/dashboard-navbar.css">
    <link rel="stylesheet" href="../../../assets/css/dashboard-sidebar.css">
    <link rel="stylesheet" href="../../../assets/css/modals-components.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../../assets/css/animations-enhanced.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fa fa-comments"></i> Forum</h2>
            </div>
            <nav class="sidebar-menu">
                <a href="../../index.php" class="menu-item">Dashboard</a>
                <a href="../../users/index.php" class="menu-item">Users</a>
                <a href="../../academic/papers/index.php" class="menu-item">Papers</a>
                <a href="../../academic/quizzes/index.php" class="menu-item">Quizzes</a>
                <a href="../forum/index.php" class="menu-item active">Forum</a>
            </nav>
        </aside>
        <main style="margin-left:280px;padding:2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <div>
                    <h1><i class="fas fa-comments"></i> Forum Management</h1>
                    <p>Manage forum discussions and community interactions</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('create-discussion-modal')">
                    <i class="fas fa-plus"></i> Create Discussion
                </button>
            </div>

            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div class="stat-card">
                    <i class="fas fa-comments"></i>
                    <div>
                        <h3 id="total-discussions">0</h3>
                        <p>Total Discussions</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-reply"></i>
                    <div>
                        <h3 id="total-replies">0</h3>
                        <p>Total Replies</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div>
                        <h3 id="active-users">0</h3>
                        <p>Active Users</p>
                    </div>
                </div>
            </div>

            <div class="content-section">
                <div class="search-bar" style="margin-bottom: 1rem;">
                    <input type="text" id="search-discussions" class="search-input" placeholder="Search discussions...">
                </div>

                <div id="discussions-container">
                    <div class="text-center" style="padding: 3rem;">
                        <i class="fas fa-comments fa-3x" style="color: #ccc; margin-bottom: 1rem;"></i>
                        <h3>No discussions found</h3>
                        <p>Create the first discussion to get started</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Containers -->
    <div id="create-discussion-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Discussion</h3>
                <span class="modal-close" onclick="closeModal('create-discussion-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="create-discussion-form" onsubmit="createDiscussion(event)">
                    <div class="form-group">
                        <label for="discussion-title">Title</label>
                        <input type="text" id="discussion-title" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="discussion-category">Category</label>
                        <select id="discussion-category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="general">General</option>
                            <option value="academic">Academic</option>
                            <option value="technical">Technical</option>
                            <option value="help">Help & Support</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="discussion-content">Content</label>
                        <textarea id="discussion-content" name="content" rows="6" required></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('create-discussion-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Discussion</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../../../assets/js/dashboard.js"></script>
    <script src="../../../assets/js/quizzes.js"></script>
    <script src="../../../assets/js/forum.js"></script>
    <script src="../../../assets/js/messages.js"></script>
    <script src="../../../assets/js/papers.js"></script>
    <script>
        // Load forum statistics and discussions on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadForumStats();
            loadDiscussions();
            
            // Search functionality
            document.getElementById('search-discussions').addEventListener('input', function() {
                filterDiscussions(this.value);
            });
        });

        async function loadForumStats() {
            try {
                const response = await fetch('../../../api/forum/stats.php');
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('total-discussions').textContent = data.total_discussions || 0;
                    document.getElementById('total-replies').textContent = data.total_replies || 0;
                    document.getElementById('active-users').textContent = data.active_users || 0;
                }
            } catch (error) {
                console.error('Error loading forum stats:', error);
            }
        }

        async function loadDiscussions() {
            try {
                const response = await fetch('../../../api/forum/index.php');
                const data = await response.json();
                
                if (data.success && data.discussions) {
                    displayDiscussions(data.discussions);
                }
            } catch (error) {
                console.error('Error loading discussions:', error);
            }
        }

        function displayDiscussions(discussions) {
            const container = document.getElementById('discussions-container');
            
            if (discussions.length === 0) {
                container.innerHTML = `
                    <div class="text-center" style="padding: 3rem;">
                        <i class="fas fa-comments fa-3x" style="color: #ccc; margin-bottom: 1rem;"></i>
                        <h3>No discussions found</h3>
                        <p>Create the first discussion to get started</p>
                    </div>
                `;
                return;
            }

            const discussionsHtml = discussions.map(discussion => `
                <div class="discussion-card" data-discussion-id="${discussion.id}" style="border: 1px solid #e0e0e0; border-radius: 10px; padding: 1.5rem; margin-bottom: 1rem; background: white;">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <div>
                            <h3 style="margin: 0 0 0.5rem 0; color: #333;">${discussion.title}</h3>
                            <div style="display: flex; gap: 1rem; font-size: 0.9rem; color: #666;">
                                <span><i class="fas fa-user"></i> ${discussion.author_name}</span>
                                <span><i class="fas fa-calendar"></i> ${new Date(discussion.created_at).toLocaleDateString()}</span>
                                <span><i class="fas fa-tag"></i> ${discussion.category}</span>
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <button class="btn btn-secondary btn-sm" onclick="viewDiscussion(${discussion.id})">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button class="btn btn-primary btn-sm" onclick="editDiscussion(${discussion.id})">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteDiscussion(${discussion.id})">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                    <p style="color: #555; margin: 0; line-height: 1.5;">${discussion.content.substring(0, 200)}${discussion.content.length > 200 ? '...' : ''}</p>
                    <div style="margin-top: 1rem; display: flex; gap: 1rem; font-size: 0.9rem; color: #666;">
                        <span><i class="fas fa-reply"></i> ${discussion.reply_count || 0} replies</span>
                        <span><i class="fas fa-thumbs-up"></i> ${discussion.likes || 0} likes</span>
                    </div>
                </div>
            `).join('');
            
            container.innerHTML = discussionsHtml;
        }

        function filterDiscussions(searchTerm) {
            const cards = document.querySelectorAll('.discussion-card');
            const term = searchTerm.toLowerCase();
            
            cards.forEach(card => {
                const title = card.querySelector('h3').textContent.toLowerCase();
                const content = card.querySelector('p').textContent.toLowerCase();
                const visible = title.includes(term) || content.includes(term);
                card.style.display = visible ? 'block' : 'none';
            });
        }

        async function createDiscussion(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Creating...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../../api/forum/create.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Discussion created successfully!', 'success');
                    closeModal('create-discussion-modal');
                    event.target.reset();
                    loadDiscussions();
                    loadForumStats();
                } else {
                    showToast(result.message || 'Failed to create discussion', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while creating the discussion', 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        function viewDiscussion(discussionId) {
            window.location.href = `../../../user/forum.php?action=view&id=${discussionId}`;
        }

        function editDiscussion(discussionId) {
            // This would open an edit modal - for now, redirect to user forum
            window.location.href = `../../../user/forum.php?action=edit&id=${discussionId}`;
        }

        async function deleteDiscussion(discussionId) {
            if (!confirm('Are you sure you want to delete this discussion? This action cannot be undone.')) {
                return;
            }
            
            try {
                const response = await fetch('../../../api/forum/delete.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ discussion_id: discussionId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Discussion deleted successfully!', 'success');
                    loadDiscussions();
                    loadForumStats();
                } else {
                    showToast(result.message || 'Failed to delete discussion', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while deleting the discussion', 'error');
            }
        }
    </script>
</body>
</html>
