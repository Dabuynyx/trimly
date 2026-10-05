<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>Register Workspace — Trimly</title>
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
                <h1>Create your workspace</h1>
                <p>Register a new barbershop workspace on Trimly.</p>
            </div>

            @if ($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ request()->is('workspace/*') ? route('workspace.register.submit') : route('register.submit') }}">
                @csrf

                <div class="field">
                    <label for="name">Your full name</label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Alex Barber"
                        autocomplete="name"
                        required
                        autofocus
                    >
                </div>

                <div class="field">
                    <label for="business_name">Business / Workspace name</label>
                    <input
                        id="business_name"
                        type="text"
                        name="business_name"
                        value="{{ old('business_name', old('workspace_name')) }}"
                        placeholder="Crown Barbershop"
                        required
                    >
                </div>

                <div class="field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="owner@crownbarbershop.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="At least 8 characters"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm password</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        placeholder="Repeat your password"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <button class="auth-button" type="submit">
                    Create Workspace
                </button>
            </form>

            <div class="auth-register-prompt">
                Already have a workspace?
                <a href="{{ route('workspace.login') }}" class="auth-register-link">
                    Sign in
                </a>
            </div>

            <div class="auth-footer">
                Trimly workspace · Secure registration
            </div>
        </div>
    </section>
</div>
</body>
</html>
