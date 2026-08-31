<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Trimly Root') — Trimly</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body">
    <aside class="sidebar">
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

            <a href="{{ route('platform.clients.index') }}" class="nav-item {{ request()->routeIs('platform.clients.*') ? 'active' : '' }}">
                <span class="nav-icon">♙</span>
                Clients
            </a>

            <a href="{{ route('platform.clients.create') }}" class="nav-item {{ request()->routeIs('platform.clients.create') ? 'active' : '' }}">
                <span class="nav-icon">+</span>
                Provision Client
            </a>

            <div class="nav-section">SYSTEM</div>

            <a href="{{ route('platform.features.index') }}" class="nav-item {{ request()->routeIs('platform.features.*') ? 'active' : '' }}">
                <span class="nav-icon">⚙</span>
                Features
            </a>

            <a href="{{ route('platform.audit.index') }}" class="nav-item {{ request()->routeIs('platform.audit.*') ? 'active' : '' }}">
                <span class="nav-icon">🔒</span>
                Audit Log
            </a>
        </nav>

        <div class="sidebar-bottom">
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
                <div class="eyebrow">@yield('eyebrow', 'PLATFORM')</div>
                <h1>@yield('heading', 'Trimly Root')</h1>
            </div>
        </header>

        @if (session('success'))
            <div class="success-message" style="margin-bottom:16px">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="error" style="margin-bottom:16px">
                <ul style="margin:0;padding-left:18px">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
