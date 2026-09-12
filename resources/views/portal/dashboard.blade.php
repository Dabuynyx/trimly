@extends('layouts.portal')

@section('title', 'Client Dashboard')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;margin-bottom:28px">
    <div>
        <h1 style="font-size:26px;font-weight:800;letter-spacing:-0.5px;margin-bottom:4px">Welcome, {{ $user->name }}</h1>
        <p style="color:var(--muted);font-size:14px;margin:0">Manage your appointments at {{ $tenant->name }}.</p>
    </div>
    <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary">
        + Book New Appointment
    </a>
</div>

{{-- Upcoming Appointments Section --}}
<div class="card">
    <h2 style="font-size:18px;font-weight:750;margin-bottom:16px;display:flex;align-items:center;gap:8px">
        🗓 Upcoming Appointments
        <span style="font-size:12px;font-weight:700;padding:2px 8px;background:var(--primary-soft);color:var(--primary);border-radius:12px">
            {{ $upcomingAppointments->count() }}
        </span>
    </h2>

    @forelse ($upcomingAppointments as $apt)
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;padding:18px;border:1px solid var(--border);border-radius:12px;margin-bottom:12px;background:#ffffff">
            <div style="flex:1;min-width:240px">
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
                    <strong style="font-size:16px;color:var(--text)">{{ $apt->service->name }}</strong>
                    @php $statusVal = is_string($apt->status) ? $apt->status : $apt->status->value; @endphp
                    @if($statusVal === 'confirmed')
                        <span class="badge badge-confirmed">Confirmed</span>
                    @else
                        <span class="badge badge-pending">{{ ucfirst($statusVal) }}</span>
                    @endif
                </div>
                <div style="font-size:13px;color:var(--muted);line-height:1.5">
                    <div>🗓 <strong>{{ \Carbon\Carbon::parse($apt->date)->format('l, F j, Y') }}</strong> at {{ is_object($apt->start_time) ? $apt->start_time->format('H:i') : substr($apt->start_time, 0, 5) }} &ndash; {{ is_object($apt->end_time) ? $apt->end_time->format('H:i') : substr($apt->end_time, 0, 5) }}</div>
                    <div>📍 {{ $apt->branch->name }} &middot; Barber: {{ $apt->staff ? $apt->staff->name : 'Staff Member' }}</div>
                    <div style="font-family:monospace;font-size:12px;color:var(--muted);margin-top:4px">Ref: {{ $apt->booking_reference }} &middot; ${{ number_format($apt->price_cents / 100, 2) }}</div>
                </div>
            </div>

            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <a href="{{ route('customer.appointments.show', [$tenant->slug, $apt->booking_reference]) }}" class="btn btn-secondary" style="min-height:36px;padding:6px 12px;font-size:12px">
                    View Details
                </a>

                @if($apt->isReschedulable())
                    <a href="{{ route('customer.appointments.reschedule', [$tenant->slug, $apt->booking_reference]) }}" class="btn btn-secondary" style="min-height:36px;padding:6px 12px;font-size:12px">
                        Reschedule
                    </a>
                @endif

                @if($apt->isCancellable())
                    <form method="POST" action="{{ route('customer.appointments.cancel', [$tenant->slug, $apt->booking_reference]) }}" onsubmit="return confirm('Are you sure you want to cancel this appointment?');" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-secondary" style="min-height:36px;padding:6px 12px;font-size:12px;color:var(--danger);border-color:#fecaca">
                            Cancel
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div style="text-align:center;padding:36px 16px;background:#f8fafc;border-radius:12px;border:1px dashed var(--border)">
            <div style="font-size:32px;margin-bottom:8px">✂</div>
            <strong style="font-size:15px;display:block;margin-bottom:4px">No Upcoming Appointments</strong>
            <p style="margin:0 0 16px;font-size:13px;color:var(--muted)">You don't have any appointments scheduled right now.</p>
            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="min-height:36px;padding:6px 16px;font-size:13px">
                Book an Appointment
            </a>
        </div>
    @endforelse
</div>

{{-- Active Waitlists Section --}}
@if($waitlistEntries->isNotEmpty())
    <div class="card" style="margin-top:24px">
        <h2 style="font-size:18px;font-weight:750;margin-bottom:16px;display:flex;align-items:center;gap:8px">
            ⏳ Active Waitlist Requests
            <span style="font-size:12px;font-weight:700;padding:2px 8px;background:#fef3c7;color:#92400e;border-radius:12px">
                {{ $waitlistEntries->count() }}
            </span>
        </h2>

        @foreach ($waitlistEntries as $entry)
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:14px;border:1px solid var(--border);border-radius:10px;margin-bottom:10px;background:#fffbeb">
                <div>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                        <strong style="font-size:14px">{{ $entry->service->name }}</strong>
                        <span class="badge" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a">{{ ucfirst($entry->status) }}</span>
                    </div>
                    <div style="font-size:12px;color:var(--muted)">
                        Preferred Date: <strong>{{ \Carbon\Carbon::parse($entry->preferred_date)->format('l, F j, Y') }}</strong> &middot; {{ $entry->branch->name }} @if($entry->staff) &middot; Barber: {{ $entry->staff->name }} @endif
                    </div>
                </div>

                <div>
                    <form method="POST" action="{{ route('customer.waitlist.cancel', [$tenant->slug, $entry->id]) }}" onsubmit="return confirm('Remove yourself from this waitlist?');">
                        @csrf
                        <button type="submit" class="btn btn-secondary" style="min-height:32px;padding:4px 10px;font-size:12px;color:var(--danger);border-color:#fecaca">
                            Leave Waitlist
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- Past / Concluded Appointments Section --}}
<div class="card" style="margin-top:24px">
    <h2 style="font-size:18px;font-weight:750;margin-bottom:16px">
        History &amp; Past Appointments
    </h2>

    @forelse ($pastAppointments as $apt)
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:14px;border:1px solid var(--border);border-radius:10px;margin-bottom:10px;background:#fafbfc">
            <div>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                    <strong style="font-size:14px">{{ $apt->service->name }}</strong>
                    @php $statusVal = is_string($apt->status) ? $apt->status : $apt->status->value; @endphp
                    @if($statusVal === 'completed')
                        <span class="badge badge-completed">Completed</span>
                    @elseif($statusVal === 'cancelled')
                        <span class="badge badge-cancelled">Cancelled</span>
                    @else
                        <span class="badge badge-pending">{{ ucfirst($statusVal) }}</span>
                    @endif
                </div>
                <div style="font-size:12px;color:var(--muted)">
                    {{ \Carbon\Carbon::parse($apt->date)->format('M j, Y') }} at {{ is_object($apt->start_time) ? $apt->start_time->format('H:i') : substr($apt->start_time, 0, 5) }} &middot; Ref: <span style="font-family:monospace">{{ $apt->booking_reference }}</span> &middot; {{ $apt->branch->name }} &middot; {{ $apt->staff ? $apt->staff->name : 'Staff' }}
                    <span style="display:block;margin-top:2px;color:#059669;font-weight:600">Payment: ${{ number_format($apt->price_cents / 100, 2) }} (Pay at shop upon arrival)</span>
                </div>
            </div>

            <div>
                <a href="{{ route('booking.index', [$tenant->slug, 'branch_id' => $apt->branch_id]) }}" class="btn btn-secondary" style="min-height:32px;padding:4px 10px;font-size:12px">
                    Rebook Service &rarr;
                </a>
            </div>
        </div>
    @empty
        <p style="color:var(--muted);font-size:13px;margin:0">No past appointment history found.</p>
    @endforelse

    @if($pastAppointments->hasPages())
        <div style="margin-top:16px">
            {{ $pastAppointments->links() }}
        </div>
    @endif
</div>
@endsection
