<!DOCTYPE html>
@php
    $primaryColor = $tenant->websiteSettings->get('primary_color', root_setting('appearance_primary_color', '#5b4bff'));
    $secondaryColor = $tenant->websiteSettings->get('secondary_color', root_setting('appearance_secondary_color', '#4939e8'));
    $brandName = $brandName ?? $tenant->websiteSettings->get('brand_name', $tenant->name);
    $currentUser = auth()->user();
    $isCustomer = $currentUser && $currentUser->role === 'customer' && (int) $currentUser->tenant_id === (int) $tenant->id;
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Book Appointment') — {{ $brandName }}</title>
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
            --primary-dark-rgb: {{ hex_to_rgb($secondaryColor, '73, 56, 232') }};
            --primary-soft-rgb: {{ hex_to_rgb($primaryColor, '239, 237, 255') }};
            --danger: #ef4444;
            --success: #10b981;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: var(--text); background: var(--bg); line-height: 1.5; }
        .booking-shell { min-height: 100vh; display: flex; flex-direction: column; }
        .booking-header { background: #0f172a; color: white; padding: 16px 24px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .booking-header .logo { font-size: 18px; font-weight: 800; letter-spacing: -0.5px; display: flex; align-items: center; gap: 10px; color: white; text-decoration: none; }
        .booking-header .logo-mark { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 9px; background: var(--primary); font-size: 15px; font-weight: 800; color: white; }
        .booking-header .nav-actions { display: flex; align-items: center; gap: 16px; }
        .booking-header .nav-link { color: #cbd5e1; font-size: 13px; font-weight: 600; text-decoration: none; transition: color 0.15s; }
        .booking-header .nav-link:hover { color: white; }
        .booking-main { flex: 1; padding: 36px 20px; max-width: 860px; margin: 0 auto; width: 100%; }
        .booking-card { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 32px; box-shadow: 0 4px 20px rgba(15,23,42,0.03); }
        .booking-card h1 { margin: 0 0 6px; font-size: 24px; font-weight: 800; letter-spacing: -0.5px; color: var(--text); }
        .booking-card p { margin: 0 0 24px; color: var(--muted); font-size: 14px; }
        .service-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px; }
        .service-card { border: 1.5px solid var(--border); border-radius: 12px; padding: 20px; cursor: pointer; transition: all .15s ease; background: var(--surface); text-decoration: none; color: inherit; display: flex; flex-direction: column; justify-content: space-between; position: relative; }
        .service-card:hover { border-color: var(--primary); box-shadow: 0 4px 14px rgba(var(--primary-rgb), .08); transform: translateY(-2px); }
        .service-card.selected { border-color: var(--primary); background: var(--primary-soft); }
        .service-card strong { display: block; font-size: 15px; font-weight: 700; margin-bottom: 6px; color: var(--text); }
        .service-card small { color: var(--muted); font-size: 12px; line-height: 1.4; margin-bottom: 12px; display: block; }
        .service-card .price { font-size: 15px; font-weight: 800; color: var(--primary); margin-top: auto; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 20px; min-height: 44px; border-radius: 10px; font-size: 14px; font-weight: 700; cursor: pointer; border: 0; text-decoration: none; transition: all 0.15s; }
        .btn-primary { color: white; background: var(--primary); box-shadow: 0 4px 12px rgba(var(--primary-rgb), .2); }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }
        .btn-secondary { color: #334155; background: white; border: 1px solid var(--border); }
        .btn-secondary:hover { background: #f1f5f9; }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        .field { margin-bottom: 18px; }
        .field label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 650; color: var(--text); }
        .field input, .field select, .field textarea { width: 100%; min-height: 44px; padding: 10px 14px; border: 1px solid var(--border); border-radius: 10px; outline: none; background: var(--surface); color: var(--text); font: inherit; font-size: 14px; transition: border-color .15s, box-shadow .15s; }
        .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(var(--primary-rgb), .12); }
        .time-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; margin-top: 10px; }
        .time-slot { padding: 12px 10px; border: 1.5px solid var(--border); border-radius: 10px; text-align: center; cursor: pointer; font-size: 13px; font-weight: 650; background: var(--surface); transition: all .15s; }
        .time-slot:hover { border-color: var(--primary); background: var(--primary-soft); }
        .time-slot.selected { background: var(--primary); color: white; border-color: var(--primary); }
        .time-slot.unavailable { opacity: .4; cursor: not-allowed; text-decoration: line-through; }
        .steps-bar { display: flex; gap: 8px; margin-bottom: 24px; }
        .step-pill { flex: 1; height: 5px; border-radius: 3px; background: #e2e8f0; }
        .step-pill.active { background: var(--primary); }
        .alert-error { padding: 14px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: var(--danger); font-size: 13px; margin-bottom: 20px; }
        .alert-success { padding: 14px 16px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; color: var(--success); font-size: 13px; margin-bottom: 20px; }
        .success-panel { text-align: center; padding: 30px 20px; }
        .success-panel .check-circle { width: 64px; height: 64px; border-radius: 50%; background: #ecfdf5; color: #10b981; display: grid; place-items: center; margin: 0 auto 20px; font-size: 28px; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .badge-pending { background: #fef3c7; color: #d97706; }
        .badge-confirmed { background: #ecfdf5; color: #059669; }
        .badge-cancelled { background: #fee2e2; color: #dc2626; }
        .badge-completed { background: #e0e7ff; color: #4338ca; }
        .footer-note { text-align: center; margin-top: 30px; font-size: 12px; color: var(--muted); }
        .footer-note a { color: var(--muted); text-decoration: underline; }
        @media (max-width: 640px) {
            .booking-main { padding: 16px; }
            .booking-card { padding: 20px; }
            .service-grid { grid-template-columns: 1fr; }
            .booking-header { flex-direction: column; gap: 12px; align-items: flex-start; }
            .booking-header .nav-actions { width: 100%; justify-content: space-between; }
        }
    </style>
</head>
<body>
    <div class="booking-shell">
        <header class="booking-header">
            <a href="{{ route('tenant.website', $tenant->slug) }}" class="logo">
                <div class="logo-mark">{{ substr($brandName, 0, 1) }}</div>
                <span>{{ $brandName }}</span>
            </a>
            <nav class="nav-actions">
                <a href="{{ route('tenant.website', $tenant->slug) }}" class="nav-link">Shop Info</a>
                <a href="{{ route('booking.lookup', $tenant->slug) }}" class="nav-link">Find Booking</a>
                @if($isCustomer)
                    <a href="{{ route('customer.dashboard', $tenant->slug) }}" class="btn btn-secondary" style="min-height:34px;padding:4px 12px;font-size:12px">My Account</a>
                @else
                    <a href="{{ route('customer.login', $tenant->slug) }}" class="btn btn-secondary" style="min-height:34px;padding:4px 12px;font-size:12px">Client Portal</a>
                @endif
            </nav>
        </header>

        <main class="booking-main">
            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert-error">{{ session('error') }}</div>
            @endif

            @yield('content')

            <div class="footer-note">
                Powered by <a href="/">Trimly</a> &middot; Safe &amp; Verified Appointments
            </div>
        </main>
    </div>
</body>
</html>
