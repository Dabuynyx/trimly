<!DOCTYPE html>
@php
    $primaryColor = $tenant->websiteSettings->get('primary_color', root_setting('appearance_primary_color', '#5b4bff'));
    $secondaryColor = $tenant->websiteSettings->get('secondary_color', root_setting('appearance_secondary_color', '#4939e8'));
    $brandName = $tenant->websiteSettings->get('brand_name', $tenant->name);
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Client Portal') — {{ $brandName }}</title>
    <style>
        :root {
            --bg: #f8fafc;
            --surface: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --primary: {{ $primaryColor }};
            --primary-dark: {{ $secondaryColor }};
            --primary-soft: #eef2ff;
            --primary-rgb: {{ hex_to_rgb($primaryColor, '91, 75, 255') }};
            --danger: #ef4444;
            --success: #10b981;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: var(--text); background: var(--bg); line-height: 1.5; }
        .portal-shell { min-height: 100vh; display: flex; flex-direction: column; }
        .portal-header { background: #0f172a; color: white; padding: 16px 32px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .portal-header .brand { display: flex; align-items: center; gap: 12px; color: white; text-decoration: none; font-size: 18px; font-weight: 800; letter-spacing: -0.5px; }
        .portal-header .logo-mark { width: 34px; height: 34px; border-radius: 9px; background: var(--primary); color: white; display: grid; place-items: center; font-weight: 800; font-size: 15px; }
        .portal-header .nav-links { display: flex; align-items: center; gap: 20px; }
        .portal-header .nav-link { color: #cbd5e1; font-size: 13px; font-weight: 600; text-decoration: none; transition: color 0.15s; }
        .portal-header .nav-link:hover, .portal-header .nav-link.active { color: white; }
        .portal-main { flex: 1; padding: 40px 24px; max-width: 1000px; margin: 0 auto; width: 100%; }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 28px; box-shadow: 0 4px 20px rgba(15,23,42,0.03); margin-bottom: 24px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 9px 18px; min-height: 42px; border-radius: 10px; font-size: 13px; font-weight: 700; cursor: pointer; border: 0; text-decoration: none; transition: all 0.15s; }
        .btn-primary { color: white; background: var(--primary); box-shadow: 0 4px 12px rgba(var(--primary-rgb), .2); }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }
        .btn-secondary { color: #334155; background: white; border: 1px solid var(--border); }
        .btn-secondary:hover { background: #f1f5f9; }
        .btn-danger { color: white; background: var(--danger); }
        .btn-danger:hover { background: #dc2626; }
        .field { margin-bottom: 18px; }
        .field label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 650; color: var(--text); }
        .field input, .field select, .field textarea { width: 100%; min-height: 42px; padding: 9px 14px; border: 1px solid var(--border); border-radius: 10px; outline: none; background: var(--surface); color: var(--text); font: inherit; font-size: 14px; }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(var(--primary-rgb), .12); }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .badge-pending { background: #fef3c7; color: #d97706; }
        .badge-confirmed { background: #ecfdf5; color: #059669; }
        .badge-cancelled { background: #fee2e2; color: #dc2626; }
        .badge-completed { background: #e0e7ff; color: #4338ca; }
        .alert-error { padding: 14px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: var(--danger); font-size: 13px; margin-bottom: 20px; }
        .alert-success { padding: 14px 16px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: var(--success); font-size: 13px; margin-bottom: 20px; }
        .time-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; margin-top: 10px; }
        .time-slot { padding: 12px 10px; border: 1.5px solid var(--border); border-radius: 10px; text-align: center; cursor: pointer; font-size: 13px; font-weight: 650; background: var(--surface); transition: all .15s; }
        .time-slot:hover { border-color: var(--primary); background: var(--primary-soft); }
        .time-slot.selected { background: var(--primary); color: white; border-color: var(--primary); }
        @media (max-width: 768px) {
            .portal-header { flex-direction: column; gap: 12px; align-items: flex-start; padding: 16px; }
            .portal-header .nav-links { width: 100%; justify-content: space-between; flex-wrap: wrap; }
            .portal-main { padding: 20px 16px; }
            .card { padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="portal-shell">
        <header class="portal-header">
            <a href="{{ route('tenant.website', $tenant->slug) }}" class="brand">
                <div class="logo-mark">{{ substr($brandName, 0, 1) }}</div>
                <span>{{ $brandName }} &middot; <span style="font-weight:400;font-size:14px;color:#cbd5e1">Client Portal</span></span>
            </a>

            <nav class="nav-links">
                @auth
                    <a href="{{ route('customer.dashboard', $tenant->slug) }}" class="nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">Appointments</a>
                    <a href="{{ route('customer.profile', $tenant->slug) }}" class="nav-link {{ request()->routeIs('customer.profile') ? 'active' : '' }}">Profile</a>
                    <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="min-height:34px;padding:4px 14px;font-size:12px">+ Book Appointment</a>
                    <form method="POST" action="{{ route('customer.logout', $tenant->slug) }}" style="display:inline">
                        @csrf
                        <button type="submit" class="nav-link" style="background:none;border:none;cursor:pointer;padding:0;font:inherit">Sign Out</button>
                    </form>
                @else
                    <a href="{{ route('tenant.website', $tenant->slug) }}" class="nav-link">Shop Website</a>
                    <a href="{{ route('booking.index', $tenant->slug) }}" class="nav-link">Book Now</a>
                    <a href="{{ route('customer.login', $tenant->slug) }}" class="btn btn-secondary" style="min-height:34px;padding:4px 14px;font-size:12px">Sign In</a>
                @endauth
            </nav>
        </header>

        <main class="portal-main">
            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert-error">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
