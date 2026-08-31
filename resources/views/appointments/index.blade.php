@extends('layouts.app')

@section('title', 'Appointments')
@section('heading', 'Appointments')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage your schedule and bookings.</p>
    </div>
    <a href="{{ route('appointments.create') }}" class="primary-button">
        <span>+</span> New Appointment
    </a>
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

<section class="panel branch-panel">
    @if ($appointments->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Customer</th>
                        <th>Staff</th>
                        <th>Service</th>
                        <th>Branch</th>
                        <th>Status</th>
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        <tr>
                            <td>
                                <span class="branch-contact">
                                    {{ \Carbon\Carbon::parse($appointment->date)->format('M j, Y') }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ \Carbon\Carbon::parse($appointment->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($appointment->end_time)->format('H:i') }}
                                </span>
                            </td>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($appointment->customer->name ?? '?', 0, 1)) }}</div>
                                    <div>
                                        <strong>{{ $appointment->customer->name ?? 'Unknown' }}</strong>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $appointment->staff->name ?? 'Unassigned' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $appointment->service->name ?? 'Unknown' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $appointment->branch->name ?? 'Unknown' }}
                                </span>
                            </td>
                            <td>
                                <span class="status-badge {{ $appointment->status === 'confirmed' || $appointment->status === 'completed' ? 'active' : ($appointment->status === 'cancelled' || $appointment->status === 'no_show' ? 'inactive' : 'active') }}">
                                    <span></span>
                                    {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
                                </span>
                            </td>
                            <td>
                                <div class="branch-actions">
                                    <a href="{{ route('appointments.edit', $appointment) }}">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $appointments->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">◷</div>
            <h3>No appointments yet</h3>
            <p>Schedule your first appointment to get started.</p>
            <a href="{{ route('appointments.create') }}" class="primary-button">New Appointment</a>
        </div>
    @endif
</section>
@endsection
