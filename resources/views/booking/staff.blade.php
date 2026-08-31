@extends('layouts.booking')

@section('title', 'Select Staff & Branch')

@section('content')
<div class="booking-card">
    <h1>{{ $service->name }}</h1>
    <p>Select a branch and optional staff member.</p>

    <form method="POST" action="{{ route('booking.store-staff', $tenant->slug) }}">
        @csrf
        <div class="field">
            <label for="branch_id">Branch</label>
            <select id="branch_id" name="branch_id" required>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" {{ (string) $branchId === (string) $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="staff_id">Staff member <span style="color:#9a9dac;font-weight:400">(optional)</span></label>
            <select id="staff_id" name="staff_id">
                <option value="">No preference</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" {{ old('staff_id') == $member->id ? 'selected' : '' }}>
                        {{ $member->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div style="display:flex;justify-content:space-between;margin-top:20px">
            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-secondary">Back</a>
            <button type="submit" class="btn btn-primary">Continue</button>
        </div>
    </form>
</div>
@endsection
