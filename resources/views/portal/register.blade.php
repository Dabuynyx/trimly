@extends('layouts.portal')

@section('title', 'Create Customer Account')

@section('content')
<div class="auth-card" style="max-width:520px">
    <div class="auth-header">
        <div class="auth-icon-badge">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <line x1="20" y1="8" x2="20" y2="14"></line>
                <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
        </div>
        <h1 class="auth-title">Create Customer Account</h1>
        <p class="auth-subtitle">Register to manage your bookings and enjoy quick scheduling with {{ $tenant->name }}.</p>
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

    <form method="POST" action="{{ route('customer.register.submit', $tenant->slug) }}">
        @csrf

        <div class="field">
            <label for="name">Full Name <span style="color:var(--danger)">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="e.g. Alex Miller">
        </div>

        <div class="form-grid-2col">
            <div class="field">
                <label for="email">Email Address <span style="color:var(--danger)">*</span></label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="alex@example.com">
            </div>
            <div class="field">
                <label for="phone">Phone Number <span style="color:var(--danger)">*</span></label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" inputmode="tel" placeholder="+1 555-0199">
            </div>
        </div>

        <div class="form-grid-2col">
            <div class="field">
                <label for="password">Password <span style="color:var(--danger)">*</span></label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Min. 8 characters">
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm Password <span style="color:var(--danger)">*</span></label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Re-enter password">
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;height:44px;font-size:14px;margin-top:6px">Create Account &rarr;</button>
    </form>

    <div style="text-align:center;margin-top:24px;padding-top:18px;border-top:1px solid var(--border);font-size:13px;color:var(--muted)">
        Already have an account?
        <a href="{{ route('customer.login', $tenant->slug) }}" style="color:var(--text);font-weight:700;text-decoration:underline;text-underline-offset:2px">
            Sign in
        </a>
    </div>
</div>
@endsection
