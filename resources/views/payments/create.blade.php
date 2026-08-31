@extends('layouts.app')

@section('title', 'Record Payment')
@section('heading', 'Record Payment')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <a href="{{ route('payments.index') }}" class="back-link">← Back to payments</a>
        <p>Record a new payment for an appointment.</p>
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

    <form method="POST" action="{{ route('payments.store') }}">
        @csrf
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Payment details</h2>
                <p>Record the payment information.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="appointment_id">Appointment</label>
                        <select id="appointment_id" name="appointment_id" required>
                            <option value="">Select appointment</option>
                            @foreach ($appointments as $appointment)
                                <option value="{{ $appointment->id }}" {{ old('appointment_id') == $appointment->id ? 'selected' : '' }}>
                                    {{ $appointment->date }} - {{ $appointment->customer->name ?? 'Unknown' }} - {{ $appointment->service->name ?? 'Unknown' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="amount_cents">Amount ($)</label>
                        <input
                            id="amount_cents"
                            type="number"
                            name="amount_cents"
                            value="{{ old('amount_cents') }}"
                            min="1"
                            step="1"
                            required
                        >
                        <small style="color:#9699a7;font-size:10px;margin-top:4px;display:block">Enter amount in cents (e.g. 2500 = $25.00)</small>
                    </div>

                    <div class="field">
                        <label for="method">Method</label>
                        <select id="method" name="method">
                            <option value="cash" {{ old('method') === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="card" {{ old('method') === 'card' ? 'selected' : '' }}>Card</option>
                            <option value="other" {{ old('method') === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="paid" {{ old('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="refunded" {{ old('status') === 'refunded' ? 'selected' : '' }}>Refunded</option>
                            <option value="void" {{ old('status') === 'void' ? 'selected' : '' }}>Void</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="paid_at">Paid at</label>
                        <input
                            id="paid_at"
                            type="datetime-local"
                            name="paid_at"
                            value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}"
                        >
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('payments.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Record payment</button>
            </div>
        </section>
    </form>
</div>
@endsection
