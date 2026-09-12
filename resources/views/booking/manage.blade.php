@extends('layouts.booking')

@section('title', 'Manage Appointment')

@section('content')
<div class="booking-card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px">
        <div>
            <h1>Manage Appointment</h1>
            <p style="margin:0">Reference: <strong style="font-family:monospace;color:var(--primary);font-size:16px">{{ $appointment->booking_reference }}</strong></p>
        </div>
        <div>
            @php
                $statusVal = is_string($appointment->status) ? $appointment->status : $appointment->status->value;
            @endphp
            @if($statusVal === 'confirmed')
                <span class="badge badge-confirmed">Confirmed</span>
            @elseif($statusVal === 'pending')
                <span class="badge badge-pending">Pending</span>
            @elseif($statusVal === 'cancelled')
                <span class="badge badge-cancelled">Cancelled</span>
            @elseif($statusVal === 'completed')
                <span class="badge badge-completed">Completed</span>
            @else
                <span class="badge badge-pending">{{ ucfirst($statusVal) }}</span>
            @endif
        </div>
    </div>

    <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:24px;margin-bottom:24px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;font-size:14px">
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Service</span>
                <strong>{{ $appointment->service->name }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Price &amp; Duration</span>
                <strong>${{ number_format($appointment->price_cents / 100, 2) }}</strong> ({{ $appointment->service->duration_minutes }} min)
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Date</span>
                <strong>{{ \Carbon\Carbon::parse($appointment->date)->format('l, F j, Y') }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Time</span>
                <strong>{{ is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr($appointment->start_time, 0, 5) }} &ndash; {{ is_object($appointment->end_time) ? $appointment->end_time->format('H:i') : substr($appointment->end_time, 0, 5) }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Branch</span>
                <strong>{{ $appointment->branch->name }}</strong>
                @if($appointment->branch->address)
                    <div style="font-size:12px;color:var(--muted)">{{ $appointment->branch->address }}</div>
                @endif
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Barber</span>
                <strong>{{ $appointment->staff ? $appointment->staff->name : 'Staff Member' }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Client</span>
                <strong>{{ $appointment->customer->name }}</strong>
                <div style="font-size:12px;color:var(--muted)">{{ $appointment->customer->phone }}</div>
            </div>
        </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;border-top:1px solid var(--border);padding-top:20px">
        <a href="{{ route('booking.calendar', [$tenant->slug, $appointment->booking_reference, 'token' => $token]) }}" class="btn btn-secondary">
            📅 Download Calendar (.ics)
        </a>

        <div style="display:flex;gap:10px">
            @if($appointment->isReschedulable())
                <a href="{{ route('booking.manage.reschedule', ['tenant' => $tenant->slug, 'reference' => $appointment->booking_reference, 'token' => $token]) }}" class="btn btn-secondary">
                    🗓 Reschedule
                </a>
            @endif

            @if($appointment->isCancellable())
                <form method="POST" action="{{ route('booking.manage.cancel', ['tenant' => $tenant->slug, 'reference' => $appointment->booking_reference]) }}" onsubmit="return confirm('Are you sure you want to cancel this appointment?');">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit" class="btn btn-secondary" style="color:var(--danger);border-color:#fecaca">
                        ✕ Cancel Appointment
                    </button>
                </form>
            @endif

            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary">
                Book Another
            </a>
        </div>
    </div>
</div>
@endsection
