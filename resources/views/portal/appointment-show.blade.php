@extends('layouts.portal')

@section('title', 'Appointment Details')

@section('content')
<div class="card" style="max-width:720px;margin:20px auto">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:24px;padding-bottom:18px;border-bottom:1px solid var(--border)">
        <div>
            <h1 style="font-size:22px;font-weight:800;margin-bottom:4px">Appointment Details</h1>
            <div style="font-size:13px;color:var(--muted)">Reference: <strong style="font-family:monospace;color:var(--primary);font-size:15px">{{ $appointment->booking_reference }}</strong></div>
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

    <div style="background:#f8fafc;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:28px">
        <div class="form-grid-2col" style="font-size:14px">
            <div>
                <span style="color:var(--muted);font-size:12px;display:block;margin-bottom:2px">Service</span>
                <strong>{{ $appointment->service->name }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block;margin-bottom:2px">Price &amp; Duration</span>
                <strong>${{ number_format($appointment->price_cents / 100, 2) }}</strong> <span style="font-size:12px;color:var(--muted)">({{ $appointment->service->duration_minutes }} min)</span>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block;margin-bottom:2px">Date</span>
                <strong>{{ \Carbon\Carbon::parse($appointment->date)->format('l, F j, Y') }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block;margin-bottom:2px">Time Slot</span>
                <strong>{{ is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr($appointment->start_time, 0, 5) }} &ndash; {{ is_object($appointment->end_time) ? $appointment->end_time->format('H:i') : substr($appointment->end_time, 0, 5) }}</strong>
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block;margin-bottom:2px">Location / Branch</span>
                <strong>{{ $appointment->branch->name }}</strong>
                @if($appointment->branch->address)
                    <div style="font-size:12px;color:var(--muted)">{{ $appointment->branch->address }}</div>
                @endif
            </div>
            <div>
                <span style="color:var(--muted);font-size:12px;display:block;margin-bottom:2px">Barber / Stylist</span>
                @if ($appointment->staff)
                    <div style="display:flex;align-items:center;gap:7px;">
                        <x-avatar :user="$appointment->staff" :size="24" :fontSize="10" />
                        <strong>{{ $appointment->staff->name }}</strong>
                    </div>
                @else
                    <strong>Staff Member</strong>
                @endif
            </div>
        </div>

        @if($appointment->notes)
            <div style="margin-top:18px;padding-top:14px;border-top:1px solid var(--border);font-size:13px">
                <span style="color:var(--muted);font-size:12px;display:block;margin-bottom:2px">Special Requests / Notes</span>
                <div style="color:var(--text)">{{ $appointment->notes }}</div>
            </div>
        @endif
    </div>

    <div class="booking-actions" style="margin-top:0;padding-top:0;border-top:none">
        <a href="{{ route('customer.dashboard', $tenant->slug) }}" class="btn btn-secondary">
            &larr; Back to Dashboard
        </a>

        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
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
                    <button type="submit" class="btn btn-danger">
                        Cancel Appointment
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
