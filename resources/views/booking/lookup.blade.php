@extends('layouts.booking')

@section('title', 'Find Your Booking')

@section('content')
<div class="booking-card" style="max-width:560px;margin:0 auto">
    <h1>Find Your Booking</h1>
    <p>Enter your booking reference code and contact details to manage your appointment.</p>

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="background:var(--primary-soft);border:1px solid rgba(var(--primary-rgb),0.15);border-radius:12px;padding:16px 18px;margin-bottom:24px;font-size:13px;color:var(--text);line-height:1.6">
        <div style="display:flex;gap:12px;align-items:flex-start">
            <span style="font-size:18px;line-height:1">🔍</span>
            <div>
                <strong style="color:var(--text)">Guest Self-Service Access</strong>
                <div style="color:var(--muted);font-size:12px;margin-top:2px">
                    Locate, reschedule, or cancel your booking without logging in.
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('booking.lookup.find', $tenant->slug) }}" onsubmit="const btn = document.getElementById('find-booking-btn'); if (btn) { btn.disabled = true; btn.innerText = 'Searching...'; }">
        @csrf

        <div class="field">
            <label for="booking_reference">Booking Reference Code <span style="color:var(--danger)">*</span></label>
            <input id="booking_reference" type="text" name="booking_reference" value="{{ old('booking_reference') }}" required placeholder="e.g. TRM-ABC12345" style="text-transform:uppercase;font-family:monospace;letter-spacing:0.5px;font-weight:600">
            <small style="color:var(--muted);font-size:12px;margin-top:4px;display:block">
                Found on your booking confirmation screen or confirmation receipt.
            </small>
        </div>

        <div class="field">
            <label for="phone">Phone Number or Email Address</label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. +1 555-0199 or alex@example.com">
            <small style="color:var(--muted);font-size:12px;margin-top:4px;display:block">
                Optional: The phone number or email address provided when making the reservation.
            </small>
        </div>

        <div class="booking-actions" style="margin-top:32px">
            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-secondary">Book an Appointment</a>
            <button type="submit" id="find-booking-btn" class="btn btn-primary">Find Booking &rarr;</button>
        </div>
    </form>

    <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div>
            <div style="font-size:13px;font-weight:700;color:var(--text)">Have a customer account?</div>
            <div style="font-size:12px;color:var(--muted)">Sign in to view your complete appointment history</div>
        </div>
        <a href="{{ route('customer.login', $tenant->slug) }}" class="btn btn-secondary" style="min-height:36px;padding:6px 14px;font-size:12px;white-space:nowrap">
            Sign In &rarr;
        </a>
    </div>
</div>
@endsection
