import { setupNotificationCenter } from './notification-center';

const setupTimezoneComboboxes = () => {
    document.querySelectorAll('[data-timezone-combobox]').forEach((combobox) => {
        if (combobox.dataset.enhanced === 'true') {
            return;
        }

        const searchInput = combobox.querySelector('[data-timezone-input]');
        const nativeSelect = combobox.querySelector('[data-timezone-value]');
        const listbox = combobox.querySelector('[data-timezone-options]');
        const emptyState = combobox.querySelector('[data-timezone-empty]');
        const options = Array.from(combobox.querySelectorAll('[data-timezone-option]'));
        const form = combobox.closest('form');

        if (!searchInput || !nativeSelect || !listbox || !emptyState || !options.length) {
            return;
        }

        let activeIndex = -1;

        const visibleOptions = () => options.filter((option) => !option.hidden);

        const selectedOption = () => nativeSelect.options[nativeSelect.selectedIndex];

        const setActiveOption = (index) => {
            const availableOptions = visibleOptions();

            options.forEach((option) => option.classList.remove('is-active'));
            activeIndex = Math.max(-1, Math.min(index, availableOptions.length - 1));

            if (activeIndex < 0) {
                searchInput.removeAttribute('aria-activedescendant');
                return;
            }

            const option = availableOptions[activeIndex];
            option.classList.add('is-active');
            searchInput.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        };

        const closeListbox = () => {
            combobox.dataset.open = 'false';
            searchInput.setAttribute('aria-expanded', 'false');
            setActiveOption(-1);
        };

        const openListbox = () => {
            combobox.dataset.open = 'true';
            searchInput.setAttribute('aria-expanded', 'true');
        };

        const filterOptions = () => {
            const query = searchInput.value.trim().toLocaleLowerCase();
            let matchingOptions = 0;

            options.forEach((option) => {
                const matches = !query || option.dataset.label.toLocaleLowerCase().includes(query);
                option.hidden = !matches;
                option.setAttribute('aria-selected', option.dataset.value === nativeSelect.value ? 'true' : 'false');

                if (matches) {
                    matchingOptions += 1;
                }
            });

            emptyState.hidden = matchingOptions !== 0;
            setActiveOption(-1);
        };

        const selectTimezone = (option) => {
            nativeSelect.value = option.dataset.value;
            searchInput.value = option.dataset.label;
            searchInput.setCustomValidity('');
            nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
            closeListbox();
        };

        const findExactOption = () => {
            const query = searchInput.value.trim().toLocaleLowerCase();

            return options.find((option) => option.dataset.label.toLocaleLowerCase() === query);
        };

        const commitSearchValue = () => {
            const exactOption = findExactOption();

            if (!exactOption) {
                return false;
            }

            selectTimezone(exactOption);
            return true;
        };

        const syncSearchInput = () => {
            const currentOption = selectedOption();

            if (currentOption) {
                searchInput.value = currentOption.textContent.trim();
            }

            searchInput.setCustomValidity('');
            filterOptions();
        };

        searchInput.addEventListener('focus', () => {
            searchInput.select();
            openListbox();
            filterOptions();
        });

        searchInput.addEventListener('click', () => {
            openListbox();
            filterOptions();
        });

        searchInput.addEventListener('input', () => {
            searchInput.setCustomValidity('');
            openListbox();
            filterOptions();
        });

        searchInput.addEventListener('keydown', (event) => {
            const availableOptions = visibleOptions();

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                openListbox();
                setActiveOption(activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                openListbox();
                setActiveOption(activeIndex <= 0 ? availableOptions.length - 1 : activeIndex - 1);
            } else if (event.key === 'Enter') {
                event.preventDefault();

                if (activeIndex >= 0) {
                    selectTimezone(availableOptions[activeIndex]);
                } else if (!commitSearchValue()) {
                    searchInput.setCustomValidity('Choose a timezone from the list.');
                }
            } else if (event.key === 'Escape') {
                event.preventDefault();
                syncSearchInput();
                closeListbox();
            } else if (event.key === 'Tab') {
                closeListbox();
            }
        });

        searchInput.addEventListener('blur', () => {
            window.setTimeout(() => {
                if (!combobox.contains(document.activeElement)) {
                    closeListbox();
                }
            }, 0);
        });

        listbox.addEventListener('mousedown', (event) => {
            const option = event.target.closest('[data-timezone-option]');

            if (option) {
                event.preventDefault();
            }
        });

        listbox.addEventListener('click', (event) => {
            const option = event.target.closest('[data-timezone-option]');

            if (option) {
                selectTimezone(option);
                searchInput.focus();
            }
        });

        if (form) {
            form.addEventListener('submit', (event) => {
                const currentOption = selectedOption();
                const currentLabel = currentOption?.textContent.trim() ?? '';

                if (searchInput.value.trim() !== currentLabel && !commitSearchValue()) {
                    event.preventDefault();
                    searchInput.setCustomValidity('Choose a timezone from the list.');
                    openListbox();
                    filterOptions();
                    searchInput.focus();
                }
            });
        }

        nativeSelect.addEventListener('change', syncSearchInput);
        document.addEventListener('click', (event) => {
            if (!combobox.contains(event.target)) {
                closeListbox();
            }
        });

        combobox.dataset.enhanced = 'true';
        combobox.dataset.open = 'false';
        nativeSelect.setAttribute('aria-hidden', 'true');
        nativeSelect.tabIndex = -1;
        searchInput.setAttribute('aria-expanded', 'false');
        syncSearchInput();
    });
};

const setupFeatureBulkControls = () => {
    document.querySelectorAll('[data-feature-controls]').forEach((controls) => {
        if (controls.dataset.enhanced === 'true') {
            return;
        }

        const form = controls.closest('form');
        const checkboxes = form ? Array.from(form.querySelectorAll('input[name="features[]"]')) : [];
        const selectAllButton = controls.querySelector('[data-features-select-all]');
        const clearButton = controls.querySelector('[data-features-clear]');
        const count = controls.querySelector('[data-feature-selection-count]');

        if (!checkboxes.length || !selectAllButton || !clearButton || !count) {
            return;
        }

        const syncControls = () => {
            const selectedCount = checkboxes.filter((checkbox) => checkbox.checked).length;

            count.textContent = `${selectedCount} of ${checkboxes.length} enabled`;
            selectAllButton.disabled = selectedCount === checkboxes.length;
            clearButton.disabled = selectedCount === 0;
        };

        const setAllFeatures = (enabled) => {
            checkboxes.forEach((checkbox) => {
                if (checkbox.checked !== enabled) {
                    checkbox.checked = enabled;
                    checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });

            syncControls();
        };

        selectAllButton.addEventListener('click', () => setAllFeatures(true));
        clearButton.addEventListener('click', () => setAllFeatures(false));
        checkboxes.forEach((checkbox) => checkbox.addEventListener('change', syncControls));

        controls.dataset.enhanced = 'true';
        syncControls();
    });
};

const setupScrollToTop = () => {
    let topBtn = document.getElementById('scrollToTopBtn');

    // If the page can scroll and button doesn't exist, create it cleanly
    if (!topBtn) {
        topBtn = document.createElement('button');
        topBtn.id = 'scrollToTopBtn';
        topBtn.type = 'button';
        topBtn.className = 'floating-scroll-top';
        topBtn.setAttribute('aria-label', 'Scroll to top');
        topBtn.setAttribute('title', 'Scroll to top');
        topBtn.innerHTML = `
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M18 15l-6-6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        `;
        document.body.appendChild(topBtn);
    }

    if (topBtn.dataset.enhanced === 'true') {
        return;
    }

    topBtn.dataset.enhanced = 'true';

    topBtn.addEventListener('click', () => {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });

    let ticking = false;
    const handleScroll = () => {
        if (!ticking) {
            window.requestAnimationFrame(() => {
                const scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
                // Reveal when scrolled down at least 260px and document height is substantial
                const isScrollable = (document.documentElement.scrollHeight - window.innerHeight) > 300;
                if (scrollY > 260 && isScrollable) {
                    topBtn.classList.add('visible');
                } else {
                    topBtn.classList.remove('visible');
                }
                ticking = false;
            });
            ticking = true;
        }
    };

    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();
};

const setupInteractiveControls = () => {
    setupTimezoneComboboxes();
    setupFeatureBulkControls();
    setupScrollToTop();
    document.querySelectorAll('.color-picker').forEach((picker) => {
        if (picker.dataset.enhanced === 'true') {
            return;
        }

        const hexInput = document.querySelector(`[data-color-hex-for="${picker.id}"]`);
        const preview = document.querySelector(`[data-preview="${picker.id}"]`);
        const syncColor = () => {
            if (hexInput) {
                hexInput.value = picker.value;
            }
            if (preview) {
                preview.style.backgroundColor = picker.value;
            }
        };

        picker.addEventListener('input', syncColor);
        picker.addEventListener('change', syncColor);
        picker.dataset.enhanced = 'true';
        syncColor();
    });
    setupOverviewMaintenanceControl();
};

const updateOverviewMaintenanceUI = (overviewData) => {
    const statusCard = document.querySelector('[data-card="platform-status"]');
    if (!statusCard) {
        return;
    }

    const isObject = typeof overviewData === 'object' && overviewData !== null;
    const isMaintenanceOn = isObject ? !!overviewData.is_active : !!overviewData;
    const workspacesAccessible = isObject && overviewData.workspaces_accessible !== undefined
        ? !!overviewData.workspaces_accessible
        : !isMaintenanceOn;

    const statusLabel = (isObject && overviewData.status_label)
        ? overviewData.status_label
        : (isMaintenanceOn ? 'Maintenance On' : 'Operational');

    const defaultDesc = isMaintenanceOn
        ? (workspacesAccessible ? 'Public booking disabled · Tenant workspaces operational' : 'Tenant workspaces blocked · Public booking operational')
        : 'All client workspaces are running normally';

    const description = (isObject && overviewData.description)
        ? overviewData.description
        : defaultDesc;

    const totalClientsFoot = (isObject && overviewData.total_clients_foot)
        ? overviewData.total_clients_foot
        : (workspacesAccessible ? 'All time' : 'Workspace access suspended');

    const activeClientsFoot = (isObject && overviewData.active_clients_foot)
        ? overviewData.active_clients_foot
        : (workspacesAccessible ? 'Operating normally' : 'None active');

    const inactiveClientsFoot = (isObject && overviewData.inactive_clients_foot)
        ? overviewData.inactive_clients_foot
        : (workspacesAccessible ? 'Not active' : 'Workspace access suspended');

    const icon = statusCard.querySelector('[data-status-icon]');
    const text = statusCard.querySelector('[data-status-text]');
    const foot = statusCard.querySelector('[data-status-foot]');
    const actionsContainer = statusCard.querySelector('[data-maintenance-actions]');

    if (icon) {
        icon.className = `stat-icon ${isMaintenanceOn ? 'orange' : 'green'}`;
        icon.textContent = isMaintenanceOn ? '◷' : '▣';
    }

    if (text) {
        text.style.color = isMaintenanceOn ? '#d97706' : '#16a34a';
        text.innerHTML = `${statusLabel} <span class="sr-only">${isMaintenanceOn ? 'Maintenance Mode On' : 'Maintenance Mode Off'}</span>`;
    }

    if (foot) {
        foot.textContent = description;
    }

    // Sync Total Clients foot text and icon
    const totalClientsFootEl = document.querySelector('[data-total-clients-foot]');
    if (totalClientsFootEl) {
        totalClientsFootEl.textContent = totalClientsFoot;
        if (!workspacesAccessible) {
            totalClientsFootEl.style.color = '#dc2626';
            totalClientsFootEl.style.fontWeight = '600';
        } else {
            totalClientsFootEl.style.color = '';
            totalClientsFootEl.style.fontWeight = '';
        }
    }

    const totalClientsIconEl = document.querySelector('[data-total-clients-icon]');
    if (totalClientsIconEl) {
        totalClientsIconEl.className = `stat-icon ${workspacesAccessible ? 'green' : 'red'}`;
        totalClientsIconEl.textContent = workspacesAccessible ? '♙' : '⊘';
    }

    // Sync Active Clients foot text, icon, and value
    const activeClientsFootEl = document.querySelector('[data-active-clients-foot]');
    if (activeClientsFootEl) {
        activeClientsFootEl.textContent = activeClientsFoot;
        activeClientsFootEl.style.color = '';
        activeClientsFootEl.style.fontWeight = '';
    }

    const activeClientsValueEl = document.querySelector('[data-kpi="active_clients"]');
    if (activeClientsValueEl) {
        if (!workspacesAccessible) {
            if (!activeClientsValueEl.dataset.originalCount && activeClientsValueEl.textContent.trim() !== '0') {
                activeClientsValueEl.dataset.originalCount = activeClientsValueEl.textContent.trim();
            }
            activeClientsValueEl.textContent = '0';
        } else if (activeClientsValueEl.dataset.originalCount) {
            activeClientsValueEl.textContent = activeClientsValueEl.dataset.originalCount;
        }
    }

    const activeClientsIconEl = document.querySelector('[data-active-clients-icon]');
    if (activeClientsIconEl) {
        activeClientsIconEl.className = `stat-icon ${workspacesAccessible ? 'green' : 'red'}`;
        activeClientsIconEl.textContent = workspacesAccessible ? '▣' : '⊘';
    }

    // Sync Inactive Clients foot text, icon, and value
    const inactiveClientsFootEl = document.querySelector('[data-inactive-clients-foot]');
    if (inactiveClientsFootEl) {
        inactiveClientsFootEl.textContent = inactiveClientsFoot;
        if (!workspacesAccessible) {
            inactiveClientsFootEl.style.color = '#dc2626';
            inactiveClientsFootEl.style.fontWeight = '600';
        } else {
            inactiveClientsFootEl.style.color = '';
            inactiveClientsFootEl.style.fontWeight = '';
        }
    }

    const inactiveClientsValueEl = document.querySelector('[data-kpi="inactive_clients"]');
    const totalClientsValueEl = document.querySelector('[data-kpi="total_clients"]');
    if (inactiveClientsValueEl) {
        if (!workspacesAccessible && totalClientsValueEl) {
            if (!inactiveClientsValueEl.dataset.originalCount) {
                inactiveClientsValueEl.dataset.originalCount = inactiveClientsValueEl.textContent.trim();
            }
            inactiveClientsValueEl.textContent = totalClientsValueEl.textContent.trim();
        } else if (inactiveClientsValueEl.dataset.originalCount) {
            inactiveClientsValueEl.textContent = inactiveClientsValueEl.dataset.originalCount;
        }
    }

    const inactiveClientsIconEl = document.querySelector('[data-inactive-clients-icon]');
    if (inactiveClientsIconEl) {
        inactiveClientsIconEl.className = `stat-icon ${workspacesAccessible ? 'orange' : 'red'}`;
        inactiveClientsIconEl.textContent = workspacesAccessible ? '◷' : '⊘';
    }

    // Sync quick maintenance action button
    if (actionsContainer) {
        if (isMaintenanceOn) {
            const disableBtn = actionsContainer.querySelector('[data-maintenance-btn="disable"]');
            if (!disableBtn) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                actionsContainer.innerHTML = `
                    <form method="POST" action="/trimly-root/maintenance/disable" data-quick-maintenance-form style="margin:0;">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <input type="hidden" name="redirect_to" value="overview">
                        <button type="submit" class="primary-button" style="width:100%;min-height:34px;padding:0 12px;font-size:12px;font-weight:600;background:#16a34a;border-color:#16a34a;box-shadow:0 2px 8px rgba(22,163,74,0.25);" data-maintenance-btn="disable">
                            Disable Maintenance
                        </button>
                    </form>
                `;
                bindQuickMaintenanceForm(actionsContainer.querySelector('[data-quick-maintenance-form]'));
            }
        } else {
            const enableBtn = actionsContainer.querySelector('[data-maintenance-btn="enable"]');
            if (!enableBtn) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                actionsContainer.innerHTML = `
                    <form method="POST" action="/trimly-root/maintenance/enable" data-quick-maintenance-form style="margin:0;">
                        <input type="hidden" name="_token" value="${csrfToken}">
                        <input type="hidden" name="schedule_mode" value="immediate">
                        <input type="hidden" name="reason" value="Emergency Maintenance">
                        <input type="hidden" name="redirect_to" value="overview">
                        <button type="submit" class="primary-button" style="width:100%;min-height:34px;padding:0 12px;font-size:12px;font-weight:600;background:#dc2626;border-color:#dc2626;box-shadow:0 2px 8px rgba(220,38,38,0.25);" data-maintenance-btn="enable">
                            Enable Maintenance
                        </button>
                    </form>
                `;
                bindQuickMaintenanceForm(actionsContainer.querySelector('[data-quick-maintenance-form]'));
            }
        }
    }

    // Sync client badges in recent clients table
    document.querySelectorAll('[data-client-badge]').forEach((badge) => {
        const origStatus = badge.dataset.originalStatus || 'active';
        const labelSpan = badge.querySelector('.badge-label');

        if (!workspacesAccessible) {
            badge.className = 'status-badge inactive';
            if (labelSpan) {
                labelSpan.textContent = 'Inactive (Maintenance)';
            } else {
                badge.innerHTML = '<span></span><span class="badge-label">Inactive (Maintenance)</span>';
            }
        } else {
            badge.className = `status-badge ${origStatus}`;
            const label = origStatus.charAt(0).toUpperCase() + origStatus.slice(1);
            if (labelSpan) {
                labelSpan.textContent = label;
            } else {
                badge.innerHTML = `<span></span><span class="badge-label">${label}</span>`;
            }
        }
    });
};

const bindQuickMaintenanceForm = (form) => {
    if (!form || form.dataset.bound === 'true') {
        return;
    }
    form.dataset.bound = 'true';
    form.removeAttribute('onsubmit');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const isEnable = form.action.includes('/enable');
        const confirmMsg = isEnable
            ? 'EMERGENCY CONFIRMATION: Activate maintenance mode immediately? All client workspace traffic will be blocked with HTTP 503.'
            : 'CONFIRMATION: Are you sure you want to disable maintenance mode and restore access to all client workspaces?';

        if (!window.confirm(confirmMsg)) {
            return;
        }

        const button = form.querySelector('button[type="submit"]');
        const originalText = button ? button.textContent.trim() : '';
        if (button) {
            button.disabled = true;
            button.textContent = isEnable ? 'Enabling...' : 'Disabling...';
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                || form.querySelector('input[name="_token"]')?.value
                || '';

            const payload = isEnable
                ? { schedule_mode: 'immediate', reason: 'Emergency Maintenance', source: 'overview_quick_switch' }
                : { source: 'overview_quick_switch' };

            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            if (!response.ok) {
                const errData = await response.json().catch(() => ({}));
                alert(errData.message || 'Failed to update maintenance mode.');
                if (button) {
                    button.disabled = false;
                    button.textContent = originalText;
                }
                return;
            }

            const data = await response.json();
            updateOverviewMaintenanceUI(data.overview_status || (data.state === 'active'));
        } catch (e) {
            alert('A network error occurred. Please try again.');
            if (button) {
                button.disabled = false;
                button.textContent = originalText;
            }
        }
    });
};

const setupOverviewMaintenanceControl = () => {
    const form = document.querySelector('[data-quick-maintenance-form]');
    if (form) {
        bindQuickMaintenanceForm(form);
    }
};

const setupPlatformLiveSync = () => {
    const isPlatformPage = window.location.pathname.startsWith('/trimly-root');
    const isMaintenancePage = window.location.pathname.startsWith('/trimly-root/maintenance');

    if (!isPlatformPage || isMaintenancePage) {
        return;
    }

    const isDashboard = window.location.pathname === '/trimly-root' || window.location.pathname === '/trimly-root/dashboard';
    const isAudit = window.location.pathname.startsWith('/trimly-root/audit');
    const isSettings = window.location.pathname.startsWith('/trimly-root/settings');

    let isPolling = false;

    const pollLiveStatus = async () => {
        if (isPolling || document.hidden) {
            return;
        }

        isPolling = true;

        try {
            const response = await fetch('/trimly-root/live-status', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                return;
            }

            const data = await response.json();

            // 1. If on Platform Dashboard: sync KPIs and platform status badge & maintenance quick control
            if (isDashboard) {
                updateOverviewMaintenanceUI(data.overview_status || !!data.maintenance_mode);

                if (data.kpis) {
                    Object.entries(data.kpis).forEach(([kpi, val]) => {
                        const el = document.querySelector(`[data-kpi="${kpi}"]`);
                        if (el) {
                            el.textContent = val;
                        }
                    });
                }
            }

            // 3. If on Platform Audit page: sync live audit metrics
            if (isAudit) {
                try {
                    const auditRes = await fetch('/trimly-root/audit/live', {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    if (auditRes.ok) {
                        const auditData = await auditRes.json();
                        if (auditData.metrics) {
                            Object.entries(auditData.metrics).forEach(([metric, val]) => {
                                const el = document.querySelector(`[data-audit-metric="${metric}"]`);
                                if (el) {
                                    el.textContent = Number(val).toLocaleString();
                                }
                            });
                        }
                    }
                } catch (e) {
                    // silently handle audit live fetch failure
                }
            }

            // 4. If on Platform Settings page: sync maintenance mode badge & toggle
            if (isSettings) {
                const toggle = document.getElementById('settings-maintenance-toggle');
                if (toggle && !document.activeElement?.isSameNode(toggle)) {
                    toggle.checked = !!data.maintenance_mode;
                }
                const badge = document.getElementById('settings-maintenance-badge');
                if (badge) {
                    if (data.maintenance_mode) {
                        badge.innerHTML = '<span class="status-badge suspended" style="font-size:10px;padding:3px 8px;"><span></span> Active Now</span>';
                    } else if (data.is_scheduled) {
                        badge.innerHTML = '<span class="status-badge suspended" style="font-size:10px;padding:3px 8px;background:#ede9fe;color:#5b21b6;border-color:#c4b5fd;"><span></span> Scheduled</span>';
                    } else {
                        badge.innerHTML = '<span class="status-badge active" style="font-size:10px;padding:3px 8px;"><span></span> Operational (OFF)</span>';
                    }
                }
            }
        } catch (err) {
            // Silently swallow fetch network errors during navigation
        } finally {
            isPolling = false;
        }
    };

    // Platform status heartbeat interval (every 6 seconds)
    window.setInterval(pollLiveStatus, 6000);
};

const setupTenantLiveSync = () => {
    const isPlatformPage = window.location.pathname.startsWith('/trimly-root');
    const isLoginPage = window.location.pathname.startsWith('/login') || window.location.pathname.startsWith('/register');

    if (isPlatformPage || isLoginPage) {
        return;
    }

    let isChecking = false;

    const checkTenantMaintenance = async () => {
        if (isChecking || document.hidden) {
            return;
        }

        isChecking = true;

        try {
            const res = await fetch('/maintenance-check', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (res.ok) {
                const data = await res.json();
                if (data.maintenance_mode === true) {
                    // Maintenance mode was enabled! Gracefully reload to hit the maintenance 503 screen
                    window.location.reload();
                }
            }
        } catch (e) {
            // Silently ignore network dropouts
        } finally {
            isChecking = false;
        }
    };

    // Check every 8 seconds on tenant workspaces
    window.setInterval(checkTenantMaintenance, 8000);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        setupInteractiveControls();
        setupPlatformLiveSync();
        setupTenantLiveSync();
        setupNotificationCenter();
    });
} else {
    setupInteractiveControls();
    setupPlatformLiveSync();
    setupTenantLiveSync();
    setupNotificationCenter();
}
