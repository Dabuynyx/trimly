@extends('platform.layouts.app')

@section('title', 'Maintenance Control Center')
@section('eyebrow', 'SYSTEM OPERATIONS')
@section('heading', 'Maintenance Control Center')

@section('content')
@php
    $serverTimeIso = \Carbon\Carbon::now()->toIso8601String();
    $activeStartedAtIso = ($isActive && $activeDetails['started_at']) ? $activeDetails['started_at']->toIso8601String() : null;
    $activeScheduledEndIso = ($isActive && $activeDetails['scheduled_end']) ? $activeDetails['scheduled_end']->toIso8601String() : null;
    $schedStartIso = ($isScheduled && $scheduledDetails && $scheduledDetails['scheduled_start']) ? $scheduledDetails['scheduled_start']->toIso8601String() : null;
    $schedEndIso = ($isScheduled && $scheduledDetails && $scheduledDetails['scheduled_end']) ? $scheduledDetails['scheduled_end']->toIso8601String() : null;
@endphp

<div class="maintenance-module" style="display:flex;flex-direction:column;gap:24px;position:relative;">

    {{-- Top Action & Status Banner --}}
    <div id="maintenance-banner" class="client-header-banner" style="background:#ffffff;border:1px solid #e7e8ef;border-radius:14px;padding:22px 28px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
        <div class="client-header-title-area">
            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <h1 style="margin:0;font-size:20px;font-weight:800;color:#171a2b;letter-spacing:-0.4px;">
                    Platform Maintenance Mode
                </h1>
                <span id="banner-badge">
                    @if ($isActive)
                        <span class="status-badge suspended"><span></span> Maintenance Mode Active</span>
                    @elseif ($isScheduled)
                        <span class="status-badge suspended" style="background:#ede9fe;color:#5b21b6;border-color:#c4b5fd;"><span></span> Scheduled Pending</span>
                    @else
                        <span class="status-badge active"><span></span> All Systems Operational</span>
                    @endif
                </span>
                <span id="live-indicator" style="display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;color:#10b981;background:#ecfdf5;border:1px solid #a7f3d0;padding:2px 8px;border-radius:20px;">
                    <span style="width:6px;height:6px;border-radius:50%;background:#10b981;box-shadow:0 0 0 2px rgba(16,185,129,0.2);"></span>
                    Live Sync
                </span>
            </div>
            <p id="banner-subtitle" style="margin:4px 0 0;font-size:13px;color:#73778a;" data-original-start="{{ ($isScheduled && $scheduledDetails) ? $scheduledDetails['scheduled_start']->format('M j, H:i T') : '' }}">
                @if ($isActive)
                    Tenant workspace traffic is currently blocked with HTTP 503. ROOT administrative access remains fully online.
                @elseif ($isScheduled && $scheduledDetails)
                    Maintenance is scheduled to begin on <strong>{{ $scheduledDetails['scheduled_start']->format('M j, Y H:i T') }}</strong> (in {{ $scheduledDetails['time_until_start'] }}). Workspaces remain accessible until the scheduled start.
                @else
                    Normal operations active. All tenant workspaces, client portals, and staff systems are running.
                @endif
            </p>
        </div>

        <div id="banner-actions" class="client-header-actions" style="display:flex;align-items:center;gap:10px;">
            {{-- When Operational: Primary is IMMEDIATE Emergency Enable, Secondary is Schedule for Later --}}
            <div id="action-operational" style="display:{{ (!$isActive && !$isScheduled) ? 'flex' : 'none' }};align-items:center;gap:10px;">
                <form id="form-quick-enable" method="POST" action="{{ route('platform.maintenance.enable') }}" style="margin:0;">
                    @csrf
                    <input type="hidden" name="schedule_mode" value="immediate">
                    <input type="hidden" name="reason" value="Emergency Maintenance">
                    <button type="submit" class="primary-button" style="background:#dc2626;box-shadow:0 4px 14px rgba(220,38,38,0.25);" onclick="return confirm('EMERGENCY CONFIRMATION: Activate maintenance mode immediately? All client workspace traffic will be blocked with HTTP 503.');">
                        Enable Maintenance
                    </button>
                </form>
                <button type="button" id="btn-banner-schedule" class="secondary-button" onclick="switchToTab('schedule')" style="font-weight:600;">
                    Schedule Maintenance
                </button>
            </div>

            {{-- When Active: Primary is Disable Maintenance --}}
            <div id="action-active" style="display:{{ $isActive ? 'flex' : 'none' }};align-items:center;gap:10px;">
                <form id="form-disable" method="POST" action="{{ route('platform.maintenance.disable') }}" style="margin:0;" onsubmit="return confirm('CONFIRMATION: Are you sure you want to disable maintenance mode and reopen access to all client workspaces?');">
                    @csrf
                    <button type="submit" class="primary-button" style="background:#16a34a;box-shadow:0 4px 14px rgba(22,163,74,0.25);">
                        Disable Maintenance
                    </button>
                </form>
            </div>

            {{-- When Scheduled: Actions are Cancel Schedule and Activate Immediately --}}
            <div id="action-scheduled" style="display:{{ (!$isActive && $isScheduled) ? 'flex' : 'none' }};align-items:center;gap:10px;">
                <form id="form-cancel" method="POST" action="{{ route('platform.maintenance.cancel') }}" style="margin:0;" onsubmit="return confirm('CONFIRMATION: Are you sure you want to cancel the pending scheduled maintenance window?');">
                    @csrf
                    <button type="submit" class="secondary-button" style="color:#dc2626;border-color:#fca5a5;">
                        Cancel Schedule
                    </button>
                </form>
                <form id="form-activate-scheduled" method="POST" action="{{ route('platform.maintenance.enable') }}" style="margin:0;" onsubmit="return confirm('CONFIRMATION: Activate maintenance mode immediately instead of waiting for scheduled time? All client workspaces will be blocked immediately.');">
                    @csrf
                    <input type="hidden" name="schedule_mode" value="immediate">
                    <input type="hidden" id="banner-activate-reason" name="reason" value="{{ $scheduledDetails['reason'] ?? 'Scheduled Maintenance' }}">
                    <input type="hidden" id="banner-activate-desc" name="description" value="{{ $scheduledDetails['description'] ?? '' }}">
                    @if ($scheduledDetails && $scheduledDetails['scheduled_end'])
                        <input type="hidden" name="window_end" value="{{ $scheduledDetails['scheduled_end']->toDateTimeString() }}">
                        <input type="hidden" name="auto_end" value="{{ $scheduledDetails['auto_end'] ? '1' : '0' }}">
                    @endif
                    <button type="submit" class="primary-button" style="background:#dc2626;">
                        Activate Now
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Operational Summary Metrics --}}
    <div class="stats-grid">
        {{-- Stat Card 1: Platform State --}}
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Platform State</span>
                <span id="metric-state-icon" class="stat-icon {{ $isActive ? 'orange' : ($isScheduled ? 'purple' : 'green') }}">
                    {{ $isActive ? '◷' : ($isScheduled ? '⏱' : '▣') }}
                </span>
            </div>
            <div id="metric-state-value" class="stat-value" style="font-size:22px;color:{{ $isActive ? '#d97706' : ($isScheduled ? '#6d28d9' : '#16a34a') }};">
                @if ($isActive)
                    Maintenance On
                @elseif ($isScheduled)
                    Scheduled
                @else
                    Operational
                @endif
            </div>
            <div id="metric-state-foot" class="stat-foot">
                @if ($isActive)
                    Workspaces blocked (503)
                @elseif ($isScheduled)
                    Workspaces online until start
                @else
                    All workspaces online
                @endif
            </div>
        </div>

        {{-- Stat Card 2: Reason --}}
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Operational Reason</span>
                <span class="stat-icon purple">⚙</span>
            </div>
            <div id="metric-reason-value" class="stat-value" style="font-size:18px;letter-spacing:-0.5px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $isActive ? $activeDetails['reason'] : ($isScheduled ? $scheduledDetails['reason'] : ($lastCompleted['reason'] ?? 'None recorded')) }}">
                @if ($isActive)
                    {{ $activeDetails['reason'] }}
                @elseif ($isScheduled)
                    {{ $scheduledDetails['reason'] }}
                @else
                    {{ $lastCompleted['reason'] ?? 'None recorded' }}
                @endif
            </div>
            <div id="metric-reason-foot" class="stat-foot">
                @if ($isActive)
                    Source: {{ ucfirst(str_replace('_', ' ', $activeDetails['source'])) }}
                @elseif ($isScheduled)
                    Scheduled by {{ $scheduledDetails['scheduled_by_name'] }}
                @else
                    Last completed period
                @endif
            </div>
        </div>

        {{-- Stat Card 3: Timing (Live Elapsed or Countdown) --}}
        <div class="stat-card">
            <div class="stat-top">
                <span id="metric-timing-label" class="stat-label">
                    {{ $isActive ? 'Elapsed Active Time' : ($isScheduled ? 'Time Until Activation' : 'Last Session Duration') }}
                </span>
                <span class="stat-icon blue">⏱</span>
            </div>
            <div id="metric-timing-value" class="stat-value" style="font-size:22px;font-variant-numeric:tabular-nums;">
                @if ($isActive)
                    {{ $activeDetails['elapsed_human'] ?? 'Just started' }}
                @elseif ($isScheduled)
                    {{ $scheduledDetails['time_until_start'] }}
                @else
                    {{ $lastCompleted['duration_human'] ?? '—' }}
                @endif
            </div>
            <div id="metric-timing-foot" class="stat-foot">
                @if ($isActive && $activeDetails['started_at'])
                    Started {{ $activeDetails['started_at']->format('H:i T') }}
                @elseif ($isScheduled)
                    Starts {{ $scheduledDetails['scheduled_start']->format('M j, H:i T') }}
                @elseif ($lastCompleted && $lastCompleted['ended_at'])
                    Ended {{ $lastCompleted['ended_at']->diffForHumans() }}
                @else
                    No previous session
                @endif
            </div>
        </div>

        {{-- Stat Card 4: Termination Mode --}}
        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-label">Termination Mode</span>
                <span class="stat-icon {{ $isActive ? 'orange' : 'blue' }}">⚡</span>
            </div>
            <div id="metric-mode-value" class="stat-value" style="font-size:18px;letter-spacing:-0.5px;color:{{ $isActive ? $activeDetails['window_status']['color'] : '#171a2b' }};">
                @if ($isActive)
                    {{ $activeDetails['window_status']['label'] }}
                @elseif ($isScheduled)
                    {{ $scheduledDetails['auto_end'] ? 'Auto-Closing Window' : 'Manual Termination' }}
                @else
                    Standby
                @endif
            </div>
            <div id="metric-mode-foot" class="stat-foot" title="{{ $isActive ? $activeDetails['window_status']['message'] : ($isScheduled ? 'Scheduled target window' : 'Ready for maintenance dispatch') }}">
                @if ($isActive)
                    {{ $activeDetails['window_status']['message'] }}
                @elseif ($isScheduled && $scheduledDetails['scheduled_end'])
                    Ends {{ $scheduledDetails['scheduled_end']->format('M j, H:i T') }}
                @elseif ($isScheduled)
                    Open-ended until manually closed
                @else
                    No active timer
                @endif
            </div>
        </div>
    </div>

    {{-- Main 2-Column Grid --}}
    <div style="display:grid;grid-template-columns:1.3fr 1fr;gap:20px;align-items:start;">

        {{-- Left Column: Active Session, Scheduled Card, or Dispatch Workflows --}}
        <div style="display:flex;flex-direction:column;gap:20px;">

            {{-- 1. Active Maintenance Session Management Panel --}}
            <section id="section-active" class="details-card" style="display:{{ $isActive ? 'block' : 'none' }};">
                <div class="details-card-header">
                    <div>
                        <h2 class="details-card-title">Active Maintenance Session</h2>
                        <p style="margin:2px 0 0;font-size:12px;color:#8a8e9f;">
                            Live operational parameters for the in-progress maintenance window.
                        </p>
                    </div>
                    <span class="status-badge suspended"><span></span> In Progress</span>
                </div>

                <div class="details-grid cols-2" style="margin-bottom:20px;">
                    <div class="details-field">
                        <span class="details-label">Initiated By</span>
                        <span id="detail-active-started-by" class="details-value">{{ $activeDetails['started_by_name'] }}</span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Trigger Source</span>
                        <span id="detail-active-source" class="details-value">
                            {{ ucfirst(str_replace('_', ' ', $activeDetails['source'])) }}
                            <small style="color:#9ca3af;font-size:10px;font-family:monospace;">({{ $activeDetails['source'] }})</small>
                        </span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Started At</span>
                        <span id="detail-active-started-at" class="details-value">
                            {{ $activeDetails['started_at'] ? $activeDetails['started_at']->format('M j, Y H:i:s T') : '—' }}
                        </span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Elapsed Time</span>
                        <span id="detail-active-elapsed" class="details-value" style="font-variant-numeric:tabular-nums;">{{ $activeDetails['elapsed_human'] ?? 'Just started' }}</span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Scheduled End Time</span>
                        <span id="detail-active-scheduled-end" class="details-value">
                            {{ $activeDetails['scheduled_end'] ? $activeDetails['scheduled_end']->format('M j, Y H:i T') : 'Manual (No auto-end)' }}
                        </span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Auto-Close Behavior</span>
                        <span id="detail-active-auto-end" class="details-value">
                            @if ($activeDetails['auto_end'])
                                <span style="color:#16a34a;font-weight:700;">Enabled (Auto-disables at end time)</span>
                            @else
                                <span style="color:#6b7280;">Disabled (Manual close required)</span>
                            @endif
                        </span>
                    </div>

                    <div class="details-field full">
                        <span class="details-label">Reason</span>
                        <span id="detail-active-reason" class="details-value" style="color:var(--primary);font-weight:700;">
                            {{ $activeDetails['reason'] }}
                        </span>
                    </div>

                    <div id="detail-active-desc-wrap" class="details-field full" style="display:{{ $activeDetails['description'] ? 'flex' : 'none' }};">
                        <span class="details-label">Operational Notes</span>
                        <div id="detail-active-description" style="font-size:13px;color:#374151;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:12px 14px;line-height:1.5;">
                            {{ $activeDetails['description'] }}
                        </div>
                    </div>
                </div>

                {{-- Extend or Adjust End Time --}}
                <div style="padding-top:18px;border-top:1px solid #f2f3f7;">
                    <h3 style="margin:0 0 10px 0;font-size:14px;font-weight:700;color:#171a2b;">Extend / Update Target Window</h3>
                    <form id="form-extend" method="POST" action="{{ route('platform.maintenance.extend') }}" style="display:flex;flex-direction:column;gap:12px;">
                        @csrf
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;align-items:center;">
                            <div>
                                <label for="new_window_end" style="display:block;font-size:11px;font-weight:650;color:#6b7280;margin-bottom:4px;text-transform:uppercase;">
                                    New Target End Time <span style="color:#ef4444">*</span>
                                </label>
                                <input type="datetime-local" id="new_window_end" name="new_window_end" value="{{ $activeDetails['scheduled_end'] ? $activeDetails['scheduled_end']->format('Y-m-d\TH:i') : '' }}" required style="width:100%;height:38px;padding:0 10px;border:1px solid #e5e7eb;border-radius:8px;font-size:13px;">
                            </div>
                            <div style="padding-top:18px;">
                                <label style="display:inline-flex;align-items:center;gap:8px;font-size:12px;color:#374151;cursor:pointer;">
                                    <input type="checkbox" id="extend-auto-end" name="auto_end" value="1" {{ $activeDetails['auto_end'] ? 'checked' : '' }}>
                                    <span>Automatically restore access at target time</span>
                                </label>
                            </div>
                        </div>
                        <div style="display:flex;justify-content:flex-end;">
                            <button type="submit" class="secondary-button" style="font-weight:600;">
                                Update Window Schedule
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            {{-- 2. Pending Scheduled Maintenance Panel --}}
            <section id="section-scheduled" class="details-card" style="display:{{ (!$isActive && $isScheduled) ? 'block' : 'none' }};border-left:4px solid var(--primary,#5b4bff);">
                <div class="details-card-header">
                    <div>
                        <h2 class="details-card-title">Pending Scheduled Maintenance</h2>
                        <p style="margin:2px 0 0;font-size:12px;color:#8a8e9f;">
                            Scheduled to activate automatically when the start time is reached.
                        </p>
                    </div>
                    <span class="status-badge suspended" style="background:#ede9fe;color:#5b21b6;border-color:#c4b5fd;">
                        <span></span> Scheduled
                    </span>
                </div>

                <div class="details-grid cols-2" style="margin-bottom:20px;">
                    <div class="details-field">
                        <span class="details-label">Scheduled Start</span>
                        <span id="detail-sched-start" class="details-value" style="color:var(--primary);font-weight:700;">
                            {{ $scheduledDetails ? $scheduledDetails['scheduled_start']->format('M j, Y H:i:s T') : '—' }}
                        </span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Time Remaining Until Start</span>
                        <span id="detail-sched-countdown" class="details-value" style="font-variant-numeric:tabular-nums;">
                            {{ $scheduledDetails ? $scheduledDetails['time_until_start'] : '—' }}
                        </span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Scheduled End Time</span>
                        <span id="detail-sched-end" class="details-value">
                            {{ ($scheduledDetails && $scheduledDetails['scheduled_end']) ? $scheduledDetails['scheduled_end']->format('M j, Y H:i T') : 'Open-ended' }}
                        </span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Planned Window Duration</span>
                        <span id="detail-sched-duration" class="details-value">
                            {{ $scheduledDetails ? $scheduledDetails['duration_planned'] : 'Open-ended' }}
                        </span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Termination Mode</span>
                        <span id="detail-sched-mode" class="details-value">
                            @if ($scheduledDetails && $scheduledDetails['auto_end'])
                                <span style="color:#16a34a;font-weight:700;">Automatic (Closes at scheduled end)</span>
                            @else
                                <span style="color:#6b7280;">Manual (Until disabled by admin)</span>
                            @endif
                        </span>
                    </div>

                    <div class="details-field">
                        <span class="details-label">Scheduled By</span>
                        <span id="detail-sched-by" class="details-value">{{ $scheduledDetails ? $scheduledDetails['scheduled_by_name'] : '—' }}</span>
                    </div>

                    <div class="details-field full">
                        <span class="details-label">Reason</span>
                        <span id="detail-sched-reason" class="details-value" style="font-weight:700;">
                            {{ $scheduledDetails ? $scheduledDetails['reason'] : '—' }}
                        </span>
                    </div>

                    <div id="detail-sched-desc-wrap" class="details-field full" style="display:{{ ($scheduledDetails && $scheduledDetails['description']) ? 'flex' : 'none' }};">
                        <span class="details-label">Description / Notes</span>
                        <div id="detail-sched-description" style="font-size:13px;color:#374151;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:12px 14px;line-height:1.5;">
                            {{ $scheduledDetails ? $scheduledDetails['description'] : '' }}
                        </div>
                    </div>
                </div>

                <div style="display:flex;align-items:center;justify-content:space-between;padding-top:16px;border-top:1px solid #f2f3f7;">
                    <span style="font-size:12px;color:#6b7280;">
                        Workspaces are online. Automatic transition scheduled.
                    </span>
                    <div style="display:flex;gap:10px;">
                        <form id="form-cancel-card" method="POST" action="{{ route('platform.maintenance.cancel') }}" style="margin:0;" onsubmit="return confirm('Cancel this scheduled maintenance window?');">
                            @csrf
                            <button type="submit" class="secondary-button" style="color:#dc2626;border-color:#fca5a5;">
                                Cancel Schedule
                            </button>
                        </form>
                        <form id="form-activate-card" method="POST" action="{{ route('platform.maintenance.enable') }}" style="margin:0;" onsubmit="return confirm('Activate maintenance immediately now? Workspaces will be suspended right away.');">
                            @csrf
                            <input type="hidden" name="schedule_mode" value="immediate">
                            <input type="hidden" id="card-activate-reason" name="reason" value="{{ $scheduledDetails['reason'] ?? 'Scheduled Maintenance' }}">
                            <input type="hidden" id="card-activate-desc" name="description" value="{{ $scheduledDetails['description'] ?? '' }}">
                            @if ($scheduledDetails && $scheduledDetails['scheduled_end'])
                                <input type="hidden" name="window_end" value="{{ $scheduledDetails['scheduled_end']->toDateTimeString() }}">
                                <input type="hidden" name="auto_end" value="{{ $scheduledDetails['auto_end'] ? '1' : '0' }}">
                            @endif
                            <button type="submit" class="primary-button" style="background:#dc2626;">
                                Activate Now
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            {{-- 3. Maintenance Dispatch Workflows (When Operational) --}}
            <section id="section-dispatch" class="details-card" style="display:{{ (!$isActive && !$isScheduled) ? 'block' : 'none' }};">
                <div class="details-card-header" style="margin-bottom:14px;">
                    <div>
                        <h2 class="details-card-title">Schedule or Enable Maintenance</h2>
                        <p style="margin:2px 0 0;font-size:12px;color:#8a8e9f;">
                            Execute immediate emergency suspension or schedule a planned future window.
                        </p>
                    </div>
                </div>

                {{-- Clean Tab Selector between Emergency vs Scheduled Workflow --}}
                <div style="display:flex;border-bottom:1px solid #e5e7eb;margin-bottom:18px;gap:8px;">
                    <button type="button" id="tab-btn-immediate" onclick="switchToTab('immediate')" style="padding:8px 16px;font-size:13px;font-weight:700;border:none;background:transparent;color:#dc2626;border-bottom:2px solid #dc2626;cursor:pointer;display:flex;align-items:center;gap:6px;">
                        <span>⚡</span> Emergency Maintenance (Immediate)
                    </button>
                    <button type="button" id="tab-btn-schedule" onclick="switchToTab('schedule')" style="padding:8px 16px;font-size:13px;font-weight:600;border:none;background:transparent;color:#6b7280;border-bottom:2px solid transparent;cursor:pointer;display:flex;align-items:center;gap:6px;">
                        <span>⏱</span> Schedule for Later
                    </button>
                </div>

                {{-- Workflow Panel A: Emergency Maintenance (Immediate Activation) --}}
                <div id="tab-panel-immediate" style="display:block;">
                    <div style="padding:10px 14px;background:#fef2f2;border:1px solid #fee2e2;border-radius:8px;margin-bottom:16px;">
                        <span style="font-size:12px;color:#991b1b;font-weight:600;">
                            ⚠️ Emergency Action: Tenant workspace access will be suspended with HTTP 503 immediately upon confirmation. ROOT platform access remains fully active.
                        </span>
                    </div>

                    <form id="form-enable-immediate" method="POST" action="{{ route('platform.maintenance.enable') }}">
                        @csrf
                        <input type="hidden" name="schedule_mode" value="immediate">

                        <div style="display:flex;flex-direction:column;gap:14px;">
                            <div>
                                <label for="reason-immediate" style="display:block;font-size:12px;font-weight:650;color:#374151;margin-bottom:6px;">
                                    Reason for Maintenance <span style="color:#ef4444">*</span>
                                </label>
                                <select id="reason-immediate" name="reason" style="width:100%;height:42px;padding:0 12px;border:1px solid #e5e7eb;border-radius:8px;background:#ffffff;font-size:13px;color:#1f2937;" required>
                                    @foreach ($reasons as $key => $label)
                                        <option value="{{ $key }}" {{ old('reason') === $key ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:14px;align-items:end;">
                                <div>
                                    <label for="window_end_immediate" style="display:block;font-size:12px;font-weight:650;color:#374151;margin-bottom:6px;">
                                        Target Completion Time <span style="font-size:11px;font-weight:400;color:#9ca3af;">(Optional)</span>
                                    </label>
                                    <input type="datetime-local" id="window_end_immediate" name="window_end" value="{{ old('window_end') }}" style="width:100%;height:42px;padding:0 12px;border:1px solid #e5e7eb;border-radius:8px;background:#ffffff;font-size:13px;color:#1f2937;">
                                </div>

                                <div style="padding-bottom:10px;">
                                    <label style="display:inline-flex;align-items:center;gap:8px;font-size:12px;color:#374151;cursor:pointer;">
                                        <input type="checkbox" id="auto_end_immediate" name="auto_end" value="1" {{ old('auto_end') ? 'checked' : '' }}>
                                        <span>Auto-close & restore access at end time</span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label for="description-immediate" style="display:block;font-size:12px;font-weight:650;color:#374151;margin-bottom:6px;">
                                    Operational Description / Notes <span style="font-size:11px;font-weight:400;color:#9ca3af;">(Optional)</span>
                                </label>
                                <textarea id="description-immediate" name="description" rows="3" placeholder="Provide human-readable context e.g. 'Emergency security patch deployment or hotfix schema migration'..." style="width:100%;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#ffffff;font-size:13px;color:#1f2937;font-family:inherit;resize:vertical;">{{ old('description') }}</textarea>
                            </div>

                            <div style="display:flex;align-items:center;justify-content:space-between;padding-top:14px;border-top:1px solid #f2f3f7;margin-top:4px;">
                                <span style="font-size:12px;color:#6b7280;">
                                    State change is logged immediately in audit history.
                                </span>
                                <button type="submit" id="btn-submit-immediate" class="primary-button" style="background:#dc2626;box-shadow:0 4px 14px rgba(220,38,38,0.25);" onclick="return confirm('EMERGENCY CONFIRMATION: Activate maintenance mode immediately? All client workspace traffic will be blocked.');">
                                    Enable Maintenance
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- Workflow Panel B: Scheduled Maintenance (Future Window) --}}
                <div id="tab-panel-schedule" style="display:none;">
                    <div style="padding:10px 14px;background:#f5f3ff;border:1px solid #ede9fe;border-radius:8px;margin-bottom:16px;">
                        <span style="font-size:12px;color:#5b21b6;font-weight:600;">
                            ⏱ Scheduled Maintenance: Tenant workspaces remain fully online until the scheduled start time. The platform task scheduler will automatically activate maintenance mode when due.
                        </span>
                    </div>

                    <form id="form-enable-scheduled" method="POST" action="{{ route('platform.maintenance.enable') }}">
                        @csrf
                        <input type="hidden" name="schedule_mode" value="scheduled">

                        <div style="display:flex;flex-direction:column;gap:14px;">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                                <div>
                                    <label for="window_start_scheduled" style="display:block;font-size:12px;font-weight:650;color:#374151;margin-bottom:6px;">
                                        Scheduled Start Time <span style="color:#ef4444">*</span>
                                    </label>
                                    <input type="datetime-local" id="window_start_scheduled" name="window_start" required style="width:100%;height:42px;padding:0 12px;border:1px solid #e5e7eb;border-radius:8px;background:#ffffff;font-size:13px;color:#1f2937;">
                                </div>

                                <div>
                                    <label for="reason-scheduled" style="display:block;font-size:12px;font-weight:650;color:#374151;margin-bottom:6px;">
                                        Reason for Maintenance <span style="color:#ef4444">*</span>
                                    </label>
                                    <select id="reason-scheduled" name="reason" style="width:100%;height:42px;padding:0 12px;border:1px solid #e5e7eb;border-radius:8px;background:#ffffff;font-size:13px;color:#1f2937;" required>
                                        @foreach ($reasons as $key => $label)
                                            <option value="{{ $key }}" {{ old('reason') === $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:14px;align-items:end;">
                                <div>
                                    <label for="window_end_scheduled" style="display:block;font-size:12px;font-weight:650;color:#374151;margin-bottom:6px;">
                                        Expected Completion Time <span style="font-size:11px;font-weight:400;color:#9ca3af;">(Optional)</span>
                                    </label>
                                    <input type="datetime-local" id="window_end_scheduled" name="window_end" style="width:100%;height:42px;padding:0 12px;border:1px solid #e5e7eb;border-radius:8px;background:#ffffff;font-size:13px;color:#1f2937;">
                                </div>

                                <div style="padding-bottom:10px;">
                                    <label style="display:inline-flex;align-items:center;gap:8px;font-size:12px;color:#374151;cursor:pointer;">
                                        <input type="checkbox" id="auto_end_scheduled" name="auto_end" value="1" checked>
                                        <span>Auto-close & restore access at end time</span>
                                    </label>
                                </div>
                            </div>

                            <div>
                                <label for="description-scheduled" style="display:block;font-size:12px;font-weight:650;color:#374151;margin-bottom:6px;">
                                    Operational Description / Notes <span style="font-size:11px;font-weight:400;color:#9ca3af;">(Optional)</span>
                                </label>
                                <textarea id="description-scheduled" name="description" rows="3" placeholder="Provide human-readable context e.g. 'Planned off-peak database re-indexing and platform upgrade v2.5.0'..." style="width:100%;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#ffffff;font-size:13px;color:#1f2937;font-family:inherit;resize:vertical;"></textarea>
                            </div>

                            <div style="display:flex;align-items:center;justify-content:space-between;padding-top:14px;border-top:1px solid #f2f3f7;margin-top:4px;">
                                <span style="font-size:12px;color:#6b7280;">
                                    Workspaces will stay online until the scheduled start time arrives.
                                </span>
                                <button type="submit" id="btn-submit-scheduled" class="primary-button" style="background:#5b4bff;" onclick="return confirm('CONFIRMATION: Schedule this maintenance period? Workspaces will stay online until the start time.');">
                                    Schedule Maintenance
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </section>

            {{-- 4. Last Completed Maintenance Session Card --}}
            <section id="section-last-completed" class="details-card" style="display:{{ (!$isActive && $lastCompleted) ? 'block' : 'none' }};">
                <div class="details-card-header">
                    <h2 class="details-card-title">Previous Maintenance Period</h2>
                    <span class="status-badge inactive"><span></span> Completed</span>
                </div>
                <div class="details-grid cols-2">
                    <div class="details-field">
                        <span class="details-label">Reason</span>
                        <span id="detail-last-reason" class="details-value">{{ $lastCompleted['reason'] ?? '—' }}</span>
                    </div>
                    <div class="details-field">
                        <span class="details-label">Duration</span>
                        <span id="detail-last-duration" class="details-value">{{ $lastCompleted['duration_human'] ?? '—' }}</span>
                    </div>
                    <div class="details-field">
                        <span class="details-label">Initiated By</span>
                        <span id="detail-last-by" class="details-value">{{ $lastCompleted['started_by_name'] ?? '—' }}</span>
                    </div>
                    <div class="details-field">
                        <span class="details-label">Ended At</span>
                        <span id="detail-last-ended" class="details-value">
                            {{ ($lastCompleted && $lastCompleted['ended_at']) ? $lastCompleted['ended_at']->format('M j, Y H:i:s T') : '—' }}
                        </span>
                    </div>
                    <div id="detail-last-desc-wrap" class="details-field full" style="display:{{ (!empty($lastCompleted['description'])) ? 'flex' : 'none' }};">
                        <span class="details-label">Description</span>
                        <span id="detail-last-desc" class="details-value" style="font-weight:normal;color:#4b5563;">{{ $lastCompleted['description'] ?? '' }}</span>
                    </div>
                </div>
            </section>
        </div>

        {{-- Right Column: Operational Impact Matrix & Integration Notice --}}
        <div style="display:flex;flex-direction:column;gap:20px;">
            <section class="details-card">
                <div class="details-card-header">
                    <div>
                        <h2 class="details-card-title">Operational Impact Matrix</h2>
                        <p style="margin:2px 0 0;font-size:12px;color:#8a8e9f;">
                            Runtime subsystem controls and verified guarantees enforced by <code>CheckMaintenanceMode</code> middleware.
                        </p>
                    </div>
                </div>

                <div style="display:flex;flex-direction:column;gap:14px;">

                    {{-- Group 1: CONTROLLABLE --}}
                    <div>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                            <span style="font-size:10px;font-weight:700;letter-spacing:0.8px;color:#4f46e5;text-transform:uppercase;display:inline-flex;align-items:center;gap:5px;">
                                <span style="width:6px;height:6px;border-radius:50%;background:#4f46e5;"></span>
                                Controllable Subsystems
                            </span>
                            <span style="font-size:10px;font-weight:600;color:#4338ca;background:#eef2ff;border:1px solid #c7d2fe;padding:2px 7px;border-radius:10px;">
                                Real-Time Switches
                            </span>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px;">
                            {{-- Controllable 1: Tenant Workspaces --}}
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid #f0f0f4;border-radius:10px;background:#fafbfc;">
                                <div style="flex:1;">
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        <strong style="font-size:13px;color:#1f2937;">Tenant Workspaces</strong>
                                        <span style="font-size:10px;font-weight:700;color:#4f46e5;background:#eef2ff;padding:1px 5px;border-radius:4px;">CONTROLLABLE</span>
                                    </div>
                                    <span style="font-size:12px;color:#6b7280;display:block;">Dashboards, branches, staff, customers, appointments</span>
                                    <span id="matrix-workspaces-note" style="font-size:11px;color:#9ca3af;display:block;margin-top:2px;">
                                        {{ $scopes['workspaces']['impact_note'] }}
                                    </span>
                                </div>
                                <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
                                    <span id="matrix-tenant-badge" class="status-badge {{ $scopes['workspaces']['badge_class'] }}">
                                        <span></span>
                                        {{ $scopes['workspaces']['status_label'] }}
                                    </span>
                                    <label class="toggle-switch" style="margin:0;" title="Switch Tenant Workspaces ON/OFF">
                                        <input type="checkbox" id="matrix-toggle-workspaces" data-scope="workspaces" {{ $scopes['workspaces']['accessible'] ? 'checked' : '' }}>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>

                            {{-- Controllable 2: Public Booking --}}
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid #f0f0f4;border-radius:10px;background:#fafbfc;">
                                <div style="flex:1;">
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        <strong style="font-size:13px;color:#1f2937;">Public Booking</strong>
                                        <span style="font-size:10px;font-weight:700;color:#4f46e5;background:#eef2ff;padding:1px 5px;border-radius:4px;">CONTROLLABLE</span>
                                    </div>
                                    <span style="font-size:12px;color:#6b7280;display:block;">Customer self-service booking links at <code>/booking/{tenant}</code></span>
                                    <span id="matrix-booking-note" style="font-size:11px;color:#9ca3af;display:block;margin-top:2px;">
                                        {{ $scopes['public_booking']['impact_note'] }}
                                    </span>
                                </div>
                                <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
                                    <span id="matrix-booking-badge" class="status-badge {{ $scopes['public_booking']['badge_class'] }}">
                                        <span></span>
                                        {{ $scopes['public_booking']['status_label'] }}
                                    </span>
                                    <label class="toggle-switch" style="margin:0;" title="Switch Public Booking ON/OFF">
                                        <input type="checkbox" id="matrix-toggle-public_booking" data-scope="public_booking" {{ $scopes['public_booking']['accessible'] ? 'checked' : '' }}>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Group 2: PROTECTED --}}
                    <div>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;margin-top:4px;">
                            <span style="font-size:10px;font-weight:700;letter-spacing:0.8px;color:#10b981;text-transform:uppercase;display:inline-flex;align-items:center;gap:5px;">
                                <span style="width:6px;height:6px;border-radius:50%;background:#10b981;"></span>
                                Protected Infrastructure
                            </span>
                            <span style="font-size:10px;font-weight:600;color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;padding:2px 7px;border-radius:10px;">
                                Permanent Bypass
                            </span>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px;">
                            {{-- Protected 1: ROOT Console --}}
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid #f0fdf4;border-radius:10px;background:#f8fafc;">
                                <div style="flex:1;">
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        <strong style="font-size:13px;color:#1f2937;">ROOT Console</strong>
                                        <span style="font-size:10px;font-weight:700;color:#059669;background:#d1fae5;padding:1px 5px;border-radius:4px;">PROTECTED</span>
                                    </div>
                                    <span style="font-size:12px;color:#6b7280;display:block;">Platform administration, clients, vault, audit at <code>/trimly-root/*</code></span>
                                    <span style="font-size:11px;color:#059669;display:block;margin-top:2px;">
                                        Permanent root bypass. Platform administration cannot be locked out.
                                    </span>
                                </div>
                                <span class="status-badge active" style="flex-shrink:0;">
                                    <span></span>
                                    Always Online
                                </span>
                            </div>

                            {{-- Protected 2: Authentication Endpoints --}}
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid #f0fdf4;border-radius:10px;background:#f8fafc;">
                                <div style="flex:1;">
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        <strong style="font-size:13px;color:#1f2937;">Authentication Endpoints</strong>
                                        <span style="font-size:10px;font-weight:700;color:#059669;background:#d1fae5;padding:1px 5px;border-radius:4px;">PROTECTED</span>
                                    </div>
                                    <span style="font-size:12px;color:#6b7280;display:block;"><code>/login</code> and <code>/logout</code> for platform and workspace users</span>
                                    <span style="font-size:11px;color:#059669;display:block;margin-top:2px;">
                                        Protected authentication paths remain accessible for login and session recovery.
                                    </span>
                                </div>
                                <span class="status-badge active" style="flex-shrink:0;">
                                    <span></span>
                                    Accessible
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Group 3: INVARIANT --}}
                    <div>
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;margin-top:4px;">
                            <span style="font-size:10px;font-weight:700;letter-spacing:0.8px;color:#0284c7;text-transform:uppercase;display:inline-flex;align-items:center;gap:5px;">
                                <span style="width:6px;height:6px;border-radius:50%;background:#0284c7;"></span>
                                Runtime Invariants
                            </span>
                            <span style="font-size:10px;font-weight:600;color:#0369a1;background:#f0f9ff;border:1px solid #bae6fd;padding:2px 7px;border-radius:10px;">
                                Zero Mutation
                            </span>
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid #f0f9ff;border-radius:10px;background:#f8fafc;">
                            <div style="flex:1;">
                                <div style="display:flex;align-items:center;gap:6px;">
                                    <strong style="font-size:13px;color:#1f2937;">Tenant & User Data Invariants</strong>
                                    <span style="font-size:10px;font-weight:700;color:#0284c7;background:#e0f2fe;padding:1px 5px;border-radius:4px;">INVARIANT</span>
                                </div>
                                <span style="font-size:12px;color:#6b7280;display:block;">Tenant active flags, user records, and billing status</span>
                                <span style="font-size:11px;color:#0284c7;display:block;margin-top:2px;">
                                    Never mutated. Maintenance mode only affects request gating, never stored entity records.
                                </span>
                            </div>
                            <span class="status-badge active" style="flex-shrink:0;">
                                <span></span>
                                Never Mutated
                            </span>
                        </div>
                    </div>

                </div>
            </section>

            {{-- Scheduler & Emergency Switch Integration Panel --}}
            <section class="details-card" style="background:#fcfcfd;">
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <div style="display:flex;align-items:flex-start;gap:12px;">
                        <span style="width:32px;height:32px;border-radius:8px;background:#ede9fe;color:var(--primary);display:grid;place-items:center;font-size:14px;font-weight:700;flex-shrink:0;">
                            ⏱
                        </span>
                        <div>
                            <strong style="font-size:13px;color:#1f2937;display:block;">Automated Task Scheduler</strong>
                            <p style="margin:2px 0 0;font-size:12px;color:#6b7280;">
                                Monitored every minute by the scheduler: <code>php artisan maintenance:check-schedule</code>. Transitions activate and auto-close without manual intervention.
                            </p>
                        </div>
                    </div>

                    <div style="display:flex;align-items:flex-start;gap:12px;padding-top:12px;border-top:1px solid #f0f0f4;">
                        <span style="width:32px;height:32px;border-radius:8px;background:#e0f2fe;color:#0284c7;display:grid;place-items:center;font-size:14px;font-weight:700;flex-shrink:0;">
                            ⚙
                        </span>
                        <div>
                            <strong style="font-size:13px;color:#1f2937;display:block;">Settings Emergency Switch</strong>
                            <p style="margin:2px 0 0;font-size:12px;color:#6b7280;">
                                Directly controls canonical state <code>general_maintenance_mode</code> in <a href="{{ route('platform.settings.index') }}" style="color:var(--primary);text-decoration:underline;">Settings</a>.
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    {{-- Maintenance History Section --}}
    <section class="branch-panel" style="background:#ffffff;border:1px solid #e7e8ef;border-radius:14px;padding:24px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <div>
                <h2 style="margin:0;font-size:16px;font-weight:700;color:#171a2b;">Maintenance Activity & Audit History</h2>
                <p style="margin:4px 0 0;font-size:12px;color:#73778a;">
                    Immutable event stream from platform audit logs. Updates in real time as events occur.
                </p>
            </div>
            <span id="history-count-badge" style="font-size:12px;font-weight:600;color:#6b7280;background:#f3f4f6;padding:4px 10px;border-radius:20px;">
                {{ $history->count() }} Records
            </span>
        </div>

        <div class="branch-table-wrap" style="margin-top:14px;">
            <table class="branch-table" style="width:100%;">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Action</th>
                        <th>Reason / Details</th>
                        <th>Duration / Window</th>
                        <th>Actor</th>
                        <th>Source</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody id="history-table-body">
                    @forelse ($history as $item)
                        <tr data-id="{{ $item['id'] }}">
                            <td>
                                <span style="font-size:12px;font-weight:600;color:#1f2937;display:block;">
                                    {{ $item['timestamp']->format('M j, Y H:i:s') }}
                                </span>
                                <span style="font-size:11px;color:#9ca3af;">
                                    {{ $item['timestamp']->diffForHumans() }}
                                </span>
                            </td>
                            <td>
                                @if ($item['event'] === 'maintenance_enabled' || $item['event'] === 'maintenance_activated')
                                    <span class="status-badge suspended">
                                        <span></span> {{ $item['event'] === 'maintenance_activated' ? 'Activated' : 'Enabled' }}
                                    </span>
                                @elseif ($item['event'] === 'maintenance_scheduled')
                                    <span class="status-badge suspended" style="background:#ede9fe;color:#5b21b6;border-color:#c4b5fd;">
                                        <span></span> Scheduled
                                    </span>
                                @elseif ($item['event'] === 'maintenance_cancelled')
                                    <span class="status-badge inactive">
                                        <span></span> Cancelled
                                    </span>
                                @elseif ($item['event'] === 'maintenance_schedule_extended')
                                    <span class="status-badge inactive" style="background:#fef3c7;color:#92400e;border-color:#fde68a;">
                                        <span></span> Extended
                                    </span>
                                @else
                                    <span class="status-badge active">
                                        <span></span> Disabled
                                    </span>
                                @endif
                            </td>
                            <td>
                                <strong style="font-size:13px;color:#1f2937;display:block;">
                                    {{ $item['reason'] }}
                                </strong>
                                @if ($item['description'])
                                    <span style="font-size:11px;color:#6b7280;max-width:280px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $item['description'] }}">
                                        {{ $item['description'] }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if ($item['duration_human'])
                                    <span style="font-size:12px;font-weight:600;color:#1f2937;">
                                        {{ $item['duration_human'] }}
                                    </span>
                                @elseif ($item['scheduled_end'])
                                    <span style="font-size:11px;color:#6b7280;">
                                        Until {{ $item['scheduled_end']->format('M j, H:i') }}
                                    </span>
                                @else
                                    <span style="font-size:11px;color:#9ca3af;">—</span>
                                @endif
                            </td>
                            <td>
                                <span style="font-size:12px;font-weight:600;color:#1f2937;display:block;">
                                    {{ $item['actor_name'] }}
                                </span>
                                @if ($item['actor_email'])
                                    <span style="font-size:11px;color:#9ca3af;">{{ $item['actor_email'] }}</span>
                                @endif
                            </td>
                            <td>
                                <span style="font-size:11px;color:#4b5563;background:#f3f4f6;padding:2px 8px;border-radius:6px;">
                                    {{ ucfirst(str_replace('_', ' ', $item['source'])) }}
                                </span>
                            </td>
                            <td>
                                <code style="font-size:11px;color:#6b7280;">{{ $item['ip_address'] ?? '—' }}</code>
                            </td>
                        </tr>
                    @empty
                        <tr id="history-empty-row">
                            <td colspan="7" style="text-align:center;padding:32px;color:#6b7280;font-size:13px;">
                                No maintenance event records in audit logs yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>

<script>
(function() {
    var liveUrl = "{{ route('platform.maintenance.live') }}";
    var csrfToken = "{{ csrf_token() }}";

    // 1. Authoritative Timestamp-Based State Variables
    // Server clock offset = serverTime - clientLocalTime
    var serverClockOffset = new Date(@json($serverTimeIso)).getTime() - Date.now();
    var currentState = @json($isActive ? 'active' : ($isScheduled ? 'scheduled' : 'operational'));
    var startedAtIso = @json($activeStartedAtIso);
    var scheduledStartIso = @json($schedStartIso);
    var scheduledEndIso = @json($isActive ? $activeScheduledEndIso : $schedEndIso);
    var autoEnd = @json($isActive ? $activeDetails['auto_end'] : ($isScheduled && $scheduledDetails ? $scheduledDetails['auto_end'] : false));

    // Track notified state to prevent repeated toasts on background polling
    var lastNotifiedState = currentState;
    var hasTriggeredStartSync = false;
    var hasTriggeredEndSync = false;

    window.showToast = function(message, isSuccess) {
        if (typeof window.showPlatformToast === 'function') {
            window.showPlatformToast(message, isSuccess);
        }
    };
    window.hideToast = function() {};

    // Tab switching between Emergency (Immediate) vs Schedule for Later
    window.switchToTab = function(tabName) {
        var panelImm = document.getElementById('tab-panel-immediate');
        var panelSched = document.getElementById('tab-panel-schedule');
        var btnImm = document.getElementById('tab-btn-immediate');
        var btnSched = document.getElementById('tab-btn-schedule');
        var dispatchSec = document.getElementById('section-dispatch');

        if (tabName === 'schedule') {
            if (panelImm) panelImm.style.display = 'none';
            if (panelSched) panelSched.style.display = 'block';
            if (btnImm) {
                btnImm.style.color = '#6b7280';
                btnImm.style.borderBottomColor = 'transparent';
                btnImm.style.fontWeight = '600';
            }
            if (btnSched) {
                btnSched.style.color = '#5b4bff';
                btnSched.style.borderBottomColor = '#5b4bff';
                btnSched.style.fontWeight = '700';
            }
        } else {
            if (panelImm) panelImm.style.display = 'block';
            if (panelSched) panelSched.style.display = 'none';
            if (btnImm) {
                btnImm.style.color = '#dc2626';
                btnImm.style.borderBottomColor = '#dc2626';
                btnImm.style.fontWeight = '700';
            }
            if (btnSched) {
                btnSched.style.color = '#6b7280';
                btnSched.style.borderBottomColor = 'transparent';
                btnSched.style.fontWeight = '600';
            }
        }

        if (dispatchSec && typeof dispatchSec.scrollIntoView === 'function') {
            dispatchSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    // Grammatically correct time unit formatter:
    function formatUnit(val, singular, plural) {
        return val + ' ' + (val === 1 ? singular : plural);
    }

    function formatElapsed(totalSec) {
        if (totalSec <= 0) return 'Just started';
        var d = Math.floor(totalSec / 86400);
        var h = Math.floor((totalSec % 86400) / 3600);
        var m = Math.floor((totalSec % 3600) / 60);
        var s = totalSec % 60;

        if (d > 0) {
            return formatUnit(d, 'day', 'days') + (h > 0 ? ', ' + formatUnit(h, 'hour', 'hours') : '');
        }
        if (h > 0) {
            return h + 'h ' + (m < 10 ? '0' : '') + m + 'm ' + (s < 10 ? '0' : '') + s + 's';
        }
        if (m > 0) {
            return m + 'm ' + (s < 10 ? '0' : '') + s + 's';
        }
        return formatUnit(s, 'second', 'seconds');
    }

    function formatCountdown(totalSec) {
        if (totalSec <= 0) return 'Due now';
        var d = Math.floor(totalSec / 86400);
        var h = Math.floor((totalSec % 86400) / 3600);
        var m = Math.floor((totalSec % 3600) / 60);
        var s = totalSec % 60;

        if (d > 0) {
            return formatUnit(d, 'day', 'days') + (h > 0 ? ', ' + formatUnit(h, 'hour', 'hours') : '');
        }
        if (h > 0) {
            return h + 'h ' + (m < 10 ? '0' : '') + m + 'm ' + (s < 10 ? '0' : '') + s + 's';
        }
        if (m > 0) {
            return m + 'm ' + (s < 10 ? '0' : '') + s + 's';
        }
        return formatUnit(s, 'second', 'seconds');
    }

    // 2. Second-by-Second Smooth Visual Ticker (Pure Timestamp Math)
    setInterval(function() {
        var currentServerTime = Date.now() + serverClockOffset;

        if (currentState === 'active' && startedAtIso) {
            var startedMs = new Date(startedAtIso).getTime();
            var elapsedSec = Math.max(0, Math.floor((currentServerTime - startedMs) / 1000));
            var elapsedText = formatElapsed(elapsedSec);

            var timingVal = document.getElementById('metric-timing-value');
            if (timingVal) timingVal.textContent = elapsedText;

            var activeElapsed = document.getElementById('detail-active-elapsed');
            if (activeElapsed) activeElapsed.textContent = elapsedText;

            if (autoEnd && scheduledEndIso) {
                var endMs = new Date(scheduledEndIso).getTime();
                var remainSec = Math.floor((endMs - currentServerTime) / 1000);
                var modeFoot = document.getElementById('metric-mode-foot');

                if (remainSec > 0) {
                    if (modeFoot) modeFoot.textContent = 'Auto-closing in ' + formatCountdown(remainSec);
                } else {
                    if (modeFoot) modeFoot.textContent = 'Target window elapsed. Reconnecting...';
                    if (!hasTriggeredEndSync) {
                        hasTriggeredEndSync = true;
                        syncServerState();
                    }
                }
            }
        } else if (currentState === 'scheduled' && scheduledStartIso) {
            var startMs = new Date(scheduledStartIso).getTime();
            var remainSec = Math.floor((startMs - currentServerTime) / 1000);

            if (remainSec > 0) {
                var countdownText = formatCountdown(remainSec);

                var timingVal = document.getElementById('metric-timing-value');
                if (timingVal) timingVal.textContent = countdownText;

                var schedCountdown = document.getElementById('detail-sched-countdown');
                if (schedCountdown) schedCountdown.textContent = countdownText;

                var bannerSub = document.getElementById('banner-subtitle');
                if (bannerSub && bannerSub.dataset.originalStart) {
                    bannerSub.innerHTML = 'Maintenance is scheduled to begin on <strong>' + bannerSub.dataset.originalStart + '</strong> (in ' + countdownText + '). Workspaces remain accessible until the scheduled start.';
                }
            } else {
                // Scheduled start time reached zero! Trigger server state check to transition automatically once
                var timingVal = document.getElementById('metric-timing-value');
                if (timingVal) timingVal.textContent = 'Activating...';
                if (!hasTriggeredStartSync) {
                    hasTriggeredStartSync = true;
                    syncServerState();
                }
            }
        }
    }, 1000);

    // 3. Periodic Server State Synchronization (every 3 seconds)
    function syncServerState() {
        fetch(liveUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(res) {
            if (!res.ok) throw new Error('Live endpoint error');
            return res.json();
        })
        .then(function(data) {
            // Update clock offset
            if (data.server_time) {
                serverClockOffset = new Date(data.server_time).getTime() - Date.now();
            }

            var oldState = currentState;
            var serverState = data.state;
            currentState = serverState;

            // Synchronize authoritative timestamps
            if (serverState === 'active') {
                startedAtIso = (data.active_details && data.active_details.started_at_iso) ? data.active_details.started_at_iso : null;
                scheduledEndIso = (data.active_details && data.active_details.scheduled_end_iso) ? data.active_details.scheduled_end_iso : null;
                autoEnd = (data.active_details && data.active_details.auto_end);
                hasTriggeredStartSync = false;
            } else if (serverState === 'scheduled') {
                scheduledStartIso = (data.scheduled_details && data.scheduled_details.scheduled_start_iso) ? data.scheduled_details.scheduled_start_iso : null;
                scheduledEndIso = (data.scheduled_details && data.scheduled_details.scheduled_end_iso) ? data.scheduled_details.scheduled_end_iso : null;
                autoEnd = (data.scheduled_details && data.scheduled_details.auto_end);
                hasTriggeredEndSync = false;
            } else {
                startedAtIso = null;
                scheduledStartIso = null;
                scheduledEndIso = null;
                autoEnd = false;
                hasTriggeredStartSync = false;
                hasTriggeredEndSync = false;
            }

            // ONLY alert if a genuine background state transition occurred that was not yet notified:
            if (serverState && serverState !== lastNotifiedState) {
                lastNotifiedState = serverState;
                var stateLabel = (serverState === 'active')
                    ? 'Platform Maintenance Mode is now Active'
                    : ((serverState === 'scheduled')
                        ? 'Maintenance window has been scheduled'
                        : 'Platform Maintenance Mode is now Inactive (Operational)');
                window.showToast(stateLabel, serverState !== 'active');
            }

            // Update UI elements based on state
            updateUIFromState(data, oldState);

            // Update history table
            if (data.history) {
                updateHistoryTable(data.history);
            }
        })
        .catch(function(err) {
            // Quiet fallback on network blip
        });
    }

    function updateUIFromState(data, oldState) {
        var bannerBadge = document.getElementById('banner-badge');
        var bannerSubtitle = document.getElementById('banner-subtitle');
        var actionActive = document.getElementById('action-active');
        var actionScheduled = document.getElementById('action-scheduled');
        var actionOperational = document.getElementById('action-operational');

        var metricStateIcon = document.getElementById('metric-state-icon');
        var metricStateValue = document.getElementById('metric-state-value');
        var metricStateFoot = document.getElementById('metric-state-foot');

        var metricReasonValue = document.getElementById('metric-reason-value');
        var metricReasonFoot = document.getElementById('metric-reason-foot');

        var metricTimingLabel = document.getElementById('metric-timing-label');
        var metricTimingValue = document.getElementById('metric-timing-value');
        var metricTimingFoot = document.getElementById('metric-timing-foot');

        var metricModeValue = document.getElementById('metric-mode-value');
        var metricModeFoot = document.getElementById('metric-mode-foot');

        var sectionActive = document.getElementById('section-active');
        var sectionScheduled = document.getElementById('section-scheduled');
        var sectionDispatch = document.getElementById('section-dispatch');
        var sectionLastCompleted = document.getElementById('section-last-completed');
        var matrixTenantBadge = document.getElementById('matrix-tenant-badge');

        if (data.state === 'active') {
            if (bannerBadge) bannerBadge.innerHTML = '<span class="status-badge suspended"><span></span> Maintenance Mode Active</span>';
            if (bannerSubtitle) bannerSubtitle.textContent = 'Tenant workspace traffic is currently blocked with HTTP 503. ROOT administrative access remains fully online.';

            if (actionActive) actionActive.style.display = 'flex';
            if (actionScheduled) actionScheduled.style.display = 'none';
            if (actionOperational) actionOperational.style.display = 'none';

            if (metricStateIcon) { metricStateIcon.className = 'stat-icon orange'; metricStateIcon.textContent = '◷'; }
            if (metricStateValue) { metricStateValue.style.color = '#d97706'; metricStateValue.textContent = 'Maintenance On'; }
            if (metricStateFoot) metricStateFoot.textContent = 'Workspaces blocked (503)';

            if (data.active_details) {
                if (metricReasonValue) metricReasonValue.textContent = data.active_details.reason;
                if (metricReasonFoot) metricReasonFoot.textContent = 'Source: ' + data.active_details.source_label;

                if (metricTimingLabel) metricTimingLabel.textContent = 'Elapsed Active Time';
                var currentServerTime = Date.now() + serverClockOffset;
                var startedMs = startedAtIso ? new Date(startedAtIso).getTime() : 0;
                var elapsedSec = startedMs ? Math.max(0, Math.floor((currentServerTime - startedMs) / 1000)) : 0;
                if (metricTimingValue) metricTimingValue.textContent = formatElapsed(elapsedSec);
                if (metricTimingFoot) metricTimingFoot.textContent = 'Started ' + (data.active_details.started_at_time || 'recently');

                if (metricModeValue) {
                    metricModeValue.textContent = data.active_details.window_status.label;
                    metricModeValue.style.color = data.active_details.window_status.color;
                }
                if (metricModeFoot) metricModeFoot.textContent = data.active_details.window_status.message;

                // Update detail fields in active card
                var actStartedBy = document.getElementById('detail-active-started-by');
                if (actStartedBy) actStartedBy.textContent = data.active_details.started_by_name;
                var actStartedAt = document.getElementById('detail-active-started-at');
                if (actStartedAt) actStartedAt.textContent = data.active_details.started_at;
                var actElapsed = document.getElementById('detail-active-elapsed');
                if (actElapsed) actElapsed.textContent = formatElapsed(elapsedSec);
                var actSchedEnd = document.getElementById('detail-active-scheduled-end');
                if (actSchedEnd) actSchedEnd.textContent = data.active_details.scheduled_end || 'Manual (No auto-end)';
                var actReason = document.getElementById('detail-active-reason');
                if (actReason) actReason.textContent = data.active_details.reason;
                var actAutoEnd = document.getElementById('detail-active-auto-end');
                if (actAutoEnd) {
                    actAutoEnd.innerHTML = data.active_details.auto_end 
                        ? '<span style="color:#16a34a;font-weight:700;">Enabled (Auto-disables at end time)</span>' 
                        : '<span style="color:#6b7280;">Disabled (Manual close required)</span>';
                }
                var actDescWrap = document.getElementById('detail-active-desc-wrap');
                var actDesc = document.getElementById('detail-active-description');
                if (actDescWrap && actDesc) {
                    actDescWrap.style.display = data.active_details.description ? 'flex' : 'none';
                    actDesc.textContent = data.active_details.description || '';
                }
                var extEnd = document.getElementById('new_window_end');
                if (extEnd && data.active_details.scheduled_end_input) {
                    extEnd.value = data.active_details.scheduled_end_input;
                }
                var extAuto = document.getElementById('extend-auto-end');
                if (extAuto) {
                    extAuto.checked = !!data.active_details.auto_end;
                }
            }

            if (sectionActive) sectionActive.style.display = 'block';
            if (sectionScheduled) sectionScheduled.style.display = 'none';
            if (sectionDispatch) sectionDispatch.style.display = 'none';
            if (sectionLastCompleted) sectionLastCompleted.style.display = 'none';

            if (matrixTenantBadge) {
                matrixTenantBadge.className = 'status-badge suspended';
                matrixTenantBadge.innerHTML = '<span></span> Blocked (503)';
            }

        } else if (data.state === 'scheduled') {
            if (bannerBadge) bannerBadge.innerHTML = '<span class="status-badge suspended" style="background:#ede9fe;color:#5b21b6;border-color:#c4b5fd;"><span></span> Scheduled Pending</span>';
            if (bannerSubtitle && data.scheduled_details) {
                bannerSubtitle.dataset.originalStart = data.scheduled_details.scheduled_start_short;
                var currentServerTime = Date.now() + serverClockOffset;
                var startMs = scheduledStartIso ? new Date(scheduledStartIso).getTime() : 0;
                var remainSec = Math.max(0, Math.floor((startMs - currentServerTime) / 1000));
                bannerSubtitle.innerHTML = 'Maintenance is scheduled to begin on <strong>' + data.scheduled_details.scheduled_start_short + '</strong> (in ' + formatCountdown(remainSec) + '). Workspaces remain accessible until the scheduled start.';
            }

            if (actionActive) actionActive.style.display = 'none';
            if (actionScheduled) actionScheduled.style.display = 'flex';
            if (actionOperational) actionOperational.style.display = 'none';

            if (metricStateIcon) { metricStateIcon.className = 'stat-icon purple'; metricStateIcon.textContent = '⏱'; }
            if (metricStateValue) { metricStateValue.style.color = '#6d28d9'; metricStateValue.textContent = 'Scheduled'; }
            if (metricStateFoot) metricStateFoot.textContent = 'Workspaces online until start';

            if (data.scheduled_details) {
                if (metricReasonValue) metricReasonValue.textContent = data.scheduled_details.reason;
                if (metricReasonFoot) metricReasonFoot.textContent = 'Scheduled by ' + data.scheduled_details.scheduled_by_name;

                if (metricTimingLabel) metricTimingLabel.textContent = 'Time Until Activation';
                var currentServerTime = Date.now() + serverClockOffset;
                var startMs = scheduledStartIso ? new Date(scheduledStartIso).getTime() : 0;
                var remainSec = Math.max(0, Math.floor((startMs - currentServerTime) / 1000));
                if (metricTimingValue) metricTimingValue.textContent = formatCountdown(remainSec);
                if (metricTimingFoot) metricTimingFoot.textContent = 'Starts ' + data.scheduled_details.scheduled_start_short;

                if (metricModeValue) {
                    metricModeValue.textContent = data.scheduled_details.auto_end ? 'Auto-Closing Window' : 'Manual Termination';
                    metricModeValue.style.color = '#171a2b';
                }
                if (metricModeFoot) metricModeFoot.textContent = data.scheduled_details.scheduled_end ? ('Ends ' + data.scheduled_details.scheduled_end) : 'Open-ended until manually closed';

                // Update scheduled details fields
                var schedStart = document.getElementById('detail-sched-start');
                if (schedStart) schedStart.textContent = data.scheduled_details.scheduled_start;
                var schedCountdown = document.getElementById('detail-sched-countdown');
                if (schedCountdown) schedCountdown.textContent = formatCountdown(remainSec);
                var schedEnd = document.getElementById('detail-sched-end');
                if (schedEnd) schedEnd.textContent = data.scheduled_details.scheduled_end || 'Open-ended';
                var schedDuration = document.getElementById('detail-sched-duration');
                if (schedDuration) schedDuration.textContent = data.scheduled_details.duration_planned;
                var schedBy = document.getElementById('detail-sched-by');
                if (schedBy) schedBy.textContent = data.scheduled_details.scheduled_by_name;
                var schedReason = document.getElementById('detail-sched-reason');
                if (schedReason) schedReason.textContent = data.scheduled_details.reason;
                var schedMode = document.getElementById('detail-sched-mode');
                if (schedMode) {
                    schedMode.innerHTML = data.scheduled_details.auto_end 
                        ? '<span style="color:#16a34a;font-weight:700;">Automatic (Closes at scheduled end)</span>'
                        : '<span style="color:#6b7280;">Manual (Until disabled by admin)</span>';
                }
                var schedDescWrap = document.getElementById('detail-sched-desc-wrap');
                var schedDesc = document.getElementById('detail-sched-description');
                if (schedDescWrap && schedDesc) {
                    schedDescWrap.style.display = data.scheduled_details.description ? 'flex' : 'none';
                    schedDesc.textContent = data.scheduled_details.description || '';
                }
                var actReasonInput = document.getElementById('card-activate-reason');
                if (actReasonInput) actReasonInput.value = data.scheduled_details.reason;
                var actDescInput = document.getElementById('card-activate-desc');
                if (actDescInput) actDescInput.value = data.scheduled_details.description || '';
            }

            if (sectionActive) sectionActive.style.display = 'none';
            if (sectionScheduled) sectionScheduled.style.display = 'block';
            if (sectionDispatch) sectionDispatch.style.display = 'none';

            if (matrixTenantBadge) {
                matrixTenantBadge.className = 'status-badge active';
                matrixTenantBadge.innerHTML = '<span></span> Online';
            }

        } else { // operational
            if (bannerBadge) bannerBadge.innerHTML = '<span class="status-badge active"><span></span> All Systems Operational</span>';
            if (bannerSubtitle) bannerSubtitle.textContent = 'Normal operations active. All tenant workspaces, client portals, and staff systems are running.';

            if (actionActive) actionActive.style.display = 'none';
            if (actionScheduled) actionScheduled.style.display = 'none';
            if (actionOperational) actionOperational.style.display = 'flex';

            if (metricStateIcon) { metricStateIcon.className = 'stat-icon green'; metricStateIcon.textContent = '▣'; }
            if (metricStateValue) { metricStateValue.style.color = '#16a34a'; metricStateValue.textContent = 'Operational'; }
            if (metricStateFoot) metricStateFoot.textContent = 'All workspaces online';

            if (data.last_completed) {
                if (metricReasonValue) metricReasonValue.textContent = data.last_completed.reason;
                if (metricReasonFoot) metricReasonFoot.textContent = 'Last completed period';
                if (metricTimingLabel) metricTimingLabel.textContent = 'Last Session Duration';
                if (metricTimingValue) metricTimingValue.textContent = data.last_completed.duration_human;
                if (metricTimingFoot) metricTimingFoot.textContent = 'Ended ' + data.last_completed.ended_at_human;
            } else {
                if (metricReasonValue) metricReasonValue.textContent = 'None recorded';
                if (metricReasonFoot) metricReasonFoot.textContent = 'No previous session';
                if (metricTimingLabel) metricTimingLabel.textContent = 'Last Session Duration';
                if (metricTimingValue) metricTimingValue.textContent = '—';
                if (metricTimingFoot) metricTimingFoot.textContent = 'No active timer';
            }

            if (metricModeValue) {
                metricModeValue.textContent = 'Standby';
                metricModeValue.style.color = '#171a2b';
            }
            if (metricModeFoot) metricModeFoot.textContent = 'Ready for maintenance dispatch';

            if (sectionActive) sectionActive.style.display = 'none';
            if (sectionScheduled) sectionScheduled.style.display = 'none';
            if (sectionDispatch) sectionDispatch.style.display = 'block';

            if (sectionLastCompleted) {
                sectionLastCompleted.style.display = data.last_completed ? 'block' : 'none';
                if (data.last_completed) {
                    var lastReason = document.getElementById('detail-last-reason');
                    if (lastReason) lastReason.textContent = data.last_completed.reason;
                    var lastDuration = document.getElementById('detail-last-duration');
                    if (lastDuration) lastDuration.textContent = data.last_completed.duration_human;
                    var lastBy = document.getElementById('detail-last-by');
                    if (lastBy) lastBy.textContent = data.last_completed.started_by_name;
                    var lastEnded = document.getElementById('detail-last-ended');
                    if (lastEnded) lastEnded.textContent = data.last_completed.ended_at;
                    var lastDescWrap = document.getElementById('detail-last-desc-wrap');
                    var lastDesc = document.getElementById('detail-last-desc');
                    if (lastDescWrap && lastDesc) {
                        lastDescWrap.style.display = data.last_completed.description ? 'flex' : 'none';
                        lastDesc.textContent = data.last_completed.description || '';
                    }
                }
            }

            if (matrixTenantBadge) {
                matrixTenantBadge.className = 'status-badge active';
                matrixTenantBadge.innerHTML = '<span></span> Online';
            }
        }

        if (data.scopes) {
            updateScopesUi(data.scopes);
        }
    }

    function updateHistoryTable(events) {
        var tbody = document.getElementById('history-table-body');
        var badge = document.getElementById('history-count-badge');
        if (!tbody) return;

        if (events.length === 0) {
            tbody.innerHTML = '<tr id="history-empty-row"><td colspan="7" style="text-align:center;padding:32px;color:#6b7280;font-size:13px;">No maintenance event records in audit logs yet.</td></tr>';
            if (badge) badge.textContent = '0 Records';
            return;
        }

        if (badge) badge.textContent = events.length + ' Records';

        var rowsHtml = events.map(function(item) {
            var actionBadge = '';
            if (item.event === 'maintenance_enabled' || item.event === 'maintenance_activated') {
                actionBadge = '<span class="status-badge suspended"><span></span> ' + (item.event === 'maintenance_activated' ? 'Activated' : 'Enabled') + '</span>';
            } else if (item.event === 'maintenance_scheduled') {
                actionBadge = '<span class="status-badge suspended" style="background:#ede9fe;color:#5b21b6;border-color:#c4b5fd;"><span></span> Scheduled</span>';
            } else if (item.event === 'maintenance_cancelled') {
                actionBadge = '<span class="status-badge inactive"><span></span> Cancelled</span>';
            } else if (item.event === 'maintenance_schedule_extended') {
                actionBadge = '<span class="status-badge inactive" style="background:#fef3c7;color:#92400e;border-color:#fde68a;"><span></span> Extended</span>';
            } else if (item.event === 'maintenance_scope_toggled') {
                actionBadge = '<span class="status-badge inactive" style="background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe;"><span></span> Scope Toggle</span>';
            } else {
                actionBadge = '<span class="status-badge active"><span></span> Disabled</span>';
            }

            var timingHtml = '—';
            if (item.duration_human) {
                timingHtml = '<span style="font-size:12px;font-weight:600;color:#1f2937;">' + esc(item.duration_human) + '</span>';
            } else if (item.scheduled_end) {
                timingHtml = '<span style="font-size:11px;color:#6b7280;">Until ' + esc(item.scheduled_end) + '</span>';
            }

            return '<tr data-id="' + item.id + '">' +
                '<td><span style="font-size:12px;font-weight:600;color:#1f2937;display:block;">' + esc(item.timestamp_formatted) + '</span><span style="font-size:11px;color:#9ca3af;">' + esc(item.timestamp_human) + '</span></td>' +
                '<td>' + actionBadge + '</td>' +
                '<td><strong style="font-size:13px;color:#1f2937;display:block;">' + esc(item.reason) + '</strong>' + (item.description ? ('<span style="font-size:11px;color:#6b7280;max-width:280px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="' + esc(item.description) + '">' + esc(item.description) + '</span>') : '') + '</td>' +
                '<td>' + timingHtml + '</td>' +
                '<td><span style="font-size:12px;font-weight:600;color:#1f2937;display:block;">' + esc(item.actor_name) + '</span>' + (item.actor_email ? ('<span style="font-size:11px;color:#9ca3af;">' + esc(item.actor_email) + '</span>') : '') + '</td>' +
                '<td><span style="font-size:11px;color:#4b5563;background:#f3f4f6;padding:2px 8px;border-radius:6px;">' + esc(item.source_label) + '</span></td>' +
                '<td><code style="font-size:11px;color:#6b7280;">' + esc(item.ip_address || '—') + '</code></td>' +
            '</tr>';
        }).join('');

        tbody.innerHTML = rowsHtml;
    }

    function esc(str) {
        return String(str || '').replace(/[&<>"']/g, function(s) {
            return {'&':'&','<':'<','>':'>','"':'"',"'":'&#39;'}[s];
        });
    }

    // 4. AJAX Form Submission Interception (Instant UI reactivity with non-blocking toasts)
    function handleAjaxForm(formId) {
        var form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            var formData = new FormData(form);

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(res) {
                return res.json().then(function(json) {
                    return { ok: res.ok, status: res.status, data: json };
                });
            })
            .then(function(result) {
                if (submitBtn) submitBtn.disabled = false;
                if (result.ok && result.data && result.data.success) {
                    if (result.data.server_time) {
                        serverClockOffset = new Date(result.data.server_time).getTime() - Date.now();
                    }
                    if (result.data.state) {
                        lastNotifiedState = result.data.state;
                        currentState = result.data.state;
                        if (currentState === 'active' && result.data.started_at_iso) {
                            startedAtIso = result.data.started_at_iso;
                        } else if (currentState === 'operational') {
                            startedAtIso = null;
                        }
                    }
                    window.showToast(result.data.message, true);
                    syncServerState();
                } else {
                    var err = (result.data && (result.data.message || result.data.error)) || 'Operation could not be completed.';
                    window.showToast(err, false);
                }
            })
            .catch(function(err) {
                if (submitBtn) submitBtn.disabled = false;
                window.showToast('Network error or request timeout. Please retry.', false);
            });
        });
    }

    function updateScopesUi(scopes) {
        if (!scopes) return;

        if (scopes.workspaces) {
            var wBadge = document.getElementById('matrix-tenant-badge');
            var wToggle = document.getElementById('matrix-toggle-workspaces');
            var wNote = document.getElementById('matrix-workspaces-note');

            if (wBadge) {
                wBadge.className = 'status-badge ' + scopes.workspaces.badge_class;
                wBadge.innerHTML = '<span></span> ' + esc(scopes.workspaces.status_label);
            }
            if (wToggle && document.activeElement !== wToggle) {
                wToggle.checked = !!scopes.workspaces.accessible;
            }
            if (wNote && scopes.workspaces.impact_note) {
                wNote.textContent = scopes.workspaces.impact_note;
            }
        }

        if (scopes.public_booking) {
            var bBadge = document.getElementById('matrix-booking-badge');
            var bToggle = document.getElementById('matrix-toggle-public_booking');
            var bNote = document.getElementById('matrix-booking-note');

            if (bBadge) {
                bBadge.className = 'status-badge ' + scopes.public_booking.badge_class;
                bBadge.innerHTML = '<span></span> ' + esc(scopes.public_booking.status_label);
            }
            if (bToggle && document.activeElement !== bToggle) {
                bToggle.checked = !!scopes.public_booking.accessible;
            }
            if (bNote && scopes.public_booking.impact_note) {
                bNote.textContent = scopes.public_booking.impact_note;
            }
        }
    }

    function setupScopeToggle(toggleId, scopeName) {
        var toggle = document.getElementById(toggleId);
        if (!toggle) return;

        toggle.addEventListener('change', function(e) {
            var isChecked = toggle.checked;
            var confirmMsg = isChecked
                ? 'Reopen ' + scopeName + ' to normal traffic?'
                : 'CONFIRMATION: Suspend ' + scopeName + '? Traffic to this scope will be blocked with HTTP 503.';

            if (!confirm(confirmMsg)) {
                toggle.checked = !isChecked;
                return;
            }

            toggle.disabled = true;

            var formData = new FormData();
            formData.append('scope', toggle.dataset.scope);
            formData.append('enabled', isChecked ? '1' : '0');

            var csrfToken = document.querySelector('meta[name="csrf-token"]')
                ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                : '';

            fetch('{{ route('platform.maintenance.scope') }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                }
            })
            .then(function(res) {
                return res.json().then(function(json) {
                    return { ok: res.ok, data: json };
                });
            })
            .then(function(result) {
                toggle.disabled = false;
                if (result.ok && result.data && result.data.success) {
                    window.showToast(result.data.message, true);
                    if (result.data.scopes) {
                        updateScopesUi(result.data.scopes);
                    }
                    syncServerState();
                } else {
                    toggle.checked = !isChecked;
                    var err = (result.data && result.data.message) || 'Failed to update scope state.';
                    window.showToast(err, false);
                }
            })
            .catch(function(err) {
                toggle.disabled = false;
                toggle.checked = !isChecked;
                window.showToast('Network error while updating scope.', false);
            });
        });
    }

    setupScopeToggle('matrix-toggle-workspaces', 'Tenant Workspaces');
    setupScopeToggle('matrix-toggle-public_booking', 'Public Booking');

    // Hook up all forms
    handleAjaxForm('form-quick-enable');
    handleAjaxForm('form-enable-immediate');
    handleAjaxForm('form-enable-scheduled');
    handleAjaxForm('form-disable');
    handleAjaxForm('form-cancel');
    handleAjaxForm('form-cancel-card');
    handleAjaxForm('form-activate-scheduled');
    handleAjaxForm('form-activate-card');
    handleAjaxForm('form-extend');

    // Periodic sync every 3 seconds
    setInterval(syncServerState, 3000);
})();
</script>
@endsection
