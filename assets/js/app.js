/**
 * Badhan – Main JavaScript
 * Handles sidebar toggle, notifications, and UI interactions.
 */
document.addEventListener('DOMContentLoaded', function () {

    /* ── Sidebar Toggle ─────────────────────────────────── */
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    const sidebarToggle = document.getElementById('sidebarToggle');

    if (sidebarToggle && sidebar && mainContent) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('open');
            mainContent.classList.toggle('expanded');

            // Save state in localStorage
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebar_collapsed', isCollapsed);
        });

        // Restore sidebar state
        const savedState = localStorage.getItem('sidebar_collapsed');
        if (savedState === 'true') {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }

        // On mobile, collapse by default
        if (window.innerWidth <= 768) {
            sidebar.classList.remove('open');
        }
    }

    /* ── Notification Dropdown ───────────────────────────── */
    const notifBell = document.getElementById('notifBell');
    const notifDropdown = document.getElementById('notifDropdown');
    const notifList = document.getElementById('notifList');

    if (notifBell && notifDropdown) {
        notifBell.addEventListener('click', function (e) {
            e.stopPropagation();
            notifDropdown.classList.toggle('show');

            // Load notifications via AJAX if shown
            if (notifDropdown.classList.contains('show') && notifList) {
                loadNotifications();
            }
        });

        // Close dropdown on outside click
        document.addEventListener('click', function (e) {
            if (!notifBell.contains(e.target)) {
                notifDropdown.classList.remove('show');
            }
        });
    }

    function loadNotifications() {
        // Get base URL from a meta tag or hardcode
        const baseUrl = getBaseUrl();

        fetch(baseUrl + '/modules/api/notifications.php')
            .then(response => response.json())
            .then(data => {
                if (notifList) {
                    if (data.notifications && data.notifications.length > 0) {
                        notifList.innerHTML = data.notifications.map(n => `
                            <div class="notif-item ${n.is_read ? '' : 'unread'}"
                                 onclick="if('${n.link}') window.location='${n.link}'">
                                <strong>${escapeHtml(n.title)}</strong>
                                <p style="font-size:0.8rem;color:#666;margin:3px 0 0">${escapeHtml(n.message)}</p>
                                <small style="color:#aaa">${n.created_at}</small>
                            </div>
                        `).join('');
                    } else {
                        notifList.innerHTML = '<p class="notif-loading">No notifications.</p>';
                    }
                }
            })
            .catch(() => {
                if (notifList) {
                    notifList.innerHTML = '<p class="notif-loading">Failed to load.</p>';
                }
            });
    }

    /* ── Auto-dismiss alerts ────────────────────────────── */
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });

    /* ── Confirm dialogs for delete / dangerous actions ── */
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    /* ── Helper Functions ───────────────────────────────── */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function getBaseUrl() {
        // Try to detect from current path
        const path = window.location.pathname;
        const idx = path.indexOf('/modules/');
        if (idx !== -1) {
            return window.location.origin + path.substring(0, idx);
        }
        return window.location.origin + '/Web_Tech';
    }
});

