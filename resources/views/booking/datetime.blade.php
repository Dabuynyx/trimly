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
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
                <label style="margin:0">Available Times for {{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</label>
                <span style="font-size:11px;color:var(--muted)">Times shown in shop local time ({{ $tenant->getSetting('timezone', config('app.timezone', 'UTC')) }})</span>
            </div>
            
            <div class="time-grid">
                @forelse ($availableSlots as $slot)
                    <label class="time-slot" onclick="selectSlot(this, '{{ $slot['start'] }}', '{{ $slot['end'] }}')">
                        <input type="radio" name="start_time" value="{{ $slot['start'] }}" required style="position:absolute;opacity:0">
                        <span>{{ $slot['start'] }}</span>
                    </label>
                @empty
                    <div style="grid-column:1/-1;text-align:center;padding:32px 16px;background:#f8fafc;border-radius:10px;border:1px dashed var(--border)">
                        <div style="font-size:24px;margin-bottom:8px">📅</div>
                        <strong style="font-size:14px;display:block;margin-bottom:4px">No Available Times for this Date</strong>
                        <p style="margin:0 0 16px;font-size:13px;color:var(--muted)">All slots are currently booked or the shop is closed. You can pick another date or join the waitlist below.</p>
                        
                        <button type="button" onclick="document.getElementById('waitlist-modal').style.display='block'" class="btn btn-secondary" style="font-size:12px;padding:6px 14px">
                            ⏳ Join Date Waitlist
                        </button>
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

{{-- Waitlist Modal --}}
<div id="waitlist-modal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;padding:16px">
    <div style="background:#ffffff;border-radius:12px;max-width:460px;margin:80px auto;padding:24px;box-shadow:0 10px 25px rgba(0,0,0,0.2)">
        <h2 style="font-size:18px;font-weight:750;margin-bottom:6px">Join the Waitlist</h2>
        <p style="font-size:13px;color:var(--muted);margin-bottom:18px">
            If an appointment slot opens up on <strong>{{ \Carbon\Carbon::parse($selectedDate)->format('l, F j, Y') }}</strong> for <strong>{{ $service->name }}</strong>, we will notify you immediately.
        </p>

        <form method="POST" action="{{ route('booking.waitlist.join', $tenant->slug) }}">
            @csrf
            <input type="hidden" name="branch_id" value="{{ $branch->id }}">
            <input type="hidden" name="service_id" value="{{ $service->id }}">
            @if($selectedStaff)
                <input type="hidden" name="staff_id" value="{{ $selectedStaff->id }}">
            @endif
            <input type="hidden" name="preferred_date" value="{{ $selectedDate }}">

            <div class="field" style="margin-bottom:12px">
                <label style="font-size:12px">Your Name</label>
                <input type="text" name="customer_name" required value="{{ auth()->user()?->name }}" placeholder="Full Name">
            </div>

            <div class="field" style="margin-bottom:12px">
                <label style="font-size:12px">Phone Number</label>
                <input type="tel" name="customer_phone" required placeholder="+1 555-0199">
            </div>

            <div class="field" style="margin-bottom:12px">
                <label style="font-size:12px">Email Address (optional)</label>
                <input type="email" name="customer_email" value="{{ auth()->user()?->email }}" placeholder="email@example.com">
            </div>

            <div class="field" style="margin-bottom:16px">
                <label style="font-size:12px">Notes / Preferred Time Range</label>
                <textarea name="notes" rows="2" placeholder="e.g. Afternoon preferred, anytime after 2pm..."></textarea>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px">
                <button type="button" onclick="document.getElementById('waitlist-modal').style.display='none'" class="btn btn-secondary" style="font-size:12px;padding:6px 12px">Cancel</button>
                <button type="submit" class="btn btn-primary" style="font-size:12px;padding:6px 14px">Submit to Waitlist</button>
            </div>
        </form>
    </div>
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
