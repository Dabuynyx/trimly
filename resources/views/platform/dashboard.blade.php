@extends('platform.layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Platform Overview')

@section('content')
<div class="stats-grid">
    <div class="stat-card" data-card="platform-status" data-card-maintenance style="display:flex;flex-direction:column;justify-content:space-between;">
        <div>
            <div class="stat-top">
                <span class="stat-label">Platform Status</span>
                <span class="stat-icon {{ $overviewStatus['is_active'] ? 'orange' : 'green' }}" data-status-icon>{{ $overviewStatus['is_active'] ? '◷' : '▣' }}</span>
            </div>
            <div class="stat-value" data-status-text style="font-size:22px;letter-spacing:-0.5px;color:{{ $overviewStatus['is_active'] ? '#d97706' : '#16a34a' }}">
                {{ $overviewStatus['status_label'] }}
                <span class="sr-only">{{ $overviewStatus['is_active'] ? 'Maintenance Mode On' : 'Maintenance Mode Off' }}</span>
            </div>
            <div class="stat-foot" data-status-foot>{{ $overviewStatus['description'] }}</div>
        </div>
        <div class="stat-action" style="margin-top:14px;" data-maintenance-actions>
            <form method="POST" action="{{ $maintenanceMode ? route('platform.maintenance.disable') : route('platform.maintenance.enable') }}" data-quick-maintenance-form style="margin:0;">
                @csrf
                <input type="hidden" name="schedule_mode" value="immediate">
                <input type="hidden" name="reason" value="Emergency Maintenance">
                <input type="hidden" name="redirect_to" value="overview">
                @if ($maintenanceMode)
                    <button type="submit" class="primary-button" style="width:100%;min-height:34px;padding:0 12px;font-size:12px;font-weight:600;background:#16a34a;border-color:#16a34a;box-shadow:0 2px 8px rgba(22,163,74,0.25);" data-maintenance-btn="disable" onclick="return confirm('CONFIRMATION: Are you sure you want to disable maintenance mode and restore access to all client workspaces?');">
                        Disable Maintenance
                    </button>
                @else
                    <button type="submit" class="primary-button" style="width:100%;min-height:34px;padding:0 12px;font-size:12px;font-weight:600;background:#dc2626;border-color:#dc2626;box-shadow:0 2px 8px rgba(220,38,38,0.25);" data-maintenance-btn="enable" onclick="return confirm('EMERGENCY CONFIRMATION: Activate maintenance mode immediately? All client workspace traffic will be blocked with HTTP 503.');">
                        Enable Maintenance
                    </button>
                @endif
            </form>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Clients</span>
            <span class="stat-icon {{ $overviewStatus['workspaces_accessible'] ? 'green' : 'red' }}" data-total-clients-icon>{{ $overviewStatus['workspaces_accessible'] ? '♙' : '⊘' }}</span>
        </div>
        <div class="stat-value" data-kpi="total_clients">{{ $totalClients }}</div>
        <div class="stat-foot" data-total-clients-foot style="{{ $overviewStatus['workspaces_accessible'] ? '' : 'color:#dc2626;font-weight:600;' }}">{{ $overviewStatus['total_clients_foot'] }}</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Active Clients</span>
            <span class="stat-icon {{ $overviewStatus['workspaces_accessible'] ? 'green' : 'red' }}" data-active-clients-icon>{{ $overviewStatus['workspaces_accessible'] ? '▣' : '⊘' }}</span>
        </div>
        <div class="stat-value" data-kpi="active_clients">{{ $overviewStatus['workspaces_accessible'] ? $activeClients : 0 }}</div>
        <div class="stat-foot" data-active-clients-foot>{{ $overviewStatus['active_clients_foot'] }}</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Inactive Clients</span>
            <span class="stat-icon {{ $overviewStatus['workspaces_accessible'] ? 'orange' : 'red' }}" data-inactive-clients-icon>{{ $overviewStatus['workspaces_accessible'] ? '◷' : '⊘' }}</span>
        </div>
        <div class="stat-value" data-kpi="inactive_clients">{{ $overviewStatus['workspaces_accessible'] ? $inactiveClients : $totalClients }}</div>
        <div class="stat-foot" data-inactive-clients-foot style="{{ $overviewStatus['workspaces_accessible'] ? '' : 'color:#dc2626;font-weight:600;' }}">{{ $overviewStatus['inactive_clients_foot'] }}</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Branches</span>
            <span class="stat-icon blue">▤</span>
        </div>
        <div class="stat-value" data-kpi="total_branches">{{ $totalBranches }}</div>
        <div class="stat-foot">Across all clients</div>
    </div>
</div>

<div class="dashboard-grid" style="margin-top:16px">
    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Recent Clients</h2>
                <p>Latest barbershops added to Trimly.</p>
            </div>
            <a href="{{ route('platform.clients.index') }}" class="secondary-button" style="min-height:32px;padding:0 12px;font-size:11px">View all</a>
        </div>

        @if ($recentClients->count())
            <div class="branch-table-wrap">
                <table class="branch-table">
                    <thead>
                        <tr>
                            <th>Business</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentClients as $client)
                            <tr>
                                <td>
                                    <div class="branch-name">
                                        <div class="branch-avatar">{{ strtoupper(substr($client->name, 0, 1)) }}</div>
                                        <div>
                                            <strong>{{ $client->name }}</strong>
                                            <span>{{ $client->slug }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $workspaceBlocked = ! $overviewStatus['workspaces_accessible'];
                                        $displayStatus = $workspaceBlocked ? 'inactive' : $client->status;
                                        $displayLabel = $workspaceBlocked ? 'Inactive (Maintenance)' : ucfirst($client->status);
                                    @endphp
                                    <span class="status-badge {{ $displayStatus }}" data-client-badge data-original-status="{{ $client->status }}">
                                        <span></span>
                                        <span class="badge-label">{{ $displayLabel }}</span>
                                    </span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $client->created_at->format('M j, Y') }}
                                    </span>
                                </td>
                                <td>
                                    <div class="branch-actions">
                                        <a href="{{ route('platform.clients.show', $client) }}">View</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <div class="empty-icon">♙</div>
                <h3>No clients yet</h3>
                <p>Provision your first client to get started.</p>
                <a href="{{ route('platform.clients.create') }}" class="primary-button">Provision Client</a>
            </div>
        @endif
    </section>

    <section class="panel">
        <div class="panel-header">
            <div>
                <h2>Recent Activity</h2>
                <p>Platform-wide audit events.</p>
            </div>
            <a href="{{ route('platform.audit.index') }}" class="secondary-button" style="min-height:32px;padding:0 12px;font-size:11px">View all</a>
        </div>

        @if ($recentActivity->count())
            <div class="branch-table-wrap">
                <table class="branch-table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>User</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentActivity as $log)
                            <tr>
                                <td>
                                    <span class="branch-contact">
                                        {{ ucfirst(str_replace('_', ' ', $log->event)) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $log->user?->name ?? 'System' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="branch-contact">
                                        {{ $log->created_at->diffForHumans() }}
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
                <h3>No activity yet</h3>
                <p>Platform actions will appear here.</p>
            </div>
        @endif
    </section>
</div>
@endsection
