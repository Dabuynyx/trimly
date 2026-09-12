@extends('platform.layouts.app')

@section('title', 'System Settings')
@section('eyebrow', 'SYSTEM')
@section('heading', 'System Settings')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Configure platform-wide defaults, appearance, and system-level behaviors.</p>
    </div>
</div>

<div class="settings-grid">
    {{-- Appearance Section --}}
    <section class="settings-card">
        <div class="settings-card-header">
            <div class="settings-card-icon appearance">
                <span>🎨</span>
            </div>
            <div>
                <h2>System Appearance</h2>
                <p>Customize platform-wide default theme colors applied across the system.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('platform.settings.appearance') }}">
            @csrf
            <div class="settings-form">
                <div class="color-field">
                    <label for="primary_color">Primary Brand Color</label>
                    <div class="color-input-wrap">
                        <input type="color" id="primary_color" name="primary_color" value="{{ $primaryColor }}" class="color-picker">
                        <input type="text" value="{{ $primaryColor }}" class="color-hex" readonly data-color-hex-for="primary_color">
                    </div>
                </div>
                <div class="color-field">
                    <label for="secondary_color">Secondary Brand Color</label>
                    <div class="color-input-wrap">
                        <input type="color" id="secondary_color" name="secondary_color" value="{{ $secondaryColor }}" class="color-picker">
                        <input type="text" value="{{ $secondaryColor }}" class="color-hex" readonly data-color-hex-for="secondary_color">
                    </div>
                </div>
                <div class="color-preview">
                    <span class="color-preview-label">Live Preview</span>
                    <div class="color-preview-swatches">
                        <span class="color-preview-swatch primary" style="background-color: {{ $primaryColor }};" data-preview="primary_color"></span>
                        <span class="color-preview-swatch secondary" style="background-color: {{ $secondaryColor }};" data-preview="secondary_color"></span>
                    </div>
                </div>
            </div>
            <div class="settings-card-footer">
                <button type="submit" class="primary-button">Save Appearance</button>
            </div>
        </form>
    </section>

    {{-- General Settings Section --}}
    <section class="settings-card">
        <div class="settings-card-header">
            <div class="settings-card-icon general">
                <span>⚙</span>
            </div>
            <div>
                <h2>Platform Registration</h2>
                <p>Manage platform-wide onboarding and tenant registration.</p>
            </div>
        </div>

        <form method="POST" action="{{ route('platform.settings.update') }}">
            @csrf
            <div class="toggle-list">
                <div class="toggle-item">
                    <div class="toggle-info">
                        <span class="toggle-label">Public Registration</span>
                        <span class="toggle-description">Controls whether new businesses can register themselves through the public registration page.</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="allow_registration" value="1" {{ $allowRegistration ? 'checked' : '' }}>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div style="margin-top: 14px; padding: 10px 14px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 13px; color: #475569; display: flex; align-items: center; gap: 8px;">
                <span class="status-badge {{ $allowRegistration ? 'active' : 'suspended' }}" style="font-size: 10px; padding: 2px 7px;">
                    <span></span> {{ $allowRegistration ? 'Enabled' : 'Disabled' }}
                </span>
                <span>
                    @if ($allowRegistration)
                        Public registration is active. Visitors can access <code>/register</code> to create a workspace.
                    @else
                        Disabling public registration blocks access to <code>/register</code> and rejects new registrations.
                    @endif
                </span>
            </div>
            <div class="settings-card-footer">
                <button type="submit" class="primary-button">Save Settings</button>
            </div>
        </form>
    </section>

    {{-- System Maintenance Status (Informational) --}}
    <section class="settings-card">
        <div class="settings-card-header">
            <div class="settings-card-icon" style="background: #f1f5f9; color: #475569;">
                <span>🛠</span>
            </div>
            <div>
                <h2>Maintenance Status</h2>
                <p>Platform operational state and scheduling.</p>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;gap:12px;flex-wrap:wrap;">
                <div style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:200px;">
                    <span style="font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">Current State</span>
                    <span id="settings-maintenance-desc" style="font-size:13px;color:#334155;">
                        @if ($maintenanceMode)
                            Platform is currently suspended for active maintenance.
                        @elseif ($isScheduled && $scheduledDetails)
                            Pending scheduled maintenance: Starts {{ $scheduledDetails['scheduled_start']->format('M j, Y H:i T') }} ({{ $scheduledDetails['time_until_start'] }}). Workspaces will be suspended automatically.
                        @else
                            All system services and client workspaces are operating normally.
                        @endif
                    </span>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div id="settings-maintenance-badge">
                        @if ($maintenanceMode)
                            <span class="status-badge suspended" style="font-size:10px;padding:3px 8px;"><span></span> Active Now</span>
                        @elseif ($isScheduled)
                            <span class="status-badge suspended" style="font-size:10px;padding:3px 8px;background:#ede9fe;color:#5b21b6;border-color:#c4b5fd;"><span></span> Scheduled</span>
                        @else
                            <span class="status-badge active" style="font-size:10px;padding:3px 8px;"><span></span> Operational (OFF)</span>
                        @endif
                    </div>
                    <form method="POST" action="{{ $maintenanceMode ? route('platform.maintenance.disable') : route('platform.maintenance.enable') }}" id="settings-maintenance-form" style="margin:0;display:inline-flex;align-items:center;">
                        @csrf
                        <input type="hidden" name="schedule_mode" value="immediate">
                        <input type="hidden" name="reason" value="Settings Quick Switch">
                        <input type="hidden" name="source" value="settings_quick_switch">
                        <input type="hidden" name="redirect_to" value="settings">
                        <label class="toggle-switch" title="{{ $maintenanceMode ? 'Turn off maintenance mode' : 'Turn on maintenance mode' }}" style="margin:0;cursor:pointer;">
                            <input type="checkbox" id="settings-maintenance-toggle" {{ $maintenanceMode ? 'checked' : '' }} onchange="if (confirm(this.checked ? 'EMERGENCY CONFIRMATION: Activate maintenance mode immediately? All client workspace traffic will be blocked with HTTP 503.' : 'CONFIRMATION: Are you sure you want to disable maintenance mode and restore access to all client workspaces?')) { this.form.submit(); } else { this.checked = !this.checked; }">
                            <span class="toggle-slider"></span>
                        </label>
                    </form>
                </div>
            </div>

            <p style="font-size:12px;color:#64748b;margin:0;line-height:1.5;">
                Maintenance operations, emergency suspension, scheduled windows, and service bypass controls are managed canonically in the dedicated Maintenance module.
            </p>

            <div style="margin-top:auto;padding-top:12px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                @if ($maintenanceMode)
                    <button type="submit" form="settings-maintenance-form" class="primary-button" style="min-height:34px;padding:0 14px;font-size:12px;font-weight:600;background:#16a34a;border-color:#16a34a;color:#ffffff;box-shadow:0 2px 8px rgba(22,163,74,0.25);cursor:pointer;display:inline-flex;align-items:center;gap:6px;" onclick="return confirm('CONFIRMATION: Are you sure you want to disable maintenance mode and restore access to all client workspaces?');">
                        <span>✓</span> Turn Off Maintenance Mode
                    </button>
                @else
                    <button type="submit" form="settings-maintenance-form" class="primary-button" style="min-height:34px;padding:0 14px;font-size:12px;font-weight:600;background:#dc2626;border-color:#dc2626;color:#ffffff;box-shadow:0 2px 8px rgba(220,38,38,0.25);cursor:pointer;display:inline-flex;align-items:center;gap:6px;" onclick="return confirm('EMERGENCY CONFIRMATION: Activate maintenance mode immediately? All client workspace traffic will be blocked with HTTP 503.');">
                        <span>⚠</span> Turn On Maintenance Mode
                    </button>
                @endif

                <a href="{{ route('platform.maintenance.index') }}" class="secondary-button" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;font-size:12px;">
                    <span>🛠</span> Manage in Maintenance Control Center &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- System Audit & Governance (Informational) --}}
    <section class="settings-card">
        <div class="settings-card-header">
            <div class="settings-card-icon" style="background: #eff6ff; color: #2563eb;">
                <span>📋</span>
            </div>
            <div>
                <h2>Audit & Governance</h2>
                <p>Platform audit trails and compliance logging.</p>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <span style="font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;">Audit Status</span>
                    <span style="font-size:13px;color:#334155;">
                        Immutable audit logging is continuously enforced system-wide.
                    </span>
                </div>
                <div>
                    <span class="status-badge active" style="font-size:10px;padding:3px 8px;"><span></span> Continuous</span>
                </div>
            </div>

            <p style="font-size:12px;color:#64748b;margin:0;line-height:1.5;">
                All administrative changes, tenant actions, and security events are cryptographically recorded in the platform audit journal. Auditing cannot be disabled.
            </p>

            <div style="margin-top:auto;padding-top:12px;border-top:1px solid #f1f5f9;">
                <a href="{{ route('platform.audit.index') }}" class="secondary-button" style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;font-size:13px;">
                    <span>📋</span> Open Platform Audit Dashboard &rarr;
                </a>
            </div>
        </div>
    </section>
</div>
@endsection
