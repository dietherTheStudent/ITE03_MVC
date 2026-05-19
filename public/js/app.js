// Mark page as JS-enabled (so .reveal styles apply)
document.documentElement.classList.add('js');

// --- Toast notifications ---
function showToast(message) {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;

    const progress = document.createElement('div');
    progress.className = 'toast-progress';
    toast.appendChild(progress);
    container.appendChild(toast);

    // Force reflow so the width transition actually animates
    void progress.offsetWidth;
    progress.style.width = '0%';

    setTimeout(() => toast.remove(), 3000);
}

// --- Delete confirmation modal ---
let pendingDeleteUrl = null;

function openDeleteModal(url) {
    const modal = document.getElementById('deleteModal');
    if (!modal) return;

    pendingDeleteUrl = url;
    modal.removeAttribute('hidden');
    modal.classList.add('active');
}

function closeDeleteModal() {
    const modal = document.getElementById('deleteModal');
    if (!modal) return;

    modal.classList.remove('active');
    modal.setAttribute('hidden', '');
    pendingDeleteUrl = null;
}

// --- Scroll reveal animations ---
function revealElement(el) {
    requestAnimationFrame(() => {
        el.classList.add('show');
    });
}

function initRevealAnimations() {
    const items = document.querySelectorAll('.reveal');
    if (!items.length) return;

    // No IntersectionObserver support — show everything
    if (!('IntersectionObserver' in window)) {
        items.forEach(revealElement);
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                revealElement(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.08 });

    items.forEach((el) => observer.observe(el));
}

// Script is at the bottom of <body>, so DOM is ready — run reveal now
initRevealAnimations();

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('deleteModal');
    const cancelBtn = document.getElementById('cancelDelete');
    const confirmBtn = document.getElementById('confirmDelete');

    document.querySelectorAll('.delete-btn').forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            openDeleteModal(link.href);
        });
    });

    cancelBtn?.addEventListener('click', closeDeleteModal);

    confirmBtn?.addEventListener('click', () => {
        if (pendingDeleteUrl) {
            window.location.href = pendingDeleteUrl;
        }
    });

    modal?.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeDeleteModal();
        }
    });
});
