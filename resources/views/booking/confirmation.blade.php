@extends('layouts.booking')

@section('title', 'Booking Confirmed')

@section('content')
<div class="booking-card">
    <div class="success-panel">
        <div class="check">✓</div>
        <h1>Booking confirmed</h1>
        <p>Your appointment has been scheduled. We'll see you soon!</p>
    </div>

    <div style="background:#f6f7fb;border-radius:12px;padding:18px;margin-top:18px">
        <div style="display:flex;justify-content:space-between;margin-bottom:10px">
            <span style="color:var(--muted);font-size:12px">Service</span>
            <span style="font-size:12px;font-weight:650">{{ $appointment->service->name }}</span>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:10px">
            <span style="color:var(--muted);font-size:12px">Branch</span>
            <span style="font-size:12px;font-weight:650">{{ $appointment->branch->name }}</span>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:10px">
            <span style="color:var(--muted);font-size:12px">Date</span>
            <span style="font-size:12px;font-weight:650">{{ \Carbon\Carbon::parse($appointment->date)->format('D, M j, Y') }}</span>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:10px">
            <span style="color:var(--muted);font-size:12px">Time</span>
            <span style="font-size:12px;font-weight:650">{{ $appointment->start_time }} - {{ $appointment->end_time }}</span>
        </div>
        @if ($appointment->staff)
            <div style="display:flex;justify-content:space-between;margin-bottom:10px">
                <span style="color:var(--muted);font-size:12px">Staff</span>
                <span style="font-size:12px;font-weight:650">{{ $appointment->staff->name }}</span>
            </div>
        @endif
        <div style="display:flex;justify-content:space-between">
            <span style="color:var(--muted);font-size:12px">Customer</span>
            <span style="font-size:12px;font-weight:650">{{ $appointment->customer->name }}</span>
        </div>
    </div>

    <div style="margin-top:20px;text-align:center">
        <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary">Book another</a>
    </div>
</div>
@endsection
