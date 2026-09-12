@extends('layouts.booking')

@section('title', 'Booking Confirmed')

@section('content')
<div class="booking-card">
    <div class="success-panel">
        <div class="check-circle">✓</div>
        <h1>Booking Confirmed!</h1>
        <p>Your appointment has been scheduled. We look forward to seeing you!</p>
        
        <div style="display:inline-block;padding:8px 18px;background:var(--primary-soft);border:1px solid rgba(var(--primary-rgb),0.2);border-radius:10px;margin-top:4px">
            <span style="font-size:12px;color:var(--muted);text-transform:uppercase;font-weight:700;display:block">Booking Reference</span>
            <span style="font-size:20px;font-weight:900;letter-spacing:1px;color:var(--primary);font-family:monospace">{{ $appointment->booking_reference }}</span>
        </div>
    </div>

    <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:24px;margin:24px 0">
        <h3 style="font-size:15px;font-weight:750;margin:0 0 16px;color:var(--text);border-bottom:1px solid var(--border);padding-bottom:10px">Appointment Details</h3>
        
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:14px">
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Service</span>
                <strong>{{ $appointment->service->name }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Price &amp; Duration</span>
                <strong>${{ number_format($appointment->price_cents / 100, 2) }}</strong> <span style="font-size:12px;color:var(--muted)">({{ $appointment->service->duration_minutes }} min)</span>
                <div style="font-size:11px;color:#059669;font-weight:600;margin-top:2px">Pay at shop upon arrival</div>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Date</span>
                <strong>{{ \Carbon\Carbon::parse($appointment->date)->format('l, F j, Y') }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Time Slot</span>
                <strong>{{ is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr($appointment->start_time, 0, 5) }} &ndash; {{ is_object($appointment->end_time) ? $appointment->end_time->format('H:i') : substr($appointment->end_time, 0, 5) }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Location</span>
                <strong>{{ $appointment->branch->name }}</strong>
                @if($appointment->branch->address)
                    <div style="font-size:12px;color:var(--muted)">{{ $appointment->branch->address }}</div>
                @endif
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Barber / Stylist</span>
                <strong>{{ $appointment->staff ? $appointment->staff->name : 'Any Available Barber' }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Customer</span>
                <strong>{{ $appointment->customer->name }}</strong>
                <div style="font-size:12px;color:var(--muted)">{{ $appointment->customer->phone }}</div>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Appointment Status</span>
                <span class="badge badge-confirmed">Confirmed</span>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Payment Method</span>
                <span style="font-size:13px;font-weight:600;color:#1e293b">Pay at Shop (Cash/Card)</span>
            </div>
        </div>

        @if($appointment->notes)
            <div style="margin-top:16px;padding-top:12px;border-top:1px solid var(--border);font-size:13px">
                <span style="color:var(--muted);font-size:12px;display:block">Notes</span>
                <div>{{ $appointment->notes }}</div>
            </div>
        @endif
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin-top:24px">
        <a href="{{ route('booking.calendar', [$tenant->slug, $appointment->booking_reference, 'token' => $appointment->token]) }}" class="btn btn-secondary">
            📅 Add to Calendar (.ics)
        </a>
        <a href="{{ route('booking.manage', [$tenant->slug, $appointment->booking_reference, 'token' => $appointment->token]) }}" class="btn btn-secondary">
            ⚙ Manage / Reschedule
        </a>
        <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary">
            Book Another Appointment
        </a>
    </div>
</div>
@endsection
