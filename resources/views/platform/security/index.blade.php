@extends('platform.layouts.app')

@section('title', 'Security Center')
@section('heading', 'Security Center')
@section('eyebrow', 'SECURITY')

@php
    $sevStyles = [
        'info' => 'background:#f3f4f6;color:#374151;border:1px solid #d1d5db',
        'warning' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
        'high' => 'background:#ffedd5;color:#9a3412;border:1px solid #fdba74',
        'critical' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5',
    ];
    $sevLabels = \App\Http\Controllers\Platform\SecurityCenterController::SEVERITY_LABELS;
    $sevColors = [
        'info' => 'border-color:#d1d5db',
        'warning' => 'border-color:#fcd34d',
        'high' => 'border-color:#fdba74',
        'critical' => 'border-color:#fca5a5',
    ];
@endphp

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Real-time security monitoring across every tenant and actor.</p>
    </div>
    <div style="display:flex;align-items:center;gap:8px">
        <span id="live-indicator" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#059669;background:#ecfdf5;border:1px solid #a7f3d0;padding:4px 12px;border-radius:999px;text-transform:uppercase;letter-spacing:0.5px">
            <span style="width:8px;height:8px;border-radius:50%;background:#10b981;display:inline-block" id="live-dot"></span>
            Live
        </span>
        <span id="last-updated" style="font-size:12px;color:#6b7280"></span>
    </div>
</div>

{{-- Summary Cards --}}
<section class="panel branch-panel" style="margin-bottom:20px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px">
        <div style="background:linear-gradient(135deg,#ef4444,#dc2626);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Security Events</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['total']) }}</div>
        </div>
        <div style="background:linear-gradient(135deg,#f59e0b,#d97706);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Failed Logins</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['failed_logins']) }}</div>
        </div>
        <div style="background:linear-gradient(135deg,#10b981,#059669);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Successful Logins</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['successful_logins']) }}</div>
        </div>
        <div style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Active Alerts</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['active_alerts']) }}</div>
        </div>
        <div style="background:linear-gradient(135deg,#3b82f6,#2563eb);color:white;padding:20px;border-radius:12px">
            <div style="font-size:12px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Suspicious Activity</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px">{{ number_format($metrics['suspicious_activity']) }}</div>
        </div>
    </div>
</section>

{{-- Filters --}}
<section class="panel branch-panel" style="margin-bottom:20px">
    <form method="GET" action="{{ route('platform.security.index') }}" id="security-filter-form" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        <div style="flex:1;min-width:200px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Search</label>
            <input type="text" name="search" placeholder="Event, user, tenant, IP, metadata..." value="{{ request('search') }}" class="security-filter-input" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <div style="min-width:170px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Event</label>
            <input type="text" name="event" placeholder="e.g. auth_login_failed" value="{{ request('event') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <div style="min-width:160px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Severity</label>
            <select name="severity" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All severities</option>
                @foreach(\App\Http\Controllers\Platform\SecurityCenterController::SEVERITY_LEVELS as $level)
                    <option value="{{ $level }}" {{ request('severity') === $level ? 'selected' : '' }}>{{ $sevLabels[$level] }}</option>
                @endforeach
            </select>
        </div>
        <div style="min-width:180px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Tenant / Client</label>
            <select name="tenant_id" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All tenants</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" {{ request('tenant_id') == $tenant->id ? 'selected' : '' }}>{{ $tenant->name }}</option>
                @endforeach
            </select>
        </div>
        <div style="min-width:180px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">User / Actor</label>
            <select name="user_id" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All users</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->email }})</option>
                @endforeach
            </select>
        </div>
        <div style="min-width:150px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">IP Address</label>
            <input type="text" name="ip" placeholder="e.g. 192.168.1.1" value="{{ request('ip') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <div style="min-width:150px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <div style="min-width:150px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">To</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <button type="submit" class="secondary-button" style="height:40px;padding:0 20px;border-radius:8px;font-weight:600">Apply Filters</button>
        <a href="{{ route('platform.security.index') }}" class="secondary-button" style="height:40px;padding:0 20px;border-radius:8px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center">Clear</a>
    </form>
</section>

{{-- Live Activity --}}
<section class="panel branch-panel" style="margin-bottom:20px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h2 style="font-size:18px;font-weight:600;color:#1f2937">Live Security Activity</h2>
        <span style="font-size:13px;color:#6b7280">Auto-refreshes every 8 seconds</span>
    </div>
    <div class="branch-table-wrap">
        <table class="branch-table" id="live-security-table">
            <thead>
                <tr>
                    <th>Severity</th>
                    <th>Timestamp</th>
                    <th>Event</th>
                    <th>Action</th>
                    <th>Actor / User</th>
                    <th>Tenant / Client</th>
                    <th>IP Address</th>
                    <th>Target</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody id="live-security-body">
                @forelse (collect($logs->items())->take(10) as $log)
                    <tr data-id="{{ $log->id }}">
                        <td>
                            <span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:0.5px;{{ $sevStyles[$log->severity ?? 'info'] ?? $sevStyles['info'] }}">
                                {{ $sevLabels[$log->severity ?? 'info'] ?? 'INFO' }}
                            </span>
                        </td>
                        <td><a href="{{ route('platform.security.show', $log) }}" style="color:inherit;text-decoration:none;font-size:13px">{{ $log->created_at->format('M j, Y H:i:s') }}</a></td>
                        <td><strong style="font-size:13px">{{ \App\Http\Controllers\Platform\SecurityCenterController::eventLabel($log->event) }}</strong></td>
                        <td><span style="font-size:12px;color:#6b7280">{{ \App\Http\Controllers\Platform\AuditLogController::CATEGORY_LABELS[$log->category] ?? ucfirst(str_replace('_', ' ', $log->category)) }}</span></td>
                        <td><span class="branch-contact">{{ $log->user?->name ?? 'System' }}</span></td>
                        <td><span class="branch-contact">{{ $log->tenant?->name ?? 'Platform' }}</span></td>
                        <td><span class="branch-contact">{{ $log->ip_address ?? 'N/A' }}</span></td>
                        <td><span class="branch-contact">{{ $log->auditable_type ? class_basename($log->auditable_type) . ' #' . $log->auditable_id : '—' }}</span></td>
                        <td>
                            @if (str_contains($log->event, 'failed'))
                                <span style="font-size:12px;font-weight:600;color:#dc2626">Failed</span>
                            @elseif (str_contains($log->event, 'suspended') || str_contains($log->event, 'deactivated'))
                                <span style="font-size:12px;font-weight:600;color:#d97706">Blocked</span>
                            @else
                                <span style="font-size:12px;font-weight:600;color:#059669">Success</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;padding:24px;color:#6b7280">No live security activity yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- Security Events Table --}}
<section class="panel branch-panel">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h2 style="font-size:18px;font-weight:600;color:#1f2937">Security Events</h2>
        <span style="font-size:13px;color:#6b7280">{{ $logs->total() }} events</span>
    </div>

    @if ($logs->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Severity</th>
                        <th>Time</th>
                        <th>Event</th>
                        <th>Category</th>
                        <th>Actor / User</th>
                        <th>Tenant / Client</th>
                        <th>IP Address</th>
                        <th>Target</th>
                        <th>Result</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>
                                <span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:0.5px;{{ $sevStyles[$log->severity ?? 'info'] ?? $sevStyles['info'] }}">
                                    {{ $sevLabels[$log->severity ?? 'info'] ?? 'INFO' }}
                                </span>
                            </td>
                            <td><span style="font-size:13px">{{ $log->created_at->format('M j, Y H:i') }}</span></td>
                            <td><strong style="font-size:13px"><a href="{{ route('platform.security.show', $log) }}" style="color:inherit;text-decoration:none">{{ \App\Http\Controllers\Platform\SecurityCenterController::eventLabel($log->event) }}</a></strong></td>
                            <td>
                                <span style="font-size:12px;color:#6b7280">{{ \App\Http\Controllers\Platform\AuditLogController::CATEGORY_LABELS[$log->category] ?? ucfirst(str_replace('_', ' ', $log->category)) }}</span>
                            </td>
                            <td>
                                <span class="branch-contact">{{ $log->user?->name ?? 'System' }}</span>
                                <div style="font-size:11px;color:#6b7280">{{ $log->user ? $log->user->roleLabel() : 'System' }}</div>
                            </td>
                            <td><span class="branch-contact">{{ $log->tenant?->name ?? 'Platform' }}</span></td>
                            <td><span class="branch-contact">{{ $log->ip_address ?? 'N/A' }}</span></td>
                            <td><span class="branch-contact">{{ $log->auditable_type ? class_basename($log->auditable_type) . ' #' . $log->auditable_id : '—' }}</span></td>
                            <td>
                                @if (str_contains($log->event, 'failed'))
                                    <span style="font-size:12px;font-weight:600;color:#dc2626">Failed</span>
                                @elseif (str_contains($log->event, 'suspended') || str_contains($log->event, 'deactivated'))
                                    <span style="font-size:12px;font-weight:600;color:#d97706">Blocked</span>
                                @else
                                    <span style="font-size:12px;font-weight:600;color:#059669">Success</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('platform.security.show', $log) }}" style="font-size:12px;color:#5b4bff;text-decoration:none;font-weight:600">Investigate</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $logs->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">🛡</div>
            <h3>No security events</h3>
            <p>No security-related activity matches your current filters. Adjust the filters or perform an action to generate events.</p>
        </div>
    @endif
</section>

<script>
    (function () {
        const liveBody = document.getElementById('live-security-body');
        const lastUpdated = document.getElementById('last-updated');
        const liveDot = document.getElementById('live-dot');

        if (!liveBody) {
            return;
        }

        const liveUrl = "{{ route('platform.security.live') }}";
        const params = new URLSearchParams(window.location.search);
        params.delete('page');

        const sevStyles = @json($sevStyles);
        const sevLabels = @json($sevLabels);
        const eventLabel = (e) => e.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        const outcome = (event) => {
            if (event.includes('failed')) return '<span style="font-size:12px;font-weight:600;color:#dc2626">Failed</span>';
            if (event.includes('suspended') || event.includes('deactivated')) return '<span style="font-size:12px;font-weight:600;color:#d97706">Blocked</span>';
            return '<span style="font-size:12px;font-weight:600;color:#059669">Success</span>';
        };

        function esc(str) {
            return String(str).replace(/[&<>"']/g, function (s) {
                return {'&':'&','<':'<','>':'>','"':'"',"'":'''}[s];
            });
        }

        async function refreshLive() {
            try {
                const res = await fetch(liveUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    throw new Error('Bad response');
                }
                const data = await res.json();
                const events = data.events || [];

                if (events.length === 0) {
                    liveBody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:24px;color:#6b7280">No live security activity yet.</td></tr>';
                } else {
                    liveBody.innerHTML = events.map(function (e) {
                        const style = sevStyles[e.severity] || sevStyles.info;
                        return '<tr data-id="' + e.id + '">' +
                            '<td><span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:0.5px;' + style + '">' + (sevLabels[e.severity] || 'INFO') + '</span></td>' +
                            '<td><span style="font-size:13px">' + esc(e.created_at) + '</span></td>' +
                            '<td><strong style="font-size:13px">' + esc(e.event_label) + '</strong></td>' +
                            '<td><span style="font-size:12px;color:#6b7280">' + esc(e.category) + '</span></td>' +
                            '<td><span class="branch-contact">' + esc(e.user) + '</span></td>' +
                            '<td><span class="branch-contact">' + esc(e.tenant) + '</span></td>' +
                            '<td><span class="branch-contact">' + esc(e.ip_address) + '</span></td>' +
                            '<td><span class="branch-contact">' + esc(e.target) + '</span></td>' +
                            '<td>' + outcome(e.event) + '</td>' +
                        '</tr>';
                    }).join('');
                }

                if (lastUpdated) {
                    lastUpdated.textContent = 'Updated ' + new Date().toLocaleTimeString();
                }
                if (liveDot) {
                    liveDot.style.background = '#10b981';
                }
            } catch (err) {
                if (liveDot) {
                    liveDot.style.background = '#ef4444';
                }
                if (lastUpdated) {
                    lastUpdated.textContent = 'Live feed unavailable';
                }
            }
        }

        // Initial refresh after a short delay, then poll every 8 seconds.
        setTimeout(refreshLive, 500);
        setInterval(refreshLive, 8000);
    })();
</script>
@endsection
