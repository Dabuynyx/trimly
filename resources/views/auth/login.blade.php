<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>Sign in — Trimly</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-page">
    <section class="auth-brand">
        <div class="auth-brand-content">
            <div class="logo">
                <span class="logo-mark">T</span>
                <span>Trimly</span>
            </div>

            <h2>Run your shop.<br>Beautifully.</h2>

            <p>
                Manage your barbershop, team, customers and appointments
                from one simple workspace.
            </p>

            <div class="auth-features">
                <span class="auth-feature">Appointments</span>
                <span class="auth-feature">Customers</span>
                <span class="auth-feature">Branches</span>
                <span class="auth-feature">Team</span>
            </div>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-header">
                <h1>Welcome back</h1>
                <p>Sign in to your Trimly workspace.</p>
            </div>

            @if (session('customer_portal_redirect'))
                <div class="auth-customer-prompt" style="margin-bottom: 22px; padding: 18px; background: #eff6ff; border: 1.5px solid #93c5fd; border-radius: 12px; text-align: center; box-shadow: 0 4px 14px rgba(59, 130, 246, 0.12);">
                    <div style="font-size: 14px; font-weight: 750; color: #1e40af; margin-bottom: 6px;">
                        ⚠️ Wrong domain?
                    </div>
                    <p style="font-size: 13.5px; color: #1e3a8a; margin: 0 0 14px; line-height: 1.45;">
                        Are you a customer for <strong>{{ session('customer_portal_redirect')['tenant_name'] }}</strong>? This page is for workplace staff &amp; managers only.
                    </p>
                    <a href="{{ session('customer_portal_redirect')['url'] }}" style="display: inline-flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 11px 16px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 8px; font-size: 13.5px; font-weight: 750; transition: background 0.15s ease; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3);">
                        Sign in to {{ session('customer_portal_redirect')['tenant_name'] }} Customer Portal &rarr;
                    </a>
                </div>
            @endif

            @if ($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('workspace.login.submit') }}">
                @csrf

                <div class="field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                        autofocus
                    >
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button class="auth-button" type="submit">
                    Sign in
                </button>
            </form>

            @if ($allowRegistration ?? \App\Services\RegistrationService::isRegistrationAllowed())
                <div class="auth-register-prompt">
                    <a href="{{ route('workspace.register') }}" class="auth-register-link">
                        New to Trimly? <strong>Create your workspace</strong>
                    </a>
                </div>
            @endif

            <div class="auth-footer">
                Trimly workspace · Secure access
            </div>
        </div>
    </section>
</div>
</body>
</html>
