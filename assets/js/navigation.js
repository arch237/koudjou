/**
 * Navigation JavaScript
 * Handles navigation-specific functionality
 */

// ============================================
// SIDEBAR NAVIGATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    initializeSidebar();
    initializeBreadcrumbs();
    initializeBackToTop();
});

function initializeSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const menuItems = document.querySelectorAll('.nav-item');
    
    if (!sidebar) return;
    
    // Handle active menu items
    menuItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Don't prevent default if it's a real link
            if (this.tagName === 'A' && this.getAttribute('href') !== '#') {
                return;
            }
            
            e.preventDefault();
            
            menuItems.forEach(i => i.classList.remove('active'));
            this.classList.add('active');
            
            // Handle submenu if exists
            const submenu = this.nextElementSibling;
            if (submenu && submenu.classList.contains('submenu')) {
                submenu.classList.toggle('show');
            }
        });
    });
    
    // Handle mobile sidebar toggle
    const menuToggle = document.querySelector('.sidebar-toggle');
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            document.body.classList.toggle('sidebar-open');
        });
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !menuToggle?.contains(e.target)) {
                sidebar.classList.remove('active');
                document.body.classList.remove('sidebar-open');
            }
        }
    });
    
    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('active');
            document.body.classList.remove('sidebar-open');
        }
    });
}

// ============================================
// BREADCRUMBS
// ============================================

function initializeBreadcrumbs() {
    const breadcrumbs = document.querySelector('.breadcrumbs');
    
    if (!breadcrumbs) return;
    
    // Generate breadcrumbs based on URL
    const path = window.location.pathname;
    const parts = path.split('/').filter(p => p);
    const breadcrumbList = [];
    
    let currentPath = '';
    parts.forEach((part, index) => {
        currentPath += '/' + part;
        const name = part.replace('.php', '').replace(/-/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        
        if (index === parts.length - 1) {
            breadcrumbList.push(`<span class="breadcrumb-current">${name}</span>`);
        } else {
            breadcrumbList.push(`<a href="${currentPath}" class="breadcrumb-link">${name}</a>`);
        }
    });
    
    breadcrumbs.innerHTML = breadcrumbList.join(' <span class="breadcrumb-separator">›</span> ');
}

// ============================================
// BACK TO TOP BUTTON
// ============================================

function initializeBackToTop() {
    const backToTopBtn = document.createElement('button');
    backToTopBtn.className = 'back-to-top';
    backToTopBtn.innerHTML = '↑';
    backToTopBtn.setAttribute('aria-label', 'Back to top');
    backToTopBtn.style.cssText = `
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: var(--gradient-primary);
        color: white;
        border: none;
        cursor: pointer;
        font-size: 24px;
        display: none;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 99;
        transition: all 0.3s ease;
    `;
    
    document.body.appendChild(backToTopBtn);
    
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            backToTopBtn.style.display = 'flex';
        } else {
            backToTopBtn.style.display = 'none';
        }
    });
    
    backToTopBtn.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    
    // Add hover effect
    backToTopBtn.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-5px)';
        this.style.boxShadow = '0 6px 16px rgba(0,0,0,0.2)';
    });
    
    backToTopBtn.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
        this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    });
}

// ============================================
// SCROLL PROGRESS INDICATOR
// ============================================

function initializeScrollProgress() {
    const progressBar = document.createElement('div');
    progressBar.className = 'scroll-progress';
    progressBar.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 0%;
        height: 3px;
        background: var(--gradient-primary);
        z-index: 9999;
        transition: width 0.1s ease;
    `;
    
    document.body.appendChild(progressBar);
    
    window.addEventListener('scroll', function() {
        const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
        const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const scrolled = (winScroll / height) * 100;
        progressBar.style.width = scrolled + '%';
    });
}

// Initialize scroll progress on pages with long content
if (document.body.scrollHeight > window.innerHeight * 2) {
    initializeScrollProgress();
}