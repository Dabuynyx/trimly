@extends('layouts.booking')

@section('title', 'Select Date & Time')

@section('content')
<div class="booking-card">
    <h1>{{ $service->name }}</h1>
    <p>Choose a date and time at {{ $branch->name }}.</p>

    <form method="POST" action="{{ route('booking.store-datetime', $tenant->slug) }}">
        @csrf
        <div class="field">
            <label for="date">Date</label>
            <select id="date" name="date">
                @foreach ($dates as $d)
                    <option value="{{ $d['value'] }}" {{ $date === $d['value'] ? 'selected' : '' }}>
                        {{ $d['label'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label>Available times</label>
            <div class="time-grid">
                @forelse ($availableSlots as $slot)
                    <label class="time-slot" style="cursor:pointer">
                        <input type="radio" name="start_time" value="{{ $slot['start'] }}" required style="display:none" onchange="document.getElementById('end_time').value='{{ $slot['end'] }}';this.parentElement.classList.add('selected')">
                        {{ $slot['start'] }}
                    </label>
                @empty
                    <p style="color:var(--muted);font-size:12px">No available times for this date. Please try another day.</p>
                @endforelse
            </div>
            <input type="hidden" name="end_time" id="end_time" value="">
        </div>

        <div style="display:flex;justify-content:space-between;margin-top:20px">
            <a href="{{ route('booking.select-staff', $tenant->slug) }}" class="btn btn-secondary">Back</a>
            <button type="submit" class="btn btn-primary" {{ empty($availableSlots) ? 'disabled' : '' }}>Continue</button>
        </div>
    </form>
</div>
@endsection
