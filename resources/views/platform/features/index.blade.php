@extends('platform.layouts.app')

@section('title', 'Platform Features')
@section('eyebrow', 'PLATFORM')
@section('heading', 'Feature Management')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage platform feature defaults, tenant adoption, and system capabilities.</p>
    </div>
</div>

{{-- KPI Summary Stats --}}
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Platform Features</span>
            <span class="stat-icon purple">⚡</span>
        </div>
        <div class="stat-value">{{ $summary['total_features'] }}</div>
        <div class="stat-foot">Platform capabilities in catalog</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Defaults Enabled</span>
            <span class="stat-icon green">✓</span>
        </div>
        <div class="stat-value">{{ $summary['defaults_enabled'] }} <span style="font-size:13px;color:#6b7280;font-weight:normal">/ {{ $summary['total_features'] }}</span></div>
        <div class="stat-foot">Enabled for new clients by default</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Clients</span>
            <span class="stat-icon blue">♙</span>
        </div>
        <div class="stat-value">{{ $summary['total_tenants'] }}</div>
        <div class="stat-foot">Registered client workspaces</div>
    </div>

    <div class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Average Adoption</span>
            <span class="stat-icon orange">◈</span>
        </div>
        <div class="stat-value">{{ $summary['average_adoption'] }}%</div>
        <div class="stat-foot">Across all client workspaces</div>
    </div>
</div>

{{-- Available Features Catalog Table --}}
<section class="panel" style="margin-top:24px">
    <div class="panel-header">
        <div>
            <h2>Platform Features Catalog</h2>
            <p>Single source of truth for platform features and global defaults.</p>
        </div>
    </div>

    <div class="branch-table-wrap">
        <table class="branch-table">
            <thead>
                <tr>
                    <th>Feature</th>
                    <th>Description</th>
                    <th>Scope</th>
                    <th>Platform Default</th>
                    <th>Client Adoption</th>
                    <th>Last Changed</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($features as $key => $feature)
                    <tr>
                        <td>
                            <div class="branch-name">
                                <div class="branch-avatar" style="background:#f3f4f6;color:#374151">⚡</div>
                                <div>
                                    <a href="{{ route('platform.features.show', $key) }}" style="color:inherit;text-decoration:none">
                                        <strong>{{ $feature['name'] }}</strong>
                                    </a>
                                    <span style="font-family:monospace;font-size:11px;color:#6b7280">{{ $key }}</span>
                                </div>
                            </div>
                        </td>
                        <td style="max-width:280px;font-size:12px;color:#4b5563">
                            {{ $feature['description'] }}
                        </td>
                        <td>
                            <span class="badge" style="background:#e0e7ff;color:#3730a3;font-size:11px;padding:3px 8px;border-radius:4px">
                                {{ $feature['scope'] }}
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('platform.features.toggle-default', $key) }}" style="display:inline">
                                @csrf
                                <button type="submit" class="status-badge {{ $feature['default_enabled'] ? 'active' : 'inactive' }}" style="cursor:pointer;border:none;background:none;font:inherit" title="Click to toggle default status">
                                    <span></span>
                                    {{ $feature['default_enabled'] ? 'Default: On' : 'Default: Off' }}
                                </button>
                            </form>
                        </td>
                        <td>
                            @if ($feature['adoption']['total'] > 0)
                                <div style="display:flex;align-items:center;gap:8px">
                                    <span style="font-weight:600;font-size:12px">{{ $feature['adoption']['percentage'] }}%</span>
                                    <span style="color:#6b7280;font-size:11px">({{ $feature['adoption']['enabled'] }}/{{ $feature['adoption']['total'] }})</span>
                                </div>
                            @else
                                <span style="color:#9ca3af;font-size:12px">—</span>
                            @endif
                        </td>
                        <td style="font-size:11px;color:#6b7280">
                            <div><strong>{{ $feature['last_updated_by'] }}</strong></div>
                            @if ($feature['last_updated_at'])
                                <div>{{ \Illuminate\Support\Carbon::parse($feature['last_updated_at'])->diffForHumans() }}</div>
                            @else
                                <div>Platform Init</div>
                            @endif
                        </td>
                        <td style="text-align:right">
                            <div class="branch-actions" style="justify-content:flex-end">
                                <a href="{{ route('platform.features.show', $key) }}" class="secondary-button" style="font-size:11px;padding:4px 10px">Details</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- Tenant Feature Matrix --}}
<section class="panel" style="margin-top:24px">
    <div class="panel-header">
        <div>
            <h2>Client Feature States</h2>
            <p>Feature states across active client workspaces.</p>
        </div>
        <div>
            <form method="GET" action="{{ route('platform.features.index') }}" style="display:flex;gap:8px">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search clients..." style="height:32px;padding:0 10px;font-size:12px;border:1px solid #d1d5db;border-radius:6px">
                <button type="submit" class="secondary-button" style="min-height:32px;padding:0 12px;font-size:11px">Filter</button>
            </form>
        </div>
    </div>

    @if ($tenants->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        @foreach ($availableFeatures as $key => $label)
                            <th style="text-align:center;font-size:10px;padding:6px 8px">{{ $label }}</th>
                        @endforeach
                        <th style="text-align:right">Actions</th>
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
                            @foreach ($availableFeatures as $key => $label)
                                @php
                                    $record = $tenantFeatures[$tenant->id][$key] ?? null;
                                    $isEnabled = $record ? $record->enabled : \App\Services\FeatureCatalog::isDefaultEnabled($key);
                                @endphp
                                <td style="text-align:center">
                                    <form method="POST" action="{{ route('platform.features.toggle-tenant', ['feature' => $key, 'tenant' => $tenant->id]) }}" style="display:inline">
                                        @csrf
                                        <button type="submit" class="status-badge {{ $isEnabled ? 'active' : 'inactive' }}" style="cursor:pointer;border:none;background:none;font-size:10px;padding:2px 6px" title="Toggle {{ $label }} for {{ $tenant->name }}">
                                            <span></span>
                                            {{ $isEnabled ? 'On' : 'Off' }}
                                        </button>
                                    </form>
                                </td>
                            @endforeach
                            <td style="text-align:right">
                                <a href="{{ route('platform.clients.edit', $tenant) }}" class="secondary-button" style="font-size:10px;padding:3px 8px">Edit Client</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination" style="padding:16px">
            {{ $tenants->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">⚙</div>
            <h3>No clients yet</h3>
            <p>Provision a client to manage features per workspace.</p>
            <a href="{{ route('platform.clients.create') }}" class="primary-button" style="margin-top:12px">Provision Client</a>
        </div>
    @endif
</section>

{{-- Recent Audit Activity --}}
@if ($recentAudits->count())
<section class="panel" style="margin-top:24px">
    <div class="panel-header">
        <div>
            <h2>Recent Feature Activity</h2>
            <p>Audit trail of changes made to platform features and defaults.</p>
        </div>
        <a href="{{ route('platform.audit.index') }}" class="secondary-button" style="min-height:32px;padding:0 12px;font-size:11px">View Full Audit Log</a>
    </div>

    <div class="branch-table-wrap">
        <table class="branch-table">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Actor</th>
                    <th>Feature / Scope</th>
                    <th>Changes</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recentAudits as $log)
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
                            {{ $log->metadata['feature_name'] ?? $log->metadata['feature'] ?? 'Platform' }}
                            @if (!empty($log->metadata['tenant_name']))
                                <div style="color:#6b7280;font-size:11px">{{ $log->metadata['tenant_name'] }}</div>
                            @endif
                        </td>
                        <td style="font-size:11px;color:#4b5563">
                            @if (isset($log->metadata['new_default']))
                                Default: {{ $log->metadata['new_default'] ? 'Enabled' : 'Disabled' }}
                            @elseif (isset($log->metadata['new_state']))
                                State: {{ $log->metadata['new_state'] ? 'Enabled' : 'Disabled' }}
                            @elseif (!empty($log->metadata['features']))
                                Features: {{ is_array($log->metadata['features']) ? implode(', ', $log->metadata['features']) : $log->metadata['features'] }}
                            @else
                                Updated
                            @endif
                        </td>
                        <td style="font-size:11px;color:#6b7280">
                            {{ $log->created_at?->diffForHumans() }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection
