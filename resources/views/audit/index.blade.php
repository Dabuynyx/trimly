@extends('layouts.app')

@section('title', 'Audit Log')
@section('heading', 'Audit Log')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Security and activity tracking.</p>
    </div>
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

<section class="panel branch-panel">
    <form method="GET" action="{{ route('audit.index') }}" style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap">
        <input type="text" name="event" placeholder="Event..." value="{{ request('event') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit;min-width:180px">
        <input type="text" name="user_id" placeholder="User ID..." value="{{ request('user_id') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit;min-width:120px">
        <input type="date" name="date_from" value="{{ request('date_from') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        <input type="date" name="date_to" value="{{ request('date_to') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
        <button type="submit" class="secondary-button" style="height:40px;padding:0 16px;border-radius:8px">Filter</button>
    </form>

    @if ($logs->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Event</th>
                        <th>Target</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>
                                <span class="branch-contact">
                                    <a href="{{ route('audit.show', $log) }}" style="color:inherit;text-decoration:none">{{ $log->created_at->format('M j, Y H:i') }}</a>
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->user->name ?? 'System' }}
                                </span>
                            </td>
                            <td>
                                <strong><a href="{{ route('audit.show', $log) }}" style="color:inherit;text-decoration:none">{{ ucfirst($log->event) }}</a></strong>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->auditable_type ? class_basename($log->auditable_type) . ' #' . $log->auditable_id : '—' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->ip_address }}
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
            <p>Activity will be recorded here as actions are performed.</p>
        </div>
    @endif
</section>
@endsection