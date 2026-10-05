@extends('layouts.booking')

@section('title', 'Reschedule Appointment')

@section('content')
<div class="booking-card" style="max-width:680px;margin:20px auto">
    <h1>Reschedule Appointment</h1>
    <p>Select a new date and time for booking <strong style="font-family:monospace;color:var(--primary)">{{ $appointment->booking_reference }}</strong>.</p>

    <div class="booking-summary-pill">
        <div>
            <div class="title">{{ $appointment->service->name }} at {{ $appointment->branch->name }}</div>
            <div class="meta">Current schedule: {{ \Carbon\Carbon::parse($appointment->date)->format('l, M j, Y') }} at {{ is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr($appointment->start_time, 0, 5) }}</div>
        </div>
        <div class="price">${{ number_format($appointment->price_cents / 100, 2) }}</div>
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

    <form id="resched-form" method="POST" action="{{ route('booking.manage.reschedule.submit', ['tenant' => $tenant->slug, 'reference' => $appointment->booking_reference]) }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="date" value="{{ $selectedDate }}">

        <div id="resched-error-msg" class="alert-error" style="display:none;margin-bottom:16px">
            Please select an available time slot to continue.
        </div>

        <div class="field">
            <label>Available Times for {{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</label>
            <div class="time-grid">
                @forelse ($availableSlots as $slot)
                    <label class="time-slot" onclick="selectReschedSlot(this)">
                        <input type="radio" name="start_time" value="{{ $slot['start'] }}" required>
                        <span>{{ $slot['start'] }}</span>
                    </label>
                @empty
                    <div style="grid-column:1/-1;text-align:center;padding:36px 16px;background:#f8fafc;border-radius:12px;border:1px dashed var(--border)">
                        <div style="font-size:26px;margin-bottom:8px">📅</div>
                        <strong style="font-size:15px;display:block;margin-bottom:4px">No Available Times</strong>
                        <p style="margin:0;font-size:13px;color:var(--muted)">No free slots on this date. Please pick another day above.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="booking-actions">
            <a href="{{ route('booking.manage', ['tenant' => $tenant->slug, 'reference' => $appointment->booking_reference, 'token' => $token]) }}" class="btn btn-secondary">&larr; Back</a>
            <button type="submit" id="resched-btn" class="btn btn-primary" disabled>Confirm New Time &rarr;</button>
        </div>
    </form>
</div>

<script>
function selectReschedSlot(el) {
    document.querySelectorAll('.time-slot').forEach(s => s.classList.remove('selected'));
    el.classList.add('selected');
    var radio = el.querySelector('input[type="radio"]');
    if (radio) {
        radio.checked = true;
    }
    var btn = document.getElementById('resched-btn');
    if (btn) btn.disabled = false;
    var err = document.getElementById('resched-error-msg');
    if (err) err.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('resched-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            var selected = form.querySelector('input[name="start_time"]:checked');
            if (!selected) {
                e.preventDefault();
                var err = document.getElementById('resched-error-msg');
                if (err) {
                    err.style.display = 'block';
                    err.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                return false;
            }
        });
    }

    document.querySelectorAll('input[name="start_time"]').forEach(function(r) {
        r.addEventListener('invalid', function(e) {
            e.preventDefault();
            var err = document.getElementById('resched-error-msg');
            if (err) {
                err.style.display = 'block';
                err.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });
});
</script>
@endsection
