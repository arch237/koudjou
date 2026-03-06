/* ======================================
   PAPERS FUNCTIONALITY
   ====================================== */

// Upload paper
function uploadPaper(event) {
    if (event) event.preventDefault();

    const formData = new FormData(document.getElementById('upload-paper-form'));
    
    // Validate required fields
    const title = formData.get('title');
    const file = formData.get('file');
    
    if (!title || !file) {
        showToast('Please fill in all required fields', 'error');
        return;
    }

    // Check file size (max 10MB)
    if (file.size > 10 * 1024 * 1024) {
        showToast('File size must be less than 10MB', 'error');
        return;
    }

    // Show loading state
    const submitBtn = document.querySelector('#upload-paper-form button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Uploading...';

    fetch('../api/papers/upload.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Paper uploaded successfully!', 'success');
            closeModal('upload-paper-modal');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Error uploading paper', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error uploading paper', 'error');
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    });
}

// Download paper
function downloadPaper(paperId) {
    const link = document.createElement('a');
    link.href = `../api/papers/download.php?id=${paperId}`;
    link.download = true;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    showToast('Download started', 'success');
}

// View paper
function viewPaper(paperId) {
    window.location.href = `papers.php?view=${paperId}`;
}

// Edit paper
function editPaper(paperId) {
    window.location.href = `edit-paper.php?id=${paperId}`;
}

// Delete paper
function deletePaper(paperId) {
    if (!confirm('Are you sure you want to delete this paper? This action cannot be undone.')) {
        return;
    }

    fetch(`../api/papers/delete.php?id=${paperId}`, {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Paper deleted successfully', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Error deleting paper', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error deleting paper', 'error');
    });
}

// Like paper
function likePaper(paperId) {
    fetch('../api/papers/index.php?action=like', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ paper_id: paperId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const btn = document.querySelector(`[data-paper-id="${paperId}"] .like-btn`);
            if (btn) {
                btn.classList.toggle('liked');
                const count = btn.querySelector('.like-count');
                count.textContent = data.like_count || 0;
            }
        }
    })
    .catch(error => console.error('Error:', error));
}

// Open upload modal
function openUploadModal() {
    openModal('upload-paper-modal');
}

// Filter papers by category
function filterByCategory(category) {
    const url = new URL(window.location);
    if (category && category !== 'all') {
        url.searchParams.set('category', category);
    } else {
        url.searchParams.delete('category');
    }
    window.location.href = url.toString();
}

// Filter papers by status
function filterByStatus(status) {
    const url = new URL(window.location);
    if (status && status !== 'all') {
        url.searchParams.set('status', status);
    } else {
        url.searchParams.delete('status');
    }
    window.location.href = url.toString();
}

// Search papers
function searchPapers(query) {
    const url = new URL(window.location);
    if (query) {
        url.searchParams.set('search', query);
    } else {
        url.searchParams.delete('search');
    }
    window.location.href = url.toString();
}

// Share paper
function sharePaper(paperId) {
    const url = `${window.location.origin}/user/papers.php?view=${paperId}`;
    
    // Copy to clipboard
    navigator.clipboard.writeText(url).then(() => {
        showToast('Link copied to clipboard!', 'success');
    }).catch(() => {
        // Fallback: show the URL in a prompt
        prompt('Share this link:', url);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    initializeSearchAndFilter();
    initializePaperCards();
    initializeActions();
});

function initializeSearchAndFilter() {
    const searchBtn = document.querySelector('.search-btn');
    const searchInput = document.querySelector('.search-input');
    const filterBtns = document.querySelectorAll('.filter-btn');
    
    if (searchBtn) {
        searchBtn.addEventListener('click', function() {
            const query = searchInput.value;
            searchPapers(query);
        });
    }
    
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                searchPapers(this.value);
            }
        });
    }
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            const filter = this.textContent.trim().toLowerCase();
            applyStatusFilter(filter);
        });
    });
}

function filterPapers(query) {
    searchPapers(query);
}

function applyStatusFilter(status) {
    filterByStatus(status);
}

function initializePaperCards() {
    const cards = document.querySelectorAll('.paper-card');
    
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.animation = 'slideUp 0.3s ease';
        });
    });
}

function initializeActions() {
    const actionBtns = document.querySelectorAll('.action-btn');
    
    actionBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            showActionMenu(this);
        });
    });
}

function showActionMenu(btn) {
    const menu = document.createElement('div');
    menu.className = 'action-menu';
    menu.innerHTML = `
        <button class="menu-item edit-item">Edit</button>
        <button class="menu-item view-item">View</button>
        <button class="menu-item delete-item">Delete</button>
    `;
    
    menu.style.cssText = `
        position: absolute;
        background: white;
        border-radius: 0.5rem;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 100;
    `;
    
    btn.appendChild(menu);
}

window.addEventListener('load', function() {
    const paperCards = document.querySelectorAll('.paper-card');
    
    paperCards.forEach((card, index) => {
        setTimeout(() => {
            card.style.animation = 'fadeIn 0.6s ease forwards';
        }, index * 50);
    });
});
