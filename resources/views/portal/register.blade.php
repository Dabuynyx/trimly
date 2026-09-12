@extends('layouts.portal')

@section('title', 'Create Client Account')

@section('content')
<div class="card" style="max-width:520px;margin:30px auto">
    <h1 style="font-size:24px;font-weight:800;margin-bottom:6px">Create Client Account</h1>
    <p style="color:var(--muted);font-size:14px;margin-bottom:24px">Register to manage your bookings and enjoy quick scheduling with {{ $tenant->name }}.</p>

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
            <label for="name">Full Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="e.g. Alex Miller">
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="alex@example.com">
            </div>
            <div class="field">
                <label for="phone">Phone Number</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required placeholder="+1 555-0199">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required minlength="8" placeholder="Min. 8 characters">
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" placeholder="Re-enter password">
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:10px">Create Account &rarr;</button>
    </form>

    <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid var(--border);font-size:13px;color:var(--muted)">
        Already have an account?
        <a href="{{ route('customer.login', $tenant->slug) }}" style="color:var(--primary);font-weight:700;text-decoration:none">
            Sign in
        </a>
    </div>
</div>
@endsection
