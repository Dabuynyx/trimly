@extends('platform.layouts.app')

@section('title', 'System Health')
@section('heading', 'System Health')
@section('eyebrow', 'MONITOR')

@php
    $statusGradients = [
        'HEALTHY' => 'linear-gradient(135deg, #10b981, #059669)',
        'WARNING' => 'linear-gradient(135deg, #f59e0b, #d97706)',
        'CRITICAL' => 'linear-gradient(135deg, #ef4444, #dc2626)',
        'UNAVAILABLE' => 'linear-gradient(135deg, #6b7280, #4b5563)',
    ];

    $statusBadges = [
        'HEALTHY' => 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;',
        'WARNING' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;',
        'CRITICAL' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;',
        'UNAVAILABLE' => 'background:#f3f4f6;color:#374151;border:1px solid #d1d5db;',
    ];

    $statusDots = [
        'HEALTHY' => '#10b981',
        'WARNING' => '#f59e0b',
        'CRITICAL' => '#ef4444',
        'UNAVAILABLE' => '#6b7280',
    ];

    $appComp = $health['components']['application'] ?? [];
    $dbComp = $health['components']['database'] ?? [];
    $storageComp = $health['components']['storage'] ?? [];
    $cacheComp = $health['components']['cache'] ?? [];
    $queueComp = $health['components']['queue'] ?? [];
    $scheduleComp = $health['components']['schedule'] ?? [];
@endphp

@section('content')
<div class="page-toolbar" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px">
    <div>
        <p class="page-description" style="margin:0;font-size:14px;color:#6b7280">
            Real-time operational dashboard and infrastructure diagnostics for the Trimly platform.
        </p>
    </div>
    <div style="display:flex;align-items:center;gap:12px">
        <span style="font-size:12px;color:#6b7280;display:inline-flex;align-items:center;gap:6px">
            <span style="width:8px;height:8px;border-radius:50%;background:{{ $statusDots[$health['status']] ?? '#10b981' }};display:inline-block"></span>
            Last live check: <strong style="color:#374151">{{ $health['timestamp'] }}</strong>
        </span>

        <form method="POST" action="{{ route('platform.health.refresh') }}" style="margin:0">
            @csrf
            <button type="submit" class="secondary-button" style="display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:0 14px;font-size:12px;font-weight:600;border:1px solid #e7e8ef;border-radius:8px;background:#ffffff;color:#171a2b;cursor:pointer">
                <span>↻</span>
                Refresh Health Checks
            </button>
        </form>
    </div>
</div>

{{-- Summary Cards --}}
<section style="margin-bottom:24px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">
        {{-- System Status Card --}}
        <div style="background:{{ $statusGradients[$health['summary']['system_status']['status']] ?? $statusGradients['HEALTHY'] }};color:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.05)">
            <div style="font-size:11px;opacity:0.9;text-transform:uppercase;letter-spacing:1px;font-weight:700">System Status</div>
            <div style="font-size:26px;font-weight:800;margin-top:4px;letter-spacing:-0.5px">{{ $health['summary']['system_status']['status'] }}</div>
            <div style="font-size:12px;opacity:0.85;margin-top:4px">{{ $health['summary']['system_status']['detail'] }}</div>
        </div>

        {{-- Database Card --}}
        <div style="background:{{ $statusGradients[$health['summary']['database']['status']] ?? $statusGradients['HEALTHY'] }};color:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.05)">
            <div style="font-size:11px;opacity:0.9;text-transform:uppercase;letter-spacing:1px;font-weight:700">Database</div>
            <div style="font-size:26px;font-weight:800;margin-top:4px;letter-spacing:-0.5px">{{ $health['summary']['database']['status'] }}</div>
            <div style="font-size:12px;opacity:0.85;margin-top:4px">{{ $health['summary']['database']['detail'] }}</div>
        </div>

        {{-- Storage Card --}}
        <div style="background:{{ $statusGradients[$health['summary']['storage']['status']] ?? $statusGradients['HEALTHY'] }};color:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.05)">
            <div style="font-size:11px;opacity:0.9;text-transform:uppercase;letter-spacing:1px;font-weight:700">Storage</div>
            <div style="font-size:26px;font-weight:800;margin-top:4px;letter-spacing:-0.5px">{{ $health['summary']['storage']['status'] }}</div>
            <div style="font-size:12px;opacity:0.85;margin-top:4px">{{ $health['summary']['storage']['detail'] }}</div>
        </div>

        {{-- Queue Card --}}
        <div style="background:{{ $statusGradients[$health['summary']['queue']['status']] ?? $statusGradients['HEALTHY'] }};color:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.05)">
            <div style="font-size:11px;opacity:0.9;text-transform:uppercase;letter-spacing:1px;font-weight:700">Queue</div>
            <div style="font-size:26px;font-weight:800;margin-top:4px;letter-spacing:-0.5px">{{ $health['summary']['queue']['status'] }}</div>
            <div style="font-size:12px;opacity:0.85;margin-top:4px">{{ $health['summary']['queue']['detail'] }}</div>
        </div>

        {{-- Errors Card --}}
        <div style="background:{{ $statusGradients[$health['summary']['errors']['status']] ?? $statusGradients['HEALTHY'] }};color:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.05)">
            <div style="font-size:11px;opacity:0.9;text-transform:uppercase;letter-spacing:1px;font-weight:700">Errors & Issues</div>
            <div style="font-size:26px;font-weight:800;margin-top:4px;letter-spacing:-0.5px">{{ $health['summary']['errors']['status'] }}</div>
            <div style="font-size:12px;opacity:0.85;margin-top:4px">{{ $health['summary']['errors']['detail'] }}</div>
        </div>
    </div>
</section>

{{-- Detailed Health Checks Grid --}}
<div style="margin-bottom:24px">
    <div style="margin-bottom:12px">
        <h2 style="font-size:18px;font-weight:700;margin:0 0 4px;color:#171a2b">Component Diagnostics</h2>
        <p style="margin:0;font-size:13px;color:#6b7280">Current operational state and performance metrics across each system component.</p>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px">
        {{-- Application Runtime --}}
        <div class="panel" style="min-height:auto;padding:20px;background:#ffffff;border:1px solid #e7e8ef;border-radius:12px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f2f3f7">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-size:18px">💻</span>
                    <strong style="font-size:15px;color:#171a2b">Application & Runtime</strong>
                </div>
                <span style="padding:3px 8px;border-radius:6px;font-size:11px;font-weight:700;{{ $statusBadges[$appComp['status'] ?? 'HEALTHY'] }}">
                    {{ $appComp['status'] ?? 'HEALTHY' }}
                </span>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;font-size:13px">
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">PHP Version</div>
                    <strong style="color:#1f2338">{{ $appComp['php_version'] ?? PHP_VERSION }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Laravel Framework</div>
                    <strong style="color:#1f2338">v{{ $appComp['laravel_version'] ?? app()->version() }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Environment</div>
                    <span style="display:inline-block;padding:2px 8px;border-radius:4px;font-weight:600;font-size:12px;background:#f3f4f8;color:#475569">
                        {{ $appComp['environment'] ?? 'production' }}
                    </span>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Debug Mode</div>
                    @php
                        $isDebug = !empty($appComp['debug_mode']);
                        $isProd = in_array($appComp['environment'] ?? '', ['production', 'staging']);
                        $debugColor = ($isDebug && $isProd) ? '#d97706' : ($isDebug ? '#475569' : '#16a34a');
                        $debugText = ($isDebug && $isProd) ? 'Enabled (Warning: Production)' : ($isDebug ? 'Enabled (Development)' : 'Disabled (Production safe)');
                    @endphp
                    <strong style="color:{{ $debugColor }}">
                        {{ $debugText }}
                    </strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Maintenance Mode</div>
                    <strong style="color:{{ ($appComp['maintenance_mode']['active'] ?? false) ? '#d97706' : '#16a34a' }}">
                        {{ $appComp['maintenance_mode']['status_text'] ?? 'Operational' }}
                    </strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Server Uptime</div>
                    <strong style="color:#1f2338">{{ $appComp['server_uptime'] ?? 'Unavailable' }}</strong>
                </div>
            </div>

            <div style="margin-top:14px;padding-top:10px;border-top:1px solid #f2f3f7;font-size:12px;color:#6b7280">
                {{ $appComp['diagnostic'] ?? '' }}
            </div>
        </div>

        {{-- Database & PostgreSQL --}}
        <div class="panel" style="min-height:auto;padding:20px;background:#ffffff;border:1px solid #e7e8ef;border-radius:12px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f2f3f7">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-size:18px">🗄️</span>
                    <strong style="font-size:15px;color:#171a2b">Database & PostgreSQL</strong>
                </div>
                <span style="padding:3px 8px;border-radius:6px;font-size:11px;font-weight:700;{{ $statusBadges[$dbComp['status'] ?? 'HEALTHY'] }}">
                    {{ $dbComp['status'] ?? 'HEALTHY' }}
                </span>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;font-size:13px">
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Driver & Engine</div>
                    <strong style="color:#1f2338;text-transform:uppercase">{{ $dbComp['driver'] ?? 'unknown' }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Connection State</div>
                    <strong style="color:{{ ($dbComp['connected'] ?? false) ? '#16a34a' : '#dc2626' }}">
                        {{ ($dbComp['connected'] ?? false) ? 'Active (Connected)' : 'Disconnected' }}
                    </strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Query Latency</div>
                    <strong style="color:#1f2338">
                        {{ $dbComp['latency_ms'] !== null ? $dbComp['latency_ms'] . ' ms' : 'N/A' }}
                    </strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Database Name</div>
                    <strong style="color:#1f2338">{{ $dbComp['database_name'] ?? 'N/A' }}</strong>
                </div>
                <div style="grid-column:1 / -1">
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Last Successful Operation</div>
                    <span style="font-size:12px;color:#475569;font-family:ui-monospace,SFMono-Regular,Menlo,monospace">
                        {{ $dbComp['last_successful_check'] ?? 'N/A' }}
                    </span>
                </div>

                @if(!empty($dbComp['is_postgres']) && !empty($dbComp['postgres_details']))
                    <div style="grid-column:1 / -1;padding:8px 12px;background:#f8fafc;border-radius:6px;border:1px solid #e2e8f0;margin-top:4px">
                        <div style="font-size:11px;font-weight:700;color:#334155;margin-bottom:4px">POSTGRESQL DETAILS</div>
                        <div style="font-size:11px;color:#475569;line-height:1.5">
                            <div><strong>Database Size:</strong> {{ $dbComp['postgres_details']['database_size'] ?? 'N/A' }}</div>
                            <div><strong>Active Connections:</strong> {{ $dbComp['postgres_details']['active_connections'] ?? 'N/A' }}</div>
                            <div style="font-size:10px;color:#64748b;margin-top:2px">{{ Str::limit($dbComp['postgres_details']['version'] ?? '', 100) }}</div>
                        </div>
                    </div>
                @elseif(!empty($dbComp['is_postgres']))
                    <div style="grid-column:1 / -1;font-size:12px;color:#6b7280">
                        PostgreSQL configured as active driver.
                    </div>
                @else
                    <div style="grid-column:1 / -1;font-size:12px;color:#6b7280">
                        PostgreSQL not applicable (Active driver: {{ strtoupper($dbComp['driver'] ?? 'SQLite') }}).
                    </div>
                @endif
            </div>

            <div style="margin-top:14px;padding-top:10px;border-top:1px solid #f2f3f7;font-size:12px;color:#6b7280">
                {{ $dbComp['diagnostic'] ?? '' }}
            </div>
        </div>

        {{-- Storage & Disk --}}
        <div class="panel" style="min-height:auto;padding:20px;background:#ffffff;border:1px solid #e7e8ef;border-radius:12px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f2f3f7">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-size:18px">💾</span>
                    <strong style="font-size:15px;color:#171a2b">Storage & Disk</strong>
                </div>
                <span style="padding:3px 8px;border-radius:6px;font-size:11px;font-weight:700;{{ $statusBadges[$storageComp['status'] ?? 'HEALTHY'] }}">
                    {{ $storageComp['status'] ?? 'HEALTHY' }}
                </span>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;font-size:13px">
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Default Disk</div>
                    <strong style="color:#1f2338">{{ $storageComp['default_disk'] ?? 'local' }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Read/Write Probe</div>
                    <strong style="color:{{ ($storageComp['probe_verified'] ?? $storageComp['writable'] ?? false) ? '#16a34a' : '#dc2626' }}">
                        {{ ($storageComp['probe_verified'] ?? false) ? 'Verified (Read, Write & Purge)' : (($storageComp['writable'] ?? false) ? 'Writable' : 'Probe Failed') }}
                    </strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Host Volume Free</div>
                    <strong style="color:#1f2338">{{ $storageComp['host_volume_free_formatted'] ?? $storageComp['disk_free_formatted'] ?? 'Unavailable' }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Host Volume Capacity</div>
                    <strong style="color:#1f2338">{{ $storageComp['host_volume_total_formatted'] ?? $storageComp['disk_total_formatted'] ?? 'Unavailable' }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">App Storage Footprint</div>
                    <strong style="color:#1f2338">{{ $storageComp['app_storage_formatted'] ?? '0 B' }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Host Volume Usage</div>
                    @if($storageComp['disk_usage_percentage'] !== null)
                        <strong style="color:{{ $storageComp['disk_usage_percentage'] >= 90 ? '#dc2626' : ($storageComp['disk_usage_percentage'] >= 80 ? '#d97706' : '#1f2338') }}">
                            {{ $storageComp['disk_usage_percentage'] }}% utilized
                        </strong>
                    @else
                        <span style="color:#64748b">Metric not restricted</span>
                    @endif
                </div>
                <div style="grid-column:1 / -1">
                    @if($storageComp['disk_usage_percentage'] !== null)
                        <div style="background:#e2e8f0;height:8px;border-radius:999px;overflow:hidden;margin-bottom:4px">
                            <div style="width:{{ min(100, max(1, $storageComp['disk_usage_percentage'])) }}%;height:100%;background:{{ $storageComp['disk_usage_percentage'] >= 90 ? '#ef4444' : ($storageComp['disk_usage_percentage'] >= 80 ? '#f59e0b' : '#10b981') }}"></div>
                        </div>
                    @endif
                </div>
            </div>

            <div style="margin-top:14px;padding-top:10px;border-top:1px solid #f2f3f7;font-size:12px;color:#6b7280">
                {{ $storageComp['diagnostic'] ?? '' }}
            </div>
        </div>

        {{-- Cache Subsystem --}}
        <div class="panel" style="min-height:auto;padding:20px;background:#ffffff;border:1px solid #e7e8ef;border-radius:12px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f2f3f7">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-size:18px">⚡</span>
                    <strong style="font-size:15px;color:#171a2b">Cache System</strong>
                </div>
                <span style="padding:3px 8px;border-radius:6px;font-size:11px;font-weight:700;{{ $statusBadges[$cacheComp['status'] ?? 'HEALTHY'] }}">
                    {{ $cacheComp['status'] ?? 'HEALTHY' }}
                </span>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;font-size:13px">
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Default Store</div>
                    <strong style="color:#1f2338">{{ $cacheComp['default_store'] ?? 'database' }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Roundtrip Latency</div>
                    <strong style="color:#1f2338">
                        {{ $cacheComp['latency_ms'] !== null ? $cacheComp['latency_ms'] . ' ms' : 'N/A' }}
                    </strong>
                </div>
                <div style="grid-column:1 / -1">
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Live Probe Verification</div>
                    <strong style="color:{{ ($cacheComp['operational'] ?? false) ? '#16a34a' : '#dc2626' }}">
                        {{ ($cacheComp['operational'] ?? false) ? 'Operational (Write, read & purge validated)' : 'Failed verification' }}
                    </strong>
                </div>
            </div>

            <div style="margin-top:14px;padding-top:10px;border-top:1px solid #f2f3f7;font-size:12px;color:#6b7280">
                {{ $cacheComp['diagnostic'] ?? '' }}
            </div>
        </div>

        {{-- Queue / Workers --}}
        <div class="panel" style="min-height:auto;padding:20px;background:#ffffff;border:1px solid #e7e8ef;border-radius:12px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f2f3f7">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-size:18px">⏱️</span>
                    <strong style="font-size:15px;color:#171a2b">Queue & Workers</strong>
                </div>
                <span style="padding:3px 8px;border-radius:6px;font-size:11px;font-weight:700;{{ $statusBadges[$queueComp['status'] ?? 'HEALTHY'] }}">
                    {{ $queueComp['status'] ?? 'HEALTHY' }}
                </span>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;font-size:13px">
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Driver</div>
                    <strong style="color:#1f2338">{{ $queueComp['connection'] ?? 'sync' }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Pending Jobs</div>
                    <strong style="color:#1f2338">{{ $queueComp['pending_jobs'] ?? 0 }}</strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Failed Jobs</div>
                    <strong style="color:{{ ($queueComp['failed_jobs'] ?? 0) > 0 ? '#dc2626' : '#16a34a' }}">
                        {{ $queueComp['failed_jobs'] ?? 0 }}
                    </strong>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Worker Status</div>
                    @php
                        $wActive = $queueComp['worker']['active'] ?? false;
                        $wText = $queueComp['worker']['status_text'] ?? (($queueComp['status'] ?? '') === 'HEALTHY' ? 'Normal' : 'Attention');
                    @endphp
                    <strong style="color:{{ $wActive ? '#16a34a' : (($queueComp['connection'] ?? '') === 'sync' ? '#475569' : '#d97706') }}">
                        {{ $wText }}
                    </strong>
                </div>
            </div>

            <div style="margin-top:14px;padding-top:10px;border-top:1px solid #f2f3f7;font-size:12px;color:#6b7280">
                {{ $queueComp['diagnostic'] ?? '' }}
            </div>
        </div>

        {{-- Scheduled Tasks --}}
        <div class="panel" style="min-height:auto;padding:20px;background:#ffffff;border:1px solid #e7e8ef;border-radius:12px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:10px;border-bottom:1px solid #f2f3f7">
                <div style="display:flex;align-items:center;gap:8px">
                    <span style="font-size:18px">📅</span>
                    <strong style="font-size:15px;color:#171a2b">Scheduled Tasks</strong>
                </div>
                <span style="padding:3px 8px;border-radius:6px;font-size:11px;font-weight:700;{{ $statusBadges[$scheduleComp['status'] ?? 'HEALTHY'] }}">
                    {{ $scheduleComp['status'] ?? 'HEALTHY' }}
                </span>
            </div>

            <div style="font-size:13px">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px 16px;margin-bottom:12px">
                    <div>
                        <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Registered Tasks</div>
                        <strong style="color:#1f2338">{{ $scheduleComp['configured_tasks_count'] ?? 0 }} recurring task(s)</strong>
                    </div>
                    <div>
                        <div style="font-size:11px;font-weight:600;color:#8a8e9f;text-transform:uppercase">Scheduler Liveness</div>
                        @php
                            $sActive = $scheduleComp['heartbeat']['active'] ?? false;
                            $sText = $scheduleComp['heartbeat']['status_text'] ?? 'Unknown';
                        @endphp
                        <strong style="color:{{ $sActive ? '#16a34a' : '#475569' }}">
                            {{ $sText }}
                        </strong>
                    </div>
                </div>

                @if(!empty($scheduleComp['tasks']))
                    <div style="display:flex;flex-direction:column;gap:6px;margin-top:8px">
                        @foreach($scheduleComp['tasks'] as $task)
                            <div style="padding:6px 10px;background:#f8fafc;border-radius:6px;border:1px solid #e2e8f0;font-size:11px;display:flex;justify-content:space-between;align-items:center">
                                <code style="color:#334155">{{ Str::limit($task['command'], 35) }}</code>
                                <span style="color:#64748b;font-family:ui-monospace,SFMono-Regular,Menlo,monospace">{{ $task['expression'] }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:12px;color:#64748b;margin-top:6px">
                        No recurring cron tasks currently configured in routes/console.php.
                    </div>
                @endif
            </div>

            <div style="margin-top:14px;padding-top:10px;border-top:1px solid #f2f3f7;font-size:12px;color:#6b7280">
                {{ $scheduleComp['diagnostic'] ?? '' }}
            </div>
        </div>
    </div>
</div>

{{-- Recent Activity & Errors Section --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:20px;margin-bottom:30px">
    {{-- Recent Application Errors & Failed Jobs --}}
    <section class="panel" style="min-height:auto;padding:22px;background:#ffffff;border:1px solid #e7e8ef;border-radius:12px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <div>
                <h2 style="font-size:16px;font-weight:700;margin:0 0 2px;color:#171a2b">Application Errors & Failures</h2>
                <p style="margin:0;font-size:12px;color:#6b7280">Active operational errors (last 60m) and failed queue jobs.</p>
            </div>
            @php
                $activeErrorCount = count($health['recent_errors']) + count($health['recent_failed_jobs']);
            @endphp
            <span style="font-size:11px;font-weight:700;padding:3px 8px;border-radius:999px;{{ $activeErrorCount > 0 ? 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5' : 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0' }}">
                {{ $activeErrorCount }} active
            </span>
        </div>

        {{-- Failed Jobs Subsection --}}
        @if(!empty($health['recent_failed_jobs']))
            <div style="margin-bottom:16px">
                <div style="font-size:11px;font-weight:700;color:#dc2626;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">
                    Failed Queue Jobs ({{ count($health['recent_failed_jobs']) }})
                </div>
                <div style="display:flex;flex-direction:column;gap:8px">
                    @foreach($health['recent_failed_jobs'] as $job)
                        <div style="padding:10px 12px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                                <strong style="font-size:12px;color:#991b1b">{{ $job['name'] }}</strong>
                                <span style="font-size:11px;color:#b91c1c">{{ $job['failed_at'] }}</span>
                            </div>
                            <div style="font-size:11px;color:#7f1d1d;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;word-break:break-word">
                                {{ $job['exception'] }}
                            </div>
                            <div style="font-size:10px;color:#991b1b;margin-top:4px">Queue: {{ $job['queue'] }} (ID: {{ $job['id'] }})</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Active Log Errors Subsection --}}
        @if(!empty($health['recent_errors']))
            <div style="margin-bottom:16px">
                <div style="font-size:11px;font-weight:700;color:#dc2626;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">
                    Recent Operational Log Entries
                </div>
                <div style="display:flex;flex-direction:column;gap:8px">
                    @foreach($health['recent_errors'] as $error)
                        <div style="padding:10px 12px;background:#fafafa;border:1px solid #e5e7eb;border-radius:8px">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                                <span style="display:inline-block;padding:2px 6px;border-radius:4px;font-size:10px;font-weight:700;background:{{ $error['level'] === 'CRITICAL' ? '#fee2e2' : '#fef3c7' }};color:{{ $error['level'] === 'CRITICAL' ? '#991b1b' : '#92400e' }}">
                                    {{ $error['level'] }}
                                </span>
                                <span style="font-size:11px;color:#6b7280">{{ $error['timestamp'] }}</span>
                            </div>
                            <div style="font-size:12px;color:#374151;word-break:break-word;line-height:1.4">
                                {{ Str::limit($error['message'], 180) }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @elseif(empty($health['recent_failed_jobs']))
            <div class="empty-state" style="height:140px;text-align:center;display:flex;flex-direction:column;align-items:center;justify-content:center">
                <div class="empty-icon" style="background:#ecfdf5;color:#059669;margin-bottom:8px">✓</div>
                <h3 style="font-size:14px;font-weight:700;color:#1f2937;margin:0 0 2px">No Application Errors Found</h3>
                <p style="font-size:12px;color:#6b7280;margin:0">No operational errors in the last 60 minutes or failed queue jobs.</p>
            </div>
        @endif

        {{-- Isolated Historical / Test Entries --}}
        @if(!empty($health['historical_errors']))
            <div style="margin-top:16px;padding-top:14px;border-top:1px dashed #e2e8f0">
                <details style="cursor:pointer">
                    <summary style="font-size:11px;font-weight:650;color:#64748b;outline:none">
                        Isolated Test / Historical Log Entries ({{ count($health['historical_errors']) }} ignored)
                    </summary>
                    <p style="font-size:11px;color:#94a3b8;margin:6px 0 10px">
                        These entries originated from automated test suites, disposable databases, or older sessions and do not affect live platform health.
                    </p>
                    <div style="display:flex;flex-direction:column;gap:6px;max-height:220px;overflow-y:auto">
                        @foreach($health['historical_errors'] as $hError)
                            <div style="padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;font-size:11px">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px">
                                    <span style="font-size:10px;font-weight:700;color:#475569;background:#e2e8f0;padding:1px 5px;border-radius:4px">
                                        {{ $hError['classification'] }} ({{ $hError['environment'] }})
                                    </span>
                                    <span style="font-size:10px;color:#94a3b8">{{ $hError['timestamp'] }}</span>
                                </div>
                                <div style="color:#475569;word-break:break-word">{{ Str::limit($hError['message'], 150) }}</div>
                            </div>
                        @endforeach
                    </div>
                </details>
            </div>
        @endif
    </section>

    {{-- Recent System Activity (from existing AuditLog) --}}
    <section class="panel" style="min-height:auto;padding:22px;background:#ffffff;border:1px solid #e7e8ef;border-radius:12px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
            <div>
                <h2 style="font-size:16px;font-weight:700;margin:0 0 2px;color:#171a2b">Recent System Activity</h2>
                <p style="margin:0;font-size:12px;color:#6b7280">Recent operations recorded in platform audit logs.</p>
            </div>
            <a href="{{ route('platform.audit.index') }}" class="secondary-button" style="padding:0 10px;min-height:28px;font-size:11px;font-weight:600;border:1px solid #e7e8ef;border-radius:6px;background:white;color:#475569;text-decoration:none;display:inline-flex;align-items:center">
                View Audit Log →
            </a>
        </div>

        @if(!empty($health['recent_activity']))
            <div style="display:flex;flex-direction:column;gap:8px">
                @foreach($health['recent_activity'] as $act)
                    <div style="padding:10px 12px;border:1px solid #f1f5f9;border-radius:8px;background:#fafafa;display:flex;align-items:center;justify-content:space-between;gap:12px">
                        <div style="min-width:0;flex:1">
                            <div style="display:flex;align-items:center;gap:6px;margin-bottom:2px">
                                <strong style="font-size:12px;color:#1e293b">{{ ucwords(str_replace(['_', '.'], ' ', $act['event'])) }}</strong>
                                <span style="font-size:10px;padding:1px 6px;border-radius:4px;background:#e2e8f0;color:#475569;font-weight:600">
                                    {{ $act['category'] }}
                                </span>
                            </div>
                            <div style="font-size:11px;color:#64748b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                By {{ $act['actor_name'] }} • {{ $act['tenant_name'] }}
                            </div>
                        </div>
                        <div style="font-size:11px;color:#94a3b8;white-space:nowrap;text-align:right">
                            {{ $act['created_at_human'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="empty-state" style="height:200px;text-align:center;display:flex;flex-direction:column;align-items:center;justify-content:center">
                <div class="empty-icon">⌂</div>
                <h3 style="font-size:14px;font-weight:700;color:#1f2937;margin:0 0 4px">No Activity Recorded</h3>
                <p style="font-size:12px;color:#6b7280;margin:0">No recent system activity found in audit logs.</p>
            </div>
        @endif
    </section>
</div>
@endsection
