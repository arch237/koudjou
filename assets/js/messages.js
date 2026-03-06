/* ======================================
   MESSAGES FUNCTIONALITY
   ====================================== */

// Send message
function sendMessage(recipientId = null) {
    const textarea = document.getElementById('message-text') || document.getElementById('message-input') || document.querySelector('.message-input textarea');
    const content = textarea.value.trim();

    if (!content) {
        showToast('Please enter a message', 'error');
        return;
    }

    // Use provided recipientId or get from selected recipient or form
    let targetRecipientId = recipientId || window.selectedRecipientId;

    // If still no recipient, try to get from the recipient-user select in modal
    if (!targetRecipientId) {
        const recipientSelect = document.getElementById('recipient-user');
        if (recipientSelect) {
            targetRecipientId = recipientSelect.value;
        }
    }

    if (!targetRecipientId) {
        showToast('Please select a recipient', 'error');
        return;
    }

    const payload = {
        recipient_id: targetRecipientId,
        content: content
    };

    fetch('../api/messages/send.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Message sent successfully!', 'success');
            textarea.value = '';
            // Add message to chat if we have the data
            if (data.message_data) {
                addMessageToChat(data.message_data);
            }
            scrollToBottom();
        } else {
            showToast(data.message || 'Error sending message', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error sending message', 'error');
    });
}

// Add message to chat interface
function addMessageToChat(message) {
    const messagesArea = document.querySelector('.messages-area') || document.querySelector('.chat-messages');
    if (!messagesArea) return;

    // Get current user ID (assuming it's stored somewhere or we can get it)
    const currentUserId = getCurrentUserId();

    const isSent = message.sender_id == currentUserId;
    const messageEl = document.createElement('div');
    messageEl.className = `message ${isSent ? 'sent' : 'received'}`;
    messageEl.innerHTML = `
        <div class="message-content">
            <p>${escapeHtml(message.content)}</p>
            <span class="message-time">${formatTime(new Date(message.created_at || new Date()))}</span>
        </div>
    `;

    messagesArea.appendChild(messageEl);
}

// Get current user ID (helper function)
function getCurrentUserId() {
    // This should be set when the page loads or stored in a global variable
    return window.currentUserId || 0;
}

// Start new conversation
function startConversation(userId) {
    if (!userId) {
        showToast('Please select a user', 'error');
        return;
    }

    // For now, just set the recipient and show the message input
    window.selectedRecipientId = userId;

    // Load user info and show chat interface
    fetch(`../api/auth/users.php?action=get-user&user_id=${userId}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.user) {
            loadConversationUI(data.user);
        } else {
            showToast(data.message || 'Error loading user', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error loading user', 'error');
    });
}

// Load conversation UI
function loadConversationUI(user) {
    const messagesArea = document.querySelector('.chat-messages');
    const chatInput = document.getElementById('chat-input');
    const chatUserInfo = document.getElementById('chat-user-info');
    const chatUserName = document.getElementById('chat-user-name');
    const noChatSelected = document.querySelector('.no-chat-selected');

    if (messagesArea && chatInput && chatUserInfo && chatUserName) {
        // Hide "no chat selected" message
        if (noChatSelected) {
            noChatSelected.style.display = 'none';
        }

        // Clear existing messages
        messagesArea.innerHTML = '';

        // Show chat input
        chatInput.style.display = 'block';

        // Set user info in header
        chatUserName.textContent = `Chat with ${user.first_name} ${user.last_name}`;
        chatUserInfo.style.display = 'block';

        // Load existing messages between current user and selected user
        loadMessages(user.id);
    }
}

// Load messages for a conversation
function loadMessages(recipientId) {
    fetch(`../api/messages/get.php?recipient_id=${recipientId}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.messages) {
            data.messages.forEach(msg => {
                addMessageToChat(msg);
            });
            scrollToBottom();
        }
    })
    .catch(error => {
        console.error('Error loading messages:', error);
    });
}
        scrollToBottom();
    }
}

// Open conversation
function openConversation(conversationId) {
    window.location.href = `messages.php?conv_id=${conversationId}`;
}

// Delete conversation
function deleteConversation(conversationId) {
    if (!confirm('Are you sure you want to delete this conversation?')) {
        return;
    }

    fetch(`../api/messages/index.php?action=delete&id=${conversationId}`, {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Conversation deleted', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Error deleting conversation', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error deleting conversation', 'error');
    });
}

// Mark messages as read
function markAsRead(conversationId) {
    fetch('../api/messages/index.php?action=mark-read', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ conversation_id: conversationId })
    })
    .then(response => response.json())
    .catch(error => console.error('Error:', error));
}

// Search conversations
function searchConversations(query) {
    const url = new URL(window.location);
    if (query) {
        url.searchParams.set('search', query);
    } else {
        url.searchParams.delete('search');
    }
    window.location.href = url.toString();
}

// Scroll to bottom of messages
function scrollToBottom() {
    const messagesArea = document.querySelector('.chat-messages');
    if (messagesArea) {
        messagesArea.scrollTop = messagesArea.scrollHeight;
    }
}

// Format time for message timestamps
function formatTime(date) {
    if (typeof date === 'string') {
        date = new Date(date);
    }
    return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

document.addEventListener('DOMContentLoaded', function() {
    initializeConversations();
    initializeSearch();
    initializeMessageInput();
    initializeScrollBehavior();
});

function initializeConversations() {
    const conversations = document.querySelectorAll('.conversation');
    
    conversations.forEach(conv => {
        conv.addEventListener('click', function() {
            conversations.forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            
            const convId = this.dataset.conversationId;
            if (convId) {
                markAsRead(convId);
                loadConversation(this);
            }
        });
    });
}

function loadConversation(element) {
    const name = element.querySelector('.conversation-name').textContent;
    console.log('Loading conversation with:', name);
    
    // Update chat header
    const header = document.querySelector('.chat-info h2');
    if (header) header.textContent = name;
    
    // Simulate loading messages
    const messagesArea = document.querySelector('.messages-area');
    if (messagesArea) {
        messagesArea.style.opacity = '0.5';
        
        setTimeout(() => {
            messagesArea.style.opacity = '1';
            scrollToBottom();
        }, 300);
    }
}

function initializeSearch() {
    const searchBtn = document.querySelector('.search-btn');
    const searchInput = document.querySelector('.search-input');
    
    if (searchBtn) {
        searchBtn.addEventListener('click', function() {
            searchConversations(searchInput.value);
        });
    }
    
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                searchConversations(this.value);
            }
        });
    }
}

function searchConversations(query) {
    console.log('Searching conversations:', query);
    
    const conversations = document.querySelectorAll('.conversation');
    
    conversations.forEach(conv => {
        const name = conv.querySelector('.conversation-name').textContent.toLowerCase();
        
        if (name.includes(query.toLowerCase())) {
            conv.style.display = 'block';
        } else {
            conv.style.display = 'none';
        }
    });
}

function initializeMessageInput() {
    const sendBtn = document.querySelector('.send-btn');
    const messageInput = document.querySelector('.message-input');
    
    if (sendBtn) {
        sendBtn.addEventListener('click', sendMessage);
    }
    
    if (messageInput) {
        messageInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter' && e.ctrlKey) {
                sendMessage();
            }
        });
    }
}

function sendMessage() {
    const messageInput = document.querySelector('.message-input');
    const message = messageInput.value.trim();
    
    if (!message) return;
    
    // Create new message element
    const messageGroup = document.querySelector('.message-group');
    const newMessage = document.createElement('div');
    newMessage.className = 'message sent';
    newMessage.innerHTML = `
        <div class="message-content">
            <p class="message-text">${escapeHtml(message)}</p>
            <span class="message-time">now</span>
        </div>
    `;
    
    messageGroup.appendChild(newMessage);
    
    // Clear input
    messageInput.value = '';
    
    // Scroll to bottom
    scrollToBottom();
    
    // Send to server
    fetch('send-message.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'message=' + encodeURIComponent(message)
    })
    .then(response => response.json())
    .then(data => {
        console.log('Message sent:', data);
    })
    .catch(error => console.error('Error:', error));
}

function initializeScrollBehavior() {
    scrollToBottom();
}

function scrollToBottom() {
    const messagesArea = document.querySelector('.messages-area');
    if (messagesArea) {
        messagesArea.scrollTop = messagesArea.scrollHeight;
    }
}

function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Initialize new message button
window.addEventListener('load', function() {
    const newMessageBtn = document.querySelector('.new-message-btn');
    
    if (newMessageBtn) {
        newMessageBtn.addEventListener('click', function() {
            openNewConversationModal();
        });
    }
});

function openNewConversationModal() {
    console.log('Opening new conversation modal');
    // Add modal logic
}

// Action buttons (call, video, info)
const actionBtns = document.querySelectorAll('.chat-actions .action-btn');

actionBtns.forEach(btn => {
    btn.addEventListener('click', function() {
        const action = this.textContent.trim();
        
        switch(action) {
            case '📞':
                console.log('Starting voice call');
                break;
            case '📹':
                console.log('Starting video call');
                break;
            case 'ℹ️':
                console.log('Showing conversation info');
                break;
        }
    });
});
