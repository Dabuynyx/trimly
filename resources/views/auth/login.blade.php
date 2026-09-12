<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

            @if ($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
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
                    <a href="{{ route('register') }}" class="auth-register-link">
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
