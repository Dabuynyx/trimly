@extends('platform.layouts.app')

@section('title', 'Backups & Recovery')
@section('heading', 'Backups & Recovery')
@section('eyebrow', 'SYSTEM')

@php
    $statusGradients = [
        'HEALTHY' => 'linear-gradient(135deg, #10b981, #059669)',
        'WARNING' => 'linear-gradient(135deg, #f59e0b, #d97706)',
        'CRITICAL' => 'linear-gradient(135deg, #ef4444, #dc2626)',
    ];

    $statusBadges = [
        'HEALTHY' => 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;',
        'WARNING' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;',
        'CRITICAL' => 'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;',
    ];

    $statusDots = [
        'HEALTHY' => '#10b981',
        'WARNING' => '#f59e0b',
        'CRITICAL' => '#ef4444',
    ];

    $settings = $health['schedule_settings'];
@endphp

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Top Action Toolbar --}}
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
        <div>
            <p style="margin: 0; font-size: 14px; color: #6b7280;">
                Comprehensive database snapshot archives, scheduled automated backups, retention controls, and safeguarded point-in-time recovery.
            </p>
        </div>

        <div style="display: flex; align-items: center; gap: 12px;">
            <button type="button" onclick="openModal('settings-modal')" class="secondary-button" style="display: inline-flex; align-items: center; gap: 8px; min-height: 38px; padding: 0 16px; font-size: 13px; font-weight: 600; border: 1px solid #d1d5db; border-radius: 8px; background: #ffffff; color: #374151; cursor: pointer; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <span>⚙</span> Retention & Schedule
            </button>

            <form method="POST" action="{{ route('platform.backups.store') }}" style="margin: 0;" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').innerText = 'Creating Backup...';">
                @csrf
                <button type="submit" class="primary-button" style="display: inline-flex; align-items: center; gap: 8px; min-height: 38px; padding: 0 18px; font-size: 13px; font-weight: 600; border: none; border-radius: 8px; background: var(--primary, #5b4bff); color: #ffffff; cursor: pointer; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    <span>+</span> Create Backup Now
                </button>
            </form>
        </div>
    </div>

    {{-- Operational Status Banner --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 20px 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="display: flex; align-items: center; gap: 16px;">
            <div style="width: 44px; height: 44px; border-radius: 10px; background: {{ $statusGradients[$health['status']] ?? $statusGradients['HEALTHY'] }}; display: grid; place-items: center; color: #ffffff; font-size: 20px; font-weight: bold; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                💾
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <h3 style="margin: 0; font-size: 17px; font-weight: 700; color: #111827;">System Backup Status</h3>
                    <span style="font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px; text-transform: uppercase; {{ $statusBadges[$health['status']] ?? $statusBadges['HEALTHY'] }}">
                        {{ $health['status'] }}
                    </span>
                </div>
                <p style="margin: 4px 0 0 0; font-size: 13px; color: #4b5563;">
                    {{ $health['status_message'] }}
                </p>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 28px;">
            <div>
                <div style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #9ca3af; letter-spacing: 0.5px;">Last Backup</div>
                <div style="font-size: 13px; font-weight: 600; color: #1f2937; margin-top: 2px;">
                    @if ($health['latest_completed'])
                        {{ $health['latest_completed']->created_at->format('M d, Y H:i:s') }}
                        <span style="font-size: 11px; color: #6b7280; font-weight: normal;">({{ $health['latest_completed']->created_at->diffForHumans() }})</span>
                    @else
                        <span style="color: #9ca3af;">Never</span>
                    @endif
                </div>
            </div>

            <div style="border-left: 1px solid #f3f4f6; padding-left: 28px;">
                <div style="font-size: 11px; font-weight: 600; text-transform: uppercase; color: #9ca3af; letter-spacing: 0.5px;">Next Scheduled</div>
                <div style="font-size: 13px; font-weight: 600; color: #1f2937; margin-top: 2px;">
                    {{ $health['next_scheduled_run'] ?? 'Disabled' }}
                </div>
            </div>
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px;">
        {{-- Card 1: Total Backups --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px;">Total Archives</span>
                <span style="font-size: 16px;">📦</span>
            </div>
            <div style="font-size: 26px; font-weight: 800; color: #111827; margin-top: 8px;">
                {{ $health['total_backups'] }}
            </div>
            <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                Retained max: <strong>{{ $settings['max_count'] }}</strong> items
            </div>
        </div>

        {{-- Card 2: Disk Storage Used --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px;">Storage Consumed</span>
                <span style="font-size: 16px;">💽</span>
            </div>
            <div style="font-size: 26px; font-weight: 800; color: #111827; margin-top: 8px;">
                {{ $health['total_size_formatted'] }}
            </div>
            <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                Disk: <strong>local (private)</strong> &bull; GZIP compressed
            </div>
        </div>

        {{-- Card 3: Schedule Mode --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px;">Automation Cadence</span>
                <span style="font-size: 16px;">⏱</span>
            </div>
            <div style="font-size: 26px; font-weight: 800; color: #111827; margin-top: 8px; text-transform: capitalize;">
                {{ $settings['frequency'] }}
            </div>
            <div style="font-size: 12px; color: #6b7280; margin-top: 4px;">
                @if ($settings['frequency'] !== 'disabled')
                    Runs at <strong>{{ $settings['schedule_time'] }}</strong> ({{ $settings['retention_days'] }}d retention)
                @else
                    Scheduled execution paused
                @endif
            </div>
        </div>

        {{-- Card 4: Last Restore Event --}}
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <span style="font-size: 12px; font-weight: 600; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px;">Last Restore</span>
                <span style="font-size: 16px;">🔄</span>
            </div>
            <div style="font-size: 20px; font-weight: 800; color: #111827; margin-top: 10px;">
                @if ($health['latest_restored'])
                    {{ $health['latest_restored']->last_restored_at->format('M d, Y') }}
                @else
                    <span style="color: #6b7280; font-size: 18px; font-weight: 600;">No Restores Recorded</span>
                @endif
            </div>
            <div style="font-size: 12px; color: #6b7280; margin-top: 6px;">
                @if ($health['latest_restored'])
                    Archive #{{ $health['latest_restored']->id }} ({{ $health['latest_restored']->last_restored_at->diffForHumans() }})
                @else
                    Pre-restore snapshots enabled
                @endif
            </div>
        </div>
    </div>

    {{-- Main Backups History Table --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #111827;">Backup Archives History</h3>
                <p style="margin: 2px 0 0 0; font-size: 13px; color: #6b7280;">Download, inspect cryptographic signatures, or initiate safeguarded point-in-time recovery.</p>
            </div>
            <div>
                <span style="font-size: 12px; font-weight: 600; color: #6b7280; background: #f9fafb; padding: 4px 10px; border-radius: 6px; border: 1px solid #e5e7eb;">
                    Showing {{ $backups->total() }} total archives
                </span>
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
                <thead>
                    <tr style="background: #f9fafb; border-bottom: 1px solid #e5e7eb; color: #4b5563; font-weight: 600;">
                        <th style="padding: 12px 20px;">Archive File</th>
                        <th style="padding: 12px 16px;">Type</th>
                        <th style="padding: 12px 16px;">Driver</th>
                        <th style="padding: 12px 16px;">Size</th>
                        <th style="padding: 12px 16px;">SHA-256 Checksum</th>
                        <th style="padding: 12px 16px;">Status</th>
                        <th style="padding: 12px 16px;">Created At</th>
                        <th style="padding: 12px 20px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody style="divide-y: divide-gray-100;">
                    @forelse ($backups as $backup)
                        <tr style="border-bottom: 1px solid #f3f4f6; transition: background 0.15s ease;" onmouseover="this.style.background='#fdfdfe'" onmouseout="this.style.background='transparent'">
                            {{-- Archive File --}}
                            <td style="padding: 14px 20px;">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <span style="color: #6b7280; font-size: 15px;">💾</span>
                                    <div>
                                        <div style="font-weight: 600; color: #111827; font-family: ui-monospace, monospace; font-size: 12.5px;">
                                            {{ $backup->filename }}
                                        </div>
                                        @if (! empty($backup->metadata['notes']))
                                            <div style="font-size: 11px; color: #6b7280; margin-top: 2px;">
                                                {{ $backup->metadata['notes'] }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- Type --}}
                            <td style="padding: 14px 16px;">
                                @if ($backup->type === 'safety_snapshot')
                                    <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
                                        🛡 Pre-Restore Safety
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #f3f4f6; color: #374151; border: 1px solid #e5e7eb;">
                                        📦 Database Dump
                                    </span>
                                @endif
                            </td>

                            {{-- Driver --}}
                            <td style="padding: 14px 16px;">
                                <span style="font-family: ui-monospace, monospace; font-size: 12px; font-weight: 600; color: #4b5563; text-transform: uppercase;">
                                    {{ $backup->driver }}
                                </span>
                            </td>

                            {{-- Size --}}
                            <td style="padding: 14px 16px; font-weight: 600; color: #111827;">
                                {{ $backup->formattedSize() }}
                            </td>

                            {{-- Checksum --}}
                            <td style="padding: 14px 16px;">
                                @if ($backup->checksum_sha256)
                                    <span title="{{ $backup->checksum_sha256 }}" style="font-family: ui-monospace, monospace; font-size: 11px; color: #6b7280; background: #f9fafb; padding: 2px 6px; border-radius: 4px; border: 1px solid #e5e7eb; cursor: pointer;" onclick="navigator.clipboard.writeText('{{ $backup->checksum_sha256 }}'); alert('SHA-256 Checksum copied to clipboard!');">
                                        {{ substr($backup->checksum_sha256, 0, 8) }}...{{ substr($backup->checksum_sha256, -6) }}
                                    </span>
                                @else
                                    <span style="color: #9ca3af; font-size: 11px;">N/A</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td style="padding: 14px 16px;">
                                @if ($backup->last_restored_at)
                                    <span style="font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0;" title="Restored at {{ $backup->last_restored_at->toDateTimeString() }}">
                                        ✓ Restored
                                    </span>
                                @elseif ($backup->status === 'completed')
                                    <span style="font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                                        Ready
                                    </span>
                                @elseif ($backup->status === 'failed')
                                    <span style="font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                                        Failed
                                    </span>
                                @else
                                    <span style="font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #fefce8; color: #854d0e; border: 1px solid #fef08a;">
                                        {{ ucfirst($backup->status) }}
                                    </span>
                                @endif
                            </td>

                            {{-- Created At --}}
                            <td style="padding: 14px 16px; color: #4b5563;">
                                <div>{{ $backup->created_at->format('M d, Y H:i') }}</div>
                                <div style="font-size: 11px; color: #9ca3af;">{{ $backup->createdBy?->name ?? 'System Scheduler' }}</div>
                            </td>

                            {{-- Actions --}}
                            <td style="padding: 14px 20px; text-align: right; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 8px;">
                                    {{-- Download --}}
                                    <a href="{{ route('platform.backups.download', $backup) }}" class="secondary-button" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; font-size: 12px; font-weight: 600; border: 1px solid #d1d5db; border-radius: 6px; background: #ffffff; color: #374151; text-decoration: none;" title="Download Backup Archive">
                                        <span>⬇</span> Download
                                    </a>

                                    {{-- Restore Trigger --}}
                                    <button type="button" onclick="openRestoreModal({{ $backup->id }}, '{{ addslashes($backup->filename) }}', '{{ $backup->checksum_sha256 }}', '{{ $backup->formattedSize() }}')" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; font-size: 12px; font-weight: 600; border: 1px solid #fca5a5; border-radius: 6px; background: #fff5f5; color: #dc2626; cursor: pointer;" title="Safely restore database from this archive">
                                        <span>🔄</span> Restore
                                    </button>

                                    {{-- Delete Trigger --}}
                                    <button type="button" onclick="openDeleteModal({{ $backup->id }}, '{{ addslashes($backup->filename) }}')" style="display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 1px solid #e5e7eb; border-radius: 6px; background: #ffffff; color: #9ca3af; cursor: pointer;" title="Delete Backup Archive" onmouseover="this.style.color='#dc2626'; this.style.borderColor='#fca5a5';" onmouseout="this.style.color='#9ca3af'; this.style.borderColor='#e5e7eb';">
                                        <span>🗑</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding: 48px 24px; text-align: center; color: #6b7280;">
                                <div style="font-size: 32px; margin-bottom: 8px;">📭</div>
                                <div style="font-size: 15px; font-weight: 700; color: #111827;">No backup archives available</div>
                                <p style="margin: 6px 0 16px 0; font-size: 13px;">Generate your first database backup now or configure the automated schedule.</p>
                                <form method="POST" action="{{ route('platform.backups.store') }}" style="display: inline-block;">
                                    @csrf
                                    <button type="submit" class="primary-button" style="padding: 8px 18px; font-size: 13px; font-weight: 600; border: none; border-radius: 8px; background: var(--primary, #5b4bff); color: #ffffff; cursor: pointer;">
                                        Create Initial Backup Now
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($backups->hasPages())
            <div style="padding: 14px 24px; border-top: 1px solid #f3f4f6;">
                {{ $backups->links() }}
            </div>
        @endif
    </div>

    {{-- Recent Backup Audit Activity --}}
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); overflow: hidden;">
        <div style="padding: 16px 24px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h3 style="margin: 0; font-size: 15px; font-weight: 700; color: #111827;">Audit Activity Stream &bull; Backups & Recovery</h3>
                <p style="margin: 2px 0 0 0; font-size: 12px; color: #6b7280;">Immutable log of all backup creations, downloads, deletions, settings adjustments, and recovery attempts.</p>
            </div>
            <a href="{{ route('platform.audit.index', ['category' => 'platform_administration']) }}" style="font-size: 12px; font-weight: 600; color: var(--primary, #5b4bff); text-decoration: none;">
                View All Audit Logs &rarr;
            </a>
        </div>

        <div style="divide-y: divide-gray-100;">
            @forelse ($recentAudits as $log)
                <div style="padding: 14px 24px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #f9fafb;">
                    <div style="display: flex; align-items: center; gap: 14px;">
                        <span style="font-size: 14px; width: 28px; height: 28px; border-radius: 50%; background: #f3f4f6; display: grid; place-items: center;">
                            @if (str_contains($log->event, 'restor')) 🔄
                            @elseif (str_contains($log->event, 'download')) ⬇
                            @elseif (str_contains($log->event, 'delet')) 🗑
                            @else 💾
                            @endif
                        </span>
                        <div>
                            <div style="font-size: 13px; font-weight: 600; color: #111827;">
                                {{ ucwords(str_replace('_', ' ', $log->event)) }}
                            </div>
                            <div style="font-size: 11px; color: #6b7280; margin-top: 2px;">
                                By <strong>{{ $log->user?->name ?? 'System' }}</strong> &bull; IP: {{ $log->ip_address ?? '127.0.0.1' }}
                                @if (! empty($log->metadata['filename']))
                                    &bull; File: <span style="font-family: ui-monospace, monospace;">{{ $log->metadata['filename'] }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div style="text-align: right;">
                        <span style="font-size: 10.5px; font-weight: 700; text-transform: uppercase; padding: 2px 8px; border-radius: 999px;
                            @if ($log->severity === 'critical') background: #fee2e2; color: #991b1b;
                            @elseif ($log->severity === 'warning') background: #fef3c7; color: #92400e;
                            @else background: #f3f4f6; color: #4b5563;
                            @endif
                        ">
                            {{ $log->severity }}
                        </span>
                        <div style="font-size: 11px; color: #9ca3af; margin-top: 4px;">
                            {{ $log->created_at->diffForHumans() }}
                        </div>
                    </div>
                </div>
            @empty
                <div style="padding: 24px; text-align: center; color: #9ca3af; font-size: 13px;">
                    No recent backup events logged in audit repository.
                </div>
            @endforelse
        </div>
    </div>

</div>

{{-- MODAL: Restore from Backup with Strong Safeguards --}}
<div id="restore-modal" style="display: none; position: fixed; inset: 0; background: rgba(17, 24, 39, 0.7); backdrop-filter: blur(3px); z-index: 9999; place-items: center; padding: 20px;">
    <div style="background: #ffffff; border-radius: 14px; max-width: 540px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden; border: 1px solid #fee2e2;">
        {{-- Header --}}
        <div style="background: #fef2f2; border-bottom: 1px solid #fecaca; padding: 18px 24px; display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 20px;">⚠️</span>
                <h3 style="margin: 0; font-size: 16px; font-weight: 750; color: #991b1b;">Confirm Database Restoration</h3>
            </div>
            <button type="button" onclick="closeModal('restore-modal')" style="background: transparent; border: none; font-size: 22px; cursor: pointer; color: #991b1b; line-height: 1;">&times;</button>
        </div>

        {{-- Body --}}
        <form id="restore-form" method="POST" action="" style="padding: 24px; margin: 0;">
            @csrf

            <div style="background: #fff5f5; border: 1px solid #fed7d7; border-radius: 8px; padding: 14px; margin-bottom: 20px; font-size: 12.5px; color: #742a2a; line-height: 1.5;">
                <p style="margin: 0 0 6px 0; font-weight: 700;">Critical Operation & Safeguards:</p>
                <ul style="margin: 0; padding-left: 18px;">
                    <li>This operation will replace active database contents with data from the selected archive.</li>
                    <li><strong>Automatic Pre-Restore Snapshot:</strong> A safety backup of the current database state will be generated automatically before restoring.</li>
                    <li>During restore, the platform will temporarily enter maintenance mode to avoid transaction conflicts.</li>
                </ul>
            </div>

            <div style="margin-bottom: 16px;">
                <div style="font-size: 12px; font-weight: 600; color: #4b5563; margin-bottom: 4px;">Target Backup Archive:</div>
                <div id="restore-modal-filename" style="font-family: ui-monospace, monospace; font-size: 12.5px; font-weight: 700; color: #111827; background: #f9fafb; padding: 8px 12px; border-radius: 6px; border: 1px solid #e5e7eb;"></div>
            </div>

            <div style="margin-bottom: 18px;">
                <label for="restore-password" style="display: block; font-size: 12.5px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                    1. Re-enter Your ROOT Password <span style="color: #dc2626;">*</span>
                </label>
                <input type="password" id="restore-password" name="current_password" required placeholder="Enter your current password" style="width: 100%; box-sizing: border-box; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
            </div>

            <div style="margin-bottom: 24px;">
                <label for="restore-confirmation-phrase" style="display: block; font-size: 12.5px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                    2. Type <code style="background: #f3f4f6; color: #dc2626; padding: 2px 6px; border-radius: 4px; font-weight: 800;">RESTORE-DATABASE</code> to Confirm <span style="color: #dc2626;">*</span>
                </label>
                <input type="text" id="restore-confirmation-phrase" name="confirmation_phrase" required placeholder="RESTORE-DATABASE" autocomplete="off" style="width: 100%; box-sizing: border-box; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; font-family: ui-monospace, monospace;">
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
                <button type="button" onclick="closeModal('restore-modal')" class="secondary-button" style="padding: 8px 16px; font-size: 13px; font-weight: 600; border: 1px solid #d1d5db; border-radius: 8px; background: #ffffff; color: #374151; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" id="restore-submit-btn" style="padding: 8px 20px; font-size: 13px; font-weight: 700; border: none; border-radius: 8px; background: #dc2626; color: #ffffff; cursor: pointer; box-shadow: 0 1px 3px rgba(220,38,38,0.3);">
                    I understand the risks, restore now
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Delete Backup Confirmation --}}
<div id="delete-modal" style="display: none; position: fixed; inset: 0; background: rgba(17, 24, 39, 0.6); backdrop-filter: blur(2px); z-index: 9999; place-items: center; padding: 20px;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 440px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden; border: 1px solid #e5e7eb;">
        <div style="padding: 20px 24px; border-bottom: 1px solid #f3f4f6;">
            <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #111827;">Delete Backup Archive</h3>
            <p style="margin: 4px 0 0 0; font-size: 13px; color: #6b7280;">Are you sure you want to permanently delete this backup?</p>
        </div>

        <form id="delete-form" method="POST" action="" style="padding: 20px 24px; margin: 0;">
            @csrf
            @method('DELETE')

            <div style="margin-bottom: 20px; background: #f9fafb; padding: 10px 14px; border-radius: 6px; border: 1px solid #e5e7eb; font-family: ui-monospace, monospace; font-size: 12px; color: #374151;" id="delete-modal-filename"></div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
                <button type="button" onclick="closeModal('delete-modal')" class="secondary-button" style="padding: 8px 16px; font-size: 13px; font-weight: 600; border: 1px solid #d1d5db; border-radius: 8px; background: #ffffff; color: #374151; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" style="padding: 8px 18px; font-size: 13px; font-weight: 600; border: none; border-radius: 8px; background: #dc2626; color: #ffffff; cursor: pointer;">
                    Delete Permanently
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Schedule & Retention Settings --}}
<div id="settings-modal" style="display: none; position: fixed; inset: 0; background: rgba(17, 24, 39, 0.6); backdrop-filter: blur(2px); z-index: 9999; place-items: center; padding: 20px;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 500px; width: 100%; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); overflow: hidden; border: 1px solid #e5e7eb;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f3f4f6; display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #111827;">Retention & Automation Settings</h3>
                <p style="margin: 2px 0 0 0; font-size: 12.5px; color: #6b7280;">Manage automated backup schedule and pruning thresholds.</p>
            </div>
            <button type="button" onclick="closeModal('settings-modal')" style="background: transparent; border: none; font-size: 22px; cursor: pointer; color: #6b7280; line-height: 1;">&times;</button>
        </div>

        <form method="POST" action="{{ route('platform.backups.settings') }}" style="padding: 24px; margin: 0;">
            @csrf

            <div style="margin-bottom: 16px;">
                <label for="setting-frequency" style="display: block; font-size: 12.5px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                    Automation Cadence
                </label>
                <select id="setting-frequency" name="frequency" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; background: #ffffff;">
                    <option value="daily" {{ $settings['frequency'] === 'daily' ? 'selected' : '' }}>Daily automated backup</option>
                    <option value="weekly" {{ $settings['frequency'] === 'weekly' ? 'selected' : '' }}>Weekly automated backup (Sundays)</option>
                    <option value="disabled" {{ $settings['frequency'] === 'disabled' ? 'selected' : '' }}>Disabled (manual only)</option>
                </select>
            </div>

            <div style="margin-bottom: 16px;">
                <label for="setting-time" style="display: block; font-size: 12.5px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                    Scheduled Execution Time (UTC)
                </label>
                <input type="text" id="setting-time" name="schedule_time" value="{{ $settings['schedule_time'] }}" pattern="^(?:[01]\d|2[0-3]):[0-5]\d$" required placeholder="02:00" style="width: 100%; box-sizing: border-box; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; font-family: ui-monospace, monospace;">
                <span style="font-size: 11px; color: #6b7280; margin-top: 3px; display: block;">24-hour format HH:MM (e.g. 02:00)</span>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px;">
                <div>
                    <label for="setting-retention" style="display: block; font-size: 12.5px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                        Retention Limit (Days)
                    </label>
                    <input type="number" id="setting-retention" name="retention_days" value="{{ $settings['retention_days'] }}" min="1" max="365" required style="width: 100%; box-sizing: border-box; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
                </div>

                <div>
                    <label for="setting-max-count" style="display: block; font-size: 12.5px; font-weight: 700; color: #374151; margin-bottom: 6px;">
                        Max Stored Archives
                    </label>
                    <input type="number" id="setting-max-count" name="max_count" value="{{ $settings['max_count'] }}" min="1" max="100" required style="width: 100%; box-sizing: border-box; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px;">
                </div>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13px; color: #374151;">
                    <input type="checkbox" name="auto_prune" value="1" {{ $settings['auto_prune'] ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: var(--primary, #5b4bff);">
                    <span>Automatically prune archives when retention limit is reached</span>
                </label>
            </div>

            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 12px;">
                <button type="button" onclick="closeModal('settings-modal')" class="secondary-button" style="padding: 8px 16px; font-size: 13px; font-weight: 600; border: 1px solid #d1d5db; border-radius: 8px; background: #ffffff; color: #374151; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" class="primary-button" style="padding: 8px 18px; font-size: 13px; font-weight: 600; border: none; border-radius: 8px; background: var(--primary, #5b4bff); color: #ffffff; cursor: pointer;">
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.style.display = 'grid';
        }
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.style.display = 'none';
        }
    }

    function openRestoreModal(id, filename, checksum, size) {
        const form = document.getElementById('restore-form');
        form.action = `/trimly-root/backups/${id}/restore`;
        document.getElementById('restore-modal-filename').textContent = `${filename} (${size})`;
        document.getElementById('restore-password').value = '';
        document.getElementById('restore-confirmation-phrase').value = '';
        openModal('restore-modal');
    }

    function openDeleteModal(id, filename) {
        const form = document.getElementById('delete-form');
        form.action = `/trimly-root/backups/${id}`;
        document.getElementById('delete-modal-filename').textContent = filename;
        openModal('delete-modal');
    }

    // Dismiss modals when clicking on background backdrop
    window.addEventListener('click', function(e) {
        ['restore-modal', 'delete-modal', 'settings-modal'].forEach(function(modalId) {
            const el = document.getElementById(modalId);
            if (el && e.target === el) {
                closeModal(modalId);
            }
        });
    });
</script>
@endsection
