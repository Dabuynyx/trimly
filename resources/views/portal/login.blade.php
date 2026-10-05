@extends('layouts.portal')

@section('title', 'Customer Sign In')

@section('content')
<div class="auth-card">
    <div class="auth-header">
        <div class="auth-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
            </svg>
        </div>
        <h1 class="auth-title">Customer Sign In</h1>
        <p class="auth-subtitle">Access your appointments, reschedule, and view your history with {{ $tenant->name }}.</p>
    </div>

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('customer.login.submit', $tenant->slug) }}">
        @csrf

        <div class="field">
            <label for="email">Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="your@email.com">
        </div>

        <div class="field">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px">
                <label for="password" style="margin-bottom:0">Password</label>
                <a href="{{ route('customer.password.request', $tenant->slug) }}" style="font-size:12px;color:var(--text-secondary);text-decoration:none;font-weight:500" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--text-secondary)'">
                    Forgot password?
                </a>
            </div>
            <input id="password" type="password" name="password" required placeholder="••••••••">
        </div>

        <div style="display:flex;align-items:center;margin-bottom:22px">
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text-secondary);cursor:pointer;user-select:none">
                <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }} style="width:auto;min-height:auto;cursor:pointer;accent-color:var(--primary)">
                Remember me on this device
            </label>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;height:44px;font-size:14px;letter-spacing:-0.2px">Sign In to Customer Portal</button>
    </form>

    <div style="text-align:center;margin-top:24px;padding-top:18px;border-top:1px solid var(--border);display:flex;flex-direction:column;gap:10px;font-size:13px;color:var(--muted)">
        <div>
            Don't have an account yet?
            <a href="{{ route('customer.register', $tenant->slug) }}" style="color:var(--text);font-weight:700;text-decoration:underline;text-underline-offset:2px">
                Create account
            </a>
        </div>
        <div style="font-size:12px">
            Booked without an account?
            <a href="{{ route('booking.lookup', $tenant->slug) }}" style="color:var(--muted);text-decoration:underline;text-underline-offset:2px" onmouseover="this.style.color='var(--text)'" onmouseout="this.style.color='var(--muted)'">
                Find your booking
            </a>
        </div>
    </div>
</div>
@endsection
