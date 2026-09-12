@extends('layouts.booking')

@section('title', 'Select Date & Time')

@section('content')
<div class="booking-card">
    <div class="steps-bar">
        <div class="step-pill active" title="1. Select Service"></div>
        <div class="step-pill active" title="2. Select Staff & Branch"></div>
        <div class="step-pill active" title="3. Select Date & Time"></div>
        <div class="step-pill" title="4. Your Details"></div>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;background:var(--primary-soft);border-radius:10px;margin-bottom:24px">
        <div>
            <div style="font-size:14px;font-weight:750;color:var(--text)">{{ $service->name }} ({{ $service->duration_minutes }} min)</div>
            <div style="font-size:12px;color:var(--muted)">{{ $branch->name }} @if($selectedStaff) &middot; with {{ $selectedStaff->name }} @else &middot; Any Available Barber @endif</div>
        </div>
        <div style="font-size:15px;font-weight:800;color:var(--primary)">${{ number_format($service->price_cents / 100, 2) }}</div>
    </div>

    <h1>Select Date &amp; Time</h1>
    <p>Choose an available appointment slot.</p>

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="field" style="margin-bottom:24px">
        <label for="date_select">Select Date</label>
        <select id="date_select" onchange="window.location.href='{{ route('booking.datetime', $tenant->slug) }}?date=' + this.value">
            @foreach ($dates as $d)
                <option value="{{ $d['value'] }}" {{ $selectedDate === $d['value'] ? 'selected' : '' }}>
                    {{ $d['label'] }}
                </option>
            @endforeach
        </select>
    </div>

    <form method="POST" action="{{ route('booking.store-datetime', $tenant->slug) }}">
        @csrf
        <input type="hidden" name="date" value="{{ $selectedDate }}">
        <input type="hidden" name="end_time" id="end_time_input" value="{{ old('end_time') }}">

        <div class="field">
            <label>Available Times for {{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</label>
            
            <div class="time-grid">
                @forelse ($availableSlots as $slot)
                    <label class="time-slot" onclick="selectSlot(this, '{{ $slot['start'] }}', '{{ $slot['end'] }}')">
                        <input type="radio" name="start_time" value="{{ $slot['start'] }}" required style="position:absolute;opacity:0">
                        <span>{{ $slot['start'] }}</span>
                    </label>
                @empty
                    <div style="grid-column:1/-1;text-align:center;padding:32px 16px;background:#f8fafc;border-radius:10px;border:1px dashed var(--border)">
                        <div style="font-size:24px;margin-bottom:8px">📅</div>
                        <strong style="font-size:14px;display:block;margin-bottom:4px">No Available Times</strong>
                        <p style="margin:0;font-size:13px;color:var(--muted)">The barbershop is closed or all slots are booked for this day. Please choose another date above.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:32px">
            <a href="{{ route('booking.select-staff', $tenant->slug) }}" class="btn btn-secondary">&larr; Back to Barber &amp; Branch</a>
            <button type="submit" id="continue-btn" class="btn btn-primary" {{ empty($availableSlots) ? 'disabled' : '' }}>Continue to Details &rarr;</button>
        </div>
    </form>
</div>

<script>
function selectSlot(element, start, end) {
    document.querySelectorAll('.time-slot').forEach(el => el.classList.remove('selected'));
    element.classList.add('selected');
    document.getElementById('end_time_input').value = end;
    var btn = document.getElementById('continue-btn');
    if (btn) btn.disabled = false;
}
</script>
@endsection
