@extends('platform.layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Platform Overview')

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Clients</span>
            <span class="stat-icon purple">♙</span>
        </div>
        <div class="stat-value">{{ $totalClients }}</div>
        <div class="stat-foot">All time</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Active Clients</span>
            <span class="stat-icon green">▣</span>
        </div>
        <div class="stat-value">{{ $activeClients }}</div>
        <div class="stat-foot">Operating normally</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Inactive Clients</span>
            <span class="stat-icon orange">◷</span>
        </div>
        <div class="stat-value">{{ $inactiveClients }}</div>
        <div class="stat-foot">Not active</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Branches</span>
            <span class="stat-icon blue">▤</span>
        </div>
        <div class="stat-value">{{ $totalBranches }}</div>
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
                                    <span class="status-badge {{ $client->status }}">
                                        <span></span>
                                        {{ ucfirst($client->status) }}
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
