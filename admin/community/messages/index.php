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
    <title>Messages - Admin Dashboard</title>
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
                <h2><i class="fa fa-envelope-open-text"></i> Messages</h2>
            </div>
            <nav class="sidebar-menu">
                <a href="../../index.php" class="menu-item">Dashboard</a>
                <a href="../../users/index.php" class="menu-item">Users</a>
                <a href="../../academic/papers/index.php" class="menu-item">Papers</a>
                <a href="../../academic/quizzes/index.php" class="menu-item">Quizzes</a>
                <a href="../messages/index.php" class="menu-item active">Messages</a>
            </nav>
        </aside>
        <main style="margin-left:280px;padding:2rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <div>
                    <h1><i class="fas fa-envelope-open-text"></i> Message Management</h1>
                    <p>Monitor and manage user communications</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('send-message-modal')">
                    <i class="fas fa-paper-plane"></i> Send Message
                </button>
            </div>

            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div class="stat-card">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <h3 id="total-messages">0</h3>
                        <p>Total Messages</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div>
                        <h3 id="active-conversations">0</h3>
                        <p>Active Conversations</p>
                    </div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock"></i>
                    <div>
                        <h3 id="unread-messages">0</h3>
                        <p>Unread Messages</p>
                    </div>
                </div>
            </div>

            <div class="content-section">
                <div class="search-bar" style="margin-bottom: 1rem;">
                    <input type="text" id="search-messages" class="search-input" placeholder="Search messages or users...">
                </div>

                <div id="conversations-container">
                    <div class="text-center" style="padding: 3rem;">
                        <i class="fas fa-envelope fa-3x" style="color: #ccc; margin-bottom: 1rem;"></i>
                        <h3>No messages found</h3>
                        <p>Messages between users will appear here</p>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Containers -->
    <div id="send-message-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Send Message</h3>
                <span class="modal-close" onclick="closeModal('send-message-modal')">&times;</span>
            </div>
            <div class="modal-body">
                <form id="send-message-form" onsubmit="sendMessage(event)">
                    <div class="form-group">
                        <label for="recipient-select">Recipient</label>
                        <select id="recipient-select" name="recipient_id" required>
                            <option value="">Select a user...</option>
                            <!-- Users will be loaded dynamically -->
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="message-content">Message</label>
                        <textarea id="message-content" name="content" rows="4" required placeholder="Type your message..."></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('send-message-modal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Message</button>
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
        // Load message statistics and conversations on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadMessageStats();
            loadUsers();
            loadConversations();
            
            // Search functionality
            document.getElementById('search-messages').addEventListener('input', function() {
                filterConversations(this.value);
            });
        });

        async function loadMessageStats() {
            try {
                const response = await fetch('../../../api/messages/stats.php');
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('total-messages').textContent = data.total_messages || 0;
                    document.getElementById('active-conversations').textContent = data.active_conversations || 0;
                    document.getElementById('unread-messages').textContent = data.unread_messages || 0;
                }
            } catch (error) {
                console.error('Error loading message stats:', error);
            }
        }

        async function loadUsers() {
            try {
                const response = await fetch('../../../api/auth/users.php');
                const data = await response.json();
                
                if (data.success && data.users) {
                    const select = document.getElementById('recipient-select');
                    const options = data.users.map(user => 
                        `<option value="${user.id}">${user.first_name} ${user.last_name} (${user.email})</option>`
                    ).join('');
                    select.innerHTML = '<option value="">Select a user...</option>' + options;
                }
            } catch (error) {
                console.error('Error loading users:', error);
            }
        }

        async function loadConversations() {
            try {
                const response = await fetch('../../../api/messages/conversations.php');
                const data = await response.json();
                
                if (data.success && data.conversations) {
                    displayConversations(data.conversations);
                }
            } catch (error) {
                console.error('Error loading conversations:', error);
            }
        }

        function displayConversations(conversations) {
            const container = document.getElementById('conversations-container');
            
            if (conversations.length === 0) {
                container.innerHTML = `
                    <div class="text-center" style="padding: 3rem;">
                        <i class="fas fa-envelope fa-3x" style="color: #ccc; margin-bottom: 1rem;"></i>
                        <h3>No messages found</h3>
                        <p>Messages between users will appear here</p>
                    </div>
                `;
                return;
            }

            const conversationsHtml = conversations.map(conversation => `
                <div class="conversation-card" data-conversation-id="${conversation.id}" style="border: 1px solid #e0e0e0; border-radius: 10px; padding: 1.5rem; margin-bottom: 1rem; background: white;">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                        <div>
                            <h3 style="margin: 0 0 0.5rem 0; color: #333;">
                                Conversation with ${conversation.participant_name}
                                ${conversation.unread_count > 0 ? `<span style="background: #ef4444; color: white; padding: 0.2rem 0.5rem; border-radius: 10px; font-size: 0.8rem; margin-left: 0.5rem;">${conversation.unread_count} unread</span>` : ''}
                            </h3>
                            <div style="display: flex; gap: 1rem; font-size: 0.9rem; color: #666;">
                                <span><i class="fas fa-calendar"></i> Started ${new Date(conversation.started_at).toLocaleDateString()}</span>
                                <span><i class="fas fa-clock"></i> Last message ${new Date(conversation.last_message_at).toLocaleDateString()}</span>
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <button class="btn btn-secondary btn-sm" onclick="viewConversation(${conversation.id})">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteConversation(${conversation.id})">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                    <p style="color: #555; margin: 0; line-height: 1.5;">
                        <strong>Last message:</strong> ${conversation.last_message.substring(0, 150)}${conversation.last_message.length > 150 ? '...' : ''}
                    </p>
                    <div style="margin-top: 1rem; display: flex; gap: 1rem; font-size: 0.9rem; color: #666;">
                        <span><i class="fas fa-envelope"></i> ${conversation.message_count} messages</span>
                    </div>
                </div>
            `).join('');
            
            container.innerHTML = conversationsHtml;
        }

        function filterConversations(searchTerm) {
            const cards = document.querySelectorAll('.conversation-card');
            const term = searchTerm.toLowerCase();
            
            cards.forEach(card => {
                const participantName = card.querySelector('h3').textContent.toLowerCase();
                const lastMessage = card.querySelector('p').textContent.toLowerCase();
                const visible = participantName.includes(term) || lastMessage.includes(term);
                card.style.display = visible ? 'block' : 'none';
            });
        }

        async function sendMessage(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            const submitBtn = event.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            
            submitBtn.textContent = 'Sending...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../../../api/messages/send.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Message sent successfully!', 'success');
                    closeModal('send-message-modal');
                    event.target.reset();
                    loadConversations();
                    loadMessageStats();
                } else {
                    showToast(result.message || 'Failed to send message', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while sending the message', 'error');
            } finally {
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        function viewConversation(conversationId) {
            window.location.href = `../../../user/messages.php?conversation=${conversationId}`;
        }

        async function deleteConversation(conversationId) {
            if (!confirm('Are you sure you want to delete this conversation? This action cannot be undone.')) {
                return;
            }
            
            try {
                const response = await fetch('../../../api/messages/delete-conversation.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ conversation_id: conversationId })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast('Conversation deleted successfully!', 'success');
                    loadConversations();
                    loadMessageStats();
                } else {
                    showToast(result.message || 'Failed to delete conversation', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showToast('An error occurred while deleting the conversation', 'error');
            }
        }
    </script>
</body>
</html>
