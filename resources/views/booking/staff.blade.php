@extends('layouts.booking')

@section('title', 'Select Staff & Location')

@section('content')
<div class="booking-card">
    <div class="steps-bar">
        <div class="step-pill active" title="1. Select Service"></div>
        <div class="step-pill active" title="2. Select Staff & Branch"></div>
        <div class="step-pill" title="3. Select Date & Time"></div>
        <div class="step-pill" title="4. Your Details"></div>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:var(--primary-soft);border-radius:10px;margin-bottom:24px">
        <div>
            <span style="font-size:11px;text-transform:uppercase;font-weight:750;color:var(--primary);letter-spacing:0.5px">Selected Service</span>
            <div style="font-size:15px;font-weight:750;color:var(--text)">{{ $service->name }}</div>
        </div>
        <div style="text-align:right">
            <span style="font-size:15px;font-weight:800;color:var(--primary)">${{ number_format($service->price_cents / 100, 2) }}</span>
            <div style="font-size:12px;color:var(--muted)">{{ $service->duration_minutes }} min</div>
        </div>
    </div>

    <h1>Select Location &amp; Barber</h1>
    <p>Choose where and with whom you'd like your appointment.</p>

    <form method="POST" action="{{ route('booking.store-staff', $tenant->slug) }}">
        @csrf

        <div class="field">
            <label for="branch_id">Location / Branch</label>
            <select id="branch_id" name="branch_id" required>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" {{ (string) $branchId === (string) $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }} @if($branch->address) &mdash; {{ $branch->address }} @endif
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="staff_id">Barber / Stylist</label>
            <select id="staff_id" name="staff_id">
                <option value="">Any Available Barber (Fastest Availability)</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" {{ (string) old('staff_id', session('booking.staff_id')) === (string) $member->id ? 'selected' : '' }}>
                        {{ $member->name }}
                    </option>
                @endforeach
            </select>
            <small style="color:var(--muted);font-size:12px;margin-top:4px;display:block">
                Choose a specific barber or let us find anyone on duty at your selected time.
            </small>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:32px">
            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-secondary">&larr; Back to Services</a>
            <button type="submit" class="btn btn-primary">Continue to Date &amp; Time &rarr;</button>
        </div>
    </form>
</div>
@endsection
