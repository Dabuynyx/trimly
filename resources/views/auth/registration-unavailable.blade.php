<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>Registration Unavailable — Trimly</title>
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
                <h1>Registration Unavailable</h1>
                <p>Public registration is currently unavailable.</p>
            </div>

            <div style="padding: 18px; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 14px; line-height: 1.6; margin-bottom: 24px;">
                <p style="margin: 0 0 8px 0; font-weight: 600; color: #1e293b;">Notice:</p>
                {{ $message ?? 'Public registration for new business workspaces is currently closed by platform administrators. If you need an account, please reach out directly to your Trimly administrator or support team.' }}
            </div>

            <a href="{{ route('workspace.login') }}" class="auth-button" style="text-decoration: none;">
                Return to Sign in
            </a>

            <div class="auth-footer">
                Trimly workspace · System notification
            </div>
        </div>
    </section>
</div>
</body>
</html>
