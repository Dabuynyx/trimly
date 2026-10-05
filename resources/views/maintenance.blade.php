<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>Under Maintenance — Trimly</title>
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
            <h2>We'll be right back.</h2>
            <p>
                @if (! empty($isCustomer))
                    Online booking and customer services are currently unavailable due to scheduled maintenance.
                    Please check back shortly.
                @else
                    Trimly is currently undergoing scheduled maintenance.
                    All tenant workspaces are temporarily unavailable.
                @endif
            </p>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-header">
                <h1>{{ $headline ?? 'Under Maintenance' }}</h1>
                <p>{{ $submessage ?? 'Tenant workspaces are temporarily unavailable.' }}</p>
            </div>

            @if (empty($isCustomer))
                <div class="auth-actions">
                    <a href="{{ route('workspace.login') }}" class="auth-button" style="display: flex; align-items: center; justify-content: center; text-decoration: none;">
                        Return to Login
                    </a>
                </div>
            @endif

            <div class="auth-footer">
                @if (! empty($isCustomer))
                    Trimly · Appointments &amp; Grooming
                @else
                    Trimly platform · Maintenance mode is enabled by ROOT
                @endif
            </div>
        </div>
    </section>
</div>
</body>
</html>