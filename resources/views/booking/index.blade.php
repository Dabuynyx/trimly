@extends('layouts.booking')

@section('title', 'Select Service')

@section('content')
<div class="booking-card">
    <div class="steps-bar">
        <div class="step-pill active" title="1. Select Service"></div>
        <div class="step-pill" title="2. Select Staff & Branch"></div>
        <div class="step-pill" title="3. Select Date & Time"></div>
        <div class="step-pill" title="4. Your Details"></div>
    </div>

    <h1>Select a Service</h1>
    <p>Choose the grooming service you would like to book.</p>

    @if ($branches->count() > 1)
        <div class="field" style="max-width:320px;margin-bottom:24px">
            <label for="branch_filter">Filter by Branch</label>
            <select id="branch_filter" onchange="window.location.href='{{ route('booking.index', $tenant->slug) }}?branch_id=' + this.value">
                <option value="">All Branches</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}" {{ (string) $selectedBranchId === (string) $b->id ? 'selected' : '' }}>
                        {{ $b->name }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <form method="POST" action="{{ route('booking.select-service', $tenant->slug) }}">
        @csrf
        @if ($selectedBranchId)
            <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
        @endif

        <div class="service-grid">
            @foreach ($services as $service)
                <label class="service-card" onclick="document.querySelectorAll('.service-card').forEach(c => c.classList.remove('selected')); this.classList.add('selected');">
                    <input type="radio" name="service_id" value="{{ $service->id }}" required style="position:absolute;opacity:0">
                    <div>
                        <strong>{{ $service->name }}</strong>
                        <small>{{ $service->description ? Str::limit($service->description, 100) : 'Standard grooming service.' }}</small>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:flex-end">
                        <div class="price">${{ number_format($service->price_cents / 100, 2) }}</div>
                        <span style="font-size:12px;color:var(--muted);font-weight:600">{{ $service->duration_minutes }} min</span>
                    </div>
                </label>
            @endforeach
        </div>

        @if ($services->isEmpty())
            <div style="text-align:center;padding:48px 20px;background:#f8fafc;border-radius:12px;border:1px dashed var(--border)">
                <div style="font-size:36px;margin-bottom:12px">✂</div>
                <h3 style="margin-bottom:6px;font-size:16px;font-weight:700">No Services Available</h3>
                <p style="margin:0;font-size:13px;color:var(--muted)">There are currently no active services configured for booking.</p>
            </div>
        @endif

        <div style="margin-top:28px;display:flex;justify-content:space-between;align-items:center">
            <a href="{{ route('tenant.website', $tenant->slug) }}" class="btn btn-secondary">&larr; Back to Website</a>
            <button type="submit" class="btn btn-primary" {{ $services->isEmpty() ? 'disabled' : '' }}>Continue &rarr;</button>
        </div>
    </form>
</div>
@endsection
