@extends('layouts.portal')

@section('title', 'Customer Dashboard')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;margin-bottom:28px">
    <div>
        <h1 style="font-size:26px;font-weight:800;letter-spacing:-0.5px;margin-bottom:4px">Welcome, {{ $user->name }}</h1>
        <p style="color:var(--muted);font-size:14px;margin:0">Manage your appointments, history, and scheduling with {{ $tenant->name }}.</p>
    </div>
    <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary">
        + Book New Appointment
    </a>
</div>

{{-- Upcoming Appointments Section --}}
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid var(--border)">
        <h2 style="font-size:18px;font-weight:750;display:flex;align-items:center;gap:10px;margin:0">
            Upcoming Appointments
            <span style="font-size:12px;font-weight:700;padding:2px 10px;background:var(--primary-soft);color:var(--primary);border-radius:12px">
                {{ $upcomingAppointments->count() }}
            </span>
        </h2>
    </div>

    @forelse ($upcomingAppointments as $apt)
        @php
            $carbonDate = \Carbon\Carbon::parse($apt->date);
            $statusVal = is_string($apt->status) ? $apt->status : $apt->status->value;
        @endphp
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;padding:20px;border:1px solid var(--border);border-radius:14px;margin-bottom:14px;background:#ffffff;transition:border-color 0.15s, box-shadow 0.15s">
            <div style="display:flex;align-items:center;gap:18px;flex:1;min-width:260px">
                {{-- Date Badge --}}
                <div style="width:58px;height:58px;border-radius:12px;background:var(--primary-soft);border:1px solid rgba(var(--primary-rgb),0.15);display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;text-align:center">
                    <span style="font-size:11px;font-weight:800;text-transform:uppercase;color:var(--primary);letter-spacing:0.5px;line-height:1">{{ $carbonDate->format('M') }}</span>
                    <span style="font-size:20px;font-weight:900;color:var(--text);line-height:1.15;margin-top:2px">{{ $carbonDate->format('d') }}</span>
                </div>

                <div>
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;flex-wrap:wrap">
                        <strong style="font-size:16px;color:var(--text)">{{ $apt->service->name }}</strong>
                        @if($statusVal === 'confirmed')
                            <span class="badge badge-confirmed">Confirmed</span>
                        @elseif($statusVal === 'completed')
                            <span class="badge badge-completed">Completed</span>
                        @elseif($statusVal === 'cancelled')
                            <span class="badge badge-cancelled">Cancelled</span>
                        @else
                            <span class="badge badge-pending">{{ ucfirst($statusVal) }}</span>
                        @endif

                        @php
                            $aptDateStr = is_object($apt->date) ? $apt->date->format('Y-m-d') : substr((string) $apt->date, 0, 10);
                            $startTimeStr = is_object($apt->start_time) ? $apt->start_time->format('H:i') : substr((string) $apt->start_time, 0, 5);
                            $aptCarbon = \Carbon\Carbon::parse($aptDateStr . ' ' . $startTimeStr);
                            $now = \Carbon\Carbon::now();
                            $diffDays = $now->diffInDays($aptCarbon, false);
                            $isToday = $aptCarbon->isToday();
                            $isTomorrow = $aptCarbon->isTomorrow();
                        @endphp

                        @if($isToday)
                            <span class="urgency-badge urgency-today">
                                ⚡ Today at {{ $aptCarbon->format('g:i A') }}
                            </span>
                        @elseif($isTomorrow)
                            <span class="urgency-badge urgency-tomorrow">
                                📅 Tomorrow at {{ $aptCarbon->format('g:i A') }}
                            </span>
                        @elseif($aptCarbon->isFuture() && $diffDays <= 7)
                            <span class="urgency-badge urgency-upcoming">
                                In {{ (int) ceil($now->floatDiffInDays($aptCarbon)) }} days ({{ $aptCarbon->format('l') }})
                            </span>
                        @endif
                    </div>
                    <div style="font-size:13px;color:var(--muted);line-height:1.5">
                        <div>⏰ <strong>{{ is_object($apt->start_time) ? $apt->start_time->format('H:i') : substr($apt->start_time, 0, 5) }} &ndash; {{ is_object($apt->end_time) ? $apt->end_time->format('H:i') : substr($apt->end_time, 0, 5) }}</strong> ({{ $apt->service->duration_minutes }} min)</div>
                        <div style="display:flex;align-items:center;gap:6px;margin:2px 0;">
                            <span>📍 {{ $apt->branch->name }} &middot; Barber:</span>
                            @if ($apt->staff)
                                <x-avatar :user="$apt->staff" :size="20" :fontSize="9" />
                                <strong>{{ $apt->staff->name }}</strong>
                            @else
                                <strong>Any Available Barber</strong>
                            @endif
                        </div>
                        <div style="font-family:monospace;font-size:12px;color:var(--muted);margin-top:2px">Ref: <strong style="color:var(--primary)">{{ $apt->booking_reference }}</strong> &middot; ${{ number_format($apt->price_cents / 100, 2) }} (Pay at shop)</div>
                    </div>
                </div>
            </div>

            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <a href="{{ route('customer.appointments.show', [$tenant->slug, $apt->booking_reference]) }}" class="btn btn-secondary" style="min-height:36px;padding:6px 14px;font-size:12px">
                    Details
                </a>

                @if($apt->isReschedulable())
                    <a href="{{ route('customer.appointments.reschedule', [$tenant->slug, $apt->booking_reference]) }}" class="btn btn-secondary" style="min-height:36px;padding:6px 14px;font-size:12px">
                        Reschedule
                    </a>
                @endif

                @if($apt->isCancellable())
                    <form method="POST" action="{{ route('customer.appointments.cancel', [$tenant->slug, $apt->booking_reference]) }}" onsubmit="return confirm('Are you sure you want to cancel this appointment?');" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-secondary" style="min-height:36px;padding:6px 14px;font-size:12px;color:var(--danger);border-color:#fecaca">
                            Cancel
                        </button>
                    </form>
                @endif
            </div>
        </div>
    @empty
        <div style="text-align:center;padding:44px 20px;background:#f8fafc;border-radius:14px;border:1px dashed var(--border)">
            <div style="font-size:36px;margin-bottom:12px">✂</div>
            <strong style="font-size:16px;display:block;margin-bottom:6px;color:var(--text)">No Upcoming Appointments</strong>
            <p style="margin:0 0 20px;font-size:13px;color:var(--muted)">You don't have any appointments scheduled right now.</p>
            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="min-height:40px;padding:8px 22px;font-size:13px">
                Book an Appointment
            </a>
        </div>
    @endforelse
</div>

{{-- Active Waitlists Section --}}
@if($waitlistEntries->isNotEmpty())
    <div class="card" style="margin-top:24px">
        <h2 style="font-size:18px;font-weight:750;margin-bottom:16px;display:flex;align-items:center;gap:10px">
            Active Waitlist Requests
            <span style="font-size:12px;font-weight:700;padding:2px 10px;background:#fef3c7;color:#92400e;border-radius:12px">
                {{ $waitlistEntries->count() }}
            </span>
        </h2>

        @foreach ($waitlistEntries as $entry)
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;padding:16px;border:1px solid #fde68a;border-radius:12px;margin-bottom:12px;background:#fffdf5">
                <div>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                        <strong style="font-size:15px;color:#92400e">{{ $entry->service->name }}</strong>
                        <span class="badge" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a">{{ ucfirst($entry->status) }}</span>
                    </div>
                    <div style="font-size:13px;color:var(--muted)">
                        Preferred Date: <strong>{{ \Carbon\Carbon::parse($entry->preferred_date)->format('l, F j, Y') }}</strong> &middot; {{ $entry->branch->name }} @if($entry->staff) &middot; Barber: {{ $entry->staff->name }} @endif
                    </div>
                </div>

                <div>
                    <form method="POST" action="{{ route('customer.waitlist.cancel', [$tenant->slug, $entry->id]) }}" onsubmit="return confirm('Remove yourself from this waitlist?');">
                        @csrf
                        <button type="submit" class="btn btn-secondary" style="min-height:34px;padding:5px 12px;font-size:12px;color:var(--danger);border-color:#fecaca">
                            Leave Waitlist
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif

{{-- Past Appointments Section --}}
<div class="card" style="margin-top:24px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--border)">
        <h2 style="font-size:18px;font-weight:750;margin:0">
            Appointment History
        </h2>
    </div>

    @forelse ($pastAppointments as $apt)
        @php
            $statusVal = is_string($apt->status) ? $apt->status : $apt->status->value;
        @endphp
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;padding:16px;border:1px solid var(--border);border-radius:12px;margin-bottom:10px;background:#ffffff">
            <div>
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px">
                    <strong style="font-size:15px;color:var(--text)">{{ $apt->service->name }}</strong>
                    @if($statusVal === 'completed')
                        <span class="badge badge-completed">Completed</span>
                    @elseif($statusVal === 'cancelled')
                        <span class="badge badge-cancelled">Cancelled</span>
                    @else
                        <span class="badge badge-pending">{{ ucfirst($statusVal) }}</span>
                    @endif
                </div>
                <div style="font-size:12px;color:var(--muted);line-height:1.5">
                    {{ \Carbon\Carbon::parse($apt->date)->format('M j, Y') }} at {{ is_object($apt->start_time) ? $apt->start_time->format('H:i') : substr($apt->start_time, 0, 5) }} &middot; Ref: <span style="font-family:monospace">{{ $apt->booking_reference }}</span> &middot; {{ $apt->branch->name }} &middot; {{ $apt->staff ? $apt->staff->name : 'Staff' }}
                    <span style="display:block;margin-top:2px;color:#059669;font-weight:600">${{ number_format($apt->price_cents / 100, 2) }}</span>
                </div>
            </div>

            <div>
                <a href="{{ route('booking.index', [$tenant->slug, 'service_id' => $apt->service_id, 'branch_id' => $apt->branch_id, 'staff_id' => $apt->staff_id, 'direct' => 1]) }}" class="btn btn-primary" style="min-height:34px;padding:6px 14px;font-size:12px">
                    ↻ Rebook &rarr;
                </a>
            </div>
        </div>
    @empty
        <p style="color:var(--muted);font-size:13px;margin:0">No past appointment history found.</p>
    @endforelse

    @if($pastAppointments->hasPages())
        <div style="margin-top:20px">
            {{ $pastAppointments->links() }}
        </div>
    @endif
</div>
@endsection
