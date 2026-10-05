@extends('platform.layouts.app')

@section('title', 'Audit Dashboard')
@section('heading', 'Audit Dashboard')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Platform-wide security and activity monitoring.</p>
    </div>
</div>

{{-- Metrics Cards --}}
<section class="panel branch-panel" style="margin-bottom:20px">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">
        <div style="background:linear-gradient(135deg,#5b4bff,#4939e8);color:white;padding:20px;border-radius:12px">
            <div style="font-size:13px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Total Events</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px" data-audit-metric="total">{{ number_format($metrics['total']) }}</div>
        </div>
        <div style="background:linear-gradient(135deg,#10b981,#059669);color:white;padding:20px;border-radius:12px">
            <div style="font-size:13px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Last 24 Hours</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px" data-audit-metric="recent_24h">{{ number_format($metrics['recent_24h']) }}</div>
        </div>
        <div style="background:linear-gradient(135deg,#3b82f6,#2563eb);color:white;padding:20px;border-radius:12px">
            <div style="font-size:13px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Total Logins</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px" data-audit-metric="logins">{{ number_format($metrics['logins']) }}</div>
        </div>
        <div style="background:linear-gradient(135deg,#f59e0b,#d97706);color:white;padding:20px;border-radius:12px">
            <div style="font-size:13px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Platform Actions</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px" data-audit-metric="platform_actions">{{ number_format($metrics['platform_actions']) }}</div>
        </div>
        <div style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);color:white;padding:20px;border-radius:12px">
            <div style="font-size:13px;opacity:0.9;text-transform:uppercase;letter-spacing:1px">Tenant Actions</div>
            <div style="font-size:32px;font-weight:700;margin-top:4px" data-audit-metric="tenant_actions">{{ number_format($metrics['tenant_actions']) }}</div>
        </div>
    </div>
</section>

{{-- Category Breakdown --}}
<section class="panel branch-panel" style="margin-bottom:20px">
    <h2 style="font-size:18px;font-weight:600;margin-bottom:16px;color:#1f2937">Event Categories</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px">
        @foreach($categories as $category => $count)
            @php
                $label = \App\Http\Controllers\Platform\AuditLogController::CATEGORY_LABELS[$category] ?? ucfirst(str_replace('_', ' ', $category));
                $badgeClass = \App\Http\Controllers\Platform\AuditLogController::CATEGORY_COLORS[$category] ?? 'bg-gray-100 text-gray-800';
            @endphp
            <a href="{{ route('platform.audit.index', array_merge(request()->except('page'), ['category' => $category])) }}" 
               style="display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;text-decoration:none;color:#374151;transition:all 0.2s"
               onmouseover="this.style.background='#f3f4f6';this.style.borderColor='#5b4bff'" 
               onmouseout="this.style.background='#f9fafb';this.style.borderColor='#e5e7eb'">
                <span style="font-size:14px;font-weight:500">{{ $label }}</span>
                <span style="background:#5b4bff;color:white;padding:2px 10px;border-radius:999px;font-size:13px;font-weight:600">{{ number_format($count) }}</span>
            </a>
        @endforeach
    </div>
</section>

{{-- Filters and Search --}}
<section class="panel branch-panel" style="margin-bottom:20px">
    <form method="GET" action="{{ route('platform.audit.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
        <div style="flex:1;min-width:200px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Search</label>
            <input type="text" name="search" placeholder="Search events, users, tenants..." value="{{ request('search') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <div style="min-width:160px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Category</label>
            <select name="category" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All categories</option>
                @foreach(\App\Http\Controllers\Platform\AuditLogController::CATEGORY_ORDER as $categoryKey)
                    @php $label = \App\Http\Controllers\Platform\AuditLogController::CATEGORY_LABELS[$categoryKey] ?? ucfirst(str_replace('_', ' ', $categoryKey)); @endphp
                    <option value="{{ $categoryKey }}" {{ request('category') == $categoryKey ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div style="min-width:160px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Event</label>
            <input type="text" name="event" placeholder="Event name..." value="{{ request('event') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <div style="min-width:160px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">Client</label>
            <select name="tenant_id" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All clients</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" {{ request('tenant_id') == $tenant->id ? 'selected' : '' }}>{{ $tenant->name }}</option>
                @endforeach
            </select>
        </div>
        <div style="min-width:140px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <div style="min-width:140px">
            <label style="display:block;font-size:12px;font-weight:600;color:#6b7280;margin-bottom:4px;text-transform:uppercase;letter-spacing:0.5px">To</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" style="width:100%;height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        </div>
        <button type="submit" class="secondary-button" style="height:40px;padding:0 20px;border-radius:8px;font-weight:600">Apply Filters</button>
        <a href="{{ route('platform.audit.index') }}" class="secondary-button" style="height:40px;padding:0 20px;border-radius:8px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center">Clear</a>
    </form>
</section>

{{-- Activity Table --}}
<section class="panel branch-panel">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h2 style="font-size:18px;font-weight:600;color:#1f2937">Activity Log</h2>
        <span style="font-size:13px;color:#6b7280">{{ $logs->total() }} events</span>
    </div>

    @if ($logs->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Category</th>
                        <th>Event</th>
                        <th>Actor</th>
                        <th>Role</th>
                        <th>Client / Tenant</th>
                        <th>Target</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody id="audit-table-body">
                    @foreach ($logs as $log)
                        @php
                            $badgeClass = \App\Http\Controllers\Platform\AuditLogController::CATEGORY_COLORS[$log->category] ?? 'bg-gray-100 text-gray-800';
                        @endphp
                        <tr>
                            <td>
                                <span class="branch-contact">
                                    <a href="{{ route('platform.audit.show', $log) }}" style="color:inherit;text-decoration:none;font-size:13px">{{ $log->created_at->format('M j, Y H:i') }}</a>
                                </span>
                            </td>
                            <td>
                                <span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px" class="{{ $badgeClass }}">
                                    {{ \App\Http\Controllers\Platform\AuditLogController::CATEGORY_LABELS[$log->category] ?? ucfirst(str_replace('_', ' ', $log->category)) }}
                                </span>
                            </td>
                            <td>
                                <strong><a href="{{ route('platform.audit.show', $log) }}" style="color:inherit;text-decoration:none">{{ ucfirst(str_replace('_', ' ', $log->event)) }}</a></strong>
                            </td>
                            <td>
                                <span class="branch-contact">{{ $log->user?->name ?? 'System' }}</span>
                            </td>
                            <td>
                                <span style="font-size:12px;color:#6b7280">{{ $log->user ? $log->user->roleLabel() : '—' }}</span>
                            </td>
                            <td>
                                <span class="branch-contact">{{ $log->tenant?->name ?? 'Platform' }}</span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->auditable_type ? class_basename($log->auditable_type) . ' #' . $log->auditable_id : '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">{{ $log->ip_address ?? 'N/A' }}</span>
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
            <div class="empty-icon">🔒</div>
            <h3>No audit logs yet</h3>
            <p>Platform actions will appear here.</p>
        </div>
    @endif
</section>
@endsection