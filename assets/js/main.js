// CommissionHub - Main JS

// Modal management
function openModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) overlay.classList.remove('active');
    document.body.style.overflow = '';
}

// Close modals on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// Close on Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.active').forEach(m => {
            m.classList.remove('active');
        });
        document.body.style.overflow = '';
    }
});

// Tab switching
function switchTab(tabName, groupId) {
    const group = groupId ? document.getElementById(groupId) : document;
    group.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
    group.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    const btn = group.querySelector(`[data-tab="${tabName}"]`);
    const content = group.querySelector(`#tab-${tabName}`);
    if (btn) btn.classList.add('active');
    if (content) content.classList.add('active');
}

// Auto-dismiss flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flash = document.querySelector('.flash');
    if (flash) {
        setTimeout(() => {
            flash.style.transition = 'opacity .5s';
            flash.style.opacity = '0';
            setTimeout(() => flash.remove(), 500);
        }, 4000);
    }

    // Tab init
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const tab = this.dataset.tab;
            const group = this.closest('[data-tab-group]');
            const groupId = group ? group.id : null;
            switchTab(tab, groupId);
        });
    });

    // Image preview
    document.querySelectorAll('.img-upload').forEach(input => {
        input.addEventListener('change', function() {
            const preview = document.getElementById(this.dataset.preview);
            if (preview && this.files[0]) {
                const reader = new FileReader();
                reader.onload = e => { preview.src = e.target.result; preview.style.display = 'block'; };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });
});

// Confirm dialogs
function confirmAction(message, callback) {
    if (confirm(message)) callback();
}

// Format numbers as currency
function formatCurrency(amount) {
    return '€' + parseFloat(amount).toFixed(2);
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copiado al portapapeles', 'success');
    });
}

// Toast notification (minimal)
function showToast(msg, type = 'info') {
    const toast = document.createElement('div');
    toast.style.cssText = `
        position:fixed; bottom:1.5rem; right:1.5rem; z-index:9999;
        background:white; border:1px solid #e2e8f0; border-radius:10px;
        padding:.875rem 1.25rem; box-shadow:0 10px 25px rgba(0,0,0,.15);
        font-size:.9rem; font-weight:500; display:flex; align-items:center; gap:.5rem;
        animation: slideIn .3s ease;
    `;
    const colors = { success: '#22c55e', error: '#ef4444', info: '#3b82f6', warning: '#f59e0b' };
    const icons  = { success: '✓', error: '✕', info: 'ℹ', warning: '⚠' };
    toast.innerHTML = `<span style="color:${colors[type]||colors.info}">${icons[type]||icons.info}</span> ${msg}`;
    document.body.appendChild(toast);
    setTimeout(() => { toast.style.opacity='0'; toast.style.transition='opacity .4s'; setTimeout(() => toast.remove(), 400); }, 3000);
}

// Maintenance toggle (admin)
function toggleMaintenance() {
    fetch(window.adminBase + '/ajax/maintenance.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=toggle'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}
