@extends('platform.layouts.app')

@section('title', 'Audit Log Detail')
@section('heading', 'Audit Log Detail')

@section('content')
<div class="page-toolbar">
    <div>
        <a href="{{ route('platform.audit.index') }}" class="secondary-button">Back to Audit Dashboard</a>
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
                    <th>Category</th>
                    <td>
                        @php
                            $badgeClass = \App\Http\Controllers\Platform\AuditLogController::CATEGORY_COLORS[$auditLog->category] ?? 'bg-gray-100 text-gray-800';
                            $label = \App\Http\Controllers\Platform\AuditLogController::CATEGORY_LABELS[$auditLog->category] ?? ucfirst(str_replace('_', ' ', $auditLog->category));
                        @endphp
                        <span style="display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.5px" class="{{ $badgeClass }}">
                            {{ $label }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>Event</th>
                    <td>{{ ucfirst(str_replace('_', ' ', $auditLog->event)) }}</td>
                </tr>
                <tr>
                    <th>Client</th>
                    <td>{{ $auditLog->tenant?->name ?? 'Platform' }}</td>
                </tr>
                <tr>
                    <th>User</th>
                    <td>{{ $auditLog->user?->name ?? 'System' }}</td>
                </tr>
                <tr>
                    <th>Role</th>
                    <td>{{ $auditLog->user ? $auditLog->user->roleLabel() : '—' }}</td>
                </tr>
                <tr>
                    <th>Target</th>
                    <td>
                        {{ $auditLog->auditable_type ? class_basename($auditLog->auditable_type) . ' #' . $auditLog->auditable_id : '—' }}
                    </td>
                </tr>
                <tr>
                    <th>IP Address</th>
                    <td>{{ $auditLog->ip_address ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th>User Agent</th>
                    <td>{{ $auditLog->user_agent ?? '—' }}</td>
                </tr>
                @if ($auditLog->metadata)
                    <tr>
                        <th>Details</th>
                        <td>
                            @if(isset($auditLog->metadata['before']) && isset($auditLog->metadata['after']))
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:8px">
                                    <div>
                                        <div style="font-size:12px;font-weight:600;color:#dc2626;margin-bottom:8px;text-transform:uppercase;letter-spacing:0.5px">Before</div>
                                        <pre style="background:#fef2f2;border:1px solid #fecaca;padding:12px;border-radius:8px;overflow:auto;font-size:13px;color:#991b1b">{{ json_encode($auditLog->metadata['before'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                    <div>
                                        <div style="font-size:12px;font-weight:600;color:#059669;margin-bottom:8px;text-transform:uppercase;letter-spacing:0.5px">After</div>
                                        <pre style="background:#f0fdf4;border:1px solid #bbf7d0;padding:12px;border-radius:8px;overflow:auto;font-size:13px;color:#166534">{{ json_encode($auditLog->metadata['after'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                </div>
                            @else
                                <pre style="background:#f5f5f5;padding:12px;border-radius:8px;overflow:auto;">{{ json_encode($auditLog->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            @endif
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</section>
@endsection