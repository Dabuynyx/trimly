@extends('layouts.app')

@section('title', 'Business Hours')
@section('heading', 'Business Hours')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <p>Configure your opening hours for each branch.</p>
    </div>

    @if (session('success'))
        <div class="success-message">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('settings.business-hours.update') }}">
        @csrf
        @method('PUT')

        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Branch</h2>
                <p>Select a branch to configure its hours.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id" onchange="this.form.submit()">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (string) $selectedBranchId === (string) $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Weekly schedule</h2>
                <p>Set opening and closing times for each day.</p>

                <div style="margin-top:16px">
                    @foreach ($days as $key => $label)
                        @php
                            $hour = $hours->get($key);
                            $isClosed = $hour?->is_closed ?? false;
                            $openTime = $hour?->open_time ? \Carbon\Carbon::parse($hour->open_time)->format('H:i') : '';
                            $closeTime = $hour?->close_time ? \Carbon\Carbon::parse($hour->close_time)->format('H:i') : '';
                        @endphp
                        <div style="display:flex;align-items:center;gap:16px;padding:12px 0;border-bottom:1px solid #f0f0f4">
                            <div style="width:100px;font-size:12px;font-weight:650">{{ $label }}</div>
                            <label style="display:flex;align-items:center;gap:6px;font-size:12px;color:#6f7487;cursor:pointer">
                                <input type="checkbox" name="hours[{{ $key }}][is_closed]" value="1" {{ $isClosed ? 'checked' : '' }} onchange="toggleDayTimes(this, '{{ $key }}')">
                                Closed
                            </label>
                            <div class="day-time-row" id="day-times-{{ $key }}" style="display:flex;align-items:center;gap:10px;opacity:{{ $isClosed ? '0.4' : '1' }};pointer-events:{{ $isClosed ? 'none' : 'auto' }}">
                                <input type="time" name="hours[{{ $key }}][open_time]" value="{{ $openTime }}" style="height:40px;padding:0 10px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                                <span style="color:#9a9dac;font-size:11px">to</span>
                                <input type="time" name="hours[{{ $key }}][close_time]" value="{{ $closeTime }}" style="height:40px;padding:0 10px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                            </div>
                            <input type="hidden" name="hours[{{ $key }}][day_of_week]" value="{{ $key }}">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="primary-button">Save hours</button>
            </div>
        </section>
    </form>
</div>

<script>
function toggleDayTimes(checkbox, key) {
    const row = document.getElementById('day-times-' + key);
    if (!row) return;
    if (checkbox.checked) {
        row.style.opacity = '0.4';
        row.style.pointerEvents = 'none';
        row.querySelectorAll('input[type="time"]').forEach(function(el) { el.value = ''; });
    } else {
        row.style.opacity = '1';
        row.style.pointerEvents = 'auto';
    }
}
</script>
@endsection
