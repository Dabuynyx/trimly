@extends('layouts.booking')

@section('title', 'Your Details')

@section('content')
<div class="booking-card">
    <div class="steps-bar">
        <div class="step-pill active" title="1. Select Service"></div>
        <div class="step-pill active" title="2. Select Staff & Branch"></div>
        <div class="step-pill active" title="3. Select Date & Time"></div>
        <div class="step-pill active" title="4. Your Details"></div>
    </div>

    <h1>Confirm Your Booking</h1>
    <p>Review appointment summary and enter your contact details.</p>

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="background:var(--primary-soft);border:1px solid rgba(var(--primary-rgb),0.15);border-radius:12px;padding:18px;margin-bottom:24px">
        <div style="display:flex;justify-content:space-between;margin-bottom:8px">
            <span style="font-weight:750;font-size:16px;color:var(--text)">{{ $service->name }}</span>
            <span style="font-weight:800;font-size:16px;color:var(--primary)">{{ $tenant->getSetting('currency_symbol', '$') }}{{ number_format($service->price_cents / 100, 2) }}</span>
        </div>
        <div style="font-size:13px;color:var(--muted);line-height:1.6">
            <div>📍 <strong>Branch:</strong> {{ $branch->name }} @if($branch->address) ({{ $branch->address }}) @endif</div>
            <div>🗓 <strong>Date:</strong> {{ \Carbon\Carbon::parse($date)->format('l, F j, Y') }}</div>
            <div>⏰ <strong>Time:</strong> {{ $startTime }} &ndash; {{ $endTime }} ({{ $service->duration_minutes }} min)</div>
            <div>✂ <strong>Barber:</strong> {{ $staff ? $staff->name : 'Any Available Barber' }}</div>
            <div style="margin-top:4px;color:#059669;font-weight:600">💵 Payment: No online payment required. Pay at the shop upon arrival (cash or VISA).</div>
        </div>
    </div>

    @if ($currentUser && $currentUser->role === 'customer')
        <div style="padding:10px 14px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;margin-bottom:20px;font-size:13px;color:#065f46">
            ✓ Signed in as <strong>{{ $currentUser->name }}</strong> ({{ $currentUser->email }})
        </div>
    @endif

    <form id="booking-details-form" method="POST" action="{{ route('booking.store-details', $tenant->slug) }}" onsubmit="const btn = document.getElementById('submit-booking-btn'); if (btn) { btn.disabled = true; btn.innerText = 'Processing...'; }">
        @csrf

        <div class="field">
            <label for="customer_name">Full Name <span style="color:var(--danger)">*</span></label>
            <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name', $currentUser?->name ?? $prefillCustomer?->name) }}" required placeholder="e.g. Alex Miller">
        </div>

        <div class="form-grid-2col">
            <div class="field">
                <label for="customer_phone">Phone Number <span style="color:var(--muted);font-weight:400">(optional)</span></label>
                <input id="customer_phone" type="tel" name="customer_phone" value="{{ old('customer_phone', $prefillCustomer?->phone) }}" placeholder="e.g. +1 555-0199">
            </div>
            <div class="field">
                <label for="customer_email">Email Address <span style="color:var(--muted);font-weight:400">(optional)</span></label>
                <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email', $currentUser?->email ?? $prefillCustomer?->email) }}" placeholder="e.g. alex@example.com">
            </div>
        </div>

        <div class="field">
            <label for="notes">Special Requests / Style Notes <span style="color:var(--muted);font-weight:400">(optional)</span></label>
            <textarea id="notes" name="notes" rows="2" placeholder="e.g. Skin fade preference, beard trim styling...">{{ old('notes', $prefillCustomer?->notes) }}</textarea>
        </div>

        @if (! $currentUser)
            <div style="background:#f8fafc;border:1px solid var(--border);border-radius:10px;padding:16px;margin:20px 0">
                <label style="display:flex;align-items:center;gap:10px;font-size:13px;font-weight:650;cursor:pointer;color:var(--text)">
                    <input type="checkbox" id="create_account_toggle" name="create_account" value="1" {{ old('create_account') ? 'checked' : '' }} onchange="toggleAccountPassword(this.checked)">
                    Create an account to manage, reschedule, and view appointment history
                </label>
                <div id="password_field" style="display:{{ old('create_account') ? 'block' : 'none' }};margin-top:14px">
                    <label for="password" style="font-size:12px;font-weight:650">Create Password (min. 8 characters) <span style="color:var(--danger)">*</span></label>
                    <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" placeholder="Enter a secure password" {{ old('create_account') ? 'required' : 'disabled' }}>
                </div>
            </div>
            <script>
                function toggleAccountPassword(checked) {
                    const field = document.getElementById('password_field');
                    const input = document.getElementById('password');
                    const emailInput = document.getElementById('customer_email');
                    if (checked) {
                        field.style.display = 'block';
                        input.removeAttribute('disabled');
                        input.required = true;
                        if (emailInput) emailInput.required = true;
                    } else {
                        field.style.display = 'none';
                        input.setAttribute('disabled', 'disabled');
                        input.required = false;
                        input.value = '';
                        if (emailInput) emailInput.required = false;
                    }
                }
            </script>
        @endif

        <div class="booking-actions">
            <a href="{{ route('booking.datetime', $tenant->slug) }}" class="btn btn-secondary">&larr; Back to Time Slots</a>
            <button type="submit" id="submit-booking-btn" class="btn btn-primary">Confirm &amp; Book Appointment &rarr;</button>
        </div>
    </form>
</div>
@endsection
