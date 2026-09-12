@extends('layouts.portal')

@section('title', 'Appointment Details')

@section('content')
<div class="card" style="max-width:720px;margin:0 auto">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px">
        <div>
            <h1 style="font-size:22px;font-weight:800;margin-bottom:4px">Appointment Details</h1>
            <span style="font-family:monospace;font-size:14px;color:var(--primary);font-weight:700">Ref: {{ $appointment->booking_reference }}</span>
        </div>
        <div>
            @php $statusVal = is_string($appointment->status) ? $appointment->status : $appointment->status->value; @endphp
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

    <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:20px;margin-bottom:24px">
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
                <span style="color:var(--muted);font-size:12px;display:block">Time Slot</span>
                <strong>{{ is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr($appointment->start_time, 0, 5) }} &ndash; {{ is_object($appointment->end_time) ? $appointment->end_time->format('H:i') : substr($appointment->end_time, 0, 5) }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Location / Branch</span>
                <strong>{{ $appointment->branch->name }}</strong>
                @if($appointment->branch->address)
                    <div style="font-size:12px;color:var(--muted)">{{ $appointment->branch->address }}</div>
                @endif
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block">Barber / Stylist</span>
                <strong>{{ $appointment->staff ? $appointment->staff->name : 'Staff Member' }}</strong>
            </div>
        </div>

        @if($appointment->notes)
            <div style="margin-top:16px;padding-top:12px;border-top:1px solid var(--border);font-size:13px">
                <span style="color:var(--muted);font-size:12px;display:block">Special Requests</span>
                <div>{{ $appointment->notes }}</div>
            </div>
        @endif
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
        <a href="{{ route('customer.dashboard', $tenant->slug) }}" class="btn btn-secondary">
            &larr; Back to Dashboard
        </a>

        <div style="display:flex;gap:10px;align-items:center">
            <a href="{{ route('booking.calendar', [$tenant->slug, $appointment->booking_reference, 'token' => $appointment->token]) }}" class="btn btn-secondary">
                📅 Add to Calendar (.ics)
            </a>

            @if($appointment->isReschedulable())
                <a href="{{ route('customer.appointments.reschedule', [$tenant->slug, $appointment->booking_reference]) }}" class="btn btn-secondary">
                    Reschedule
                </a>
            @endif

            @if($appointment->isCancellable())
                <form method="POST" action="{{ route('customer.appointments.cancel', [$tenant->slug, $appointment->booking_reference]) }}" onsubmit="return confirm('Are you sure you want to cancel this appointment?');" style="display:inline">
                    @csrf
                    <button type="submit" class="btn btn-danger" style="min-height:42px">
                        Cancel Appointment
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
