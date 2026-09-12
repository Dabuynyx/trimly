@extends('layouts.portal')

@section('title', 'Client Sign In')

@section('content')
<div class="card" style="max-width:480px;margin:30px auto">
    <h1 style="font-size:24px;font-weight:800;margin-bottom:6px">Client Sign In</h1>
    <p style="color:var(--muted);font-size:14px;margin-bottom:24px">Access your appointments, reschedule, and view your history with {{ $tenant->name }}.</p>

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
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required placeholder="••••••••">
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);cursor:pointer">
                <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                Remember me
            </label>
            <a href="{{ route('customer.password.request', $tenant->slug) }}" style="font-size:13px;color:var(--primary);text-decoration:none;font-weight:600">
                Forgot password?
            </a>
        </div>

        <div style="text-align:right;margin-bottom:20px">
            <a href="{{ route('booking.lookup', $tenant->slug) }}" style="font-size:12px;color:var(--muted);text-decoration:none">
                Looking for a guest appointment? Find lookup &rarr;
            </a>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%">Sign In to Client Portal</button>
    </form>

    <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid var(--border);font-size:13px;color:var(--muted)">
        Don't have an account yet?
        <a href="{{ route('customer.register', $tenant->slug) }}" style="color:var(--primary);font-weight:700;text-decoration:none">
            Create account
        </a>
    </div>
</div>
@endsection
