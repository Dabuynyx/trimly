@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Good to see you, ' . ($user->name ?? 'there') . '.')

@section('content')
<div class="dashboard-intro">
    <div>
        <p>Here's what's happening across your {{ tenant_business_name() }}.</p>
    </div>
    <div class="date-pill">{{ $dateFormatted ?? now()->setTimezone($timezone ?? 'UTC')->format('D, M j, Y') }}</div>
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
        @php
            $canViewPayments = auth()->user()->can('viewAnyPayment') || auth()->user()->role === 'manager';
        @endphp
        @if ($canViewPayments)
            <a href="{{ route('payments.index') }}" class="stat-card" style="text-decoration:none;color:inherit">
        @else
            <div class="stat-card">
        @endif
            <div class="stat-top">
                <span class="stat-label">Revenue</span>
                <span class="stat-icon orange">$</span>
            </div>
            @if ($monthRevenue !== null)
                <div class="stat-value">${{ number_format($monthRevenue / 100, 2) }}</div>
                <div class="stat-foot">This month</div>
            @else
                <div class="stat-value" style="font-size:18px;line-height:28px">Not recorded</div>
                <div class="stat-foot">Pay at shop · No payments recorded</div>
            @endif
        @if ($canViewPayments)
            </a>
        @else
            </div>
        @endif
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
                <a href="{{ auth()->user()->role === 'staff' && auth()->user()->branch_id ? route('appointments.index', ['branch_id' => auth()->user()->branch_id]) : route('appointments.index') }}" class="secondary-button" style="min-height:32px;padding:0 12px;font-size:11px">View all</a>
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
                                <th>Branch</th>
                                <th>Status</th>
                                <th class="actions-heading">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($todayAppointments as $appointment)
                                @php
                                    $statusStr = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;
                                    $badgeClass = match ($statusStr) {
                                        'confirmed', 'completed' => 'active',
                                        'pending' => 'suspended',
                                        'cancelled', 'no_show' => 'inactive',
                                        default => 'inactive',
                                    };
                                    $startTime = $appointment->start_time instanceof \Carbon\Carbon ? $appointment->start_time->format('H:i') : substr((string) $appointment->start_time, 0, 5);
                                    $endTime = $appointment->end_time instanceof \Carbon\Carbon ? $appointment->end_time->format('H:i') : substr((string) $appointment->end_time, 0, 5);
                                @endphp
                                <tr>
                                    <td>
                                        <span class="branch-contact">
                                            {{ $startTime }} - {{ $endTime }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="branch-name">
                                            <div class="branch-avatar">{{ strtoupper(substr($appointment->customer?->name ?? '?', 0, 1)) }}</div>
                                            <div>
                                                <strong>{{ $appointment->customer?->name ?? 'Unknown' }}</strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="branch-contact">
                                            {{ $appointment->service?->name ?? 'Unknown' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="branch-contact">
                                            {{ $appointment->staff?->name ?? 'Unassigned' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="branch-contact">
                                            {{ $appointment->branch?->name ?? 'Unknown' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge {{ $badgeClass }}">
                                            <span></span>
                                            {{ ucfirst(str_replace('_', ' ', $statusStr)) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="branch-actions">
                                            @can('updateAppointment', $appointment)
                                                <a href="{{ route('appointments.edit', $appointment) }}">Edit</a>
                                            @else
                                                <span style="color:#a0a2ae;font-size:11px">—</span>
                                            @endcan
                                        </div>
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
            @php
                $hasAnyAction = false;
            @endphp

            @if (($features['appointments'] ?? true) && auth()->user()->can('createAppointment', App\Models\Appointment::class))
                @php $hasAnyAction = true; @endphp
                <a href="{{ route('appointments.create', auth()->user()->role === 'staff' && auth()->user()->branch_id ? ['branch_id' => auth()->user()->branch_id] : []) }}" class="quick-action" style="text-decoration:none;color:inherit">
                    <span class="quick-icon">◷</span>
                    <div>
                        <strong>Book appointment</strong>
                        <small>Schedule a new booking</small>
                    </div>
                </a>
            @endif

            @if (($features['customers'] ?? true) && auth()->user()->can('createCustomer', App\Models\Customer::class))
                @php $hasAnyAction = true; @endphp
                <a href="{{ route('customers.create') }}" class="quick-action" style="text-decoration:none;color:inherit">
                    <span class="quick-icon">♙</span>
                    <div>
                        <strong>Add customer</strong>
                        <small>Add to customer database</small>
                    </div>
                </a>
            @endif

            @if (($features['staff'] ?? true) && auth()->user()->can('createStaff', App\Models\User::class))
                @php $hasAnyAction = true; @endphp
                <a href="{{ route('staff.create') }}" class="quick-action" style="text-decoration:none;color:inherit">
                    <span class="quick-icon">▣</span>
                    <div>
                        <strong>Add staff</strong>
                        <small>Invite team member</small>
                    </div>
                </a>
            @endif

            @if (($features['services'] ?? true) && auth()->user()->can('createService', App\Models\Service::class))
                @php $hasAnyAction = true; @endphp
                <a href="{{ route('services.create') }}" class="quick-action" style="text-decoration:none;color:inherit">
                    <span class="quick-icon">✂</span>
                    <div>
                        <strong>New service</strong>
                        <small>Add to service catalog</small>
                    </div>
                </a>
            @endif

            @if (! $hasAnyAction)
                <div style="padding:16px;color:#858896;font-size:13px">
                    No quick actions available.
                </div>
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
