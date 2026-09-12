@extends('layouts.portal')

@section('title', 'Reset Password')

@section('content')
<div class="card" style="max-width:480px;margin:30px auto">
    <h1 style="font-size:24px;font-weight:800;margin-bottom:6px">Reset Password</h1>
    <p style="color:var(--muted);font-size:14px;margin-bottom:24px">Enter your new password below for {{ $tenant->name }}.</p>

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('customer.password.update', $tenant->slug) }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">

        <div class="field">
            <label for="email_display">Email Address</label>
            <input id="email_display" type="email" value="{{ $email }}" disabled style="opacity:0.7;cursor:not-allowed">
        </div>

        <div class="field">
            <label for="password">New Password</label>
            <input id="password" type="password" name="password" required autofocus minlength="8" placeholder="At least 8 characters">
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm New Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" placeholder="Repeat new password">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px">Reset &amp; Save Password</button>
    </form>

    <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid var(--border);font-size:13px;color:var(--muted)">
        <a href="{{ route('customer.login', $tenant->slug) }}" style="color:var(--primary);font-weight:700;text-decoration:none">
            &larr; Back to sign in
        </a>
    </div>
</div>
@endsection
