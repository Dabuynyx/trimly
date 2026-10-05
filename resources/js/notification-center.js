// Trimly ROOT Platform Notification Center Live System

export const setupNotificationCenter = () => {
    const isPlatformPage = window.location.pathname.startsWith('/trimly-root');
    if (!isPlatformPage) return;

    const bellBtn = document.getElementById('platform-notification-bell-btn');
    const badge = document.getElementById('platform-notification-badge');
    const dropdown = document.getElementById('platform-notification-dropdown');
    const dropdownList = document.getElementById('platform-notification-dropdown-list');
    const dropdownPill = document.getElementById('dropdown-unread-count-pill');
    const markAllReadBtn = document.getElementById('dropdown-mark-all-read-btn');

    // Known notifications to prevent toast loops on polling
    const knownNotificationIds = new Set();
    let isDropdownOpen = false;
    let isFetchingLive = false;
    let initialLoadDone = false;

    // Get CSRF Token
    const getCsrfToken = () => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    };

    // Toggle Dropdown
    if (bellBtn && dropdown) {
        bellBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            isDropdownOpen = !isDropdownOpen;
            dropdown.style.display = isDropdownOpen ? 'block' : 'none';
            if (isDropdownOpen) {
                fetchLiveNotifications(false);
            }
        });

        document.addEventListener('click', (e) => {
            if (isDropdownOpen && !dropdown.contains(e.target) && !bellBtn.contains(e.target)) {
                isDropdownOpen = false;
                dropdown.style.display = 'none';
            }
        });
    }

    // Mark All As Read handler from dropdown
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            e.stopPropagation();

            try {
                const res = await fetch('/trimly-root/notifications/read-all', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (res.ok) {
                    if (badge) badge.style.display = 'none';
                    if (dropdownPill) dropdownPill.style.display = 'none';
                    fetchLiveNotifications(false);
                    if (typeof window.showPlatformToast === 'function') {
                        window.showPlatformToast('All notifications marked as read', true);
                    }
                }
            } catch (err) {
                // Silently handle
            }
        });
    }

    // Render list into quick-view dropdown
    const renderDropdownList = (notifications) => {
        if (!dropdownList) return;

        if (!notifications || notifications.length === 0) {
            dropdownList.innerHTML = `
                <div style="padding: 32px 16px; text-align: center;">
                    <div style="font-size: 24px; margin-bottom: 6px;">🔔</div>
                    <div style="font-size: 13px; font-weight: 600; color: #374151;">No notifications</div>
                    <div style="font-size: 12px; color: #9ca3af; margin-top: 2px;">You're all caught up!</div>
                </div>
            `;
            return;
        }

        dropdownList.innerHTML = notifications.map(n => {
            const dot = !n.is_read ? '<span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#2563eb;flex-shrink:0;" title="Unread"></span>' : '';
            const bg = !n.is_read ? '#f8fafc' : '#ffffff';

            return `
                <div class="dropdown-notif-item" data-id="${n.id}" style="display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding: 12px 16px; border-bottom: 1px solid #f3f4f6; background: ${bg}; transition: background 0.15s ease;">
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 2px;">
                            ${dot}
                            <span style="font-size: 10px; font-weight: 750; text-transform: uppercase; color: ${n.badge_color}; background: ${n.badge_color}15; padding: 1px 6px; border-radius: 4px;">
                                ${n.type}
                            </span>
                            <span style="font-size: 11px; color: #9ca3af;">${n.created_at_human}</span>
                        </div>
                        <a href="${n.action_url || '/trimly-root/notifications'}" style="text-decoration: none; color: inherit; display: block;">
                            <div style="font-size: 13px; font-weight: 650; color: #111827; line-height: 1.3; margin-bottom: 2px;">
                                ${escapeHtml(n.title)}
                            </div>
                            <div style="font-size: 12px; color: #6b7280; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                ${escapeHtml(n.message)}
                            </div>
                        </a>
                    </div>
                    <button type="button" class="dropdown-dismiss-btn" data-id="${n.id}" title="Dismiss" aria-label="Dismiss" style="background: transparent; border: none; font-size: 16px; line-height: 1; color: #9ca3af; cursor: pointer; padding: 2px 4px; border-radius: 4px;">
                        &times;
                    </button>
                </div>
            `;
        }).join('');

        // Attach dismiss buttons in dropdown
        dropdownList.querySelectorAll('.dropdown-dismiss-btn').forEach(btn => {
            btn.addEventListener('click', async (e) => {
                e.stopPropagation();
                const id = btn.dataset.id;
                const item = btn.closest('.dropdown-notif-item');
                if (item) item.remove();

                try {
                    await fetch(`/trimly-root/notifications/${id}/dismiss`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                } catch (err) {}
            });
        });
    };

    const escapeHtml = (str) => {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    // Fetch live notifications
    const fetchLiveNotifications = async (triggerToastsForNew = true) => {
        if (isFetchingLive) return;
        isFetchingLive = true;

        try {
            const res = await fetch('/trimly-root/notifications/live', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!res.ok) return;

            const data = await res.json();

            // Update bell badge
            const unreadCount = data.unread_count || 0;
            if (badge) {
                if (unreadCount > 0) {
                    badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
                } else {
                    badge.style.display = 'none';
                }
            }

            // Update dropdown pill
            if (dropdownPill) {
                if (unreadCount > 0) {
                    dropdownPill.textContent = `${unreadCount} new`;
                    dropdownPill.style.display = 'inline-block';
                } else {
                    dropdownPill.style.display = 'none';
                }
            }

            // Render dropdown list
            renderDropdownList(data.notifications || []);

            // Handle toast notifications for genuinely new items
            if (data.notifications && Array.isArray(data.notifications)) {
                data.notifications.forEach(n => {
                    if (!knownNotificationIds.has(n.id)) {
                        // If this is not the very first page load, and the item was unread/new, show dismissible toast:
                        if (initialLoadDone && triggerToastsForNew && !n.is_read) {
                            if (typeof window.showPlatformToast === 'function') {
                                const toastType = (n.type === 'maintenance') ? 'warning' : 'info';
                                window.showPlatformToast(n.title + ': ' + n.message, toastType);
                            }
                        }
                        knownNotificationIds.add(n.id);
                    }
                });
            }

            initialLoadDone = true;
        } catch (e) {
            // Silently swallow fetch blips
        } finally {
            isFetchingLive = false;
        }
    };

    // Initial load: populate known notifications without firing toasts
    fetchLiveNotifications(false);

    // Periodic synchronization (every 6 seconds, aligned with live status)
    window.setInterval(() => {
        if (!document.hidden) {
            fetchLiveNotifications(true);
        }
    }, 6000);
};
