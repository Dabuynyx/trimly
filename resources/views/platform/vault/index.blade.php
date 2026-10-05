@extends('platform.layouts.app')

@section('title', 'Credential Vault')
@section('eyebrow', 'PLATFORM SECURITY')
@section('heading', 'Credential Vault')

@php
    $roleBadges = [
        'root' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5',
        'manager' => 'background:#ede9fe;color:#5b21b6;border:1px solid #c4b5fd',
        'staff' => 'background:#e0f2fe;color:#075985;border:1px solid #7dd3fc',
    ];
@endphp

@section('content')
<div class="page-toolbar" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center">
    <div>
        <p class="page-description" style="margin:0;font-size:14px;color:rgba(255,255,255,0.85)">
            ROOT-only Credential & Account Security Management Dashboard. Monitor credential health, view Vault-managed credentials, and reset account passwords.
        </p>
    </div>
</div>

{{-- Summary Metric Cards --}}
<section class="panel branch-panel" style="margin-bottom:20px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px">
        <div style="background:linear-gradient(135deg,#3b82f6,#2563eb);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Total Accounts</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['total_accounts']) }}</div>
            <div style="font-size:12px;opacity:0.8;margin-top:4px">All roles & tenants</div>
        </div>

        <div style="background:linear-gradient(135deg,#10b981,#059669);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Vault Managed</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['vault_managed']) }}</div>
            <div style="font-size:12px;opacity:0.8;margin-top:4px">Encrypted & viewable</div>
        </div>

        <div style="background:linear-gradient(135deg,#f59e0b,#d97706);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Legacy Bcrypt Hashes</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['legacy_hash']) }}</div>
            <div style="font-size:12px;opacity:0.8;margin-top:4px">Reset required to view</div>
        </div>

        <div style="background:linear-gradient(135deg,#ef4444,#dc2626);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Missing Passwords</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['missing']) }}</div>
            <div style="font-size:12px;opacity:0.8;margin-top:4px">Action required</div>
        </div>

        <div style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Outdated (> 90d)</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['outdated']) }}</div>
            <div style="font-size:12px;opacity:0.8;margin-top:4px">Needs rotation</div>
        </div>
    </div>
</section>

{{-- Filters --}}
<section class="panel branch-panel" style="margin-bottom:20px">
    <form method="GET" action="{{ route('platform.vault.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
        <div style="flex:1;min-width:200px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Search Accounts</label>
            <input type="text" name="search" placeholder="Name, email, tenant..." value="{{ request('search') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>

        <div style="min-width:140px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Role</label>
            <select name="role" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All Roles</option>
                <option value="root" {{ request('role') === 'root' ? 'selected' : '' }}>Root</option>
                <option value="manager" {{ request('role') === 'manager' ? 'selected' : '' }}>Manager</option>
                <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff</option>
            </select>
        </div>

        <div style="min-width:150px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Account Status</label>
            <select name="status" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Frozen</option>
            </select>
        </div>

        <div style="min-width:190px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Credential Storage</label>
            <select name="credential_status" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All Accounts</option>
                <option value="vault_managed" {{ request('credential_status') === 'vault_managed' ? 'selected' : '' }}>Vault Managed (Viewable)</option>
                <option value="legacy_hash" {{ request('credential_status') === 'legacy_hash' ? 'selected' : '' }}>Legacy Bcrypt Hash</option>
                <option value="configured" {{ request('credential_status') === 'configured' ? 'selected' : '' }}>Password Configured</option>
                <option value="missing" {{ request('credential_status') === 'missing' ? 'selected' : '' }}>Missing Password</option>
                <option value="outdated" {{ request('credential_status') === 'outdated' ? 'selected' : '' }}>Outdated (> 90d)</option>
            </select>
        </div>

        <div style="min-width:180px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Tenant / Client</label>
            <select name="tenant_id" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All Tenants</option>
                <option value="root" {{ request('tenant_id') === 'root' ? 'selected' : '' }}>Platform Root</option>
                @foreach ($tenants as $t)
                    <option value="{{ $t->id }}" {{ request('tenant_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                @endforeach
            </select>
        </div>

        <div style="display:flex;gap:8px">
            <button type="submit" class="primary-button" style="height:40px;padding:0 18px">Filter</button>
            @if (request()->hasAny(['search', 'role', 'status', 'credential_status', 'tenant_id']))
                <a href="{{ route('platform.vault.index') }}" class="secondary-button" style="height:40px;padding:0 14px;display:inline-flex;align-items:center">Reset</a>
            @endif
        </div>
    </form>
</section>

{{-- Accounts Table --}}
<section class="panel branch-panel">
    <div class="panel-header" style="padding-bottom:12px;border-bottom:1px solid #f1f2f6;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center">
        <div>
            <h2 style="font-size:18px;font-weight:700;margin:0">Account Security Directory</h2>
            <p style="font-size:13px;color:#6b7280;margin:4px 0 0">
                Displaying {{ $users->total() }} accounts dynamically loaded from platform database.
            </p>
        </div>
    </div>

    @if ($users->count() > 0)
        <div class="branch-table-wrap" style="overflow-x:auto">
            <table class="branch-table" style="width:100%;border-collapse:collapse;font-size:13px">
                <thead>
                    <tr style="border-bottom:2px solid #e5e7eb;text-align:left;color:#4b5563">
                        <th style="padding:12px 10px">User / Account</th>
                        <th style="padding:12px 10px">Role</th>
                        <th style="padding:12px 10px">Tenant / Client</th>
                        <th style="padding:12px 10px">Account Status</th>
                        <th style="padding:12px 10px">Credential Type</th>
                        <th style="padding:12px 10px">Created Date</th>
                        <th style="padding:12px 10px">Last Password Change</th>
                        <th style="padding:12px 10px">Audit History</th>
                        <th style="padding:12px 10px;text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $account)
                        <tr style="border-bottom:1px solid #f1f2f6">
                            {{-- User/Account Name & Email --}}
                            <td style="padding:12px 10px">
                                <div style="font-weight:600;color:#111827">{{ $account->name }}</div>
                                <div style="font-size:12px;color:#6b7280">{{ $account->email }}</div>
                            </td>

                            {{-- Role --}}
                            <td style="padding:12px 10px">
                                <span style="display:inline-block;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:600;text-transform:uppercase;{{ $roleBadges[$account->role] ?? 'background:#f3f4f6;color:#374151' }}">
                                    {{ $account->role }}
                                </span>
                            </td>

                            {{-- Tenant/Client --}}
                            <td style="padding:12px 10px">
                                @if ($account->tenant)
                                    <span style="color:#111827;font-weight:500">{{ $account->tenant->name }}</span>
                                @else
                                    <span style="color:#6b7280;font-style:italic">Platform (Root)</span>
                                @endif
                            </td>

                            {{-- Account Status --}}
                            <td style="padding:12px 10px">
                                @if ($account->is_active)
                                    <span style="display:inline-flex;align-items:center;gap:5px;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:2px 8px;border-radius:999px;font-weight:600;font-size:11px">
                                        <span style="width:6px;height:6px;border-radius:50%;background:#10b981;display:inline-block"></span>
                                        Active
                                    </span>
                                @else
                                    <span style="display:inline-flex;align-items:center;gap:5px;background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:2px 8px;border-radius:999px;font-weight:600;font-size:11px">
                                        <span style="width:6px;height:6px;border-radius:50%;background:#ef4444;display:inline-block"></span>
                                        Frozen
                                    </span>
                                @endif
                            </td>

                            {{-- Credential Type & Configured Status --}}
                            <td style="padding:12px 10px">
                                @if (! $account->is_password_configured)
                                    <span style="display:inline-flex;align-items:center;gap:4px;background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:600">
                                        ✕ Missing Password
                                    </span>
                                @elseif ($account->credential_type === 'vault_managed')
                                    <span style="display:inline-flex;align-items:center;gap:4px;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:600">
                                        🔑 Vault Managed
                                    </span>
                                @else
                                    <span style="display:inline-flex;align-items:center;gap:4px;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:600">
                                        🔒 Legacy Bcrypt Hash — Password Not Recoverable
                                    </span>
                                @endif

                                @if ($account->is_outdated)
                                    <div style="font-size:11px;color:#d97706;margin-top:3px;font-weight:500">⚠ Outdated (>90d)</div>
                                @endif
                            </td>

                            {{-- Account Creation Date --}}
                            <td style="padding:12px 10px;color:#4b5563;font-size:12px">
                                {{ $account->created_at ? $account->created_at->format('M j, Y') : 'N/A' }}
                            </td>

                            {{-- Last Password Change --}}
                            <td style="padding:12px 10px;font-size:12px">
                                @if ($account->password_changed_at)
                                    <div style="font-weight:500;color:#111827">{{ $account->password_changed_at->format('M j, Y') }}</div>
                                    <div style="color:#6b7280;font-size:11px">{{ $account->password_changed_at->diffForHumans() }}</div>
                                @elseif ($account->last_password_change)
                                    <div style="font-weight:500;color:#111827">{{ $account->last_password_change->format('M j, Y') }}</div>
                                    <div style="color:#6b7280;font-size:11px">{{ $account->last_password_change->diffForHumans() }}</div>
                                @elseif ($account->created_at)
                                    <span style="color:#6b7280;font-style:italic">At creation ({{ $account->created_at->format('M j, Y') }})</span>
                                @else
                                    <span style="color:#9ca3af;font-style:italic">No change recorded</span>
                                @endif
                            </td>

                            {{-- Credential-related history/count --}}
                            <td style="padding:12px 10px">
                                @if ($account->credential_events_count > 0)
                                    <a href="{{ route('platform.vault.show', $account) }}" style="display:inline-block;padding:2px 8px;background:#f3f4f6;border-radius:999px;font-size:11px;font-weight:600;color:#374151;text-decoration:none">
                                        {{ $account->credential_events_count }} {{ Str::plural('event', $account->credential_events_count) }}
                                    </a>
                                @else
                                    <span style="color:#9ca3af;font-size:12px;font-style:italic">0 events</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td style="padding:12px 10px;text-align:right">
                                <div style="display:inline-flex;gap:6px;align-items:center;justify-content:flex-end">
                                    <a href="{{ route('platform.vault.show', $account) }}" class="secondary-button" style="min-height:30px;padding:0 10px;font-size:11px;display:inline-flex;align-items:center">
                                        Inspect
                                    </a>

                                    @if ($account->id !== auth()->id())
                                        @if ($account->is_active)
                                            <form method="POST" action="{{ route('platform.vault.freeze', $account) }}" onsubmit="return confirm('Freeze account for {{ addslashes($account->name) }}? This will terminate active sessions and block login.')" style="margin:0;display:inline">
                                                @csrf
                                                <button type="submit" class="secondary-button" style="min-height:30px;padding:0 10px;font-size:11px;color:#b45309;border-color:#fcd34d;background:#fffbeb">
                                                    Freeze
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('platform.vault.unfreeze', $account) }}" onsubmit="return confirm('Unfreeze account for {{ addslashes($account->name) }}? This will restore login and workspace access.')" style="margin:0;display:inline">
                                                @csrf
                                                <button type="submit" class="secondary-button" style="min-height:30px;padding:0 10px;font-size:11px;color:#047857;border-color:#a7f3d0;background:#ecfdf5">
                                                    Unfreeze
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('platform.vault.destroy', $account) }}" onsubmit="return confirm('PERMANENT DELETION: Are you sure you want to permanently delete {{ addslashes($account->name) }} ({{ addslashes($account->email) }})?\n\nThis action is irreversible and will completely delete the user from the system.')" style="margin:0;display:inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="secondary-button" style="min-height:30px;padding:0 10px;font-size:11px;color:#b91c1c;border-color:#fca5a5;background:#fef2f2">
                                                Delete
                                            </button>
                                        </form>
                                    @else
                                        <span style="font-size:11px;color:#9ca3af;font-style:italic;padding:0 4px">(You)</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px">
            {{ $users->links() }}
        </div>
    @else
        {{-- Empty State --}}
        <div style="text-align:center;padding:48px 20px;background:#fafafc;border-radius:8px;border:1px dashed #d1d5db">
            <div style="font-size:36px;margin-bottom:12px">🔍</div>
            <h3 style="font-size:16px;font-weight:600;color:#111827;margin-bottom:6px">No accounts found</h3>
            <p style="font-size:13px;color:#6b7280;margin:0 0 16px">
                No user accounts match your active search or filter criteria.
            </p>
            @if (request()->hasAny(['search', 'role', 'status', 'credential_status', 'tenant_id']))
                <a href="{{ route('platform.vault.index') }}" class="primary-button" style="display:inline-flex;align-items:center">
                    Clear Filters
                </a>
            @endif
        </div>
    @endif
</section>
@endsection
