@extends('layouts.app')

@section('title', 'Audit Log Detail')
@section('heading', 'Audit Log Detail')

@section('content')
<div class="page-toolbar">
    <div>
        <a href="{{ route('audit.index') }}" class="secondary-button">Back to Audit Log</a>
    </div>
</div>

<section class="panel branch-panel">
    <div class="branch-table-wrap">
        <table class="branch-table">
            <tbody>
                <tr>
                    <th>Time</th>
                    <td>{{ $auditLog->created_at->format('M j, Y H:i:s') }}</td>
                </tr>
                <tr>
                    <th>Event</th>
                    <td>{{ ucfirst($auditLog->event) }}</td>
                </tr>
                <tr>
                    <th>User</th>
                    <td>{{ $auditLog->user->name ?? 'System' }}</td>
                </tr>
                <tr>
                    <th>Role</th>
                    <td>{{ $auditLog->user ? $auditLog->user->roleLabel() : '—' }}</td>
                </tr>
                <tr>
                    <th>Tenant</th>
                    <td>{{ $auditLog->tenant->name ?? '—' }}</td>
                </tr>
                <tr>
                    <th>Target</th>
                    <td>
                        {{ $auditLog->auditable_type ? class_basename($auditLog->auditable_type) . ' #' . $auditLog->auditable_id : '—' }}
                    </td>
                </tr>
                <tr>
                    <th>IP Address</th>
                    <td>{{ $auditLog->ip_address ?? '—' }}</td>
                </tr>
                <tr>
                    <th>User Agent</th>
                    <td>{{ $auditLog->user_agent ?? '—' }}</td>
                </tr>
                @if ($auditLog->metadata)
                    <tr>
                        <th>Metadata</th>
                        <td>
                            <pre style="background:#f5f5f5;padding:12px;border-radius:8px;overflow:auto;">{{ json_encode($auditLog->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</section>
@endsection