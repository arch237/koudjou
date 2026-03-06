// ============================================
// PROFILE PAGE JAVASCRIPT
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    initializeProfileForm();
    initializeAvatarUpload();
    initializeSettings();
    initializePasswordForm();
});

function initializeProfileForm() {
    const profileForm = document.querySelector('.profile-form');
    
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Send update to server
            fetch('update-profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Profile updated successfully', 'success');
                } else {
                    showNotification('Error updating profile', 'error');
                }
            })
            .catch(error => console.error('Error:', error));
        });
    }
}

function initializeAvatarUpload() {
    const editAvatarBtn = document.querySelector('.edit-avatar-btn');
    
    if (editAvatarBtn) {
        editAvatarBtn.addEventListener('click', function() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.addEventListener('change', function() {
                if (this.files[0]) {
                    uploadAvatar(this.files[0]);
                }
            });
            input.click();
        });
    }
}

function uploadAvatar(file) {
    const formData = new FormData();
    formData.append('avatar', file);
    
    fetch('upload-avatar.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.querySelector('.profile-avatar img').src = data.url;
            showNotification('Avatar updated successfully', 'success');
        }
    })
    .catch(error => console.error('Error:', error));
}

function initializeSettings() {
    const toggleBtns = document.querySelectorAll('.toggle-btn');
    
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            this.classList.toggle('active');
            this.textContent = this.classList.contains('active') ? 'Enabled' : 'Disabled';
        });
    });
}

function initializePasswordForm() {
    const passwordForm = document.querySelector('.password-form');
    
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const newPass = document.getElementById('new-pass').value;
            const confirmPass = document.getElementById('confirm-pass').value;
            
            if (newPass !== confirmPass) {
                showNotification('Passwords do not match', 'error');
                return;
            }
            
            const formData = new FormData(this);
            
            fetch('update-password.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Password updated successfully', 'success');
                    this.reset();
                } else {
                    showNotification(data.message || 'Error updating password', 'error');
                }
            })
            .catch(error => console.error('Error:', error));
        });
    }
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        background: ${type === 'success' ? '#10B981' : '#EF4444'};
        color: white;
        border-radius: 0.5rem;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 1000;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}
