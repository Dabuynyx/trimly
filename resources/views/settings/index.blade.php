@extends('layouts.app')

@section('title', 'Settings')
@section('heading', 'Settings')

@section('content')
<div class="form-page" style="max-width:1100px;margin:0 auto">
    @include('settings._nav')

    @if ($errors->any())
        <div class="error" style="margin-bottom:20px;border-radius:12px;padding:16px 20px">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="success-message" style="margin-bottom:20px;border-radius:12px;padding:16px 20px">{{ session('success') }}</div>
    @endif

    @php
        $settingsUpdateAction = request()->is('workspace/*') ? url('/workspace/settings') : route('settings.update');
        $featuresUpdateAction = request()->is('workspace/*') ? url('/workspace/settings/features') : route('settings.features.update');
        $baseUrl = request()->is('workspace/*') ? url('/workspace/settings') : route('settings.index');
    @endphp

    {{-- Main Workspace Settings Form --}}
    <form method="POST" action="{{ $settingsUpdateAction }}" id="general-settings-form">
        @csrf
        @method('PUT')
        <input type="hidden" name="_redirect" value="{{ $baseUrl }}">

        {{-- Floating / Sticky Quick Action Bar to eliminate long scrolling --}}
        <div class="settings-floating-action-bar" style="position:sticky;top:16px;z-index:90;display:flex;align-items:center;justify-content:space-between;background:rgba(255,255,255,0.92);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border:1px solid #cbd5e1;border-radius:12px;padding:10px 18px;margin-bottom:20px;box-shadow:0 4px 16px rgba(15,23,42,0.08);flex-wrap:wrap;gap:10px">
            <div style="display:flex;align-items:center;gap:12px">
                <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;background:#eef2ff;color:#4f46e5;font-size:14px">⚙</span>
                <div>
                    <strong style="font-size:13px;color:#0f172a">Workspace Settings</strong>
                    <span style="font-size:12px;color:#64748b;margin-left:6px;display:none;font-weight:500" class="sm:inline">Save changes anytime without scrolling</span>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:10px">
                <button type="submit" form="general-settings-form" class="primary-button" style="padding:8px 18px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;box-shadow:0 1px 3px rgba(0,0,0,0.1)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    <span>Save Settings</span>
                </button>
            </div>
        </div>

        {{-- Workspace Profile Bento Card --}}
        <section class="settings-bento-card" id="general-section" style="scroll-margin-top:140px">
            <div class="settings-card-header">
                <h2>Workspace Profile</h2>
                <p>General business information, display naming, and operational identity.</p>
            </div>

            <div class="form-grid">
                <div class="field full">
                    <label for="business_name" style="font-weight:600;font-size:13px;color:#1e293b">Business / Workspace Name</label>
                    <input
                        id="business_name"
                        type="text"
                        name="business_name"
                        value="{{ old('business_name', $settings['business_name'] ?? '') }}"
                        placeholder="Salon Raffat"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                    <span class="field-helper">This name appears throughout your dashboard sidebar, page titles, and customer receipts.</span>
                </div>

                <div class="field full">
                    <label for="manager_label" style="font-weight:600;font-size:13px;color:#1e293b">Manager Display Label</label>
                    <input
                        id="manager_label"
                        type="text"
                        name="manager_label"
                        value="{{ old('manager_label', $settings['manager_label'] ?? 'Manager') }}"
                        placeholder="Manager"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                    <span class="field-helper">Display title for managers (e.g. "Shop Owner", "Salon Manager"). The underlying authorization role remains "manager".</span>
                </div>

                <div class="field full">
                    <label for="workspace_name" style="font-weight:600;font-size:13px;color:#1e293b">Workspace Secondary Name</label>
                    <input
                        id="workspace_name"
                        type="text"
                        name="workspace_name"
                        value="{{ old('workspace_name', $settings['workspace_name'] ?? '') }}"
                        placeholder="My Barber Shop"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                </div>

                <div class="field">
                    <label for="workspace_email" style="font-weight:600;font-size:13px;color:#1e293b">Administrative Contact Email</label>
                    <input
                        id="workspace_email"
                        type="email"
                        name="workspace_email"
                        value="{{ old('workspace_email', $settings['workspace_email'] ?? '') }}"
                        placeholder="hello@example.com"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                </div>

                <div class="field">
                    <label for="workspace_phone" style="font-weight:600;font-size:13px;color:#1e293b">Administrative Contact Phone</label>
                    <input
                        id="workspace_phone"
                        type="text"
                        name="workspace_phone"
                        value="{{ old('workspace_phone', $settings['workspace_phone'] ?? '') }}"
                        placeholder="+1 (555) 000-0000"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                </div>

                <div class="field">
                    <label for="timezone" style="font-weight:600;font-size:13px;color:#1e293b">Workspace Timezone</label>
                    <select id="timezone" name="timezone" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                        @php
                            $selectedTz = old('timezone', $settings['timezone'] ?? 'Asia/Amman');
                            $priorityTimezones = [
                                'Asia/Amman' => 'Amman, Jordan (GMT+3)',
                                'Asia/Dubai' => 'Dubai / UAE (GST, GMT+4)',
                                'Asia/Riyadh' => 'Riyadh / Saudi Arabia (GMT+3)',
                                'Asia/Beirut' => 'Beirut / Lebanon (GMT+2/3)',
                                'Asia/Jerusalem' => 'Jerusalem (GMT+2/3)',
                                'Africa/Cairo' => 'Cairo / Egypt (GMT+2/3)',
                                'Europe/London' => 'London / UK (GMT/BST)',
                                'Europe/Paris' => 'Paris / Western Europe (CET/CEST)',
                                'Europe/Berlin' => 'Berlin / Germany (CET/CEST)',
                                'Europe/Istanbul' => 'Istanbul / Turkey (GMT+3)',
                                'America/New_York' => 'Eastern Time (US & Canada, ET)',
                                'America/Chicago' => 'Central Time (US & Canada, CT)',
                                'America/Denver' => 'Mountain Time (US & Canada, MT)',
                                'America/Los_Angeles' => 'Pacific Time (US & Canada, PT)',
                                'America/Toronto' => 'Toronto (ET)',
                                'America/Sao_Paulo' => 'São Paulo / Brazil (BRT)',
                                'Asia/Singapore' => 'Singapore (SGT, GMT+8)',
                                'Asia/Tokyo' => 'Tokyo / Japan (JST, GMT+9)',
                                'Asia/Hong_Kong' => 'Hong Kong (HKT, GMT+8)',
                                'Australia/Sydney' => 'Sydney / Australia (AEST/AEDT)',
                                'UTC' => 'Coordinated Universal Time (UTC)',
                            ];
                            $allIdentifiers = \DateTimeZone::listIdentifiers();
                        @endphp
                        <optgroup label="Popular & Regional Timezones">
                            @foreach ($priorityTimezones as $val => $lbl)
                                <option value="{{ $val }}" {{ $selectedTz === $val ? 'selected' : '' }}>
                                    {{ $lbl }}
                                </option>
                            @endforeach
                        </optgroup>
                        <optgroup label="All Global Timezones">
                            @foreach ($allIdentifiers as $tzId)
                                @if(!isset($priorityTimezones[$tzId]))
                                    <option value="{{ $tzId }}" {{ $selectedTz === $tzId ? 'selected' : '' }}>
                                        {{ str_replace('_', ' ', $tzId) }}
                                    </option>
                                @endif
                            @endforeach
                        </optgroup>
                    </select>
                </div>

                @if (auth()->user()->hasFeature('branches') && $branches->count() > 1)
                    <div class="field">
                        <label for="default_branch_id" style="font-weight:600;font-size:13px;color:#1e293b">Primary Default Branch</label>
                        <select id="default_branch_id" name="default_branch_id" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="">None</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('default_branch_id', $settings['default_branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </section>

        {{-- Customer Booking Policies Bento Card --}}
        <section class="settings-bento-card">
            <div class="settings-card-header">
                <h2>Customer Booking Policies</h2>
                <p>Configure appointment rules, cancellation/rescheduling windows, and limits for customers.</p>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="booking_allow_cancellation" style="font-weight:600;font-size:13px;color:#1e293b">Allow Customer Cancellations</label>
                    <select id="booking_allow_cancellation" name="booking_allow_cancellation" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                        <option value="1" {{ (string) old('booking_allow_cancellation', $settings['booking_allow_cancellation'] ?? '1') === '1' ? 'selected' : '' }}>Allowed</option>
                        <option value="0" {{ (string) old('booking_allow_cancellation', $settings['booking_allow_cancellation'] ?? '1') === '0' ? 'selected' : '' }}>Disabled</option>
                    </select>
                    <span class="field-helper">When disabled, customers cannot cancel appointments from the self-service portal.</span>
                </div>

                <div class="field">
                    <label for="booking_min_cancellation_hours" style="font-weight:600;font-size:13px;color:#1e293b">Min Cancellation Notice (hours)</label>
                    <input
                        id="booking_min_cancellation_hours"
                        type="number"
                        name="booking_min_cancellation_hours"
                        min="0"
                        max="720"
                        value="{{ old('booking_min_cancellation_hours', $settings['booking_min_cancellation_hours'] ?? '2') }}"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                    <span class="field-helper">Hours before appointment time required to cancel (e.g. 2 hours).</span>
                </div>

                <div class="field">
                    <label for="booking_allow_rescheduling" style="font-weight:600;font-size:13px;color:#1e293b">Allow Customer Rescheduling</label>
                    <select id="booking_allow_rescheduling" name="booking_allow_rescheduling" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                        <option value="1" {{ (string) old('booking_allow_rescheduling', $settings['booking_allow_rescheduling'] ?? '1') === '1' ? 'selected' : '' }}>Allowed</option>
                        <option value="0" {{ (string) old('booking_allow_rescheduling', $settings['booking_allow_rescheduling'] ?? '1') === '0' ? 'selected' : '' }}>Disabled</option>
                    </select>
                    <span class="field-helper">When disabled, customers cannot reschedule appointments via self-service.</span>
                </div>

                <div class="field">
                    <label for="booking_min_rescheduling_hours" style="font-weight:600;font-size:13px;color:#1e293b">Min Rescheduling Notice (hours)</label>
                    <input
                        id="booking_min_rescheduling_hours"
                        type="number"
                        name="booking_min_rescheduling_hours"
                        min="0"
                        max="720"
                        value="{{ old('booking_min_rescheduling_hours', $settings['booking_min_rescheduling_hours'] ?? '2') }}"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                    <span class="field-helper">Hours before appointment time required to reschedule.</span>
                </div>

                <div class="field">
                    <label for="booking_max_future_days" style="font-weight:600;font-size:13px;color:#1e293b">Booking Horizon (days in advance)</label>
                    <input
                        id="booking_max_future_days"
                        type="number"
                        name="booking_max_future_days"
                        min="1"
                        max="365"
                        value="{{ old('booking_max_future_days', $settings['booking_max_future_days'] ?? '30') }}"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                    <span class="field-helper">Maximum number of days ahead customers are allowed to book (default 30).</span>
                </div>

                <div class="field">
                    <label for="booking_allow_same_day" style="font-weight:600;font-size:13px;color:#1e293b">Allow Same-Day Bookings</label>
                    <select id="booking_allow_same_day" name="booking_allow_same_day" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                        <option value="1" {{ (string) old('booking_allow_same_day', $settings['booking_allow_same_day'] ?? '1') === '1' ? 'selected' : '' }}>Allowed</option>
                        <option value="0" {{ (string) old('booking_allow_same_day', $settings['booking_allow_same_day'] ?? '1') === '0' ? 'selected' : '' }}>Disallowed (Next-day onward)</option>
                    </select>
                    <span class="field-helper">Control whether customers can book appointments for today.</span>
                </div>

                <div class="field">
                    <label for="booking_lead_time_minutes" style="font-weight:600;font-size:13px;color:#1e293b">Lead Time Cutoff (minutes)</label>
                    <input
                        id="booking_lead_time_minutes"
                        type="number"
                        name="booking_lead_time_minutes"
                        min="0"
                        max="1440"
                        value="{{ old('booking_lead_time_minutes', $settings['booking_lead_time_minutes'] ?? '30') }}"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                    <span class="field-helper">Minimum minutes between now and slot time (prevents last-second walk-ins).</span>
                </div>

                <div class="field">
                    <label for="booking_buffer_minutes" style="font-weight:600;font-size:13px;color:#1e293b">Appointment Buffer (minutes)</label>
                    <input
                        id="booking_buffer_minutes"
                        type="number"
                        name="booking_buffer_minutes"
                        min="0"
                        max="120"
                        value="{{ old('booking_buffer_minutes', $settings['booking_buffer_minutes'] ?? '0') }}"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                    <span class="field-helper">Rest / cleanup time padded after each appointment before next slot.</span>
                </div>

                <div class="field full">
                    <label for="booking_max_upcoming_per_customer" style="font-weight:600;font-size:13px;color:#1e293b">Max Upcoming Bookings Per Customer</label>
                    <input
                        id="booking_max_upcoming_per_customer"
                        type="number"
                        name="booking_max_upcoming_per_customer"
                        min="1"
                        max="50"
                        value="{{ old('booking_max_upcoming_per_customer', $settings['booking_max_upcoming_per_customer'] ?? '5') }}"
                        style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                    >
                    <span class="field-helper">Limit active upcoming bookings a single customer can have concurrently.</span>
                </div>
            </div>

            <div class="form-actions" style="margin-top:24px;padding-top:18px;border-top:1px solid #f1f3f7">
                <button type="submit" class="primary-button" style="padding:10px 24px;font-size:13px;font-weight:600;border-radius:10px;box-shadow:0 1px 2px 0 rgba(0,0,0,0.05)">Save Settings</button>
            </div>
        </section>
    </form>

    {{-- Single-Scroll Continuous Container (Stitched sections for Single Scroll View) --}}
    <div id="settings-single-scroll-container" style="display:none;margin-top:24px">
        {{-- Section 2: Features --}}
        <div id="features-section" style="scroll-margin-top:140px">
            <form method="POST" action="{{ $featuresUpdateAction }}" id="scroll-features-form">
                @csrf
                <input type="hidden" name="_redirect" value="{{ $baseUrl }}#features-section">
                <input type="hidden" name="features_present" value="1">

                <section class="settings-bento-card" id="features">
                    <div class="settings-card-header" style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px">
                        <div>
                            <h2>Features</h2>
                            <p>Enable or disable features for your workspace. Toggling features updates your navigation and permissions dynamically.</p>
                        </div>
                        <button type="submit" class="primary-button" style="padding:8px 18px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;box-shadow:0 1px 2px rgba(0,0,0,0.05)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            <span>Save Features</span>
                        </button>
                    </div>

                    @php
                        $catalogFeatures = \App\Services\FeatureCatalog::all();
                    @endphp

                    <div style="display:flex;flex-direction:column;gap:12px;margin-top:16px">
                        @foreach ($availableFeatures as $key => $label)
                            @php
                                $isEnabled = old('features_present')
                                    ? in_array($key, old('features', []), true)
                                    : ($features->get($key)?->enabled ?? true);
                                $description = $catalogFeatures[$key]['description'] ?? ucfirst(str_replace('_', ' ', $key));
                            @endphp
                            <div class="feature-toggle-row">
                                <div>
                                    <div style="font-size:14px;font-weight:650;color:#0f172a">{{ $label }}</div>
                                    <div class="field-helper">{{ $description }}</div>
                                </div>

                                <label class="settings-ios-toggle">
                                    <input
                                        type="checkbox"
                                        name="features[]"
                                        value="{{ $key }}"
                                        {{ $isEnabled ? 'checked' : '' }}
                                    >
                                    <span class="toggle-track">
                                        <span class="toggle-thumb"></span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <div class="form-actions" style="margin-top:24px;padding-top:18px;border-top:1px solid #f1f3f7">
                        <button type="submit" class="primary-button" style="padding:10px 24px;font-size:13px;font-weight:600;border-radius:10px;box-shadow:0 1px 2px 0 rgba(0,0,0,0.05)">Save Features</button>
                    </div>
                </section>
            </form>
        </div>

        {{-- Section 3: Business Hours --}}
        <div id="business-hours-section" style="scroll-margin-top:140px;margin-top:24px">
            @include('settings._business-hours-form')
        </div>

        {{-- Section 4: Website & Branding Builder --}}
        <div id="website-section" style="scroll-margin-top:140px;margin-top:24px">
            @php
                $isWorkspace = request()->is('workspace/*');
                $updateAction = $isWorkspace ? url('/workspace/settings/website') : route('settings.website.update');
                $uploadMediaAction = $isWorkspace ? url('/workspace/settings/website/media') : route('settings.website.media.upload');
                $publicWebsiteUrl = route('tenant.website', $tenant->slug);
            @endphp
            @include('settings._website-form')
        </div>
    </div>
</div>

@include('settings._website-script')
@endsection

