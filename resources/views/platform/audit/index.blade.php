@extends('platform.layouts.app')

@section('title', 'Audit Log')
@section('heading', 'Platform Audit Log')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Platform-wide activity and event history.</p>
    </div>
</div>

<section class="panel branch-panel">
    <form method="GET" action="{{ route('platform.audit.index') }}" style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap">
        <input type="text" name="event" placeholder="Event..." value="{{ request('event') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit;min-width:180px">
        <select name="tenant_id" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
            <option value="">All clients</option>
            @foreach ($tenants as $tenant)
                <option value="{{ $tenant->id }}" {{ request('tenant_id') == $tenant->id ? 'selected' : '' }}>{{ $tenant->name }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        <input type="date" name="date_to" value="{{ request('date_to') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        <button type="submit" class="secondary-button" style="height:40px;padding:0 16px;border-radius:8px">Filter</button>
    </form>

    @if ($logs->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Client</th>
                        <th>User</th>
                        <th>IP Address</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>
                                <span class="branch-contact">
                                    {{ ucfirst(str_replace('_', ' ', $log->event)) }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->tenant?->name ?? 'Platform' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->user?->name ?? 'System' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->ip_address ?? 'N/A' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->created_at->format('M j, Y H:i') }}
                                </span>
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
