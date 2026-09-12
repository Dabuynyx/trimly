@extends('layouts.app')

@section('title', 'Settings')
@section('heading', 'Settings')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <p>Manage your workspace configuration.</p>
    </div>

    @if ($errors->any())
        <div class="error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="success-message">{{ session('success') }}</div>
    @endif

    <div style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap">
        <a href="{{ route('settings.index') }}" class="secondary-button" style="border-radius:8px;font-size:11px;padding:8px 14px">Workspace</a>
        <a href="{{ route('settings.website.index') }}" class="secondary-button" style="border-radius:8px;font-size:11px;padding:8px 14px">Website</a>
        <a href="{{ route('settings.business-hours.index') }}" class="secondary-button" style="border-radius:8px;font-size:11px;padding:8px 14px">Business Hours</a>
        <a href="{{ route('settings.index') }}#features" class="secondary-button" style="border-radius:8px;font-size:11px;padding:8px 14px">Features</a>
    </div>

    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Workspace settings</h2>
                <p>General workspace configuration.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="business_name">Business / Workspace Name</label>
                        <input
                            id="business_name"
                            type="text"
                            name="business_name"
                            value="{{ old('business_name', $settings['business_name'] ?? '') }}"
                            placeholder="Salon Raffat"
                        >
                        <span class="field-hint">This name appears in your dashboard sidebar and workspace card.</span>
                    </div>

                    <div class="field full">
                        <label for="manager_label">Manager Display Label</label>
                        <input
                            id="manager_label"
                            type="text"
                            name="manager_label"
                            value="{{ old('manager_label', $settings['manager_label'] ?? 'Manager') }}"
                            placeholder="Manager"
                        >
                        <span class="field-hint">The display label for the manager role. The underlying authorization role remains "manager".</span>
                    </div>

                    <div class="field full">
                        <label for="workspace_name">Workspace name</label>
                        <input
                            id="workspace_name"
                            type="text"
                            name="workspace_name"
                            value="{{ old('workspace_name', $settings['workspace_name'] ?? '') }}"
                            placeholder="My Barber Shop"
                        >
                    </div>

                    <div class="field">
                        <label for="workspace_email">Contact email</label>
                        <input
                            id="workspace_email"
                            type="email"
                            name="workspace_email"
                            value="{{ old('workspace_email', $settings['workspace_email'] ?? '') }}"
                            placeholder="hello@example.com"
                        >
                    </div>

                    <div class="field">
                        <label for="workspace_phone">Contact phone</label>
                        <input
                            id="workspace_phone"
                            type="text"
                            name="workspace_phone"
                            value="{{ old('workspace_phone', $settings['workspace_phone'] ?? '') }}"
                            placeholder="+1 (555) 000-0000"
                        >
                    </div>

                    <div class="field">
                        <label for="timezone">Timezone</label>
                        <select id="timezone" name="timezone">
                            @php
                                $zones = [
                                    'UTC' => 'UTC',
                                    'America/New_York' => 'Eastern Time',
                                    'America/Chicago' => 'Central Time',
                                    'America/Denver' => 'Mountain Time',
                                    'America/Los_Angeles' => 'Pacific Time',
                                    'Europe/London' => 'London',
                                    'Europe/Paris' => 'Paris',
                                    'Asia/Dubai' => 'Dubai',
                                    'Asia/Singapore' => 'Singapore',
                                ];
                            @endphp
                            @foreach ($zones as $value => $label)
                                <option value="{{ $value }}" {{ old('timezone', $settings['timezone'] ?? '') === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="default_branch_id">Default branch</label>
                        <select id="default_branch_id" name="default_branch_id">
                            <option value="">None</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('default_branch_id', $settings['default_branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <h2 style="margin-top:28px;padding-top:20px;border-top:1px solid #eef0f4">Customer Booking Policies</h2>
                <p>Configure appointment rules, cancellation/rescheduling windows, and limits for customers.</p>

                <div class="form-grid" style="margin-top:16px">
                    <div class="field">
                        <label for="booking_allow_cancellation">Allow Customer Cancellations</label>
                        <select id="booking_allow_cancellation" name="booking_allow_cancellation">
                            <option value="1" {{ (string) old('booking_allow_cancellation', $settings['booking_allow_cancellation'] ?? '1') === '1' ? 'selected' : '' }}>Allowed</option>
                            <option value="0" {{ (string) old('booking_allow_cancellation', $settings['booking_allow_cancellation'] ?? '1') === '0' ? 'selected' : '' }}>Disabled</option>
                        </select>
                        <span class="field-hint">When disabled, customers cannot cancel appointments from the portal.</span>
                    </div>

                    <div class="field">
                        <label for="booking_min_cancellation_hours">Min Cancellation Notice (hours)</label>
                        <input
                            id="booking_min_cancellation_hours"
                            type="number"
                            name="booking_min_cancellation_hours"
                            min="0"
                            max="720"
                            value="{{ old('booking_min_cancellation_hours', $settings['booking_min_cancellation_hours'] ?? '2') }}"
                        >
                        <span class="field-hint">Hours before appointment time required to cancel (e.g. 2 hours).</span>
                    </div>

                    <div class="field">
                        <label for="booking_allow_rescheduling">Allow Customer Rescheduling</label>
                        <select id="booking_allow_rescheduling" name="booking_allow_rescheduling">
                            <option value="1" {{ (string) old('booking_allow_rescheduling', $settings['booking_allow_rescheduling'] ?? '1') === '1' ? 'selected' : '' }}>Allowed</option>
                            <option value="0" {{ (string) old('booking_allow_rescheduling', $settings['booking_allow_rescheduling'] ?? '1') === '0' ? 'selected' : '' }}>Disabled</option>
                        </select>
                        <span class="field-hint">When disabled, customers cannot reschedule appointments.</span>
                    </div>

                    <div class="field">
                        <label for="booking_min_rescheduling_hours">Min Rescheduling Notice (hours)</label>
                        <input
                            id="booking_min_rescheduling_hours"
                            type="number"
                            name="booking_min_rescheduling_hours"
                            min="0"
                            max="720"
                            value="{{ old('booking_min_rescheduling_hours', $settings['booking_min_rescheduling_hours'] ?? '2') }}"
                        >
                        <span class="field-hint">Hours before appointment time required to reschedule.</span>
                    </div>

                    <div class="field">
                        <label for="booking_max_future_days">Booking Horizon (days in advance)</label>
                        <input
                            id="booking_max_future_days"
                            type="number"
                            name="booking_max_future_days"
                            min="1"
                            max="365"
                            value="{{ old('booking_max_future_days', $settings['booking_max_future_days'] ?? '30') }}"
                        >
                        <span class="field-hint">Maximum number of days ahead customers are allowed to book (default 30).</span>
                    </div>

                    <div class="field">
                        <label for="booking_allow_same_day">Allow Same-Day Bookings</label>
                        <select id="booking_allow_same_day" name="booking_allow_same_day">
                            <option value="1" {{ (string) old('booking_allow_same_day', $settings['booking_allow_same_day'] ?? '1') === '1' ? 'selected' : '' }}>Allowed</option>
                            <option value="0" {{ (string) old('booking_allow_same_day', $settings['booking_allow_same_day'] ?? '1') === '0' ? 'selected' : '' }}>Disallowed (Next-day onward)</option>
                        </select>
                        <span class="field-hint">Control whether customers can book appointments for today.</span>
                    </div>

                    <div class="field">
                        <label for="booking_lead_time_minutes">Lead Time Cutoff (minutes)</label>
                        <input
                            id="booking_lead_time_minutes"
                            type="number"
                            name="booking_lead_time_minutes"
                            min="0"
                            max="1440"
                            value="{{ old('booking_lead_time_minutes', $settings['booking_lead_time_minutes'] ?? '30') }}"
                        >
                        <span class="field-hint">Minimum minutes between now and slot time (e.g. 30 min prevents last-minute walk-ins).</span>
                    </div>

                    <div class="field">
                        <label for="booking_buffer_minutes">Appointment Buffer (minutes)</label>
                        <input
                            id="booking_buffer_minutes"
                            type="number"
                            name="booking_buffer_minutes"
                            min="0"
                            max="120"
                            value="{{ old('booking_buffer_minutes', $settings['booking_buffer_minutes'] ?? '0') }}"
                        >
                        <span class="field-hint">Rest / cleanup time padded after each appointment before next slot.</span>
                    </div>

                    <div class="field">
                        <label for="booking_max_upcoming_per_customer">Max Upcoming Bookings Per Customer</label>
                        <input
                            id="booking_max_upcoming_per_customer"
                            type="number"
                            name="booking_max_upcoming_per_customer"
                            min="1"
                            max="50"
                            value="{{ old('booking_max_upcoming_per_customer', $settings['booking_max_upcoming_per_customer'] ?? '5') }}"
                        >
                        <span class="field-hint">Limit active upcoming bookings a single customer can have concurrently.</span>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="primary-button">Save settings</button>
            </div>
        </section>
    </form>

    <form method="POST" action="{{ route('settings.features.update') }}" id="features-form" style="margin-top:24px">
        @csrf
        <input type="hidden" name="features_present" value="1">
        <section class="panel branch-form-card" id="features">
            <div class="form-section">
                <h2>Features</h2>
                <p>Enable or disable features for your workspace.</p>

                <div style="display:flex;flex-direction:column;gap:16px;margin-top:16px">
                    @foreach ($availableFeatures as $key => $label)
                        @php
                            $isEnabled = old('features_present')
                                ? in_array($key, old('features', []), true)
                                : ($features->get($key)?->enabled ?? true);
                        @endphp
                        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;background:#fafbfc;border-radius:10px;border:1px solid #eef0f4">
                            <div>
                                <div style="font-size:14px;font-weight:600;color:#1a1d2e">{{ $label }}</div>
                                <div style="font-size:12px;color:#6f7487;margin-top:2px">{{ ucfirst(str_replace('_', ' ', $key)) }}</div>
                            </div>
                            <label class="switch" style="position:relative;display:inline-block;width:44px;height:24px;cursor:pointer">
                                <input type="checkbox" name="features[]" value="{{ $key }}" {{ $isEnabled ? 'checked' : '' }} style="opacity:0;width:0;height:0">
                                <span style="position:absolute;top:0;left:0;right:0;bottom:0;background-color:#e7e8ef;border-radius:24px;transition:.3s"></span>
                                <span style="position:absolute;top:2px;left:2px;width:20px;height:20px;background-color:white;border-radius:50%;transition:.3s;box-shadow:0 1px 3px rgba(0,0,0,.15)"></span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="primary-button">Save features</button>
            </div>
        </section>
    </form>

    <style>
        .field-hint {
            display: block;
            font-size: 11px;
            color: #6f7487;
            margin-top: 4px;
        }
        .switch input:checked + span:first-of-type {
            background-color: #7c3aed;
        }
        .switch input:checked + span:first-of-type + span {
            transform: translateX(20px);
        }
    </style>
@endsection
