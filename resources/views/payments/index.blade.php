@extends('layouts.app')

@section('title', 'Payments')
@section('heading', 'Payments')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Track payments and revenue.</p>
    </div>
    <a href="{{ route('payments.create') }}" class="primary-button">
        <span>+</span> Record Payment
    </a>
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

<section class="panel branch-panel">
    @if ($payments->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Appointment</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Paid At</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>
                                <span class="branch-contact">
                                    #{{ $payment->appointment_id }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $payment->appointment->customer->name ?? 'Unknown' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $payment->appointment->service->name ?? 'Unknown' }}
                                </span>
                            </td>
                            <td>
                                <strong>${{ number_format($payment->amount_cents / 100, 2) }}</strong>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ ucfirst($payment->method) }}
                                </span>
                            </td>
                            <td>
                                <span class="status-badge {{ $payment->status === 'paid' ? 'active' : 'inactive' }}">
                                    <span></span>
                                    {{ ucfirst($payment->status) }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $payment->paid_at ? \Carbon\Carbon::parse($payment->paid_at)->format('M j, Y H:i') : '—' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $payments->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">$</div>
            <h3>No payments yet</h3>
            <p>Record your first payment to track revenue.</p>
            <a href="{{ route('payments.create') }}" class="primary-button">Record Payment</a>
        </div>
    @endif
</section>
@endsection
