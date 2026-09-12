@extends('layouts.booking')

@section('title', 'Find Your Booking')

@section('content')
<div class="booking-card" style="max-width:560px;margin:0 auto">
    <h1>Find Your Booking</h1>
    <p>Enter your booking reference code and the phone number used when reserving.</p>

    @if ($errors->any())
        <div class="alert-error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('booking.lookup.find', $tenant->slug) }}">
        @csrf

        <div class="field">
            <label for="booking_reference">Booking Reference</label>
            <input id="booking_reference" type="text" name="booking_reference" value="{{ old('booking_reference') }}" required placeholder="e.g. TRM-ABC12345" style="text-transform:uppercase">
        </div>

        <div class="field">
            <label for="phone">Phone Number</label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required placeholder="e.g. +1 555-0199">
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:28px">
            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-secondary">&larr; Back to Booking</a>
            <button type="submit" class="btn btn-primary">Find Booking &rarr;</button>
        </div>
    </form>
</div>
@endsection
