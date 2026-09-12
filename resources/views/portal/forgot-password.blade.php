@extends('layouts.portal')

@section('title', 'Forgot Password')

@section('content')
<div class="card" style="max-width:480px;margin:30px auto">
    <h1 style="font-size:24px;font-weight:800;margin-bottom:6px">Forgot Password</h1>
    <p style="color:var(--muted);font-size:14px;margin-bottom:24px">Enter your email address and we'll provide instructions to reset your password for {{ $tenant->name }}.</p>

    @if (session('status'))
        <div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:20px">
            {{ session('status') }}
        </div>
    @endif

    @if (session('reset_link_debug'))
        <div style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;padding:12px 16px;border-radius:10px;font-size:12px;margin-bottom:20px">
            <strong>Reset Link:</strong><br>
            <a href="{{ session('reset_link_debug') }}" style="color:#1d4ed8;word-break:break-all">{{ session('reset_link_debug') }}</a>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('customer.password.email', $tenant->slug) }}">
        @csrf

        <div class="field">
            <label for="email">Account Email Address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="your@email.com">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px">Send Reset Instructions</button>
    </form>

    <div style="text-align:center;margin-top:24px;padding-top:20px;border-top:1px solid var(--border);font-size:13px;color:var(--muted)">
        Remember your password?
        <a href="{{ route('customer.login', $tenant->slug) }}" style="color:var(--primary);font-weight:700;text-decoration:none">
            Sign in
        </a>
    </div>
</div>
@endsection
