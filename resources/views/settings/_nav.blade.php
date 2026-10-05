@php
    $currentRoute = request()->route()?->getName() ?? '';
    $isWorkspace = request()->is('workspace/*');

    $isFeatures = (request()->is('*/settings/features*') || request()->is('settings/features*')) && ! request()->is('*/settings');
    $isBusinessHours = (request()->is('*/settings/business-hours*') || request()->is('settings/business-hours*')) && ! request()->is('*/settings');
    $isWebsite = (request()->is('*/settings/website*') || request()->is('settings/website*')) && ! request()->is('*/settings');
    $isGeneral = ! $isFeatures && ! $isBusinessHours && ! $isWebsite;

    $generalUrl = $isWorkspace ? url('/workspace/settings') : route('settings.index');
    $featuresUrl = $isWorkspace ? url('/workspace/settings/features') : route('settings.features.index');
    $businessHoursUrl = $isWorkspace ? url('/workspace/settings/business-hours') : route('settings.business-hours.index');
    $websiteUrl = $isWorkspace ? url('/workspace/settings/website') : route('settings.website.index');
@endphp

<div class="settings-header-card">
    <div class="settings-header-content">
        <div>
            <h1 class="settings-header-title">Workspace Settings</h1>
            <p class="settings-header-subtitle">Manage business profile, system features, operating schedules, and website branding.</p>
        </div>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
            {{-- View-Mode Segmented Control (Tabbed vs Single Scroll) --}}
            <div class="settings-view-mode-toggle" style="display:inline-flex;align-items:center;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:10px;padding:3px;gap:2px">
                <button
                    type="button"
                    id="btn-view-mode-tabbed"
                    class="view-mode-btn"
                    onclick="switchSettingsViewMode('tabbed')"
                    title="Tabbed View: Focused separate pages for each category"
                    style="border:none;background:transparent;padding:6px 12px;border-radius:7px;font-size:12px;font-weight:650;color:#64748b;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:all 0.15s ease"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
                    <span>Tabbed View</span>
                </button>
                <button
                    type="button"
                    id="btn-view-mode-scroll"
                    class="view-mode-btn"
                    onclick="switchSettingsViewMode('scroll')"
                    title="Single Scroll View: Continuous vertical scroll with jump navigation"
                    style="border:none;background:transparent;padding:6px 12px;border-radius:7px;font-size:12px;font-weight:650;color:#64748b;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:all 0.15s ease"
                >
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="7 13 12 18 17 13"/><polyline points="7 6 12 11 17 6"/></svg>
                    <span>Single Scroll</span>
                </button>
            </div>

            <span class="settings-nav-tab-badge" style="font-size:12px;padding:4px 10px;font-weight:600">
                {{ tenant_business_name() }}
            </span>
        </div>
    </div>

    <nav class="settings-nav-tabs" aria-label="Settings Sub Navigation">
        <a href="{{ $generalUrl }}" id="settings-tab-general" data-settings-tab="general" class="settings-nav-tab {{ $isGeneral ? 'active' : '' }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                <line x1="8" y1="21" x2="16" y2="21"></line>
                <line x1="12" y1="17" x2="12" y2="21"></line>
            </svg>
            <span>General &amp; Policies</span>
        </a>

        <a href="{{ $featuresUrl }}" id="settings-tab-features" data-settings-tab="features" class="settings-nav-tab {{ $isFeatures ? 'active' : '' }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
            </svg>
            <span>Features</span>
        </a>

        <a href="{{ $businessHoursUrl }}" id="settings-tab-business-hours" data-settings-tab="business-hours" class="settings-nav-tab {{ $isBusinessHours ? 'active' : '' }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Business Hours</span>
        </a>

        <a href="{{ $websiteUrl }}" id="settings-tab-website" data-settings-tab="website" class="settings-nav-tab {{ $isWebsite ? 'active' : '' }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="2" y1="12" x2="22" y2="12"></line>
                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
            </svg>
            <span>Website &amp; Branding</span>
        </a>
    </nav>
</div>

<script>
(function() {
    const STORAGE_KEY = 'trimly_settings_view_mode';
    const currentMode = localStorage.getItem(STORAGE_KEY) || 'tabbed';
    const isMainSettingsPage = {{ (request()->is('*/settings') || request()->is('settings')) ? 'true' : 'false' }};
    const mainSettingsUrl = '{{ $generalUrl }}';

    function updateToggleButtonUI(mode) {
        const btnTabbed = document.getElementById('btn-view-mode-tabbed');
        const btnScroll = document.getElementById('btn-view-mode-scroll');
        if (!btnTabbed || !btnScroll) return;

        if (mode === 'scroll') {
            btnScroll.style.background = '#ffffff';
            btnScroll.style.color = '#0f172a';
            btnScroll.style.boxShadow = '0 1px 2px rgba(0,0,0,0.08)';
            btnTabbed.style.background = 'transparent';
            btnTabbed.style.color = '#64748b';
            btnTabbed.style.boxShadow = 'none';
        } else {
            btnTabbed.style.background = '#ffffff';
            btnTabbed.style.color = '#0f172a';
            btnTabbed.style.boxShadow = '0 1px 2px rgba(0,0,0,0.08)';
            btnScroll.style.background = 'transparent';
            btnScroll.style.color = '#64748b';
            btnScroll.style.boxShadow = 'none';
        }
    }

    window.switchSettingsViewMode = function(mode) {
        localStorage.setItem(STORAGE_KEY, mode);
        updateToggleButtonUI(mode);

        if (mode === 'scroll') {
            if (!isMainSettingsPage) {
                // Determine target anchor based on current page
                let anchor = '#general';
                if (window.location.pathname.includes('features')) anchor = '#features-section';
                else if (window.location.pathname.includes('business-hours')) anchor = '#business-hours-section';
                else if (window.location.pathname.includes('website')) anchor = '#website-section';
                window.location.href = mainSettingsUrl + anchor;
            } else {
                applyViewModeOnMainPage('scroll');
            }
        } else {
            // Tabbed Mode
            if (isMainSettingsPage) {
                applyViewModeOnMainPage('tabbed');
            }
        }
    };

    function applyViewModeOnMainPage(mode) {
        const singleScrollSections = document.getElementById('settings-single-scroll-container');
        if (!singleScrollSections) return;

        if (mode === 'scroll') {
            singleScrollSections.style.display = 'block';
            document.body.classList.add('settings-mode-scroll');
            document.body.classList.remove('settings-mode-tabbed');
            initScrollSpyAndJumpLinks();
        } else {
            singleScrollSections.style.display = 'none';
            document.body.classList.add('settings-mode-tabbed');
            document.body.classList.remove('settings-mode-scroll');
        }
    }

    function initScrollSpyAndJumpLinks() {
        const tabs = {
            'general': document.getElementById('settings-tab-general'),
            'features': document.getElementById('settings-tab-features'),
            'business-hours': document.getElementById('settings-tab-business-hours'),
            'website': document.getElementById('settings-tab-website')
        };

        const sectionIds = {
            'general': 'general-section',
            'features': 'features-section',
            'business-hours': 'business-hours-section',
            'website': 'website-section'
        };

        // If in scroll mode on main page, intercept tabs to jump smoothly
        Object.keys(tabs).forEach(function(key) {
            const tab = tabs[key];
            if (!tab) return;

            // Remove existing jump handler if any
            tab.onclick = function(e) {
                const currentSettingMode = localStorage.getItem(STORAGE_KEY) || 'tabbed';
                if (currentSettingMode === 'scroll') {
                    e.preventDefault();
                    const targetEl = document.getElementById(sectionIds[key]);
                    if (targetEl) {
                        const stickyHeader = document.querySelector('.settings-header-card');
                        const offset = stickyHeader ? (stickyHeader.offsetHeight + 24) : 120;
                        const bodyRect = document.body.getBoundingClientRect().top;
                        const elementRect = targetEl.getBoundingClientRect().top;
                        const elementPosition = elementRect - bodyRect;
                        const offsetPosition = elementPosition - offset;

                        window.scrollTo({
                            top: Math.max(0, offsetPosition),
                            behavior: 'smooth'
                        });
                        history.replaceState(null, '', '#' + sectionIds[key]);
                    }
                }
            };
        });

        // Set up active tab highlight on scroll
        let ticking = false;
        function onScrollSpy() {
            const currentSettingMode = localStorage.getItem(STORAGE_KEY) || 'tabbed';
            if (currentSettingMode !== 'scroll') return;

            const stickyHeader = document.querySelector('.settings-header-card');
            const offset = stickyHeader ? (stickyHeader.offsetHeight + 40) : 140;
            const keys = ['general', 'features', 'business-hours', 'website'];
            let activeKey = 'general';

            for (let i = 0; i < keys.length; i++) {
                const sec = document.getElementById(sectionIds[keys[i]]);
                if (sec) {
                    const rect = sec.getBoundingClientRect();
                    if (rect.top <= offset) {
                        activeKey = keys[i];
                    }
                }
            }

            if ((window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 70)) {
                activeKey = 'website';
            }

            Object.keys(tabs).forEach(function(k) {
                if (tabs[k]) {
                    if (k === activeKey) tabs[k].classList.add('active');
                    else tabs[k].classList.remove('active');
                }
            });
            ticking = false;
        }

        window.addEventListener('scroll', function() {
            if (!ticking) {
                window.requestAnimationFrame(onScrollSpy);
                ticking = true;
            }
        }, { passive: true });
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateToggleButtonUI(currentMode);
        if (isMainSettingsPage) {
            applyViewModeOnMainPage(currentMode);

            // If arrived with anchor in scroll mode, jump to it
            if (currentMode === 'scroll' && window.location.hash) {
                const targetId = window.location.hash.replace('#', '');
                setTimeout(function() {
                    const el = document.getElementById(targetId) || document.getElementById(targetId + '-section');
                    if (el) {
                        const stickyHeader = document.querySelector('.settings-header-card');
                        const offset = stickyHeader ? (stickyHeader.offsetHeight + 24) : 120;
                        const bodyRect = document.body.getBoundingClientRect().top;
                        const elementRect = el.getBoundingClientRect().top;
                        const elementPosition = elementRect - bodyRect;
                        window.scrollTo({
                            top: Math.max(0, elementPosition - offset),
                            behavior: 'smooth'
                        });
                    }
                }, 150);
            }
        }
    });
})();
</script>
