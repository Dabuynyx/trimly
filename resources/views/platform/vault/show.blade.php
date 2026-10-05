@extends('platform.layouts.app')

@section('title', 'Credential Details — ' . $account->name)
@section('eyebrow', 'CREDENTIAL VAULT')
@section('heading', 'Account Credential Profile')

@php
    $roleBadges = [
        'root' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5',
        'manager' => 'background:#ede9fe;color:#5b21b6;border:1px solid #c4b5fd',
        'staff' => 'background:#e0f2fe;color:#075985;border:1px solid #7dd3fc',
    ];

    $sevStyles = [
        'info' => 'background:#f3f4f6;color:#374151;border:1px solid #d1d5db',
        'warning' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
        'high' => 'background:#ffedd5;color:#9a3412;border:1px solid #fdba74',
        'critical' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5',
    ];

    $isRevealed = session('revealed_user_id') === $account->id && session()->has('revealed_password');
    $revealedSecret = session('revealed_password');
@endphp

@section('content')
<div class="client-header-banner" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;padding:20px 24px;background:white;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,0.05)">
    <div style="display:flex;align-items:center;gap:16px">
        @if ($account->avatar_url)
            <img src="{{ $account->avatar_url }}" alt="{{ $account->name }}" style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb">
        @else
            <div style="width:48px;height:48px;border-radius:50%;background:#f3f4f6;color:#4b5563;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:18px;border:1px solid #e5e7eb">
                {{ strtoupper(substr($account->name, 0, 1)) }}
            </div>
        @endif
        <div>
            <div style="display:flex;align-items:center;gap:10px">
                <h1 style="font-size:22px;font-weight:700;margin:0;color:#111827">{{ $account->name }}</h1>
            <span style="display:inline-block;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:600;text-transform:uppercase;{{ $roleBadges[$account->role] ?? 'background:#f3f4f6;color:#374151' }}">
                {{ $account->role }}
            </span>
            @if ($account->is_active)
                <span style="display:inline-flex;align-items:center;gap:4px;color:#059669;font-weight:600;font-size:12px;background:#ecfdf5;border:1px solid #a7f3d0;padding:2px 8px;border-radius:999px">
                    <span style="width:6px;height:6px;border-radius:50%;background:#10b981"></span>
                    Active
                </span>
            @else
                <span style="display:inline-flex;align-items:center;gap:4px;color:#dc2626;font-weight:600;font-size:12px;background:#fee2e2;border:1px solid #fca5a5;padding:2px 8px;border-radius:999px">
                    <span style="width:6px;height:6px;border-radius:50%;background:#ef4444"></span>
                    Frozen
                </span>
            @endif
        </div>
        <p style="font-size:13px;color:#6b7280;margin:6px 0 0">
            <span>{{ $account->email }}</span>
            <span style="margin:0 6px">•</span>
            <span>Tenant: {{ $account->tenant ? $account->tenant->name : 'Platform (Root)' }}</span>
            <span style="margin:0 6px">•</span>
            <span>Created: {{ $account->created_at ? $account->created_at->format('M j, Y H:i') : 'N/A' }}</span>
        </p>
    </div>

    <div style="display:flex;gap:10px;align-items:center">
        <a href="{{ route('platform.vault.index') }}" class="secondary-button" style="display:inline-flex;align-items:center;gap:6px">
            ← Back to Vault
        </a>

        @if ($account->id !== auth()->id())
            @if ($account->is_active)
                <form method="POST" action="{{ route('platform.vault.freeze', $account) }}" onsubmit="return confirm('Freeze account for {{ addslashes($account->name) }}? This will terminate active sessions and block login.')" style="margin:0;display:inline">
                    @csrf
                    <button type="submit" class="secondary-button" style="display:inline-flex;align-items:center;gap:4px;color:#b45309;border-color:#fcd34d;background:#fffbeb">
                        <span>❄️</span> Freeze
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('platform.vault.unfreeze', $account) }}" onsubmit="return confirm('Unfreeze account for {{ addslashes($account->name) }}? This will restore login and workspace access.')" style="margin:0;display:inline">
                    @csrf
                    <button type="submit" class="secondary-button" style="display:inline-flex;align-items:center;gap:4px;color:#047857;border-color:#a7f3d0;background:#ecfdf5">
                        <span>🔓</span> Unfreeze
                    </button>
                </form>
            @endif

            <form method="POST" action="{{ route('platform.vault.destroy', $account) }}" onsubmit="return confirm('PERMANENT DELETION: Are you completely sure you want to permanently delete {{ addslashes($account->name) }} ({{ addslashes($account->email) }})?\n\nThis action is IRREVERSIBLE and will completely remove the user record from the database.')" style="margin:0;display:inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="secondary-button" style="display:inline-flex;align-items:center;gap:4px;color:#b91c1c;border-color:#fca5a5;background:#fef2f2">
                    <span>🗑</span> Delete
                </button>
            </form>
        @endif

        @if ($managementUrl)
            <a href="{{ $managementUrl }}" class="secondary-button" style="display:inline-flex;align-items:center;gap:6px">
                @if ($account->role === 'root')
                    Platform Settings
                @elseif ($account->role === 'manager')
                    Manage Client
                @else
                    View Client Workspace
                @endif
                →
            </a>
        @endif
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px">
    {{-- Card 1: Account Security Overview --}}
    <section class="panel branch-panel" style="margin:0">
        <div class="panel-header" style="padding-bottom:12px;border-bottom:1px solid #f1f2f6;margin-bottom:16px">
            <h2 style="font-size:16px;font-weight:700;margin:0">Account Profile & Security</h2>
            <p style="font-size:12px;color:#6b7280;margin:2px 0 0">Account identifiers and tenancy configuration.</p>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;font-size:13px">
            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Account Name</span>
                <span style="font-weight:600;color:#111827">{{ $account->name }}</span>
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Email Address</span>
                <span style="font-weight:600;color:#111827">{{ $account->email }}</span>
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Role</span>
                <span style="font-weight:600;color:#111827">{{ $account->roleLabel() }} ({{ $account->role }})</span>
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Client Workspace</span>
                @if ($account->tenant)
                    <a href="{{ route('platform.clients.show', $account->tenant_id) }}" style="color:#4f46e5;font-weight:600;text-decoration:none">
                        {{ $account->tenant->name }} (ID: {{ $account->tenant_id }})
                    </a>
                @else
                    <span style="color:#6b7280;font-style:italic">Trimly Platform (Root)</span>
                @endif
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Account Created</span>
                <span style="color:#111827">{{ $account->created_at ? $account->created_at->format('M j, Y H:i:s') : 'N/A' }}</span>
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Last Updated</span>
                <span style="color:#111827">{{ $account->updated_at ? $account->updated_at->format('M j, Y H:i:s') : 'N/A' }}</span>
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Account State</span>
                @if ($account->is_active)
                    <span style="color:#059669;font-weight:600">Active (Access Allowed)</span>
                @else
                    <span style="color:#dc2626;font-weight:600">Frozen (Access Blocked)</span>
                @endif
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Active Sessions</span>
                <span style="font-weight:600;color:#111827">{{ $activeSessionsCount ?? 0 }} active {{ Str::plural('session', $activeSessionsCount ?? 0) }}</span>
            </div>
        </div>
    </section>

    {{-- Card 2: Password Viewer & Inspector --}}
    <section class="panel branch-panel" style="margin:0">
        <div class="panel-header" style="padding-bottom:12px;border-bottom:1px solid #f1f2f6;margin-bottom:16px">
            <h2 style="font-size:16px;font-weight:700;margin:0">Password Viewer & Inspector</h2>
            <p style="font-size:12px;color:#6b7280;margin:2px 0 0">Cryptographic status, storage integrity, and rotation health.</p>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;font-size:13px">
            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Password Status</span>
                @if (! $account->is_password_configured)
                    <span style="display:inline-flex;align-items:center;gap:4px;background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600">
                        ✕ Missing / Not Set
                    </span>
                @elseif ($account->credential_type === 'vault_managed')
                    <span style="display:inline-flex;align-items:center;gap:4px;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600">
                        🔑 Vault Managed
                    </span>
                @else
                    <span style="display:inline-flex;align-items:center;gap:4px;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600">
                        🔒 Legacy Bcrypt Hash
                    </span>
                @endif
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Hashing Algorithm</span>
                <span style="font-weight:600;color:#111827">{{ $algorithm }}</span>
            </div>

            <div style="grid-column: span 2">
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:4px">Password Viewer</span>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;padding:12px 14px;border-radius:8px">
                    @if ($isRevealed)
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <div>
                                <span style="font-family:monospace;font-size:18px;font-weight:700;color:#0f172a;letter-spacing:1px" id="revealed-credential">
                                    {{ $revealedSecret }}
                                </span>
                                <div style="font-size:11px;color:#059669;font-weight:600;margin-top:4px">
                                    ✓ Decrypted via AES-256 (Visible for this request only)
                                </div>
                            </div>
                            <button type="button" onclick="navigator.clipboard.writeText('{{ addslashes($revealedSecret) }}'); alert('Password copied to clipboard!');" class="secondary-button" style="min-height:30px;padding:0 10px;font-size:11px">
                                Copy
                            </button>
                        </div>
                    @elseif ($account->credential_type === 'vault_managed')
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <span style="font-family:monospace;font-size:16px;letter-spacing:3px;color:#334155" id="masked-password-view">
                                ••••••••••••••••
                            </span>
                            <form method="POST" action="{{ route('platform.vault.reveal', $account) }}" onsubmit="return confirm('Are you sure you want to reveal this credential? This action will be recorded in the security audit log.')" style="margin:0">
                                @csrf
                                <button type="submit" class="secondary-button" style="min-height:30px;padding:0 12px;font-size:11px;display:inline-flex;align-items:center;gap:4px">
                                    <span>👁</span> View Credential
                                </button>
                            </form>
                        </div>
                        <div style="font-size:11px;color:#64748b;margin-top:6px">
                            Stored with AES-256 two-way encryption. Click "View Credential" to audit-log and decrypt.
                        </div>
                    @else
                        <div style="display:flex;align-items:center;justify-content:space-between">
                            <span style="font-family:monospace;font-size:16px;letter-spacing:3px;color:#94a3b8">
                                ••••••••••••••••
                            </span>
                            <span style="font-size:11px;color:#b45309;font-weight:600">
                                Irreversible Hash
                            </span>
                        </div>
                        <div style="font-size:11px;color:#92400e;margin-top:6px;background:#fef3c7;padding:6px 10px;border-radius:6px">
                            ⚠ <strong>Legacy Bcrypt Hash — Password Not Recoverable</strong>. This account's password exists only as an irreversible one-way hash. Use the Reset Password form below to establish a Vault-managed credential.
                        </div>
                    @endif
                </div>
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Last Password Change</span>
                @if ($account->password_changed_at)
                    <div style="font-weight:600;color:#111827">{{ $account->password_changed_at->format('M j, Y H:i') }}</div>
                    <div style="font-size:11px;color:#6b7280">{{ $account->password_changed_at->diffForHumans() }}</div>
                @elseif ($account->created_at)
                    <div style="color:#4b5563;font-weight:500">At creation ({{ $account->created_at->format('M j, Y') }})</div>
                    <div style="font-size:11px;color:#9ca3af">No change recorded since creation</div>
                @else
                    <span style="color:#9ca3af;font-style:italic">No change recorded</span>
                @endif
            </div>

            <div>
                <span style="display:block;font-size:11px;font-weight:600;color:#6b7280;text-transform:uppercase;margin-bottom:2px">Rotation Health</span>
                @if (! $account->is_password_configured)
                    <span style="color:#dc2626;font-weight:600">CRITICAL: Missing Credential</span>
                @elseif ($account->is_outdated)
                    <span style="color:#d97706;font-weight:600">ATTENTION: Outdated (>90 days)</span>
                @else
                    <span style="color:#059669;font-weight:600">GOOD: Up to Date</span>
                @endif
            </div>
        </div>

        <div style="margin-top:14px;padding-top:12px;border-top:1px solid #f1f2f6;font-size:11px;color:#64748b">
            ℹ Security Policy: Active login continues to verify one-way bcrypt hashes. Vault-managed credentials use OpenSSL AES-256-CBC encryption. Plaintext is kept in memory during requests only.
        </div>
    </section>
</div>

{{-- Account Lifecycle & Access Controls Card --}}
<section class="panel branch-panel" style="margin-bottom:24px">
    <div class="panel-header" style="padding-bottom:12px;border-bottom:1px solid #f1f2f6;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center">
        <div>
            <h2 style="font-size:16px;font-weight:700;margin:0">Account Lifecycle & Access Controls</h2>
            <p style="font-size:12px;color:#6b7280;margin:2px 0 0">
                ROOT-only lifecycle operations: freeze authentication or permanently delete the account from the database.
            </p>
        </div>
        <div>
            @if ($account->is_active)
                <span style="display:inline-flex;align-items:center;gap:5px;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:4px 10px;border-radius:999px;font-weight:600;font-size:12px">
                    <span style="width:7px;height:7px;border-radius:50%;background:#10b981"></span>
                    Status: Active
                </span>
            @else
                <span style="display:inline-flex;align-items:center;gap:5px;background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:4px 10px;border-radius:999px;font-weight:600;font-size:12px">
                    <span style="width:7px;height:7px;border-radius:50%;background:#ef4444"></span>
                    Status: Frozen
                </span>
            @endif
        </div>
    </div>

    @if ($account->id === auth()->id())
        <div style="background:#fef3c7;border:1px solid #fcd34d;padding:12px 16px;border-radius:8px;font-size:13px;color:#92400e;display:flex;align-items:center;gap:10px">
            <span style="font-size:18px">🛡</span>
            <div>
                <strong>Self-Protection Enforced:</strong> You are currently authenticated as this ROOT user. To protect platform access and administrative continuity, ROOT users cannot freeze or delete their own accounts.
            </div>
        </div>
    @else
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
            {{-- Freeze / Unfreeze Action --}}
            <div style="background:#f9fafb;border:1px solid #e5e7eb;padding:18px;border-radius:10px">
                @if ($account->is_active)
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                        <span style="font-size:18px">❄️</span>
                        <h3 style="font-size:14px;font-weight:700;margin:0;color:#111827">Freeze Account</h3>
                    </div>
                    <p style="font-size:12px;color:#4b5563;margin:0 0 14px;line-height:1.5">
                        Freezing immediately terminates any active user sessions and denies all login attempts and API requests. The account remains in the database and can be unfrozen at any time.
                    </p>
                    <form method="POST" action="{{ route('platform.vault.freeze', $account) }}" onsubmit="return confirm('Freeze account for {{ addslashes($account->name) }}? This will terminate active sessions and block login.')">
                        @csrf
                        <button type="submit" class="secondary-button" style="min-height:36px;padding:0 16px;font-size:12px;color:#b45309;border-color:#fcd34d;background:#fffbeb;font-weight:600">
                            Freeze Account
                        </button>
                    </form>
                @else
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                        <span style="font-size:18px">🔓</span>
                        <h3 style="font-size:14px;font-weight:700;margin:0;color:#111827">Unfreeze Account</h3>
                    </div>
                    <p style="font-size:12px;color:#4b5563;margin:0 0 14px;line-height:1.5">
                        Account is currently frozen and blocked from authenticating. Unfreezing will immediately restore access and allow the user to log in with their existing credentials.
                    </p>
                    <form method="POST" action="{{ route('platform.vault.unfreeze', $account) }}" onsubmit="return confirm('Unfreeze account for {{ addslashes($account->name) }}? This will restore login and workspace access.')">
                        @csrf
                        <button type="submit" class="secondary-button" style="min-height:36px;padding:0 16px;font-size:12px;color:#047857;border-color:#a7f3d0;background:#ecfdf5;font-weight:600">
                            Unfreeze Account
                        </button>
                    </form>
                @endif
            </div>

            {{-- Delete Permanently Action --}}
            <div style="background:#fef2f2;border:1px solid #fecaca;padding:18px;border-radius:10px">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
                    <span style="font-size:18px">🗑</span>
                    <h3 style="font-size:14px;font-weight:700;margin:0;color:#991b1b">Delete Permanently</h3>
                </div>
                <p style="font-size:12px;color:#7f1d1d;margin:0 0 14px;line-height:1.5">
                    <strong>IRREVERSIBLE ACTION:</strong> Completely deletes the user from the database. All active sessions and staff availability schedules are wiped. Historical audit logs will be preserved without user linkage.
                </p>
                <form method="POST" action="{{ route('platform.vault.destroy', $account) }}" onsubmit="return confirm('PERMANENT DELETION: Are you completely sure you want to permanently delete {{ addslashes($account->name) }} ({{ addslashes($account->email) }})?\n\nThis action is IRREVERSIBLE and will completely remove the user record from the database.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="secondary-button" style="min-height:36px;padding:0 16px;font-size:12px;color:white;border:none;background:#dc2626;font-weight:600">
                        Delete Account Permanently
                    </button>
                </form>
            </div>
        </div>
    @endif
</section>

{{-- Reset Password Card --}}
<section class="panel branch-panel" id="reset-credential-section" style="margin-bottom:24px">
    <div class="panel-header" style="padding-bottom:12px;border-bottom:1px solid #f1f2f6;margin-bottom:16px">
        <h2 style="font-size:16px;font-weight:700;margin:0">Set / Reset Account Password</h2>
        <p style="font-size:12px;color:#6b7280;margin:2px 0 0">
            ROOT-only credential management. Updating sets a new authentication bcrypt hash and establishes an AES-256 encrypted Vault credential.
        </p>
    </div>

    <form method="POST" action="{{ route('platform.vault.reset-password', $account) }}" style="max-width:540px">
        @csrf
        <div style="margin-bottom:14px">
            <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px">New Password</label>
            <input type="password" name="password" required minlength="8" placeholder="Minimum 8 characters" style="width:100%;height:38px;padding:0 12px;border:1px solid #d1d5db;border-radius:6px;font:inherit">
        </div>

        <div style="margin-bottom:18px">
            <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px">Confirm New Password</label>
            <input type="password" name="password_confirmation" required minlength="8" placeholder="Confirm new password" style="width:100%;height:38px;padding:0 12px;border:1px solid #d1d5db;border-radius:6px;font:inherit">
        </div>

        <button type="submit" class="primary-button" style="padding:0 20px;height:38px">
            Set & Secure New Credential
        </button>
    </form>
</section>

{{-- Audit History for Account --}}
<section class="panel branch-panel">
    <div class="panel-header" style="padding-bottom:12px;border-bottom:1px solid #f1f2f6;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center">
        <div>
            <h2 style="font-size:16px;font-weight:700;margin:0">Credential Change & Authentication History</h2>
            <p style="font-size:12px;color:#6b7280;margin:2px 0 0">
                Audit logs from existing Audit system for this account. Source of truth for logins, failures, and updates.
            </p>
        </div>
        <div style="font-size:12px;font-weight:600;color:#4f46e5;background:#eef2ff;padding:4px 10px;border-radius:999px">
            {{ $auditLogs->total() }} Recorded {{ Str::plural('Event', $auditLogs->total()) }}
        </div>
    </div>

    @if ($auditLogs->count() > 0)
        <div class="branch-table-wrap" style="overflow-x:auto">
            <table class="branch-table" style="width:100%;border-collapse:collapse;font-size:13px">
                <thead>
                    <tr style="border-bottom:2px solid #e5e7eb;text-align:left;color:#4b5563">
                        <th style="padding:10px">Event</th>
                        <th style="padding:10px">Severity</th>
                        <th style="padding:10px">Category</th>
                        <th style="padding:10px">IP Address</th>
                        <th style="padding:10px">Date & Time</th>
                        <th style="padding:10px">Metadata Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($auditLogs as $log)
                        @php
                            $redactedMetadata = \App\Http\Controllers\Platform\CredentialVaultController::redact($log->metadata ?? []);
                        @endphp
                        <tr style="border-bottom:1px solid #f1f2f6">
                            <td style="padding:10px">
                                <div style="font-weight:600;color:#111827">
                                    {{ ucwords(str_replace('_', ' ', $log->event)) }}
                                </div>
                                <div style="font-size:11px;color:#6b7280;font-family:monospace">{{ $log->event }}</div>
                            </td>

                            <td style="padding:10px">
                                <span style="display:inline-block;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600;text-transform:uppercase;{{ $sevStyles[$log->severity ?? 'info'] ?? $sevStyles['info'] }}">
                                    {{ $log->severity ?? 'info' }}
                                </span>
                            </td>

                            <td style="padding:10px;color:#4b5563;font-size:12px">
                                {{ ucwords(str_replace('_', ' ', $log->category ?? 'authentication')) }}
                            </td>

                            <td style="padding:10px;color:#4b5563;font-size:12px;font-family:monospace">
                                {{ $log->ip_address ?: 'Unknown' }}
                            </td>

                            <td style="padding:10px;color:#4b5563;font-size:12px">
                                <div>{{ $log->created_at->format('M j, Y H:i:s') }}</div>
                                <div style="font-size:11px;color:#9ca3af">{{ $log->created_at->diffForHumans() }}</div>
                            </td>

                            <td style="padding:10px;font-size:11px">
                                @if (! empty($redactedMetadata))
                                    <div style="background:#f8fafc;border:1px solid #e2e8f0;padding:6px 10px;border-radius:6px;font-family:monospace;max-width:320px;white-space:pre-wrap;word-break:break-all">
                                        {{ json_encode($redactedMetadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}
                                    </div>
                                @else
                                    <span style="color:#9ca3af;font-style:italic">None</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px">
            {{ $auditLogs->links() }}
        </div>
    @else
        <div style="text-align:center;padding:36px 20px;background:#fafafc;border-radius:8px;border:1px dashed #d1d5db">
            <div style="font-size:32px;margin-bottom:8px">📋</div>
            <h3 style="font-size:15px;font-weight:600;color:#111827;margin-bottom:4px">No credential audit events</h3>
            <p style="font-size:12px;color:#6b7280;margin:0">
                No credential-related audit events have been recorded in the Audit system for this account yet.
            </p>
        </div>
    @endif
</section>
@endsection
