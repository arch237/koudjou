/* ======================================
   FORUM FUNCTIONALITY
   ====================================== */

// Create new discussion
function createDiscussion(event) {
    if (event) event.preventDefault();

    const title = document.getElementById('discussion-title').value.trim();
    const content = document.getElementById('discussion-content').value.trim();
    const category = document.getElementById('discussion-category').value;

    if (!title || !content || !category) {
        showToast('Please fill in all required fields', 'error');
        return;
    }

    const payload = {
        title: title,
        content: content,
        category: category
    };

    fetch('../api/forum/create.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Discussion created successfully!', 'success');
            closeModal('create-discussion-modal');
            setTimeout(() => {
                window.location.href = `discussion-details.php?id=${data.discussion_id}`;
            }, 1500);
        } else {
            showToast(data.message || 'Error creating discussion', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error creating discussion', 'error');
    });
}

// Open create discussion modal
function openCreateDiscussionModal() {
    openModal('create-discussion-modal');
}

// Reply to discussion
function replyToDiscussion(discussionId) {
    const textarea = document.getElementById('reply-content');
    const content = textarea.value.trim();

    if (!content) {
        showToast('Please enter a reply', 'error');
        return;
    }

    const payload = {
        discussion_id: discussionId,
        content: content
    };

    fetch('../api/forum/index.php?action=create-reply', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Reply posted successfully!', 'success');
            textarea.value = '';
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Error posting reply', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error posting reply', 'error');
    });
}

// Like discussion
function likeDiscussion(discussionId) {
    fetch('../api/forum/index.php?action=like', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ discussion_id: discussionId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const btn = document.querySelector(`[data-discussion-id="${discussionId}"] .like-btn`);
            if (btn) {
                btn.classList.toggle('liked');
                const count = btn.querySelector('.like-count');
                count.textContent = data.like_count || 0;
            }
        }
    })
    .catch(error => console.error('Error:', error));
}

// View discussion
function viewDiscussion(discussionId) {
    window.location.href = `discussion-details.php?id=${discussionId}`;
}

// Filter discussions by category
function filterByCategory(category) {
    const url = new URL(window.location);
    if (category && category !== 'all') {
        url.searchParams.set('category', category);
    } else {
        url.searchParams.delete('category');
    }
    window.location.href = url.toString();
}

// Search forum
function searchForum(query) {
    const url = new URL(window.location);
    if (query) {
        url.searchParams.set('search', query);
    } else {
        url.searchParams.delete('search');
    }
    window.location.href = url.toString();
}

document.addEventListener('DOMContentLoaded', function() {
    initializeSearch();
    initializeSort();
    initializeTopicFilter();
    initializeDiscussions();
});

function initializeSearch() {
    const searchBtn = document.querySelector('.search-btn');
    const searchInput = document.querySelector('.search-input');
    
    if (searchBtn) {
        searchBtn.addEventListener('click', function() {
            searchDiscussions(searchInput.value);
        });
    }
    
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                searchDiscussions(this.value);
            }
        });
    }
}

function searchDiscussions(query) {
    searchForum(query);
}

function initializeSort() {
    const sortBtns = document.querySelectorAll('.sort-btn');
    
    sortBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            sortBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            const sortBy = this.textContent.trim().toLowerCase();
            sortDiscussions(sortBy);
        });
    });
}

function sortDiscussions(sortBy) {
    console.log('Sorting discussions by:', sortBy);
}

function initializeTopicFilter() {
    const topicChips = document.querySelectorAll('.topic-chip');
    
    topicChips.forEach(chip => {
        chip.addEventListener('click', function() {
            topicChips.forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            
            const topic = this.textContent.trim();
            filterByTopic(topic);
        });
    });
}

function filterByTopic(topic) {
    console.log('Filtering by topic:', topic);
}

function initializeDiscussions() {
    const discussionItems = document.querySelectorAll('.discussion-item');
    
    discussionItems.forEach((item, index) => {
        item.style.animation = 'fadeIn 0.6s ease forwards';
        item.style.animationDelay = (index * 0.05) + 's';
        
        item.addEventListener('click', function() {
            const discussionTitle = this.querySelector('.discussion-title').textContent;
            goToDiscussion(discussionTitle);
        });
    });
}

function goToDiscussion(title) {
    console.log('Opening discussion:', title);
    window.location.href = `discussion.php?id=${encodeURIComponent(title)}`;
}

window.addEventListener('load', function() {
    const topHeader = document.querySelector('.top-header');
    
    if (topHeader) {
        const btn = topHeader.querySelector('.btn-primary');
        if (btn) {
            btn.addEventListener('click', function() {
                createNewDiscussion();
            });
        }
    }
});

function createNewDiscussion() {
    openCreateDiscussionModal();
}
