@extends('layouts.app')

@section('title', 'Edit Appointment')
@section('heading', 'Edit Appointment')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <a href="{{ route('appointments.index') }}" class="back-link">← Back to appointments</a>
        <p>Update appointment details.</p>
    </div>

    @if ($errors->any())
        <div class="error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('appointments.update', $appointment) }}">
        @csrf
        @method('PUT')
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Appointment details</h2>
                <p>Update booking information.</p>

                <div class="form-grid">
                    <div class="field">
                        <label for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id" required>
                            <option value="">Select branch</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id', $appointment->branch_id) == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="customer_id">Customer</label>
                        <select id="customer_id" name="customer_id" required>
                            <option value="">Select customer</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" {{ old('customer_id', $appointment->customer_id) == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="staff_id">Staff</label>
                        <select id="staff_id" name="staff_id" required>
                            <option value="">Select staff</option>
                            @foreach ($staff as $member)
                                <option value="{{ $member->id }}" {{ old('staff_id', $appointment->staff_id) == $member->id ? 'selected' : '' }}>
                                    {{ $member->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="service_id">Service</label>
                        <select id="service_id" name="service_id" required>
                            <option value="">Select service</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" {{ old('service_id', $appointment->service_id) == $service->id ? 'selected' : '' }}>
                                    {{ $service->name }} ({{ $service->duration_minutes }} min)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @php
                        $currentDate = old('date', is_object($appointment->date) ? $appointment->date->format('Y-m-d') : substr((string) $appointment->date, 0, 10));
                        $currentStart = old('start_time', is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr((string) $appointment->start_time, 0, 5));
                        $currentEnd = old('end_time', is_object($appointment->end_time) ? $appointment->end_time->format('H:i') : substr((string) $appointment->end_time, 0, 5));
                        $currentStatus = old('status', is_object($appointment->status) ? $appointment->status->value : (string) $appointment->status);
                    @endphp

                    <div class="field">
                        <label for="date">Date</label>
                        <input
                            id="date"
                            type="date"
                            name="date"
                            value="{{ $currentDate }}"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="start_time">Start time</label>
                        <input
                            id="start_time"
                            type="time"
                            name="start_time"
                            value="{{ $currentStart }}"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="end_time">End time</label>
                        <input
                            id="end_time"
                            type="time"
                            name="end_time"
                            value="{{ $currentEnd }}"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="confirmed" {{ $currentStatus === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                            <option value="completed" {{ $currentStatus === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="cancelled" {{ $currentStatus === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="no_show" {{ $currentStatus === 'no_show' ? 'selected' : '' }}>No Show</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="price_cents">Price ($)</label>
                        <input
                            id="price_cents"
                            type="number"
                            name="price_cents"
                            value="{{ old('price_cents', $appointment->price_cents) }}"
                            min="0"
                            step="1"
                        >
                    </div>

                    <div class="field full">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3">{{ old('notes', $appointment->notes) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('appointments.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Save changes</button>
            </div>
        </section>
    </form>
</div>
@endsection
