@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Good to see you, ' . ($user->name ?? 'there') . '.')

@section('content')
<div class="dashboard-intro">
    <div>
        <p>Here's what's happening across your {{ tenant_business_name() }}.</p>
    </div>
    <div class="date-pill">{{ now()->setTimezone($timezone ?? 'UTC')->format('D, M j, Y') }}</div>
</div>

<div class="stats-grid">
    @if ($features['branches'] ?? true)
        <a href="{{ route('branches.index') }}" class="stat-card" style="text-decoration:none;color:inherit">
            <div class="stat-top">
                <span class="stat-label">Branches</span>
                <span class="stat-icon purple">▣</span>
            </div>
            <div class="stat-value">{{ $branchCount ?? 0 }}</div>
            <div class="stat-foot">Active workspace branches</div>
        </a>
    @endif

    @if ($features['staff'] ?? true)
        <a href="{{ route('staff.index') }}" class="stat-card" style="text-decoration:none;color:inherit">
            <div class="stat-top">
                <span class="stat-label">Team members</span>
                <span class="stat-icon blue">♙</span>
            </div>
            <div class="stat-value">{{ $userCount ?? 0 }}</div>
            <div class="stat-foot">Active staff</div>
        </a>
    @endif

    @if ($features['customers'] ?? true)
        <a href="{{ route('customers.index') }}" class="stat-card" style="text-decoration:none;color:inherit">
            <div class="stat-top">
                <span class="stat-label">Customers</span>
                <span class="stat-icon green">♙</span>
            </div>
            <div class="stat-value">{{ $customerCount ?? 0 }}</div>
            <div class="stat-foot">Total customers</div>
        </a>
    @endif

    @if ($features['payments'] ?? true)
        <a href="{{ route('payments.index') }}" class="stat-card" style="text-decoration:none;color:inherit">
            <div class="stat-top">
                <span class="stat-label">Revenue</span>
                <span class="stat-icon orange">$</span>
            </div>
            <div class="stat-value">${{ number_format(($monthRevenue ?? 0) / 100, 2) }}</div>
            <div class="stat-foot">This month</div>
        </a>
    @endif
</div>

<div class="dashboard-grid">
    @if ($features['appointments'] ?? true)
        <section class="panel">
            <div class="panel-header">
                <div>
                    <h2>Today's schedule</h2>
                    <p>{{ $todayAppointments->count() }} appointment{{ $todayAppointments->count() === 1 ? '' : 's' }} today.</p>
                </div>
                <a href="{{ route('appointments.index') }}" class="secondary-button" style="min-height:32px;padding:0 12px;font-size:11px">View all</a>
            </div>

            @if ($todayAppointments->count())
                <div class="branch-table-wrap">
                    <table class="branch-table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Staff</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todayAppointments as $appointment)
                                <tr>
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
                                            {{ $appointment->service->name ?? 'Unknown' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="branch-contact">
                                            {{ $appointment->staff->name ?? 'Unassigned' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge {{ in_array($appointment->status, ['confirmed', 'completed']) ? 'active' : 'inactive' }}">
                                            <span></span>
                                            {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <div class="empty-icon">◷</div>
                    <h3>No appointments today</h3>
                    <p>Your schedule is clear. Book an appointment to get started.</p>
                </div>
            @endif
        </section>
    @endif

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Quick actions</h2>
                <p>Common workspace tasks.</p>
            </div>
        </div>

        <div class="quick-actions">
            @if ($features['appointments'] ?? true)
                <a href="{{ route('appointments.create') }}" class="quick-action" style="text-decoration:none;color:inherit">
                    <span class="quick-icon">◷</span>
                    <div>
                        <strong>Book appointment</strong>
                        <small>Schedule a new booking</small>
                    </div>
                </a>
            @endif

            @if ($features['customers'] ?? true)
                <a href="{{ route('customers.create') }}" class="quick-action" style="text-decoration:none;color:inherit">
                    <span class="quick-icon">♙</span>
                    <div>
                        <strong>Add customer</strong>
                        <small>Add to customer database</small>
                    </div>
                </a>
            @endif

            @if ($features['staff'] ?? true)
                <a href="{{ route('staff.create') }}" class="quick-action" style="text-decoration:none;color:inherit">
                    <span class="quick-icon">▣</span>
                    <div>
                        <strong>Add staff</strong>
                        <small>Invite team member</small>
                    </div>
                </a>
            @endif

            @if ($features['services'] ?? true)
                <a href="{{ route('services.create') }}" class="quick-action" style="text-decoration:none;color:inherit">
                    <span class="quick-icon">✂</span>
                    <div>
                        <strong>New service</strong>
                        <small>Add to service catalog</small>
                    </div>
                </a>
            @endif
        </div>
    </section>
</div>

<section class="security-panel">
    <div class="security-panel-icon">✓</div>
    <div>
        <strong>Workspace protection is active</strong>
        <p>Your session is authenticated and your {{ tenant_business_name() }} is isolated from other tenants.</p>
    </div>
</section>
@endsection
