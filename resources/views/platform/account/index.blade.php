@extends('platform.layouts.app')

@section('title', 'Root Account & Security')
@section('eyebrow', 'ACCOUNT')
@section('heading', 'Root Account & Security')

@php
    $sevStyles = [
        'info' => 'background:#f3f4f6;color:#374151;border:1px solid #d1d5db',
        'warning' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
        'high' => 'background:#ffedd5;color:#9a3412;border:1px solid #fdba74',
        'critical' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5',
    ];
@endphp

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage ROOT profile, authentication credentials, multi-factor security, and active sessions.</p>
    </div>
</div>

{{-- 1. Security Overview Cards --}}
<section class="panel branch-panel" style="margin-bottom: 24px; padding: 20px; background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
        {{-- 2FA Status --}}
        <div style="padding: 16px; border-radius: 10px; background: #fafafa; border: 1px solid #e5e7eb; display: flex; flex-direction: column; justify-content: space-between;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 8px;">
                Two-Factor Authentication
            </div>
            <div>
                @if ($twoFactorEnabled)
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; font-size: 13px; font-weight: 700;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981;"></span>
                        Enforced & Active
                    </span>
                @else
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: #fffbeb; color: #92400e; border: 1px solid #fde68a; font-size: 13px; font-weight: 700;">
                        <span style="width: 8px; height: 8px; border-radius: 50%; background: #f59e0b;"></span>
                        Disabled (Recommended)
                    </span>
                @endif
            </div>
            <div style="font-size: 11px; color: #9ca3af; margin-top: 8px;">
                {{ $twoFactorEnabled ? 'Authenticator App verified' : 'Action recommended' }}
            </div>
        </div>

        {{-- Active Sessions --}}
        <div style="padding: 16px; border-radius: 10px; background: #fafafa; border: 1px solid #e5e7eb; display: flex; flex-direction: column; justify-content: space-between;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 8px;">
                Active Sessions
            </div>
            <div style="font-size: 26px; font-weight: 800; color: #111827;">
                {{ $activeSessionsCount }}
            </div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 8px;">
                {{ $activeSessionsCount > 1 ? 'Current browser + ' . ($activeSessionsCount - 1) . ' other(s)' : 'Current browser only' }}
            </div>
        </div>

        {{-- Last Login --}}
        <div style="padding: 16px; border-radius: 10px; background: #fafafa; border: 1px solid #e5e7eb; display: flex; flex-direction: column; justify-content: space-between;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 8px;">
                Last Sign-In
            </div>
            <div style="font-size: 14px; font-weight: 700; color: #111827;">
                @if ($user->last_login_at)
                    {{ $user->last_login_at->format('M j, Y H:i') }}
                @elseif ($lastLoginLog)
                    {{ $lastLoginLog->created_at->format('M j, Y H:i') }}
                @else
                    Current Session
                @endif
            </div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 8px;">
                IP: {{ $user->last_login_ip ?? request()->ip() }}
            </div>
        </div>

        {{-- Password Age --}}
        <div style="padding: 16px; border-radius: 10px; background: #fafafa; border: 1px solid #e5e7eb; display: flex; flex-direction: column; justify-content: space-between;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 8px;">
                Password Last Changed
            </div>
            <div style="font-size: 14px; font-weight: 700; color: #111827;">
                @if ($passwordChangedAt)
                    {{ $passwordChangedAt->format('M j, Y') }}
                @else
                    Original Setup
                @endif
            </div>
            <div style="font-size: 11px; margin-top: 8px;">
                @if ($passwordOutdated)
                    <span style="color: #dc2626; font-weight: 650;">⚠️ Older than 90 days</span>
                @else
                    <span style="color: #059669; font-weight: 650;">✓ Up to date</span>
                @endif
            </div>
        </div>

        {{-- Security Events (30d) --}}
        <div style="padding: 16px; border-radius: 10px; background: #fafafa; border: 1px solid #e5e7eb; display: flex; flex-direction: column; justify-content: space-between;">
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; margin-bottom: 8px;">
                Security Events (30d)
            </div>
            <div style="font-size: 26px; font-weight: 800; color: #111827;">
                {{ $recentSecurityEventsCount }}
            </div>
            <div style="font-size: 11px; color: #6b7280; margin-top: 8px;">
                Logged in platform audit
            </div>
        </div>
    </div>
</section>

{{-- Newly Generated Recovery Codes Banner (Shown upon 2FA enable or regenerate) --}}
@if (session('new_recovery_codes'))
    <section class="panel branch-panel" style="margin-bottom: 24px; padding: 24px; background: #ecfdf5; border: 2px solid #059669; border-radius: 12px;">
        <div style="display: flex; align-items: flex-start; gap: 16px;">
            <div style="font-size: 28px;">🔑</div>
            <div style="flex: 1;">
                <h2 style="font-size: 18px; font-weight: 800; color: #065f46; margin: 0 0 6px;">Save Your Emergency Recovery Codes</h2>
                <p style="font-size: 13px; color: #047857; margin: 0 0 16px;">
                    These recovery codes can be used to sign in if you lose access to your authenticator app. <strong>Each code may only be used once.</strong> Store them in a secure password manager.
                </p>

                <div id="recovery-codes-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; background: #ffffff; padding: 16px; border-radius: 8px; border: 1px solid #a7f3d0; margin-bottom: 16px;">
                    @foreach (session('new_recovery_codes') as $code)
                        <div style="font-family: monospace; font-size: 15px; font-weight: 700; letter-spacing: 1px; color: #111827; padding: 6px 10px; background: #f9fafb; border-radius: 6px; border: 1px solid #e5e7eb; text-align: center;">
                            {{ $code }}
                        </div>
                    @endforeach
                </div>

                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <button type="button" onclick="copyRecoveryCodes()" class="primary-button" style="background: #059669;">
                        Copy All Codes
                    </button>
                    <button type="button" onclick="downloadRecoveryCodes()" class="secondary-button">
                        Download .txt
                    </button>
                </div>
            </div>
        </div>
    </section>

    <script>
    function copyRecoveryCodes() {
        var codes = @json(session('new_recovery_codes'));
        navigator.clipboard.writeText(codes.join('\n')).then(function() {
            alert('Recovery codes copied to clipboard!');
        });
    }
    function downloadRecoveryCodes() {
        var codes = @json(session('new_recovery_codes'));
        var text = "Trimly Root Emergency Recovery Codes\nGenerated: " + (new Date().toISOString()) + "\n\n" + codes.join("\n");
        var element = document.createElement('a');
        element.setAttribute('href', 'data:text/plain;charset=utf-8,' + encodeURIComponent(text));
        element.setAttribute('download', 'trimly-root-recovery-codes.txt');
        element.style.display = 'none';
        document.body.appendChild(element);
        element.click();
        document.body.removeChild(element);
    }
    </script>
@endif

{{-- Unlocked Existing Recovery Codes Display --}}
@if (session('viewed_recovery_codes'))
    <section class="panel branch-panel" style="margin-bottom: 24px; padding: 24px; background: #eff6ff; border: 2px solid #3b82f6; border-radius: 12px;">
        <div style="display: flex; align-items: flex-start; gap: 16px;">
            <div style="font-size: 28px;">👁️</div>
            <div style="flex: 1;">
                <h2 style="font-size: 18px; font-weight: 800; color: #1e40af; margin: 0 0 6px;">Your Remaining Recovery Codes</h2>
                <p style="font-size: 13px; color: #1d4ed8; margin: 0 0 16px;">
                    Below are your active, unused recovery codes. Keep them private and secure.
                </p>

                @if (empty(session('viewed_recovery_codes')))
                    <div style="padding: 16px; background: #ffffff; border-radius: 8px; color: #dc2626; font-weight: 600; font-size: 13px;">
                        No unused recovery codes remaining! Please regenerate new recovery codes immediately.
                    </div>
                @else
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; background: #ffffff; padding: 16px; border-radius: 8px; border: 1px solid #bfdbfe; margin-bottom: 16px;">
                        @foreach (session('viewed_recovery_codes') as $code)
                            <div style="font-family: monospace; font-size: 15px; font-weight: 700; letter-spacing: 1px; color: #111827; padding: 6px 10px; background: #f9fafb; border-radius: 6px; border: 1px solid #e5e7eb; text-align: center;">
                                {{ $code }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif

<div class="settings-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 24px; margin-bottom: 24px;">

    {{-- 2. Profile Information & Avatar --}}
    <section class="settings-card" style="background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div class="settings-card-header" style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #f3f4f6;">
            <div class="settings-card-icon" style="font-size: 24px; width: 44px; height: 44px; border-radius: 10px; background: #f3f4f6; display: grid; place-items: center;">
                <span>👤</span>
            </div>
            <div>
                <h2 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0;">Profile Information</h2>
                <p style="font-size: 13px; color: #6b7280; margin: 2px 0 0;">Manage your ROOT administrator identity and profile photo.</p>
            </div>
        </div>

        {{-- Avatar Section --}}
        <div style="display: flex; align-items: center; gap: 20px; padding: 16px; background: #fafafa; border-radius: 10px; border: 1px solid #f3f4f6; margin-bottom: 20px;">
            <div style="position: relative;">
                @if ($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                @else
                    <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--primary, #5b4bff); color: white; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 800; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
            </div>

            <div style="flex: 1;">
                <div style="font-weight: 700; font-size: 14px; color: #111827; margin-bottom: 4px;">Profile Photo</div>
                <p style="font-size: 12px; color: #6b7280; margin: 0 0 10px;">JPEG, PNG, WebP, GIF up to 2MB. Appears in the topbar and platform logs.</p>

                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <form method="POST" action="{{ route('platform.account.avatar.upload') }}" enctype="multipart/form-data" style="display: inline-flex; align-items: center; gap: 8px;">
                        @csrf
                        <input type="file" name="avatar" id="avatar-file-input" accept="image/png,image/jpeg,image/webp,image/gif" style="display: none;" onchange="this.form.submit()">
                        <button type="button" onclick="document.getElementById('avatar-file-input').click()" class="secondary-button" style="padding: 6px 14px; font-size: 12px;">
                            {{ $user->avatar_path ? 'Change Photo' : 'Upload Photo' }}
                        </button>
                    </form>

                    @if ($user->avatar_path)
                        <form method="POST" action="{{ route('platform.account.avatar.remove') }}" onsubmit="return confirm('Remove your profile picture?');" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="background: transparent; border: 1px solid #fee2e2; color: #dc2626; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">
                                Remove
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Name Form --}}
        <form method="POST" action="{{ route('platform.account.profile') }}">
            @csrf
            @method('PUT')

            <div class="field" style="margin-bottom: 16px;">
                <label for="name" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Administrator Full Name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px; padding: 12px 14px; background: #f9fafb; border-radius: 8px; font-size: 12px;">
                <div>
                    <span style="color: #6b7280;">Platform Role:</span>
                    <strong style="color: #111827; display: block;">{{ $user->roleLabel() }}</strong>
                </div>
                <div>
                    <span style="color: #6b7280;">Account Created:</span>
                    <strong style="color: #111827; display: block;">{{ $user->created_at ? $user->created_at->format('M j, Y') : 'N/A' }}</strong>
                </div>
            </div>

            <button type="submit" class="primary-button">Save Profile Details</button>
        </form>
    </section>

    {{-- 3. Email & Password Credentials --}}
    <section class="settings-card" style="background: white; border-radius: 12px; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div class="settings-card-header" style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #f3f4f6;">
            <div class="settings-card-icon" style="font-size: 24px; width: 44px; height: 44px; border-radius: 10px; background: #f3f4f6; display: grid; place-items: center;">
                <span>✉️</span>
            </div>
            <div>
                <h2 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0;">Change ROOT Email</h2>
                <p style="font-size: 13px; color: #6b7280; margin: 2px 0 0;">Updating your administrative email requires reauthentication.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('platform.account.email') }}">
            @csrf
            @method('PUT')

            <div class="field" style="margin-bottom: 14px;">
                <label for="current_email" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Current Email</label>
                <input type="text" id="current_email" value="{{ $user->email }}" disabled style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; background: #f9fafb; color: #6b7280; font: inherit;">
            </div>

            <div class="field" style="margin-bottom: 14px;">
                <label for="email" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">New Email Address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="new-root@trimly.com" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <div class="field" style="margin-bottom: 18px;">
                <label for="email_current_password" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">
                    Confirm Current Password <span style="color: #dc2626;">*</span>
                </label>
                <input type="password" id="email_current_password" name="current_password" required placeholder="Enter your current password to authorize" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <button type="submit" class="primary-button">Update Email Address</button>
        </form>

        <hr style="margin: 28px 0; border: none; border-top: 1px solid #f3f4f6;">

        {{-- Change Password Section --}}
        <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 16px;">
            <div style="font-size: 20px;">🔒</div>
            <div>
                <h3 style="font-size: 16px; font-weight: 700; color: #111827; margin: 0;">Change ROOT Password</h3>
                <p style="font-size: 12px; color: #6b7280; margin: 2px 0 0;">Choose a strong master password (minimum 8 characters).</p>
            </div>
        </div>

        <form method="POST" action="{{ route('platform.account.password') }}">
            @csrf
            @method('PUT')

            <div class="field" style="margin-bottom: 12px;">
                <label for="pass_current_password" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Current Password</label>
                <input type="password" id="pass_current_password" name="current_password" required placeholder="Enter current password" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <div class="field" style="margin-bottom: 12px;">
                <label for="password" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">New Password</label>
                <input type="password" id="password" name="password" required minlength="8" placeholder="Enter new password (min 8 chars)" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <div class="field" style="margin-bottom: 18px;">
                <label for="password_confirmation" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Confirm New Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" placeholder="Confirm new password" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <button type="submit" class="primary-button">Update ROOT Password</button>
        </form>
    </section>

</div>

{{-- 4. Two-Factor Authentication (2FA) Module --}}
<section class="panel branch-panel" style="margin-bottom: 24px; padding: 24px; background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #f3f4f6;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div class="settings-card-icon" style="font-size: 24px; width: 44px; height: 44px; border-radius: 10px; background: {{ $twoFactorEnabled ? '#ecfdf5' : '#fffbeb' }}; display: grid; place-items: center;">
                <span>🛡️</span>
            </div>
            <div>
                <h2 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0;">Two-Factor Authentication (TOTP)</h2>
                <p style="font-size: 13px; color: #6b7280; margin: 2px 0 0;">Secure your administrative account using an authenticator app (RFC 6238 standard).</p>
            </div>
        </div>

        <div>
            @if ($twoFactorEnabled)
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 999px; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; font-size: 13px; font-weight: 700;">
                    ✓ 2FA Active & Enforced
                </span>
            @else
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 999px; background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; font-size: 13px; font-weight: 700;">
                    ⚠️ Not Enabled
                </span>
            @endif
        </div>
    </div>

    @if (! $twoFactorEnabled && ! $setupSecret)
        {{-- State A: 2FA Disabled, not in setup --}}
        <div style="max-width: 680px;">
            <p style="font-size: 14px; color: #4b5563; line-height: 1.6; margin-bottom: 16px;">
                Two-Factor Authentication adds an indispensable layer of security to your ROOT credentials. When enabled, signing in requires your password plus a 6-digit one-time passcode generated by your authenticator app (Google Authenticator, Apple Passwords, 1Password, Authy, etc.).
            </p>
            <form method="POST" action="{{ route('platform.account.2fa.setup') }}">
                @csrf
                <button type="submit" class="primary-button" style="display: inline-flex; align-items: center; gap: 8px;">
                    <span>🛡️</span> Start 2FA Setup Wizard
                </button>
            </form>
        </div>

    @elseif (! $twoFactorEnabled && $setupSecret)
        {{-- State B: 2FA In Setup Wizard --}}
        <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                <h3 style="font-size: 16px; font-weight: 800; color: #111827; margin: 0;">Scan Authenticator QR Code</h3>
                <form method="POST" action="{{ route('platform.account.2fa.cancel') }}" style="margin: 0;">
                    @csrf
                    <button type="submit" style="background: transparent; border: none; color: #6b7280; font-size: 13px; cursor: pointer; text-decoration: underline;">
                        Cancel Setup
                    </button>
                </form>
            </div>

            <div style="display: flex; gap: 24px; flex-wrap: wrap; align-items: center; margin-bottom: 24px;">
                <div style="background: white; padding: 14px; border-radius: 10px; border: 1px solid #e5e7eb; display: inline-block; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                    {!! $setupQrSvg !!}
                </div>

                <div style="flex: 1; min-width: 280px;">
                    <h4 style="font-size: 14px; font-weight: 700; color: #111827; margin: 0 0 8px;">Manual Setup Key</h4>
                    <p style="font-size: 12px; color: #6b7280; margin: 0 0 10px;">
                        If you cannot scan the QR code, copy and paste this key into your authenticator application:
                    </p>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
                        <input type="text" value="{{ $setupSecret }}" readonly style="font-family: monospace; font-size: 14px; font-weight: 700; letter-spacing: 2px; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; background: white; width: 100%; max-width: 380px;">
                        <button type="button" onclick="navigator.clipboard.writeText('{{ $setupSecret }}'); alert('Secret copied!');" class="secondary-button" style="padding: 8px 12px; font-size: 12px;">
                            Copy
                        </button>
                    </div>

                    <a href="{{ $otpAuthUri }}" class="secondary-button" style="font-size: 12px; padding: 6px 12px; display: inline-flex; align-items: center; gap: 6px;">
                        ↗ Open in Default Authenticator App
                    </a>
                </div>
            </div>

            {{-- Step 2 Confirmation Code --}}
            <div style="border-top: 1px solid #e5e7eb; padding-top: 20px;">
                <h4 style="font-size: 14px; font-weight: 700; color: #111827; margin: 0 0 8px;">Verify Code & Enable</h4>
                <p style="font-size: 13px; color: #6b7280; margin: 0 0 14px;">Enter the 6-digit one-time code shown in your authenticator app to confirm setup and activate 2FA:</p>

                <form method="POST" action="{{ route('platform.account.2fa.enable') }}" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                    @csrf
                    <input type="text" name="code" required maxlength="6" placeholder="000000" autocomplete="one-time-code" style="width: 140px; height: 42px; font-size: 18px; font-weight: 800; letter-spacing: 4px; text-align: center; border: 1px solid #d1d5db; border-radius: 8px; background: white;">
                    <button type="submit" class="primary-button" style="height: 42px;">Verify Code & Activate 2FA</button>
                </form>
            </div>
        </div>

    @else
        {{-- State C: 2FA Is Enabled --}}
        <div>
            <p style="font-size: 14px; color: #4b5563; line-height: 1.6; margin-bottom: 20px;">
                Two-Factor Authentication is currently protecting your ROOT administrator account. Every login requires verification via your authenticator app.
            </p>

            <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                {{-- View recovery codes button --}}
                <button type="button" onclick="openModal('view-recovery-modal')" class="secondary-button" style="display: inline-flex; align-items: center; gap: 6px;">
                    👁️ View Unused Recovery Codes
                </button>

                {{-- Regenerate recovery codes button --}}
                <button type="button" onclick="openModal('regen-recovery-modal')" class="secondary-button" style="display: inline-flex; align-items: center; gap: 6px;">
                    🔄 Regenerate Recovery Codes
                </button>

                {{-- Disable 2FA button --}}
                <button type="button" onclick="openModal('disable-2fa-modal')" style="background: transparent; border: 1px solid #fca5a5; color: #dc2626; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;">
                    Disable Two-Factor Authentication
                </button>
            </div>
        </div>
    @endif
</section>

{{-- 5. Active Sessions Management --}}
<section class="panel branch-panel" style="margin-bottom: 24px; padding: 24px; background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #f3f4f6;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div class="settings-card-icon" style="font-size: 24px; width: 44px; height: 44px; border-radius: 10px; background: #f3f4f6; display: grid; place-items: center;">
                <span>💻</span>
            </div>
            <div>
                <h2 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0;">Active ROOT Sessions</h2>
                <p style="font-size: 13px; color: #6b7280; margin: 2px 0 0;">View devices currently signed into the ROOT platform and revoke unauthorized access.</p>
            </div>
        </div>

        @if ($activeSessions->where('is_current', false)->count() > 0)
            <button type="button" onclick="openModal('revoke-others-modal')" style="background: #dc2626; color: white; border: none; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer;">
                Log Out All Other Sessions
            </button>
        @endif
    </div>

    <div class="branch-table-wrap" style="overflow-x: auto;">
        <table class="branch-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 2px solid #e5e7eb; text-align: left; color: #4b5563;">
                    <th style="padding: 10px 12px;">Device / System</th>
                    <th style="padding: 10px 12px;">Browser</th>
                    <th style="padding: 10px 12px;">IP Address</th>
                    <th style="padding: 10px 12px;">Last Activity</th>
                    <th style="padding: 10px 12px;">Status</th>
                    <th style="padding: 10px 12px; text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activeSessions as $s)
                    <tr style="border-bottom: 1px solid #f3f4f6;">
                        <td style="padding: 12px 12px;">
                            <span style="font-size: 16px; margin-right: 6px;">{{ $s->device_icon }}</span>
                            <strong>{{ $s->platform }}</strong> ({{ $s->device_type }})
                        </td>
                        <td style="padding: 12px 12px; color: #374151;">
                            {{ $s->browser }}
                        </td>
                        <td style="padding: 12px 12px; font-family: monospace; color: #4b5563;">
                            {{ $s->ip_address }}
                        </td>
                        <td style="padding: 12px 12px; color: #6b7280;" title="{{ $s->last_activity_formatted }}">
                            {{ $s->last_activity_time }}
                        </td>
                        <td style="padding: 12px 12px;">
                            @if ($s->is_current)
                                <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; background: #ecfdf5; color: #065f46; font-weight: 700; font-size: 11px; border: 1px solid #a7f3d0;">
                                    <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981;"></span>
                                    Current Session
                                </span>
                            @else
                                <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; background: #f3f4f6; color: #4b5563; font-weight: 600; font-size: 11px; border: 1px solid #e5e7eb;">
                                    Active
                                </span>
                            @endif
                        </td>
                        <td style="padding: 12px 12px; text-align: right;">
                            @if ($s->is_current)
                                <span style="font-size: 12px; color: #9ca3af; font-style: italic;">This Device</span>
                            @else
                                <form method="POST" action="{{ route('platform.account.sessions.revoke', $s->id) }}" onsubmit="return confirm('Terminate this session? The device will be logged out.');" style="display: inline;">
                                    @csrf
                                    <button type="submit" style="background: transparent; border: 1px solid #fca5a5; color: #dc2626; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                                        Revoke
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 24px; text-align: center; color: #9ca3af;">No active sessions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- 6. Login & Security Audit History --}}
<section class="panel branch-panel" style="margin-bottom: 24px; padding: 24px; background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #f3f4f6;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div class="settings-card-icon" style="font-size: 24px; width: 44px; height: 44px; border-radius: 10px; background: #f3f4f6; display: grid; place-items: center;">
                <span>📜</span>
            </div>
            <div>
                <h2 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0;">ROOT Security & Login Activity</h2>
                <p style="font-size: 13px; color: #6b7280; margin: 2px 0 0;">Immutable audit trail of authentications, credential adjustments, and security events for this account.</p>
            </div>
        </div>

        <a href="{{ route('platform.audit.index') }}" class="secondary-button" style="font-size: 12px;">
            View Full Platform Audit &rarr;
        </a>
    </div>

    <div class="branch-table-wrap" style="overflow-x: auto;">
        <table class="branch-table" style="width: 100%; border-collapse: collapse; font-size: 13px;">
            <thead>
                <tr style="border-bottom: 2px solid #e5e7eb; text-align: left; color: #4b5563;">
                    <th style="padding: 10px 12px;">Event</th>
                    <th style="padding: 10px 12px;">Category</th>
                    <th style="padding: 10px 12px;">Severity</th>
                    <th style="padding: 10px 12px;">IP Address</th>
                    <th style="padding: 10px 12px;">Timestamp</th>
                    <th style="padding: 10px 12px; text-align: right;">Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($auditLogs as $log)
                    <tr style="border-bottom: 1px solid #f3f4f6;">
                        <td style="padding: 12px 12px; font-weight: 600; color: #111827;">
                            {{ ucwords(str_replace('_', ' ', $log->event)) }}
                        </td>
                        <td style="padding: 12px 12px; color: #4b5563;">
                            {{ ucwords(str_replace('_', ' ', $log->category ?? 'general')) }}
                        </td>
                        <td style="padding: 12px 12px;">
                            <span style="display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; {{ $sevStyles[$log->severity ?? 'info'] ?? $sevStyles['info'] }}">
                                {{ strtoupper($log->severity ?? 'INFO') }}
                            </span>
                        </td>
                        <td style="padding: 12px 12px; font-family: monospace; color: #6b7280;">
                            {{ $log->ip_address ?? '—' }}
                        </td>
                        <td style="padding: 12px 12px; color: #6b7280;">
                            {{ $log->created_at ? $log->created_at->format('M j, Y H:i:s') : 'N/A' }}
                        </td>
                        <td style="padding: 12px 12px; text-align: right;">
                            @if (!empty($log->metadata))
                                <details style="display: inline-block; text-align: left;">
                                    <summary style="cursor: pointer; color: var(--primary, #5b4bff); font-weight: 600; font-size: 12px;">View Metadata</summary>
                                    <pre style="margin-top: 6px; padding: 8px 12px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; font-size: 11px; max-width: 320px; overflow-x: auto;">{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                </details>
                            @else
                                <span style="color: #9ca3af;">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 24px; text-align: center; color: #9ca3af;">No recent activity logs recorded for this account.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($auditLogs->hasPages())
        <div style="margin-top: 16px;">
            {{ $auditLogs->links() }}
        </div>
    @endif
</section>

{{-- Reauthentication Modals --}}

{{-- Modal 1: View Recovery Codes --}}
<div id="view-recovery-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 12px; max-width: 440px; width: calc(100% - 32px); padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
        <h3 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0 0 8px;">Reauthenticate to View Recovery Codes</h3>
        <p style="font-size: 13px; color: #6b7280; margin: 0 0 16px;">Enter your ROOT current password to reveal remaining recovery codes.</p>

        <form method="POST" action="{{ route('platform.account.2fa.recovery-codes.view') }}">
            @csrf
            <div class="field" style="margin-bottom: 16px;">
                <label for="view_modal_password" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Current Password</label>
                <input type="password" id="view_modal_password" name="current_password" required placeholder="Enter current password" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeModal('view-recovery-modal')" class="secondary-button">Cancel</button>
                <button type="submit" class="primary-button">Reveal Codes</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal 2: Regenerate Recovery Codes --}}
<div id="regen-recovery-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 12px; max-width: 440px; width: calc(100% - 32px); padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
        <h3 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0 0 8px;">Regenerate Recovery Codes</h3>
        <p style="font-size: 13px; color: #6b7280; margin: 0 0 16px;">
            Generating new recovery codes will instantly invalidate all previous codes. Confirm your password to proceed:
        </p>

        <form method="POST" action="{{ route('platform.account.2fa.recovery-codes') }}">
            @csrf
            <div class="field" style="margin-bottom: 16px;">
                <label for="regen_modal_password" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Current Password</label>
                <input type="password" id="regen_modal_password" name="current_password" required placeholder="Enter current password" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeModal('regen-recovery-modal')" class="secondary-button">Cancel</button>
                <button type="submit" class="primary-button" style="background: #d97706;">Regenerate New Codes</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal 3: Disable 2FA --}}
<div id="disable-2fa-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 12px; max-width: 440px; width: calc(100% - 32px); padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
        <h3 style="font-size: 18px; font-weight: 700; color: #dc2626; margin: 0 0 8px;">Disable Two-Factor Authentication</h3>
        <p style="font-size: 13px; color: #6b7280; margin: 0 0 16px;">
            Disabling 2FA lowers the security posture of the platform. Enter your current password to authorize this action:
        </p>

        <form method="POST" action="{{ route('platform.account.2fa.disable') }}">
            @csrf
            <div class="field" style="margin-bottom: 16px;">
                <label for="disable_modal_password" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Current Password</label>
                <input type="password" id="disable_modal_password" name="current_password" required placeholder="Enter current password" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeModal('disable-2fa-modal')" class="secondary-button">Cancel</button>
                <button type="submit" style="background: #dc2626; color: white; border: none; padding: 8px 16px; border-radius: 8px; font-weight: 700; cursor: pointer;">
                    Disable 2FA
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Modal 4: Revoke All Other Sessions --}}
<div id="revoke-others-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 99999; align-items: center; justify-content: center;">
    <div style="background: white; border-radius: 12px; max-width: 440px; width: calc(100% - 32px); padding: 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
        <h3 style="font-size: 18px; font-weight: 700; color: #111827; margin: 0 0 8px;">Log Out All Other Sessions</h3>
        <p style="font-size: 13px; color: #6b7280; margin: 0 0 16px;">
            This will immediately invalidate every other active session across all devices. Your current session will remain active.
        </p>

        <form method="POST" action="{{ route('platform.account.sessions.revoke-others') }}">
            @csrf
            <div class="field" style="margin-bottom: 16px;">
                <label for="revoke_modal_password" style="display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px;">Confirm Current Password</label>
                <input type="password" id="revoke_modal_password" name="current_password" required placeholder="Enter current password to authorize" style="width: 100%; height: 40px; padding: 0 14px; border: 1px solid #e5e7eb; border-radius: 8px; font: inherit;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeModal('revoke-others-modal')" class="secondary-button">Cancel</button>
                <button type="submit" style="background: #dc2626; color: white; border: none; padding: 8px 16px; border-radius: 8px; font-weight: 700; cursor: pointer;">
                    Log Out All Others
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) {
    var m = document.getElementById(id);
    if (m) {
        m.style.display = 'flex';
        var input = m.querySelector('input[type="password"]');
        if (input) input.focus();
    }
}
function closeModal(id) {
    var m = document.getElementById(id);
    if (m) m.style.display = 'none';
}
window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('[id$="-modal"]').forEach(function(m) {
            m.style.display = 'none';
        });
    }
});
</script>
@endsection
