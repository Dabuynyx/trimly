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

    <form method="POST" action="{{ route('appointments.update', $appointment) }}" class="appointment-form-wrap">
        @csrf
        @method('PUT')

        @php
            $currentDate = old('date', is_object($appointment->date) ? $appointment->date->format('Y-m-d') : substr((string) $appointment->date, 0, 10));
            $currentStart = old('start_time', is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr((string) $appointment->start_time, 0, 5));
            $currentEnd = old('end_time', is_object($appointment->end_time) ? $appointment->end_time->format('H:i') : substr((string) $appointment->end_time, 0, 5));
            $currentStatus = old('status', is_object($appointment->status) ? $appointment->status->value : (string) $appointment->status);
            $initialPrice = old('price', old('price_cents') !== null ? (old('price_cents') / 100) : ($appointment->price_cents !== null ? number_format($appointment->price_cents / 100, 2, '.', '') : ''));
        @endphp

        <!-- Box 1: Core Assignment -->
        <section class="panel form-box-card">
            <div class="form-box-header">
                <div>
                    <h2 class="form-box-title">Assignment & Service</h2>
                    <p class="form-box-subtitle">Select the customer, location, and assigned specialist.</p>
                </div>
                <span class="form-box-badge">Required</span>
            </div>

            <div class="form-box-grid">
                <div class="field">
                    <label for="customer_id">Customer <span class="req">*</span></label>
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
                    <label for="branch_id">Branch <span class="req">*</span></label>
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
                    <label for="service_id">Service <span class="req">*</span></label>
                    <select id="service_id" name="service_id" required>
                        <option value="">Select service</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" {{ old('service_id', $appointment->service_id) == $service->id ? 'selected' : '' }}>
                                {{ $service->name }} ({{ $service->duration_minutes }} min)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="staff_id">Staff Member <span class="req">*</span></label>
                    <select id="staff_id" name="staff_id" required>
                        <option value="">Select staff</option>
                        @foreach ($staff as $member)
                            <option value="{{ $member->id }}" {{ old('staff_id', $appointment->staff_id) == $member->id ? 'selected' : '' }}>
                                {{ $member->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <!-- Box 2: Schedule & Time -->
        <section class="panel form-box-card">
            <div class="form-box-header">
                <div>
                    <h2 class="form-box-title">Schedule & Timing</h2>
                    <p class="form-box-subtitle">Set the appointment date and service timeframe.</p>
                </div>
            </div>

            <div class="form-box-grid form-box-grid-3">
                <div class="field">
                    <label for="date">Date <span class="req">*</span></label>
                    <input
                        id="date"
                        type="date"
                        name="date"
                        value="{{ $currentDate }}"
                        required
                    >
                </div>

                <div class="field">
                    <label for="start_time">Start Time <span class="req">*</span></label>
                    <input
                        id="start_time"
                        type="time"
                        name="start_time"
                        value="{{ $currentStart }}"
                        required
                    >
                </div>

                <div class="field">
                    <label for="end_time">End Time <span class="req">*</span></label>
                    <input
                        id="end_time"
                        type="time"
                        name="end_time"
                        value="{{ $currentEnd }}"
                        required
                    >
                </div>
            </div>
        </section>

        <!-- Box 3: Status & Pricing -->
        <section class="panel form-box-card">
            <div class="form-box-header">
                <div>
                    <h2 class="form-box-title">Status & Pricing</h2>
                    <p class="form-box-subtitle">Manage appointment status, booking price, and notes.</p>
                </div>
            </div>

            <div class="form-box-grid">
                <div class="field">
                    <label for="status">Appointment Status</label>
                    <select id="status" name="status">
                        <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>Pending (New booking)</option>
                        <option value="confirmed" {{ $currentStatus === 'confirmed' ? 'selected' : '' }}>Confirmed (Accepted)</option>
                        <option value="rescheduled" {{ $currentStatus === 'rescheduled' ? 'selected' : '' }}>Rescheduled (Delayed/Moved)</option>
                        <option value="checked_in" {{ $currentStatus === 'checked_in' ? 'selected' : '' }}>Checked In (Arrived)</option>
                        <option value="completed" {{ $currentStatus === 'completed' ? 'selected' : '' }}>Done</option>
                        <option value="cancelled" {{ $currentStatus === 'cancelled' ? 'selected' : '' }}>Cancelled (Declined)</option>
                        <option value="no_show" {{ $currentStatus === 'no_show' ? 'selected' : '' }}>No-Show</option>
                    </select>
                </div>

                <div class="field">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                        <label for="price" style="margin-bottom:0">Price ($)</label>
                        @if ($appointment->payment && $appointment->payment->status === \App\Enums\PaymentStatus::Paid)
                            <span class="status-badge active" style="font-size:10px;padding:2px 8px" title="Recorded in revenue">
                                <span></span> Paid (${{ number_format($appointment->payment->amount_cents / 100, 2) }})
                            </span>
                        @else
                            <span class="status-badge suspended" style="font-size:10px;padding:2px 8px" title="Payment pending">
                                <span></span> Unpaid
                            </span>
                        @endif
                    </div>
                    <div class="currency-input-wrap">
                        <span class="currency-prefix">$</span>
                        <input
                            id="price"
                            type="number"
                            name="price"
                            value="{{ $initialPrice }}"
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                        >
                    </div>
                    <small class="field-hint">Enter the price in dollars (e.g. 25.00)</small>
                </div>

                <div class="field field-full">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Optional notes regarding client requests, special preferences, or instructions...">{{ old('notes', $appointment->notes) }}</textarea>
                </div>
            </div>
        </section>

        <div class="form-bottom-bar">
            <a href="{{ route('appointments.index') }}" class="secondary-button">Cancel</a>
            <button type="submit" class="primary-button">Save changes</button>
        </div>
    </form>
</div>
@endsection
