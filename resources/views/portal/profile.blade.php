@extends('layouts.portal')

@section('title', 'My Profile')

@section('content')
<div class="card" style="max-width:600px;margin:0 auto">
    <h1 style="font-size:22px;font-weight:800;margin-bottom:4px">Account Settings</h1>
    <p style="color:var(--muted);font-size:14px;margin-bottom:24px">Manage your personal information and security credentials.</p>

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('customer.profile.update', $tenant->slug) }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="name">Full Name</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
        </div>

        <div class="field">
            <label for="email">Email Address</label>
            <input id="email" type="email" value="{{ $user->email }}" disabled style="opacity:0.7;cursor:not-allowed">
            <small style="color:var(--muted);font-size:11px">Email address cannot be changed directly.</small>
        </div>

        <div class="field">
            <label for="phone">Phone Number</label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone', $customer?->phone) }}" required placeholder="+1 555-0199">
        </div>

        <div style="border-top:1px solid var(--border);padding-top:20px;margin-top:24px">
            <h3 style="font-size:15px;font-weight:700;margin-bottom:14px">Change Password</h3>

            <div class="field">
                <label for="current_password">Current Password <span style="font-weight:400;color:var(--muted)">(leave blank to keep unchanged)</span></label>
                <input id="current_password" type="password" name="current_password" placeholder="Current password">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                <div class="field">
                    <label for="new_password">New Password</label>
                    <input id="new_password" type="password" name="new_password" minlength="8" placeholder="New password">
                </div>
                <div class="field">
                    <label for="new_password_confirmation">Confirm New Password</label>
                    <input id="new_password_confirmation" type="password" name="new_password_confirmation" minlength="8" placeholder="Confirm new password">
                </div>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-end;margin-top:24px">
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>

    {{-- Privacy & Data Section --}}
    <div style="border-top:1px solid var(--border);padding-top:24px;margin-top:32px">
        <h3 style="font-size:16px;font-weight:750;margin-bottom:8px">Privacy &amp; Data Rights</h3>
        <p style="font-size:13px;color:var(--muted);margin-bottom:18px">Export your appointment history and profile data, or permanently remove your customer account.</p>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:16px;background:#f8fafc;border-radius:10px;border:1px solid var(--border);margin-bottom:16px">
            <div>
                <strong style="font-size:14px;display:block">Download Personal Data (GDPR)</strong>
                <span style="font-size:12px;color:var(--muted)">Download a JSON archive of your appointments, waitlists, and contact profile.</span>
            </div>
            <a href="{{ route('customer.profile.export', $tenant->slug) }}" class="btn btn-secondary" style="min-height:36px;font-size:13px">
                📥 Export JSON Data
            </a>
        </div>

        <div style="padding:16px;background:#fff5f5;border-radius:10px;border:1px solid #fed7d7">
            <strong style="font-size:14px;color:var(--danger);display:block;margin-bottom:4px">Delete Customer Account</strong>
            <p style="font-size:12px;color:#742a2a;margin-bottom:14px">Permanently delete your login account and personal contact information. Active upcoming appointments will be cancelled.</p>
            
            <form method="POST" action="{{ route('customer.profile.delete', $tenant->slug) }}" onsubmit="return confirm('Are you absolutely sure you want to permanently delete your account? This action cannot be undone.');">
                @csrf
                <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <input type="password" name="confirm_password" required placeholder="Enter password to confirm" style="flex:1;min-width:200px;font-size:13px;padding:8px 12px;border:1px solid #feb2b2;border-radius:8px">
                    <button type="submit" class="btn btn-secondary" style="background:#e53e3e;color:#ffffff;border:none;min-height:36px;font-size:13px">
                        Permanently Delete Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
