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
                                    {{ $log->created_at->format('M j, Y H:i') }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $log->user->name ?? 'System' }}
                                </span>
                            </td>
                            <td>
                                <strong>{{ ucfirst($log->event) }}</strong>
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
