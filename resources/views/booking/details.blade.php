@extends('layouts.booking')

@section('title', 'Your Details')

@section('content')
<div class="booking-card">
    <h1>Your details</h1>
    <p>Enter your contact information to confirm the booking.</p>

    @if ($errors->any())
        <div class="error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="background:var(--primary-soft);border-radius:10px;padding:14px;margin-bottom:18px;font-size:12px">
        <strong>{{ $service->name }}</strong><br>
        <span style="color:var(--muted)">{{ $branch->name }} · {{ $date }} · {{ $startTime }} - {{ $endTime }}</span>
        @if ($staff)
            <br><span style="color:var(--muted)">with {{ $staff->name }}</span>
        @endif
    </div>

    <form method="POST" action="{{ route('booking.store-details', $tenant->slug) }}">
        @csrf
        <div class="field">
            <label for="customer_name">Full name</label>
            <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name') }}" required>
        </div>

        <div class="field">
            <label for="customer_email">Email</label>
            <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email') }}">
        </div>

        <div class="field">
            <label for="customer_phone">Phone</label>
            <input id="customer_phone" type="tel" name="customer_phone" value="{{ old('customer_phone') }}" required>
        </div>

        <div class="field">
            <label for="notes">Notes <span style="color:#9a9dac;font-weight:400">(optional)</span></label>
            <input id="notes" type="text" name="notes" value="{{ old('notes') }}">
        </div>

        <div style="display:flex;justify-content:space-between;margin-top:20px">
            <a href="{{ route('booking.datetime', $tenant->slug) }}" class="btn btn-secondary">Back</a>
            <button type="submit" class="btn btn-primary">Confirm booking</button>
        </div>
    </form>
</div>
@endsection
