@extends('layouts.booking')

@section('title', 'Select Service')

@section('content')
<div class="booking-card">
    <h1>Book an appointment</h1>
    <p>Choose a service to get started.</p>

    <form method="POST" action="{{ route('booking.select-service', $tenant->slug) }}">
        @csrf
        <div class="service-grid">
            @foreach ($services as $service)
                <label class="service-card" style="cursor:pointer">
                    <input type="radio" name="service_id" value="{{ $service->id }}" required style="display:none" onchange="this.parentElement.classList.add('selected')">
                    <strong>{{ $service->name }}</strong>
                    <small>{{ $service->description ? Str::limit($service->description, 60) : '' }}</small>
                    <div class="price">${{ number_format($service->price_cents / 100, 2) }} · {{ $service->duration_minutes }} min</div>
                </label>
            @endforeach
        </div>

        @if ($services->isEmpty())
            <div class="empty-state" style="height:auto;padding:30px 0">
                <div class="empty-icon">✂</div>
                <h3>No services available</h3>
                <p>Please check back later.</p>
            </div>
        @endif

        <div style="margin-top:20px;display:flex;justify-content:flex-end">
            <button type="submit" class="btn btn-primary" {{ $services->isEmpty() ? 'disabled' : '' }}>Continue</button>
        </div>
    </form>
</div>
@endsection
