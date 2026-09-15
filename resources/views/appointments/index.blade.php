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

@if (session('error'))
    <div class="error">{{ session('error') }}</div>
@endif

<div style="display:flex;align-items:center;gap:6px;margin-bottom:16px;">
    <a href="{{ route('appointments.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'active'])) }}"
       style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.15s;{{ !$isArchived ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
        Active
        @if ($activeCount > 0)
            <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ !$isArchived ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">{{ $activeCount }}</span>
        @endif
    </a>
    <a href="{{ route('appointments.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'archived'])) }}"
       style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.15s;{{ $isArchived ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
        Archived
        @if ($archivedCount > 0)
            <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ $isArchived ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">{{ $archivedCount }}</span>
        @endif
    </a>
</div>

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
                        @if ($isArchived)
                            <th>Archived Date</th>
                        @endif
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
                                    {{ ucfirst(str_replace('_', ' ', is_object($appointment->status) ? $appointment->status->value : $appointment->status)) }}
                                </span>
                            </td>
                            @if ($isArchived)
                                <td>
                                    <span class="branch-contact">
                                        {{ \Carbon\Carbon::parse($appointment->deleted_at)->format('M j, Y H:i') }}
                                    </span>
                                </td>
                            @endif
                            <td>
                                <div class="branch-actions">
                                    @if ($isArchived)
                                        @can('restoreAppointment', $appointment)
                                            <form method="POST" action="{{ route('appointments.restore', $appointment) }}" style="display:inline" onsubmit="return confirm('Restore this appointment back to your active schedule?');">
                                                @csrf
                                                <button type="submit" style="color:var(--primary);cursor:pointer;">Restore</button>
                                            </form>
                                        @endcan
                                    @else
                                        @can('updateAppointment', $appointment)
                                            <a href="{{ route('appointments.edit', $appointment) }}">Edit</a>
                                        @endcan
                                        @can('deleteAppointment', $appointment)
                                            <form method="POST" action="{{ route('appointments.destroy', $appointment) }}" style="display:inline" onsubmit="return confirm('Archive this appointment? It will be removed from your active schedule but remains recoverable from the Archived tab.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="danger-action">Archive</button>
                                            </form>
                                        @endcan
                                    @endif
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
        @if ($isArchived)
            <div class="branch-empty">
                <div class="empty-icon">📦</div>
                <h3>No archived appointments</h3>
                <p>Appointments removed from your active schedule will appear here.</p>
            </div>
        @else
            <div class="branch-empty">
                <div class="empty-icon">◷</div>
                <h3>No appointments yet</h3>
                <p>Schedule your first appointment to get started.</p>
                <a href="{{ route('appointments.create') }}" class="primary-button">New Appointment</a>
            </div>
        @endif
    @endif
</section>
@endsection
