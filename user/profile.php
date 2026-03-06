<?php
// Enhanced Profile Page with Messaging and Real-Time Features
require_once __DIR__ . '/../config/translations.php';

$page_title = __('profile');
$active_menu = 'profile';

function render_page_content() {
    global $user_id, $user_name, $user_email;

    // Get user profile data
    $user_profile = getRow(
        "SELECT * FROM users WHERE id = ?",
        [$user_id],
        'i'
    );

    // Get user's papers count
    $papers_count = getRow(
        "SELECT COUNT(*) as count FROM papers WHERE user_id = ? AND deleted_at IS NULL",
        [$user_id],
        'i'
    )['count'] ?? 0;

    // Get user's quiz attempts
    $quiz_stats = getRow(
        "SELECT COUNT(*) as total_attempts, AVG(percentage) as avg_score, MAX(percentage) as best_score
         FROM quiz_attempts WHERE user_id = ? AND completed_at IS NOT NULL",
        [$user_id],
        'i'
    );

    // Get recent conversations
    $conversations = getRows(
        "SELECT c.id, c.updated_at,
                GROUP_CONCAT(DISTINCT u.first_name, ' ', u.last_name SEPARATOR ', ') as participants,
                COUNT(cm.id) as message_count,
                MAX(cm.created_at) as last_message_time,
                (SELECT content FROM chat_messages WHERE conversation_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message
         FROM conversations c
         JOIN conversation_participants cp ON c.id = cp.conversation_id
         JOIN users u ON cp.user_id = u.id AND u.id != ?
         LEFT JOIN chat_messages cm ON c.id = cm.conversation_id
         WHERE cp.user_id = ?
         GROUP BY c.id
         ORDER BY c.updated_at DESC LIMIT 10",
        [$user_id, $user_id],
        'ii'
    );

    // Get online users for presence indicator
    $online_users = getRows(
        "SELECT u.id, u.first_name, u.last_name, u.profile_picture, up.status, up.last_seen
         FROM users u
         LEFT JOIN user_presence up ON u.id = up.user_id
         WHERE u.id != ? AND (up.status = 'online' OR up.last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE))
         ORDER BY up.last_seen DESC LIMIT 20",
        [$user_id],
        'i'
    );
?>

    <div class="profile-container">
        <!-- Profile Header -->
        <section class="profile-header">
            <div class="profile-card">
                <div class="profile-avatar-section">
                    <div class="profile-avatar">
                        <img src="<?php echo $user_profile['profile_picture'] ? '../uploads/profile-pictures/' . $user_profile['profile_picture'] : 'https://via.placeholder.com/120x120?text=' . urlencode(substr($user_name, 0, 1)); ?>"
                             alt="Profile Picture" loading="lazy">
                             alt="Profile Picture" id="profile-avatar">
                        <button class="btn btn-outline btn-sm change-avatar-btn" onclick="document.getElementById('avatar-input').click()">
                            <i class="fas fa-camera"></i> <?php echo __('change_avatar'); ?>
                        </button>
                        <input type="file" id="avatar-input" accept="image/*" style="display: none;">
                    </div>
                    <div class="presence-indicator online">
                        <i class="fas fa-circle"></i> <?php echo __('online'); ?>
                    </div>
                </div>

                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($user_name); ?></h1>
                    <p class="profile-email"><?php echo htmlspecialchars($user_email); ?></p>
                    <p class="profile-bio"><?php echo htmlspecialchars($user_profile['bio'] ?? __('tell_about_yourself')); ?></p>

                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $papers_count; ?></span>
                            <span class="stat-label"><?php echo __('papers_published'); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $quiz_stats['total_attempts'] ?? 0; ?></span>
                            <span class="stat-label"><?php echo __('quiz_attempts'); ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $quiz_stats['avg_score'] ? round($quiz_stats['avg_score'], 1) : 0; ?>%</span>
                            <span class="stat-label"><?php echo __('avg_score'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="profile-content-grid">
            <!-- Profile Settings -->
            <section class="profile-settings">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-user-edit"></i> <?php echo __('edit_profile'); ?></h2>
                    </div>
                    <div class="card-body">
                        <form id="profile-form" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="first_name"><?php echo __('first_name'); ?></label>
                                <input type="text" id="first_name" name="first_name" class="form-control"
                                       value="<?php echo htmlspecialchars($user_profile['first_name'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="last_name"><?php echo __('last_name'); ?></label>
                                <input type="text" id="last_name" name="last_name" class="form-control"
                                       value="<?php echo htmlspecialchars($user_profile['last_name'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email"><?php echo __('email'); ?></label>
                                <input type="email" id="email" name="email" class="form-control"
                                       value="<?php echo htmlspecialchars($user_profile['email'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="phone"><?php echo __('phone'); ?></label>
                                <input type="tel" id="phone" name="phone" class="form-control"
                                       value="<?php echo htmlspecialchars($user_profile['phone'] ?? ''); ?>">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="country"><?php echo __('country'); ?></label>
                                    <input type="text" id="country" name="country" class="form-control"
                                           value="<?php echo htmlspecialchars($user_profile['country'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="city"><?php echo __('city'); ?></label>
                                    <input type="text" id="city" name="city" class="form-control"
                                           value="<?php echo htmlspecialchars($user_profile['city'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="expertise"><?php echo __('expertise'); ?></label>
                                <input type="text" id="expertise" name="expertise" class="form-control"
                                       value="<?php echo htmlspecialchars($user_profile['expertise'] ?? ''); ?>"
                                       placeholder="<?php echo __('machine_learning'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="bio"><?php echo __('bio'); ?></label>
                                <textarea id="bio" name="bio" class="form-control" rows="4"
                                          placeholder="<?php echo __('tell_about_yourself'); ?>"><?php echo htmlspecialchars($user_profile['bio'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary"><?php echo __('save_changes'); ?></button>
                                <button type="button" class="btn btn-secondary" onclick="resetForm()"><?php echo __('reset'); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            <!-- Messages Section -->
            <section class="messages-section">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-envelope"></i> <?php echo __('messages_title'); ?></h2>
                        <button class="btn btn-primary btn-sm" onclick="openNewMessageModal()">
                            <i class="fas fa-plus"></i> <?php echo __('new_message'); ?>
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="conversations-list" id="conversations-list">
                            <?php if (empty($conversations)): ?>
                                <div class="empty-state">
                                    <i class="fas fa-comments"></i>
                                    <h3><?php echo __('no_conversations'); ?></h3>
                                    <p><?php echo __('start_chatting'); ?></p>
                                    <button class="btn btn-primary" onclick="openNewMessageModal()"><?php echo __('start_chat_btn'); ?></button>
                                </div>
                            <?php else: ?>
                                <?php foreach ($conversations as $conv): ?>
                                    <div class="conversation-item" onclick="openConversation(<?php echo $conv['id']; ?>)">
                                        <div class="conversation-avatar">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div class="conversation-content">
                                            <h4><?php echo htmlspecialchars($conv['participants']); ?></h4>
                                            <p><?php echo htmlspecialchars(substr($conv['last_message'] ?? 'No messages yet', 0, 50)); ?>...</p>
                                            <span class="conversation-time"><?php echo date('M d, H:i', strtotime($conv['last_message_time'] ?? $conv['updated_at'])); ?></span>
                                        </div>
                                        <?php if ($conv['message_count'] > 0): ?>
                                            <div class="unread-badge"><?php echo $conv['message_count']; ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Online Users -->
            <section class="online-users">
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-circle"></i> <?php echo __('online_users'); ?></h2>
                    </div>
                    <div class="card-body">
                        <div class="online-users-list">
                            <?php foreach ($online_users as $user): ?>
                                <div class="online-user-item" onclick="startConversation(<?php echo $user['id']; ?>)">
                                    <div class="user-avatar-sm">
                                        <img src="<?php echo $user['profile_picture'] ? '../uploads/profile-pictures/' . $user['profile_picture'] : 'https://via.placeholder.com/32x32?text=' . urlencode(substr($user['first_name'], 0, 1)); ?>"
                                             alt="User Avatar" loading="lazy">
                                             alt="<?php echo htmlspecialchars($user['first_name']); ?>">
                                        <div class="presence-dot <?php echo $user['status'] ?? 'offline'; ?>"></div>
                                    </div>
                                    <div class="user-info">
                                        <span class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                                        <span class="user-status"><?php echo ucfirst($user['status'] ?? 'offline'); ?></span>
                                    </div>
                                    <button class="btn btn-outline btn-sm message-btn">
                                        <i class="fas fa-comment"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- New Message Modal -->
    <div id="new-message-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus"></i> <?php echo __('new_message'); ?></h2>
                <button class="close-btn" onclick="closeModal('new-message-modal')">&times;</button>
            </div>
            <div class="modal-body">
                <form id="new-message-form">
                    <div class="form-group">
                        <label for="recipient"><?php echo __('select_recipient'); ?></label>
                        <select id="recipient" name="recipient" class="form-control" required>
                            <option value=""><?php echo __('choose_user'); ?></option>
                            <?php
                            $all_users = getRows("SELECT id, first_name, last_name FROM users WHERE id != ? AND deleted_at IS NULL ORDER BY first_name", [$user_id], 'i');
                            foreach ($all_users as $u) {
                                echo '<option value="' . $u['id'] . '">' . htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="message"><?php echo __('message'); ?></label>
                        <textarea id="message" name="message" class="form-control" rows="4" placeholder="<?php echo __('type_message'); ?>" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('new-message-modal')"><?php echo __('cancel'); ?></button>
                        <button type="submit" class="btn btn-primary"><?php echo __('send_message'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Chat Modal -->
    <div id="chat-modal" class="modal">
        <div class="modal-content chat-modal">
            <div class="modal-header">
                <h2 id="chat-title"><i class="fas fa-comments"></i> <?php echo __('messages_title'); ?></h2>
                <button class="close-btn" onclick="closeModal('chat-modal')">&times;</button>
            </div>
            <div class="chat-container">
                <div class="chat-messages" id="chat-messages">
                    <!-- Messages will be loaded here -->
                </div>
                <div class="chat-input-area">
                    <form id="chat-form">
                        <div class="chat-input-group">
                            <input type="text" id="chat-message" class="form-control" placeholder="<?php echo __('type_message'); ?>" required>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentConversationId = null;
        let messageCheckInterval = null;

        // Profile form handling
        document.getElementById('profile-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            try {
                const response = await fetch('../api/profile/update.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('Profile updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error updating profile: ' + error.message);
            }
        });

        // Avatar upload handling
        document.getElementById('avatar-input').addEventListener('change', async function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('avatar', file);

            try {
                const response = await fetch('../api/profile/upload-avatar.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    document.getElementById('profile-avatar').src = result.avatar_url;
                    alert('Avatar updated successfully!');
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error uploading avatar: ' + error.message);
            }
        });

        // New message form handling
        document.getElementById('new-message-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            try {
                const response = await fetch('../api/messages/send.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    closeModal('new-message-modal');
                    this.reset();
                    loadConversations();
                    alert('Message sent successfully!');
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error sending message: ' + error.message);
            }
        });

        // Chat form handling
        document.getElementById('chat-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const message = document.getElementById('chat-message').value.trim();
            if (!message || !currentConversationId) return;

            try {
                const response = await fetch('../api/messages/send.php', {
                    method: 'POST',
                    body: JSON.stringify({
                        conversation_id: currentConversationId,
                        message: message
                    }),
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                const result = await response.json();

                if (result.success) {
                    document.getElementById('chat-message').value = '';
                    loadMessages(currentConversationId);
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error sending message: ' + error.message);
            }
        });

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
            if (messageCheckInterval) {
                clearInterval(messageCheckInterval);
                messageCheckInterval = null;
            }
        }

        function openNewMessageModal() {
            openModal('new-message-modal');
        }

        function startConversation(userId) {
            // Create or find conversation with this user
            fetch('../api/messages/create-conversation.php', {
                method: 'POST',
                body: JSON.stringify({ user_id: userId }),
                headers: { 'Content-Type': 'application/json' }
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    openConversation(result.conversation_id);
                }
            });
        }

        function openConversation(conversationId) {
            currentConversationId = conversationId;
            openModal('chat-modal');
            loadMessages(conversationId);

            // Start polling for new messages
            messageCheckInterval = setInterval(() => {
                loadMessages(conversationId, false);
            }, 3000);
        }

        function loadMessages(conversationId, scrollToBottom = true) {
            fetch(`../api/messages/get.php?conversation_id=${conversationId}`)
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const messagesContainer = document.getElementById('chat-messages');
                    messagesContainer.innerHTML = '';

                    result.messages.forEach(message => {
                        const messageDiv = document.createElement('div');
                        messageDiv.className = `chat-message ${message.sender_id == <?php echo $user_id; ?> ? 'own' : 'other'}`;
                        messageDiv.innerHTML = `
                            <div class="message-content">
                                <p>${message.content}</p>
                                <span class="message-time">${new Date(message.created_at).toLocaleTimeString()}</span>
                            </div>
                        `;
                        messagesContainer.appendChild(messageDiv);
                    });

                    if (scrollToBottom) {
                        messagesContainer.scrollTop = messagesContainer.scrollHeight;
                    }
                }
            });
        }

        function loadConversations() {
            fetch('../api/messages/conversations.php')
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const container = document.getElementById('conversations-list');
                    container.innerHTML = '';

                    if (result.conversations.length === 0) {
                        container.innerHTML = `
                            <div class="empty-state">
                                <i class="fas fa-comments"></i>
                                <h3><?php echo __('no_conversations'); ?></h3>
                                <p><?php echo __('start_chatting'); ?></p>
                                <button class="btn btn-primary" onclick="openNewMessageModal()"><?php echo __('start_chat_btn'); ?></button>
                            </div>
                        `;
                    } else {
                        result.conversations.forEach(conv => {
                            const convDiv = document.createElement('div');
                            convDiv.className = 'conversation-item';
                            convDiv.onclick = () => openConversation(conv.id);
                            convDiv.innerHTML = `
                                <div class="conversation-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="conversation-content">
                                    <h4>${conv.participants}</h4>
                                    <p>${(conv.last_message || 'No messages yet').substring(0, 50)}...</p>
                                    <span class="conversation-time">${new Date(conv.updated_at).toLocaleDateString()}</span>
                                </div>
                                ${conv.unread_count > 0 ? `<div class="unread-badge">${conv.unread_count}</div>` : ''}
                            `;
                            container.appendChild(convDiv);
                        });
                    }
                }
            });
        }

        function resetForm() {
            document.getElementById('profile-form').reset();
        }

        // Update presence status
        function updatePresence() {
            fetch('../api/presence/update.php', {
                method: 'POST',
                body: JSON.stringify({ status: 'online' }),
                headers: { 'Content-Type': 'application/json' }
            });
        }

        // Update presence on page load and periodically
        updatePresence();
        setInterval(updatePresence, 60000); // Update every minute

        // Load conversations on page load
        loadConversations();
    </script>
    <script src="../assets/js/messages.js"></script>
    <script src="../assets/js/papers.js"></script>

<?php
}

// Include the master template
include 'dashboard-template.php';
?>