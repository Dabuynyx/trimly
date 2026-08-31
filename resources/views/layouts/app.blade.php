<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — Trimly</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">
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
            <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="nav-icon">⌂</span>
                Overview
            </a>

            <div class="nav-section">MANAGE</div>

            @if (auth()->user()->hasFeature('appointments'))
                <a href="{{ route('appointments.index') }}" class="nav-item {{ request()->routeIs('appointments.*') ? 'active' : '' }}">
                    <span class="nav-icon">◷</span>
                    Appointments
                </a>
            @endif

            @if (auth()->user()->hasFeature('customers'))
                <a href="{{ route('customers.index') }}" class="nav-item {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                    <span class="nav-icon">♙</span>
                    Customers
                </a>
            @endif

            @if (auth()->user()->hasFeature('services'))
                <a href="{{ route('services.index') }}" class="nav-item {{ request()->routeIs('services.*') ? 'active' : '' }}">
                    <span class="nav-icon">✂</span>
                    Services
                </a>
            @endif

            @if (auth()->user()->hasFeature('staff'))
                <a href="{{ route('staff.index') }}" class="nav-item {{ request()->routeIs('staff.*') ? 'active' : '' }}">
                    <span class="nav-icon">▣</span>
                    Staff
                </a>
            @endif

            <div class="nav-section">BUSINESS</div>

            @if (auth()->user()->hasFeature('branches'))
                <a href="{{ route('branches.index') }}" class="nav-item {{ request()->routeIs('branches.*') ? 'active' : '' }}">
                    <span class="nav-icon">▤</span>
                    Branches
                </a>
            @endif

            @if (auth()->user()->hasFeature('reports'))
                <a href="{{ route('reports.index') }}" class="nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <span class="nav-icon">↗</span>
                    Reports
                </a>
            @endif
        </nav>

        <div class="sidebar-bottom">
            @if (auth()->user()->role === 'manager')
                <a href="{{ route('audit.index') }}" class="nav-item {{ request()->routeIs('audit.*') ? 'active' : '' }}" style="margin-bottom:8px">
                    <span class="nav-icon">🔒</span>
                    Audit Log
                </a>
            @endif

            <a href="{{ route('settings.index') }}" class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}" style="margin-bottom:8px">
                <span class="nav-icon">⚙</span>
                Settings
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout-button" type="submit">
                    <span>↪</span>
                    Sign out
                </button>
            </form>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <div class="eyebrow">@yield('eyebrow', 'OVERVIEW')</div>
                <h1>@yield('heading', 'Dashboard')</h1>
            </div>

            <div class="topbar-user">
                <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div>
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>{{ auth()->user()->email }}</span>
                </div>
            </div>
        </header>

        @yield('content')
    </main>
</body>
</html>
