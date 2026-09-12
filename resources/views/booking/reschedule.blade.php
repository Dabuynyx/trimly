@extends('layouts.booking')

@section('title', 'Reschedule Appointment')

@section('content')
<div class="booking-card">
    <h1>Reschedule Appointment</h1>
    <p>Select a new date and time for booking <strong style="font-family:monospace;color:var(--primary)">{{ $appointment->booking_reference }}</strong>.</p>

    <div style="background:var(--primary-soft);border-radius:10px;padding:16px;margin-bottom:24px;font-size:13px">
        <strong>{{ $appointment->service->name }}</strong> at {{ $appointment->branch->name }}
        <div style="color:var(--muted);margin-top:4px">
            Current schedule: {{ \Carbon\Carbon::parse($appointment->date)->format('l, M j, Y') }} at {{ is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr($appointment->start_time, 0, 5) }}
        </div>
    </div>

    <div class="field" style="margin-bottom:24px">
        <label for="date_select">Choose New Date</label>
        <select id="date_select" onchange="window.location.href='{{ route('booking.manage.reschedule', ['tenant' => $tenant->slug, 'reference' => $appointment->booking_reference, 'token' => $token]) }}&date=' + this.value">
            @foreach ($dates as $d)
                <option value="{{ $d['value'] }}" {{ $selectedDate === $d['value'] ? 'selected' : '' }}>
                    {{ $d['label'] }}
                </option>
            @endforeach
        </select>
    </div>

    <form method="POST" action="{{ route('booking.manage.reschedule.submit', ['tenant' => $tenant->slug, 'reference' => $appointment->booking_reference]) }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="date" value="{{ $selectedDate }}">

        <div class="field">
            <label>Available Times for {{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</label>
            <div class="time-grid">
                @forelse ($availableSlots as $slot)
                    <label class="time-slot" onclick="document.querySelectorAll('.time-slot').forEach(el => el.classList.remove('selected')); this.classList.add('selected'); document.getElementById('resched-btn').disabled = false;">
                        <input type="radio" name="start_time" value="{{ $slot['start'] }}" required style="position:absolute;opacity:0">
                        <span>{{ $slot['start'] }}</span>
                    </label>
                @empty
                    <div style="grid-column:1/-1;text-align:center;padding:32px 16px;background:#f8fafc;border-radius:10px;border:1px dashed var(--border)">
                        <div style="font-size:24px;margin-bottom:8px">📅</div>
                        <strong style="font-size:14px;display:block;margin-bottom:4px">No Available Times</strong>
                        <p style="margin:0;font-size:13px;color:var(--muted)">No free slots on this date. Please pick another day above.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:32px">
            <a href="{{ route('booking.manage', ['tenant' => $tenant->slug, 'reference' => $appointment->booking_reference, 'token' => $token]) }}" class="btn btn-secondary">&larr; Back</a>
            <button type="submit" id="resched-btn" class="btn btn-primary" {{ empty($availableSlots) ? 'disabled' : '' }}>Confirm New Time &rarr;</button>
        </div>
    </form>
</div>
@endsection
