<!DOCTYPE html>
@php
    $primaryColor = root_setting('appearance_primary_color', '#5b4bff');
    $secondaryColor = root_setting('appearance_secondary_color', '#4939e8');
    $primaryRgb = hex_to_rgb($primaryColor, '91, 75, 255');
    $secondaryRgb = hex_to_rgb($secondaryColor, '73, 56, 232');
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Trimly Root') — Trimly</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.theme-vars')
    <style>
        .topbar { border-bottom-color: var(--primary-dark); }
        .topbar .eyebrow { color: var(--primary-dark); }
        .page-description { color: var(--primary-dark); }
        .panel-header p { color: var(--primary-dark); }
        .form-page-header p { color: var(--primary-dark); }
        .settings-card-header { border-bottom-color: var(--primary-dark); }

        .sidebar-mobile-toggle {
            display: none;
            background: none;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            padding: 8px;
            cursor: pointer;
            color: #ffffff;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(2px);
            z-index: 998;
        }

        @media (max-width: 768px) {
            .sidebar-mobile-toggle {
                display: inline-flex;
            }

            .sidebar {
                display: flex !important;
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                z-index: 999;
                transform: translateX(-100%);
                transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            }

            body.sidebar-open .sidebar {
                transform: translateX(0);
            }

            body.sidebar-open .sidebar-backdrop {
                display: block;
            }

            body.sidebar-open {
                overflow: hidden;
            }
        }
    </style>
</head>
<body class="app-body" style="--primary: {{ $primaryColor }}; --primary-dark: {{ $secondaryColor }}; --primary-rgb: {{ $primaryRgb }}; --primary-dark-rgb: {{ $secondaryRgb }}; --primary-soft: rgba({{ $primaryRgb }}, .10);">
    <div class="sidebar-backdrop" onclick="document.body.classList.remove('sidebar-open')"></div>
    <aside class="sidebar" style="background: var(--primary);">
        <div class="sidebar-logo">
            <span class="sidebar-mark">T</span>
                <span>Trimly Root</span>
        </div>

        <nav class="nav">
            <a href="{{ route('platform.dashboard') }}" class="nav-item {{ request()->routeIs('platform.dashboard') ? 'active' : '' }}">
                <span class="nav-icon">⌂</span>
                Overview
            </a>

            <div class="nav-section">MANAGE</div>

            <a href="{{ route('platform.clients.index') }}" class="nav-item {{ request()->routeIs('platform.clients.index', 'platform.clients.show', 'platform.clients.edit') ? 'active' : '' }}">
                <span class="nav-icon">♙</span>
                Clients
            </a>

            <a href="{{ route('platform.clients.create') }}" class="nav-item {{ request()->routeIs('platform.clients.create') ? 'active' : '' }}">
                <span class="nav-icon">+</span>
                Provision Client
            </a>

            <a href="{{ route('platform.domains.index') }}" class="nav-item {{ request()->routeIs('platform.domains.*') ? 'active' : '' }}">
                <span class="nav-icon">🌐</span>
                Domains
            </a>

            <div class="nav-section">MONITOR</div>

            <a href="{{ route('platform.audit.index') }}" class="nav-item {{ request()->routeIs('platform.audit.*') ? 'active' : '' }}">
                <span class="nav-icon">🔒</span>
                Audit
            </a>

            <a href="{{ route('platform.security.index') }}" class="nav-item {{ request()->routeIs('platform.security.*') ? 'active' : '' }}">
                <span class="nav-icon">🛡</span>
                Security Center
            </a>

            <a href="{{ route('platform.health.index') }}" class="nav-item {{ request()->routeIs('platform.health.*') ? 'active' : '' }}">
                <span class="nav-icon">♥</span>
                System Health
            </a>

            <a href="{{ route('platform.vault.index') }}" class="nav-item {{ request()->routeIs('platform.vault.*') ? 'active' : '' }}">
                <span class="nav-icon">🔑</span>
                Credential Vault
            </a>

            <div class="nav-section">SYSTEM</div>

            <a href="{{ route('platform.features.index') }}" class="nav-item {{ request()->routeIs('platform.features.*') ? 'active' : '' }}">
                <span class="nav-icon">⚡</span>
                Features
            </a>

            <a href="{{ route('platform.settings.index') }}" class="nav-item {{ request()->routeIs('platform.settings.*') ? 'active' : '' }}">
                <span class="nav-icon">⚙</span>
                Settings
            </a>

            <a href="{{ route('platform.maintenance.index') }}" class="nav-item {{ request()->routeIs('platform.maintenance.*') ? 'active' : '' }}">
                <span class="nav-icon">🛠</span>
                Maintenance
            </a>

            <a href="{{ route('platform.backups.index') }}" class="nav-item {{ request()->routeIs('platform.backups.*') ? 'active' : '' }}">
                <span class="nav-icon">💾</span>
                Backups & Recovery
            </a>

            <a href="{{ route('platform.notifications.index') }}" class="nav-item {{ request()->routeIs('platform.notifications.*') ? 'active' : '' }}">
                <span class="nav-icon">🔔</span>
                Notifications
            </a>

            <div class="nav-section">ACCOUNT</div>

            <a href="{{ route('platform.account.index') }}" class="nav-item {{ request()->routeIs('platform.account.*') ? 'active' : '' }}">
                <span class="nav-icon">👤</span>
                Account & Security
            </a>
        </nav>
    </aside>

    {{-- Non-Blocking Dismissible Top-Right Toast Container --}}
    <div id="platform-toast-container" style="position: fixed; top: 20px; right: 24px; z-index: 99999; pointer-events: none; display: flex; flex-direction: column; gap: 10px; max-width: 440px; width: calc(100% - 48px);">
        @if (session('success'))
            <div class="platform-toast-item success" data-auto-dismiss="5000" style="pointer-events: auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #065f46; color: #ffffff; border: 1px solid #059669; padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; box-shadow: 0 10px 25px rgba(0,0,0,0.18); transition: opacity 0.2s ease, transform 0.2s ease;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 16px;">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" class="toast-dismiss-btn" onclick="this.closest('.platform-toast-item').remove()" style="background: transparent; border: none; cursor: pointer; font-size: 22px; line-height: 1; color: #ffffff; opacity: 0.8; padding: 0 4px; display: grid; place-items: center;" title="Dismiss" aria-label="Dismiss">&times;</button>
            </div>
        @endif

        @if (session('info'))
            <div class="platform-toast-item info" data-auto-dismiss="5000" style="pointer-events: auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #1e40af; color: #ffffff; border: 1px solid #3b82f6; padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; box-shadow: 0 10px 25px rgba(0,0,0,0.18); transition: opacity 0.2s ease, transform 0.2s ease;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 16px;">ℹ</span>
                    <span>{{ session('info') }}</span>
                </div>
                <button type="button" class="toast-dismiss-btn" onclick="this.closest('.platform-toast-item').remove()" style="background: transparent; border: none; cursor: pointer; font-size: 22px; line-height: 1; color: #ffffff; opacity: 0.8; padding: 0 4px; display: grid; place-items: center;" title="Dismiss" aria-label="Dismiss">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="platform-toast-item error" data-auto-dismiss="7000" style="pointer-events: auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #991b1b; color: #ffffff; border: 1px solid #dc2626; padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 600; box-shadow: 0 10px 25px rgba(0,0,0,0.18); transition: opacity 0.2s ease, transform 0.2s ease;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 16px;">⚠️</span>
                    <span>{{ $errors->first() }}</span>
                </div>
                <button type="button" class="toast-dismiss-btn" onclick="this.closest('.platform-toast-item').remove()" style="background: transparent; border: none; cursor: pointer; font-size: 22px; line-height: 1; color: #ffffff; opacity: 0.8; padding: 0 4px; display: grid; place-items: center;" title="Dismiss" aria-label="Dismiss">&times;</button>
            </div>
        @endif
    </div>

    <main class="main-content" style="background: var(--primary-dark);">
        <header class="topbar">
            <div style="display:flex;align-items:center">
                <button type="button" class="sidebar-mobile-toggle" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Toggle Sidebar Menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <div>
                    <div class="eyebrow">@yield('eyebrow', 'PLATFORM')</div>
                    <h1>@yield('heading', 'Trimly Root')</h1>
                </div>
            </div>

            <div class="topbar-actions">
                {{-- Notification Bell Control & Dropdown --}}
                <div id="platform-notification-wrapper" style="position: relative;">
                    <button type="button" id="platform-notification-bell-btn" aria-label="Notifications" title="Notifications"
                            style="position: relative; background: #ffffff; border: 1px solid #e5e7eb; width: 42px; height: 42px; border-radius: 10px; display: grid; place-items: center; cursor: pointer; color: #4b5563; font-size: 18px; transition: all 0.15s ease; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                        <span>🔔</span>
                        <span id="platform-notification-badge"
                              style="display: {{ \App\Services\NotificationService::getUnreadCountForRoot() > 0 ? 'flex' : 'none' }}; position: absolute; top: -5px; right: -5px; min-width: 19px; height: 19px; padding: 0 5px; border-radius: 999px; background: #2563eb; color: #ffffff; font-size: 11px; font-weight: 750; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 2px 4px rgba(37,99,235,0.3);">
                            {{ \App\Services\NotificationService::getUnreadCountForRoot() }}
                        </span>
                    </button>

                    {{-- Dropdown Quick-View Panel --}}
                    <div id="platform-notification-dropdown"
                         style="display: none; position: absolute; right: 0; top: calc(100% + 8px); width: 380px; max-width: calc(100vw - 32px); background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 20px 30px -10px rgba(0,0,0,0.15), 0 0 0 1px rgba(0,0,0,0.05); z-index: 9999; overflow: hidden;">
                        <div style="padding: 14px 18px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: center; justify-content: space-between; background: #fafafa;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 14px; font-weight: 750; color: #111827;">Notifications</span>
                                <span id="dropdown-unread-count-pill" style="display: {{ \App\Services\NotificationService::getUnreadCountForRoot() > 0 ? 'inline-block' : 'none' }}; font-size: 11px; font-weight: 700; background: #eff6ff; color: #2563eb; padding: 1px 7px; border-radius: 999px;">
                                    {{ \App\Services\NotificationService::getUnreadCountForRoot() }} new
                                </span>
                            </div>
                            <button type="button" id="dropdown-mark-all-read-btn" style="background: transparent; border: none; font-size: 12px; font-weight: 650; color: #2563eb; cursor: pointer; padding: 0;">
                                Mark all read
                            </button>
                        </div>

                        <div id="platform-notification-dropdown-list" style="max-height: 380px; overflow-y: auto;">
                            {{-- Loaded dynamically by live polling / script --}}
                            <div style="padding: 28px 16px; text-align: center; color: #9ca3af; font-size: 13px;">
                                Loading notifications...
                            </div>
                        </div>

                        <div style="padding: 10px 16px; border-top: 1px solid #f3f4f6; text-align: center; background: #fafafa;">
                            <a href="{{ route('platform.notifications.index') }}" style="font-size: 12px; font-weight: 700; color: var(--primary); text-decoration: none;">
                                View all notifications &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('platform.account.index') }}" class="topbar-user" style="text-decoration: none; color: inherit; cursor: pointer; transition: opacity 0.15s ease;" title="Manage Root Account & Security">
                    @if (auth()->user() && auth()->user()->avatar_url)
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="avatar" style="object-fit: cover; width: 36px; height: 36px; border-radius: 50%; border: 2px solid rgba(255,255,255,0.2);">
                    @else
                        <div class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</div>
                    @endif
                    <div>
                        <strong>{{ auth()->user()->name ?? 'Administrator' }}</strong>
                        <span>{{ auth()->user()->roleLabel() }}</span>
                    </div>
                </a>

                <div class="topbar-divider"></div>

                <form method="POST" action="{{ route('logout') }}" class="topbar-logout-form">
                    @csrf
                    <button class="topbar-logout-btn" type="submit" title="Sign out" aria-label="Sign out">
                        <svg class="topbar-logout-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        <span>Sign out</span>
                    </button>
                </form>
            </div>
        </header>

        @yield('content')
    </main>

    @include('partials.scroll-to-top')

    <script>
    window.showPlatformToast = function(message, type) {
        var container = document.getElementById('platform-toast-container');
        if (!container) return;

        var isSuccess = (type === true || type === 'success');
        var isWarning = (type === 'warning' || type === 'error' || type === false);
        var bg = isSuccess ? '#065f46' : (isWarning ? '#991b1b' : '#1e40af');
        var border = isSuccess ? '#059669' : (isWarning ? '#dc2626' : '#3b82f6');
        var icon = isSuccess ? '✓' : (isWarning ? '⚠️' : 'ℹ');

        var toast = document.createElement('div');
        toast.className = 'platform-toast-item';
        toast.style.pointerEvents = 'auto';
        toast.style.display = 'flex';
        toast.style.alignItems = 'center';
        toast.style.justifyContent = 'space-between';
        toast.style.gap = '12px';
        toast.style.background = bg;
        toast.style.color = '#ffffff';
        toast.style.border = '1px solid ' + border;
        toast.style.padding = '12px 16px';
        toast.style.borderRadius = '10px';
        toast.style.fontSize = '13px';
        toast.style.fontWeight = '600';
        toast.style.boxShadow = '0 10px 25px rgba(0,0,0,0.18)';
        toast.style.transition = 'opacity 0.2s ease, transform 0.2s ease';

        var leftWrap = document.createElement('div');
        leftWrap.style.display = 'flex';
        leftWrap.style.alignItems = 'center';
        leftWrap.style.gap = '10px';

        var iconSpan = document.createElement('span');
        iconSpan.style.fontSize = '16px';
        iconSpan.textContent = icon;

        var textSpan = document.createElement('span');
        textSpan.textContent = message;

        leftWrap.appendChild(iconSpan);
        leftWrap.appendChild(textSpan);

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.innerHTML = '&times;';
        closeBtn.setAttribute('aria-label', 'Close notification');
        closeBtn.title = 'Dismiss';
        closeBtn.style.background = 'transparent';
        closeBtn.style.border = 'none';
        closeBtn.style.cursor = 'pointer';
        closeBtn.style.fontSize = '22px';
        closeBtn.style.lineHeight = '1';
        closeBtn.style.color = '#ffffff';
        closeBtn.style.opacity = '0.8';
        closeBtn.style.padding = '0 4px';
        closeBtn.style.display = 'grid';
        closeBtn.style.placeItems = 'center';

        closeBtn.onclick = function() {
            toast.remove();
        };

        toast.appendChild(leftWrap);
        toast.appendChild(closeBtn);

        container.appendChild(toast);

        setTimeout(function() {
            if (toast.parentNode) {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-6px)';
                setTimeout(function() { toast.remove(); }, 200);
            }
        }, 5000);
    };

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.platform-toast-item[data-auto-dismiss]').forEach(function(el) {
            var delay = parseInt(el.dataset.autoDismiss, 10) || 5000;
            setTimeout(function() {
                if (el.parentNode) {
                    el.style.opacity = '0';
                    el.style.transform = 'translateY(-6px)';
                    setTimeout(function() { el.remove(); }, 200);
                }
            }, delay);
        });
    });
    </script>
</body>
</html>
