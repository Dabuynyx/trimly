<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>Two-Factor Authentication — Trimly</title>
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

            <h2>Security Verification</h2>

            <p>
                Two-Factor Authentication is enabled for your account. Verify your identity with your authenticator code or an emergency recovery code.
            </p>

            <div class="auth-features">
                <span class="auth-feature">Encrypted TOTP</span>
                <span class="auth-feature">Recovery Codes</span>
                <span class="auth-feature">Zero-Trust Audit</span>
            </div>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <div class="auth-card-header">
                <div style="font-size:36px;margin-bottom:12px">🛡️</div>
                <h1>Two-Factor Challenge</h1>
                <p>Authenticating as <strong style="color:var(--primary,#5b4bff)">{{ $user->email }}</strong></p>
            </div>

            @if ($errors->any())
                <div class="error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('workspace.2fa.verify') }}" id="two-factor-form">
                @csrf

                <div class="field" id="totp-field">
                    <label for="code" id="code-label">Authentication Code</label>
                    <input
                        id="code"
                        type="text"
                        name="code"
                        placeholder="e.g. 123456"
                        autocomplete="one-time-code"
                        inputmode="numeric"
                        maxlength="15"
                        required
                        autofocus
                        style="letter-spacing: 2px; font-size: 18px; font-weight: 700; text-align: center;"
                    >
                    <p id="helper-text" style="font-size: 12px; color: #6b7280; margin-top: 6px;">
                        Enter the 6-digit code from your authenticator app.
                    </p>
                </div>

                <button type="submit" class="auth-button" style="margin-top: 8px;">
                    Verify & Continue
                </button>
            </form>

            <div style="margin-top: 20px; display: flex; flex-direction: column; gap: 10px; text-align: center;">
                <button type="button" id="toggle-recovery-btn" style="background: transparent; border: none; color: var(--primary,#5b4bff); font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: underline;">
                    Use an emergency recovery code instead
                </button>

                <form method="POST" action="{{ route('workspace.2fa.cancel') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" style="background: transparent; border: none; color: #6b7280; font-size: 13px; cursor: pointer;">
                        &larr; Cancel and return to login
                    </button>
                </form>
            </div>
        </div>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var toggleBtn = document.getElementById('toggle-recovery-btn');
    var codeLabel = document.getElementById('code-label');
    var codeInput = document.getElementById('code');
    var helperText = document.getElementById('helper-text');
    var isRecovery = false;

    toggleBtn.addEventListener('click', function() {
        isRecovery = !isRecovery;
        if (isRecovery) {
            codeLabel.textContent = 'Recovery Code';
            codeInput.placeholder = 'e.g. A1B2C-D3E4F';
            codeInput.setAttribute('inputmode', 'text');
            codeInput.removeAttribute('maxlength');
            helperText.textContent = 'Enter one of your 10-character emergency recovery codes.';
            toggleBtn.textContent = 'Use an authenticator app code instead';
        } else {
            codeLabel.textContent = 'Authentication Code';
            codeInput.placeholder = 'e.g. 123456';
            codeInput.setAttribute('inputmode', 'numeric');
            codeInput.setAttribute('maxlength', '15');
            helperText.textContent = 'Enter the 6-digit code from your authenticator app.';
            toggleBtn.textContent = 'Use an emergency recovery code instead';
        }
        codeInput.value = '';
        codeInput.focus();
    });
});
</script>
</body>
</html>
