<!DOCTYPE html>
@php
    $tenantPrimary = auth()->user()->tenant->websiteSettings->get('primary_color', root_setting('appearance_primary_color', '#5b4bff'));
    $tenantSecondary = auth()->user()->tenant->websiteSettings->get('secondary_color', root_setting('appearance_secondary_color', '#4939e8'));
    $tenantPrimaryRgb = hex_to_rgb($tenantPrimary, '91, 75, 255');
    $tenantSecondaryRgb = hex_to_rgb($tenantSecondary, '73, 56, 232');
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>@yield('title', 'Dashboard') — Trimly</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --primary: {{ $tenantPrimary }};
            --primary-dark: {{ $tenantSecondary }};
            --primary-rgb: {{ $tenantPrimaryRgb }};
            --primary-dark-rgb: {{ $tenantSecondaryRgb }};
            --primary-soft: rgba({{ $tenantPrimaryRgb }}, .10);
        }

        .sidebar-mobile-toggle {
            display: none;
            background: none;
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 8px;
            cursor: pointer;
            color: var(--text);
            align-items: center;
            justify-content: center;
            margin-right: 12px;
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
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
<body class="app-body">
    <div class="sidebar-backdrop" onclick="document.body.classList.remove('sidebar-open')"></div>
    <aside class="sidebar">
        <div class="sidebar-logo">
            <span class="sidebar-mark">T</span>
            <span>Trimly</span>
        </div>

        <div class="workspace">
            <div class="workspace-label">WORKSPACE</div>
            <div class="workspace-name">
                {{ tenant_business_name() }}
                <span class="workspace-role">{{ auth()->user()->roleLabel() }}</span>
            </div>
        </div>

        <nav class="nav">
            <a href="{{ route('workspace.dashboard') }}" class="nav-item {{ request()->routeIs('workspace.dashboard', 'dashboard') ? 'active' : '' }}">
                <span class="nav-icon">⌂</span>
                Overview
            </a>

            <div class="nav-section">MANAGE</div>

            @if (auth()->user()->hasFeature('appointments'))
                <a href="{{ route('workspace.appointments.index') }}" class="nav-item {{ request()->routeIs('workspace.appointments.*', 'appointments.*') ? 'active' : '' }}">
                    <span class="nav-icon">◷</span>
                    Appointments
                </a>
            @endif

            @if (auth()->user()->hasFeature('customers'))
                <a href="{{ route('workspace.customers.index') }}" class="nav-item {{ request()->routeIs('workspace.customers.*', 'customers.*') ? 'active' : '' }}">
                    <span class="nav-icon">♙</span>
                    Customers
                </a>
            @endif

            @if (auth()->user()->hasFeature('services'))
                <a href="{{ route('workspace.services.index') }}" class="nav-item {{ request()->routeIs('workspace.services.*', 'services.*') ? 'active' : '' }}">
                    <span class="nav-icon">✂</span>
                    Services
                </a>
            @endif

            @if (auth()->user()->hasFeature('staff'))
                <a href="{{ route('workspace.staff.index') }}" class="nav-item {{ request()->routeIs('workspace.staff.*', 'staff.*') ? 'active' : '' }}">
                    <span class="nav-icon">▣</span>
                    Staff
                </a>
            @endif

            <div class="nav-section">BUSINESS</div>

            @if (auth()->user()->hasFeature('branches'))
                <a href="{{ route('workspace.branches.index') }}" class="nav-item {{ request()->routeIs('workspace.branches.*', 'branches.*') ? 'active' : '' }}">
                    <span class="nav-icon">▤</span>
                    Branches
                </a>
            @endif

            @if (auth()->user()->hasFeature('reports'))
                <a href="{{ route('workspace.reports.index') }}" class="nav-item {{ request()->routeIs('workspace.reports.*', 'reports.*') ? 'active' : '' }}">
                    <span class="nav-icon">↗</span>
                    Reports
                </a>
            @endif

            <a href="{{ route('workspace.settings.index') }}" class="nav-item {{ request()->routeIs('workspace.settings.*', 'settings.*') ? 'active' : '' }}">
                <span class="nav-icon">⚙</span>
                Settings
            </a>

            <div class="nav-section">SYSTEM</div>

            @if (auth()->user()->role === 'manager')
                <a href="{{ route('workspace.audit.index') }}" class="nav-item {{ request()->routeIs('workspace.audit.*', 'audit.*') ? 'active' : '' }}">
                    <span class="nav-icon">🔒</span>
                    Audit Log
                </a>

                <a href="{{ route('workspace.recycle-bin.index') }}" class="nav-item {{ request()->routeIs('workspace.recycle-bin.*', 'recycle-bin.*') ? 'active' : '' }}">
                    <span class="nav-icon">🗑️</span>
                    Recycle Bin
                </a>
            @endif
        </nav>
    </aside>

    <main class="main-content">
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
                    <div class="eyebrow">@yield('eyebrow', 'OVERVIEW')</div>
                    <h1>@yield('heading', 'Dashboard')</h1>
                </div>
            </div>

            <div class="topbar-actions">
                <div class="topbar-user">
                    @if (auth()->user() && auth()->user()->avatar_url)
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="avatar" style="object-fit: cover; width: 36px; height: 36px; border-radius: 50%;">
                    @else
                        <div class="avatar">{{ auth()->user()?->initials ?? '?' }}</div>
                    @endif
                    <div>
                        <strong>{{ auth()->user()->name }}</strong>
                        <span>{{ auth()->user()->email }}</span>
                    </div>
                </div>

                <div class="topbar-divider"></div>

                <form method="POST" action="{{ route('workspace.logout') }}" class="topbar-logout-form">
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
</body>
</html>
