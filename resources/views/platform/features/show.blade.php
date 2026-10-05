@extends('platform.layouts.app')

@section('title', 'Feature: ' . $feature['name'])
@section('eyebrow', 'FEATURES')
@section('heading', $feature['name'])

@section('content')
<div class="page-toolbar" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <div>
        <p class="page-description">{{ $feature['description'] }}</p>
    </div>
    <div>
        <a href="{{ route('platform.features.index') }}" class="secondary-button" style="min-height:36px;padding:0 14px;font-size:12px">← Back to Features</a>
    </div>
</div>

{{-- Feature Stats Cards --}}
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Platform Default</span>
            <span class="stat-icon {{ $isDefaultEnabled ? 'green' : 'orange' }}">{{ $isDefaultEnabled ? '✓' : '◷' }}</span>
        </div>
        <div class="stat-value" style="color: {{ $isDefaultEnabled ? '#16a34a' : '#d97706' }}">
            {{ $isDefaultEnabled ? 'Enabled' : 'Disabled' }}
        </div>
        <div class="stat-foot">
            <form method="POST" action="{{ route('platform.features.toggle-default', $feature['key']) }}" style="display:inline">
                @csrf
                <button type="submit" class="secondary-button" style="font-size:10px;padding:2px 8px;margin-top:4px">
                    Toggle Default to {{ $isDefaultEnabled ? 'Off' : 'On' }}
                </button>
            </form>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Client Adoption</span>
            <span class="stat-icon purple">◈</span>
        </div>
        <div class="stat-value">{{ $adoptionStats['percentage'] }}%</div>
        <div class="stat-foot">{{ $adoptionStats['enabled'] }} of {{ $adoptionStats['total'] }} clients active</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Feature Scope</span>
            <span class="stat-icon blue">▤</span>
        </div>
        <div class="stat-value" style="font-size:20px">{{ $feature['scope'] }}</div>
        <div class="stat-foot">Feature toggle isolation scope</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Last Changed</span>
            <span class="stat-icon green">🕒</span>
        </div>
        <div class="stat-value" style="font-size:16px">{{ $lastAudit['by'] }}</div>
        <div class="stat-foot">
            @if ($lastAudit['at'])
                {{ \Illuminate\Support\Carbon::parse($lastAudit['at'])->diffForHumans() }}
            @else
                Platform Initial Setup
            @endif
        </div>
    </div>
</div>

{{-- Client Breakdown Section --}}
<section class="panel" style="margin-top:24px">
    <div class="panel-header">
        <div>
            <h2>Client Workspaces Breakdown</h2>
            <p>Directly manage {{ $feature['name'] }} enablement per client workspace.</p>
        </div>
    </div>

    @if ($tenants->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Client Status</th>
                        <th>Feature Status</th>
                        <th>Last Modified</th>
                        <th style="text-align:right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tenants as $tenant)
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($tenant->name, 0, 1)) }}</div>
                                    <div>
                                        <a href="{{ route('platform.clients.show', $tenant) }}" style="color:inherit;text-decoration:none">
                                            <strong>{{ $tenant->name }}</strong>
                                        </a>
                                        <span>{{ $tenant->slug }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge {{ $tenant->status === 'active' ? 'active' : 'inactive' }}">
                                    <span></span>
                                    {{ ucfirst($tenant->status) }}
                                </span>
                            </td>
                            <td>
                                <span class="status-badge {{ $tenant->feature_enabled ? 'active' : 'inactive' }}">
                                    <span></span>
                                    {{ $tenant->feature_enabled ? 'Enabled' : 'Disabled' }}
                                </span>
                            </td>
                            <td style="font-size:11px;color:#6b7280">
                                @if ($tenant->feature_updated_at)
                                    {{ $tenant->feature_updated_at->diffForHumans() }}
                                @else
                                    Inherited from default
                                @endif
                            </td>
                            <td style="text-align:right">
                                <form method="POST" action="{{ route('platform.features.toggle-tenant', ['feature' => $feature['key'], 'tenant' => $tenant->id]) }}" style="display:inline">
                                    @csrf
                                    <button type="submit" class="secondary-button" style="font-size:11px;padding:3px 10px">
                                        {{ $tenant->feature_enabled ? 'Disable for Client' : 'Enable for Client' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">⚙</div>
            <h3>No clients registered yet</h3>
            <p>Provision a client to configure tenant-specific feature state.</p>
            <a href="{{ route('platform.clients.create') }}" class="primary-button" style="margin-top:12px">Provision Client</a>
        </div>
    @endif
</section>

{{-- Feature Audit History Section --}}
<section class="panel" style="margin-top:24px">
    <div class="panel-header">
        <div>
            <h2>Feature Audit History</h2>
            <p>Historical audit events recorded for {{ $feature['name'] }}.</p>
        </div>
    </div>

    @if ($auditLogs->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Actor</th>
                        <th>Context</th>
                        <th>Changes</th>
                        <th>IP Address</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($auditLogs as $log)
                        <tr>
                            <td>
                                <span class="badge" style="background:#f3f4f6;color:#374151;font-size:11px;padding:3px 8px;border-radius:4px">
                                    {{ $log->event }}
                                </span>
                            </td>
                            <td style="font-size:12px">
                                <strong>{{ $log->user?->name ?? 'System' }}</strong>
                                <div style="color:#6b7280;font-size:11px">{{ $log->user?->email }}</div>
                            </td>
                            <td style="font-size:12px">
                                @if (!empty($log->metadata['tenant_name']))
                                    Client: <strong>{{ $log->metadata['tenant_name'] }}</strong>
                                @else
                                    Platform Global Default
                                @endif
                            </td>
                            <td style="font-size:11px;color:#4b5563">
                                @if (isset($log->metadata['new_default']))
                                    Default: {{ $log->metadata['previous_default'] ? 'On' : 'Off' }} → <strong>{{ $log->metadata['new_default'] ? 'On' : 'Off' }}</strong>
                                @elseif (isset($log->metadata['new_state']))
                                    State: {{ $log->metadata['previous_state'] ? 'On' : 'Off' }} → <strong>{{ $log->metadata['new_state'] ? 'On' : 'Off' }}</strong>
                                @else
                                    Updated
                                @endif
                            </td>
                            <td style="font-family:monospace;font-size:11px;color:#6b7280">
                                {{ $log->ip_address ?: '—' }}
                            </td>
                            <td style="font-size:11px;color:#6b7280">
                                {{ $log->created_at?->format('M j, Y H:i:s') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination" style="padding:16px">
            {{ $auditLogs->links() }}
        </div>
    @else
        <div style="padding:32px;text-align:center;color:#6b7280;font-size:13px">
            No audit records found for this feature yet.
        </div>
    @endif
</section>
@endsection
