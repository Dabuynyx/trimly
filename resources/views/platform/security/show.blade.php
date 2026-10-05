@extends('platform.layouts.app')

@section('title', 'Security Event Detail')
@section('heading', 'Security Event Detail')
@section('eyebrow', 'SECURITY')

@php
    $sevStyles = [
        'info' => 'background:#f3f4f6;color:#374151;border:1px solid #d1d5db',
        'warning' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d',
        'high' => 'background:#ffedd5;color:#9a3412;border:1px solid #fdba74',
        'critical' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5',
    ];
    $sevLabels = \App\Http\Controllers\Platform\SecurityCenterController::SEVERITY_LABELS;
@endphp

@section('content')
<div class="page-toolbar">
    <div>
        <a href="{{ route('platform.security.index') }}" class="secondary-button">Back to Security Center</a>
    </div>
</div>

<section class="panel branch-panel">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
        <h2 style="font-size:18px;font-weight:600;color:#1f2937">Event Traceability</h2>
        <span style="display:inline-block;padding:4px 14px;border-radius:999px;font-size:12px;font-weight:700;letter-spacing:0.5px;{{ $sevStyles[$auditLog->severity ?? 'info'] ?? $sevStyles['info'] }}">
            {{ $sevLabels[$auditLog->severity ?? 'info'] ?? 'INFO' }}
        </span>
    </div>

    <div class="branch-table-wrap">
        <table class="branch-table">
            <tbody>
                <tr>
                    <th style="width:220px">Event</th>
                    <td><strong>{{ \App\Http\Controllers\Platform\SecurityCenterController::eventLabel($auditLog->event) }}</strong></td>
                </tr>
                <tr>
                    <th>Severity</th>
                    <td>
                        <span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:0.5px;{{ $sevStyles[$auditLog->severity ?? 'info'] ?? $sevStyles['info'] }}">
                            {{ $sevLabels[$auditLog->severity ?? 'info'] ?? 'INFO' }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>Category</th>
                    <td>
                        <span style="font-size:13px">
                            {{ \App\Http\Controllers\Platform\AuditLogController::CATEGORY_LABELS[$auditLog->category] ?? ucfirst(str_replace('_', ' ', $auditLog->category)) }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>When</th>
                    <td>{{ $auditLog->created_at->format('M j, Y H:i:s') }} ({{ $auditLog->created_at->diffForHumans() }})</td>
                </tr>
                <tr>
                    <th>Who (Actor)</th>
                    <td>
                        <div style="font-weight:600">{{ $auditLog->user?->name ?? 'System' }}</div>
                        <div style="font-size:12px;color:#6b7280">
                            {{ $auditLog->user ? $auditLog->user->email : 'No authenticated user' }}
                            @if ($auditLog->user)
                                &nbsp;·&nbsp; {{ $auditLog->user->roleLabel() }}
                            @endif
                        </div>
                    </td>
                </tr>
                <tr>
                    <th>Where (IP)</th>
                    <td>{{ $auditLog->ip_address ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th>User Agent</th>
                    <td style="word-break:break-all">{{ $auditLog->user_agent ?? '—' }}</td>
                </tr>
                <tr>
                    <th>Tenant / Client</th>
                    <td>{{ $auditLog->tenant?->name ?? 'Platform' }}</td>
                </tr>
                <tr>
                    <th>Target / Affected</th>
                    <td>
                        @if ($auditLog->auditable_type)
                            {{ class_basename($auditLog->auditable_type) }} #{{ $auditLog->auditable_id }}
                        @else
                            —
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Result</th>
                    <td>
                        @if (str_contains($auditLog->event, 'failed'))
                            <span style="font-size:13px;font-weight:600;color:#dc2626">Failed</span>
                        @elseif (str_contains($auditLog->event, 'suspended') || str_contains($auditLog->event, 'deactivated'))
                            <span style="font-size:13px;font-weight:600;color:#d97706">Blocked</span>
                        @else
                            <span style="font-size:13px;font-weight:600;color:#059669">Success</span>
                        @endif
                    </td>
                </tr>
                @if ($redactedMetadata)
                    <tr>
                        <th>Details</th>
                        <td>
                            @if (isset($redactedMetadata['before']) && isset($redactedMetadata['after']))
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:8px">
                                    <div>
                                        <div style="font-size:12px;font-weight:600;color:#dc2626;margin-bottom:8px;text-transform:uppercase;letter-spacing:0.5px">Before</div>
                                        <pre style="background:#fef2f2;border:1px solid #fecaca;padding:12px;border-radius:8px;overflow:auto;font-size:13px;color:#991b1b">{{ json_encode($redactedMetadata['before'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                    <div>
                                        <div style="font-size:12px;font-weight:600;color:#059669;margin-bottom:8px;text-transform:uppercase;letter-spacing:0.5px">After</div>
                                        <pre style="background:#f0fdf4;border:1px solid #bbf7d0;padding:12px;border-radius:8px;overflow:auto;font-size:13px;color:#166534">{{ json_encode($redactedMetadata['after'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </div>
                                </div>
                            @else
                                <pre style="background:#f5f5f5;padding:12px;border-radius:8px;overflow:auto;font-size:13px">{{ json_encode($redactedMetadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            @endif
                        </td>
                    </tr>
                @endif
                <tr>
                    <th>Event ID</th>
                    <td>#{{ $auditLog->id }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
@endsection
