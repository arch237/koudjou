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

// Get conversations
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
     ORDER BY c.updated_at DESC",
    [$user_id, $user_id],
    'ii'
);

// Get online users
$online_users = getRows(
    "SELECT u.id, u.first_name, u.last_name, u.profile_picture, up.status, up.last_seen
     FROM users u
     LEFT JOIN user_presence up ON u.id = up.user_id
     WHERE u.id != ? AND (up.status = 'online' OR up.last_seen > DATE_SUB(NOW(), INTERVAL 5 MINUTE))
     ORDER BY up.last_seen DESC LIMIT 20",
    [$user_id],
    'i'
);

$page_title = __('messages');
$active_menu = 'messages';

function render_page_content() {
    global $user_id, $conversations, $online_users;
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

        .messages-hero {
            background: var(--gradient-1);
            color: white;
            padding: 4rem 2rem;
            border-radius: 20px;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
        }

        .messages-hero::before {
            content: '';
            position: absolute;
            top: 0; right: -100px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            border-radius: 50%;
        }

        .messages-hero-content {
            position: relative;
            z-index: 2;
        }

        .messages-hero h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: white;
        }

        .messages-hero p {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 2rem;
        }

        .messages-actions {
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

        .messages-grid {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .conversations-section h2 {
            font-size: 1.8rem;
            color: var(--text-dark);
            margin-bottom: 1.5rem;
        }

        .conversations-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .conversation-item {
            background: white;
            border-radius: 15px;
            padding: 1.2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid var(--border);
            cursor: pointer;
            display: flex;
            gap: 1rem;
            align-items: flex-start;
        }

        html.dark-mode .conversation-item {
            background: #1a202c;
            border-color: #2d3748;
        }

        .conversation-item:hover {
            transform: translateX(8px);
            box-shadow: 0 20px 40px rgba(107,71,181,0.15);
        }

        .conversation-avatar {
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

        .conversation-info {
            flex-grow: 1;
            min-width: 0;
        }

        .conversation-name {
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.3rem;
        }

        .conversation-preview {
            color: var(--text-light);
            font-size: 0.9rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 0.3rem;
        }

        .conversation-time {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .unread-badge {
            background: var(--accent);
            color: white;
            font-weight: 700;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
        }

        .empty-conversations {
            background: white;
            border-radius: 15px;
            padding: 3rem 2rem;
            text-align: center;
            color: var(--text-light);
            border: 1px solid var(--border);
        }

        html.dark-mode .empty-conversations {
            background: #1a202c;
            border-color: #2d3748;
        }

        .empty-conversations i {
            font-size: 3rem;
            color: var(--primary);
            opacity: 0.3;
            margin-bottom: 1rem;
        }

        .online-users-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        html.dark-mode .online-users-section {
            background: #1a202c;
            border-color: #2d3748;
        }

        .online-users-section h3 {
            font-size: 1.1rem;
            color: var(--text-dark);
            margin: 0 0 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .online-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: var(--success);
            border-radius: 50%;
        }

        .online-users-list {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }

        .online-user {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem;
            border-radius: 10px;
            background: rgba(107,71,181,0.05);
            cursor: pointer;
            transition: all 0.3s;
        }

        html.dark-mode .online-user {
            background: rgba(107,71,181,0.15);
        }

        .online-user:hover {
            background: rgba(107,71,181,0.15);
            transform: translateX(4px);
        }

        .online-user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
            position: relative;
        }

        .online-user-avatar .status {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 12px;
            height: 12px;
            background: var(--success);
            border: 2px solid white;
            border-radius: 50%;
        }

        .online-user-name {
            font-size: 0.9rem;
            color: var(--text-dark);
            font-weight: 500;
            flex-grow: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .online-user-icon {
            color: var(--primary);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .online-user:hover .online-user-icon {
            opacity: 1;
        }

        .chat-section {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            height: 600px;
        }

        html.dark-mode .chat-section {
            background: #1a202c;
            border-color: #2d3748;
        }

        .chat-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-header h2 {
            margin: 0;
            color: var(--text-dark);
        }

        .chat-messages {
            flex-grow: 1;
            overflow-y: auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .no-chat-selected {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: var(--text-light);
        }

        .no-chat-selected i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .message {
            display: flex;
            margin-bottom: 1rem;
        }

        .message.sent {
            justify-content: flex-end;
        }

        .message.received {
            justify-content: flex-start;
        }

        .message-content {
            max-width: 70%;
            padding: 0.8rem 1rem;
            border-radius: 18px;
            position: relative;
        }

        .message.sent .message-content {
            background: var(--primary);
            color: white;
            border-bottom-right-radius: 4px;
        }

        .message.received .message-content {
            background: var(--light);
            color: var(--text-dark);
            border-bottom-left-radius: 4px;
        }

        html.dark-mode .message.received .message-content {
            background: #2d3748;
            color: var(--text-light);
        }

        .message-time {
            font-size: 0.7rem;
            opacity: 0.7;
            margin-top: 0.3rem;
        }

        .chat-input {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--border);
        }

        .chat-input .input-group {
            display: flex;
            gap: 0.5rem;
            align-items: flex-end;
        }

        .chat-input textarea {
            flex-grow: 1;
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 0.8rem 1rem;
            resize: none;
            min-height: 40px;
            max-height: 120px;
            font-family: inherit;
        }

        .chat-input textarea:focus {
            outline: none;
            border-color: var(--primary);
        }

        @media (max-width: 1024px) {
            .messages-grid {
                grid-template-columns: 1fr;
            }

            .online-users-section {
                position: static;
            }
        }

        @media (max-width: 768px) {
            .messages-hero {
                padding: 2rem;
            }

            .messages-hero h1 {
                font-size: 1.8rem;
            }

            .messages-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <div class="messages-hero">
        <div class="messages-hero-content">
            <h1><i class="fas fa-envelope"></i> <?php echo __('messages'); ?></h1>
            <p><?php echo __('stay_connected_friends'); ?></p>
            <div class="messages-actions">
                <a href="javascript:startNewChat()" class="btn btn-primary">
                    <i class="fas fa-plus"></i> <?php echo __('new_message'); ?>
                </a>
                <a href="#" class="btn btn-outline">
                    <i class="fas fa-archive"></i> <?php echo __('archive'); ?>
                </a>
            </div>
        </div>
    </div>

    <div class="messages-grid">
        <div class="conversations-section">
            <h2><?php echo __('conversations'); ?></h2>
            <?php if (!empty($conversations)): ?>
                <div class="conversations-list">
                    <?php foreach ($conversations as $conv): ?>
                        <div class="conversation-item" onclick="openConversation(<?php echo $conv['id']; ?>)">
                            <div class="conversation-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="conversation-info">
                                <div class="conversation-name"><?php echo htmlspecialchars($conv['participants']); ?></div>
                                <div class="conversation-preview"><?php echo htmlspecialchars(substr($conv['last_message'] ?? 'No messages yet', 0, 40)); ?></div>
                                <div class="conversation-time"><?php echo date('M d, H:i', strtotime($conv['updated_at'])); ?></div>
                            </div>
                            <?php if ($conv['message_count'] > 0): ?>
                                <div class="unread-badge"><?php echo $conv['message_count']; ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-conversations">
                    <i class="fas fa-comments"></i>
                    <h3><?php echo __('no_conversations'); ?></h3>
                    <p><?php echo __('start_chatting'); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <div class="chat-section">
            <div class="chat-header">
                <h2><?php echo __('chat'); ?></h2>
                <div id="chat-user-info" style="display: none;">
                    <span id="chat-user-name"></span>
                </div>
            </div>
            <div class="chat-messages" id="chat-messages">
                <div class="no-chat-selected">
                    <i class="fas fa-comments"></i>
                    <h3><?php echo __('select_conversation'); ?></h3>
                    <p><?php echo __('choose_user_to_start'); ?></p>
                </div>
            </div>
            <div class="chat-input" id="chat-input" style="display: none;">
                <form id="send-message-form" onsubmit="sendMessage(null); return false;">
                    <div class="input-group">
                        <textarea id="message-text" name="content" placeholder="<?php echo __('type_message'); ?>" required></textarea>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
            <h3>
                <span class="online-indicator"></span>
                <?php echo __('online_users'); ?>
            </h3>
            <?php if (!empty($online_users)): ?>
                <div class="online-users-list">
                    <?php foreach ($online_users as $user): ?>
                        <div class="online-user" onclick="startConversation(<?php echo $user['id']; ?>)">
                            <div class="online-user-avatar">
                                <i class="fas fa-user"></i>
                                <span class="status"></span>
                            </div>
                            <div class="online-user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                            <i class="fas fa-comment online-user-icon"></i>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-light);">
                    <?php echo __('no_online_users'); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function openConversation(id) {
            alert('Open conversation ' + id);
        }

        function startConversation(userId) {
            // Call the JavaScript function from messages.js
            if (typeof window.startConversation === 'function') {
                window.startConversation(userId);
            } else {
                alert('Start conversation with user ' + userId);
            }
        }

        function startNewChat() {
            openModal('send-message-modal');
        }
    </script>
    <script src="../assets/js/dashboard.js"></script>
    <script src="../assets/js/messages.js"></script>

    <!-- Send Message Modal -->
    <div id="send-message-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><?php echo __('send_message') ?? 'Send Message'; ?></h2>
                <button class="modal-close" onclick="closeModal('send-message-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="send-message-form" onsubmit="sendMessage(null)">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="recipient-user"><?php echo __('recipient') ?? 'Send to'; ?> *</label>
                        <select id="recipient-user" name="recipient_id" required>
                            <option value="">Select a user</option>
                            <?php 
                            // Get list of users
                            $users = getRows(
                                "SELECT id, CONCAT(first_name, ' ', last_name) as name FROM users WHERE id != ? AND deleted_at IS NULL LIMIT 20",
                                [$user_id],
                                'i'
                            );
                            foreach($users as $u): 
                            ?>
                                <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="message-text"><?php echo __('message') ?? 'Message'; ?> *</label>
                        <textarea id="message-text" name="content" required placeholder="Type your message..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('send-message-modal')">
                        <?php echo __('cancel') ?? 'Cancel'; ?>
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> <?php echo __('send') ?? 'Send'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Set current user ID for JavaScript
        window.currentUserId = <?php echo $user_id; ?>;
    </script>

<?php
}

include 'dashboard-template.php';
?>