@extends('layouts.app')

@section('title', 'Reports')
@section('heading', 'Reports')

@section('content')
<style>
    /* Premium SaaS Reports Dashboard Styles */
    .reports-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
        width: 100%;
        max-width: 100%;
    }

    .reports-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .reports-title {
        font-size: 19px;
        font-weight: 800;
        color: #171a2b;
        letter-spacing: -0.5px;
        margin: 0;
    }

    .reports-subtitle {
        font-size: 12px;
        color: #73778a;
        margin: 2px 0 0 0;
    }

    /* Filter Toolbar (Clean Single-Line Horizontal Bar) */
    .reports-filter-card {
        background: #ffffff;
        border: 1px solid #e7e8ef;
        border-radius: 12px;
        padding: 10px 14px;
        box-shadow: 0 1px 3px rgba(24, 28, 55, 0.03);
    }

    .reports-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .filter-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f8f9fc;
        border: 1px solid #e2e4ed;
        border-radius: 8px;
        padding: 3px 8px;
        height: 34px;
    }

    .filter-label {
        font-size: 10px;
        font-weight: 700;
        color: #8b8f9f;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }

    .filter-input {
        background: transparent;
        border: none;
        outline: none;
        font-size: 12px;
        font-weight: 600;
        color: #1f2338;
        padding: 0;
        height: 100%;
        cursor: pointer;
    }

    .filter-select {
        background: transparent;
        border: none;
        outline: none;
        font-size: 12px;
        font-weight: 600;
        color: #1f2338;
        padding: 0 16px 0 0;
        height: 100%;
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 24 24' fill='none' stroke='%236f7487' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right center;
    }

    .dropdown-anchor {
        position: relative;
    }

    .more-filters-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 34px;
        padding: 0 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        border: 1px solid #e2e4ed;
        background: #f8f9fc;
        color: #434756;
    }

    .more-filters-btn.has-active {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #065f46;
    }

    .more-filters-btn:hover {
        background: #f1f3f9;
    }

    .more-filters-menu {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        z-index: 50;
        width: 290px;
        background: #ffffff;
        border: 1px solid #e2e4ed;
        border-radius: 12px;
        padding: 14px;
        box-shadow: 0 12px 30px rgba(20, 24, 45, 0.12);
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .more-filters-menu.hidden {
        display: none !important;
    }

    .menu-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 8px;
        border-bottom: 1px solid #f0f1f6;
    }

    .menu-header h4 {
        margin: 0;
        font-size: 12px;
        font-weight: 700;
        color: #171a2b;
    }

    .menu-close-btn {
        background: transparent;
        border: none;
        color: #8a8e9e;
        cursor: pointer;
        padding: 3px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
    }

    .menu-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .menu-field label {
        font-size: 11px;
        font-weight: 600;
        color: #6d7182;
    }

    .menu-field select {
        width: 100%;
        height: 34px;
        padding: 0 10px;
        border: 1px solid #e2e4ed;
        border-radius: 7px;
        background: #f8f9fc;
        font-size: 12px;
        font-weight: 500;
        color: #1f2338;
        outline: none;
    }

    .reset-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 32px;
        padding: 0 12px;
        border-radius: 8px;
        background: #ffffff;
        color: #55596b;
        font-size: 11px;
        font-weight: 600;
        border: 1px solid #e2e4ed;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .reset-btn:hover {
        background: #f8f9fc;
        color: #171a2b;
    }

    /* Active pills strip */
    .active-pills-strip {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid #f2f3f7;
    }

    .active-pill-tag {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 5px;
        background: #f0f2f8;
        color: #4a4e60;
        font-size: 10px;
        font-weight: 600;
    }

    /* 1x4 Summary Card Grid (Strict Single Row on Desktop) */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 14px;
        width: 100%;
    }

    .kpi-card {
        background: #ffffff;
        border: 1px solid #e7e8ef;
        border-radius: 12px;
        padding: 16px;
        box-shadow: 0 2px 4px rgba(24, 28, 55, 0.02);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .kpi-label {
        font-size: 12px;
        font-weight: 600;
        color: #717588;
    }

    .kpi-badge {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
    }

    .kpi-value {
        font-size: 24px;
        font-weight: 800;
        color: #171a2b;
        letter-spacing: -0.8px;
        margin: 8px 0 4px 0;
    }

    .kpi-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-top: 8px;
        border-top: 1px solid #f4f5f8;
        font-size: 10px;
        color: #8c90a0;
    }

    .trend-pill {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-weight: 700;
        font-size: 10px;
    }
    .trend-up { color: #10b981; }
    .trend-down { color: #f43f5e; }

    /* Compact Visualizer Cards */
    .card-panel {
        background: #ffffff;
        border: 1px solid #e7e8ef;
        border-radius: 12px;
        padding: 16px;
        box-shadow: 0 2px 4px rgba(24, 28, 55, 0.02);
    }

    .card-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
    }

    .card-panel-title {
        font-size: 14px;
        font-weight: 700;
        color: #171a2b;
        margin: 0;
    }

    .card-panel-subtitle {
        font-size: 11px;
        color: #8a8e9e;
        margin: 2px 0 0 0;
    }

    /* Stacked Status Bar & Compact Stat Pills */
    .status-bar-track {
        width: 100%;
        height: 10px;
        background: #f0f1f5;
        border-radius: 999px;
        overflow: hidden;
        display: flex;
        margin-bottom: 12px;
    }

    .status-bar-segment {
        height: 100%;
        transition: width 0.3s ease;
    }

    .status-pills-row {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 6px;
    }

    .status-stat-pill {
        border: 1px solid #e6e8f0;
        border-radius: 8px;
        padding: 6px 10px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: #fafafc;
    }

    .status-pill-head {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 10px;
        font-weight: 600;
        color: #55596b;
    }

    .status-indicator-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .status-pill-numbers {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        margin-top: 4px;
    }

    .status-pill-count {
        font-size: 14px;
        font-weight: 750;
        color: #171a2b;
    }

    .status-pill-pct {
        font-size: 9px;
        font-weight: 600;
        color: #9094a4;
    }

    /* Revenue Bar Chart Visualizer */
    .chart-container {
        display: flex;
        align-items: flex-end;
        gap: 4px;
        height: 80px;
        width: 100%;
        border-bottom: 1px solid #e7e8ef;
        padding-bottom: 2px;
        padding-top: 8px;
    }

    .chart-column-wrap {
        flex: 1;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        position: relative;
    }

    .chart-column-bar {
        width: 100%;
        border-radius: 3px 3px 0 0;
        transition: height 0.2s ease, background-color 0.15s ease;
    }

    .chart-tooltip {
        display: none;
        position: absolute;
        bottom: 100%;
        margin-bottom: 4px;
        z-index: 30;
        background: #171a2b;
        color: #ffffff;
        padding: 3px 6px;
        border-radius: 4px;
        font-size: 9px;
        font-weight: 600;
        white-space: nowrap;
        pointer-events: none;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    .chart-column-wrap:hover .chart-tooltip {
        display: block;
    }

    .chart-axis-labels {
        display: flex;
        justify-content: space-between;
        font-size: 9px;
        font-weight: 600;
        color: #9a9ea0;
        margin-top: 4px;
        padding: 0 4px;
    }

    /* 2-Column Bento Grid */
    .bento-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    /* Tabs Architecture for Condensed Tables Section */
    .reports-tabs-card {
        background: #ffffff;
        border: 1px solid #e7e8ef;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(24, 28, 55, 0.03);
        overflow: hidden;
    }

    .reports-tabs-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 16px;
        background: #fafafc;
        border-bottom: 1px solid #e7e8ef;
        flex-wrap: wrap;
        gap: 8px;
    }

    .tab-pills-nav {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .tab-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        background: transparent;
        color: #6d7182;
        transition: all 0.15s ease;
    }

    .tab-pill-btn:hover {
        color: #171a2b;
        background: #f0f1f6;
    }

    .tab-pill-btn.active {
        background: #ffffff;
        color: #171a2b;
        border-color: #e2e4ed;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    }

    .tab-badge {
        font-size: 10px;
        padding: 1px 6px;
        border-radius: 999px;
        background: #f0f1f6;
        color: #646878;
        font-weight: 700;
    }

    .tab-pill-btn.active .tab-badge {
        background: #ecfdf5;
        color: #065f46;
    }

    .tab-pane {
        display: none;
    }

    .tab-pane.active {
        display: block;
    }

    /* Enterprise SaaS Data Tables (Stripe Styled, Compact Row Height) */
    .saas-table-card {
        background: #ffffff;
        border: 1px solid #e7e8ef;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(24, 28, 55, 0.02);
    }

    .saas-table-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 16px;
        border-bottom: 1px solid #f0f1f6;
    }

    .saas-table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .saas-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .saas-table th {
        padding: 8px 14px;
        background: #fafafc;
        border-bottom: 1px solid #ededf2;
        color: #6d7182;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .saas-table td {
        padding: 9px 14px;
        border-bottom: 1px solid #f2f3f7;
        font-size: 12px;
        color: #1f2338;
        vertical-align: middle;
    }

    .saas-table tr:last-child td {
        border-bottom: none;
    }

    .saas-table tr:hover td {
        background: #fafbfe;
    }

    .table-avatar-badge {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #edf0fa;
        color: #4f546b;
        font-size: 10px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .table-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 7px;
        border-radius: 5px;
        font-size: 10px;
        font-weight: 600;
    }

    /* Responsive Breakpoints */
    @media (max-width: 1100px) {
        .kpi-grid {
            grid-template-columns: repeat(2, 1fr) !important;
        }
        .status-pills-row {
            grid-template-columns: repeat(4, 1fr);
        }
        .bento-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 768px) {
        .kpi-grid {
            grid-template-columns: 1fr !important;
        }
        .status-pills-row {
            grid-template-columns: repeat(2, 1fr);
        }
        .reports-filter-bar {
            flex-direction: column;
            align-items: stretch;
        }
        .filter-item {
            width: 100%;
        }
        .more-filters-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="reports-container">
    {{-- Header --}}
    <div class="reports-header">
        <div>
            <h1 class="reports-title">Reports &amp; Analytics</h1>
            <p class="reports-subtitle">Business insights across appointments, revenue, services, staff, and customers.</p>
        </div>
        <div>
            @if ($hasFilters)
                <a href="{{ route('reports.index') }}" class="reset-btn">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><path d="M18 6L6 18M6 6l12 12"/></svg>
                    <span>Clear filters</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Horizontal Auto-Submitting Filter Toolbar --}}
    <div class="reports-filter-card">
        <form method="GET" action="{{ route('reports.index') }}" id="reports-filter-form">
            <div class="reports-filter-bar">
                {{-- Date From --}}
                <div class="filter-item">
                    <span class="filter-label">From</span>
                    <input id="date_from" type="date" name="date_from" value="{{ $dateFrom }}" class="filter-input" onchange="this.form.submit()">
                </div>

                {{-- Date To --}}
                <div class="filter-item">
                    <span class="filter-label">To</span>
                    <input id="date_to" type="date" name="date_to" value="{{ $dateTo }}" class="filter-input" onchange="this.form.submit()">
                </div>

                {{-- Branch (Primary Filter) --}}
                <div class="filter-item" style="min-width: 130px;">
                    <span class="filter-label">Branch</span>
                    <select id="branch_id" name="branch_id" class="filter-select" onchange="this.form.submit()">
                        <option value="">All Branches</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" {{ (string) $branchId === (string) $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- More Filters Button & Dropdown --}}
                <div class="dropdown-anchor">
                    @php
                        $activeExtraCount = ($staffId ? 1 : 0) + ($serviceId ? 1 : 0) + ($status ? 1 : 0);
                    @endphp
                    <button type="button" id="more-filters-btn" onclick="toggleMoreFilters()" class="more-filters-btn {{ $activeExtraCount > 0 ? 'has-active' : '' }}">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        <span>More Filters</span>
                        @if ($activeExtraCount > 0)
                            <span style="background:#10b981;color:#fff;border-radius:999px;padding:1px 5px;font-size:9px;font-weight:700;">{{ $activeExtraCount }}</span>
                        @else
                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><polyline points="6 9 12 15 18 9"/></svg>
                        @endif
                    </button>

                    {{-- Floating Dropdown Menu --}}
                    <div id="more-filters-dropdown" class="more-filters-menu hidden">
                        <div class="menu-header">
                            <h4>Additional Filters</h4>
                            <button type="button" onclick="toggleMoreFilters()" class="menu-close-btn">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </div>

                        {{-- Staff --}}
                        <div class="menu-field">
                            <label for="staff_id">Staff Member</label>
                            <select id="staff_id" name="staff_id" onchange="this.form.submit()">
                                <option value="">All Staff</option>
                                @foreach ($staffMembers as $member)
                                    <option value="{{ $member->id }}" {{ (string) $staffId === (string) $member->id ? 'selected' : '' }}>
                                        {{ $member->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Service --}}
                        <div class="menu-field">
                            <label for="service_id">Service</label>
                            <select id="service_id" name="service_id" onchange="this.form.submit()">
                                <option value="">All Services</option>
                                @foreach ($services as $svc)
                                    <option value="{{ $svc->id }}" {{ (string) $serviceId === (string) $svc->id ? 'selected' : '' }}>
                                        {{ $svc->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Appointment Status --}}
                        <div class="menu-field">
                            <label for="status">Appointment Status</label>
                            <select id="status" name="status" onchange="this.form.submit()">
                                <option value="">All Statuses</option>
                                @foreach ($appointmentStatuses as $st)
                                    <option value="{{ $st->value }}" {{ $status === $st->value ? 'selected' : '' }}>
                                        {{ ucfirst(str_replace('_', ' ', $st->value)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Inline Secondary Quick-Submit Button if user prefers clicking --}}
                <div style="margin-left: auto;">
                    <button type="submit" style="display:none;" aria-hidden="true"></button>
                </div>
            </div>

            {{-- Active Filter Tags Row --}}
            @if ($hasFilters)
                <div class="active-pills-strip">
                    <span style="font-size:10px;font-weight:700;color:#8a8e9e;">Active:</span>
                    @if ($branchId)
                        @php $bObj = $branches->firstWhere('id', $branchId); @endphp
                        <span class="active-pill-tag">Branch: {{ $bObj?->name ?? $branchId }}</span>
                    @endif
                    @if ($staffId)
                        @php $sObj = $staffMembers->firstWhere('id', $staffId); @endphp
                        <span class="active-pill-tag">Staff: {{ $sObj?->name ?? $staffId }}</span>
                    @endif
                    @if ($serviceId)
                        @php $svcObj = $services->firstWhere('id', $serviceId); @endphp
                        <span class="active-pill-tag">Service: {{ $svcObj?->name ?? $serviceId }}</span>
                    @endif
                    @if ($status)
                        <span class="active-pill-tag">Status: {{ ucfirst(str_replace('_', ' ', $status)) }}</span>
                    @endif
                </div>
            @endif
        </form>
    </div>

    {{-- 1x4 Summary Card Grid (Strict Single Row on Desktop) --}}
    <div class="kpi-grid">
        {{-- Appointments --}}
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Appointments</span>
                <span class="kpi-badge" style="background:#fff7ed;color:#ea580c;">◷</span>
            </div>
            <div class="kpi-value">{{ number_format($appointmentCount) }}</div>
            <div class="kpi-foot">
                <span>In selected period</span>
                @if ($appointmentTrend)
                    <span class="trend-pill {{ $appointmentTrend['direction'] === 'up' ? 'trend-up' : 'trend-down' }}">
                        {{ $appointmentTrend['direction'] === 'up' ? '↑' : '↓' }} {{ $appointmentTrend['percentage'] }}%
                    </span>
                @else
                    <span>—</span>
                @endif
            </div>
        </div>

        {{-- Paid Revenue --}}
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Paid Revenue</span>
                <span class="kpi-badge" style="background:#ecfdf5;color:#10b981;">$</span>
            </div>
            <div class="kpi-value" style="color:#059669;">${{ number_format($revenue / 100, 2) }}</div>
            <div class="kpi-foot">
                <span>Avg ${{ number_format($avgAppointmentRevenue / 100, 2) }} / booking</span>
                @if ($revenueTrend)
                    <span class="trend-pill {{ $revenueTrend['direction'] === 'up' ? 'trend-up' : 'trend-down' }}">
                        {{ $revenueTrend['direction'] === 'up' ? '↑' : '↓' }} {{ $revenueTrend['percentage'] }}%
                    </span>
                @else
                    <span>—</span>
                @endif
            </div>
        </div>

        {{-- Customers --}}
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Customers</span>
                <span class="kpi-badge" style="background:#f5f3ff;color:#7c3aed;">♙</span>
            </div>
            <div class="kpi-value">{{ number_format($customerCount) }}</div>
            <div class="kpi-foot">
                <span>Customers served in period</span>
                @if ($customerTrend)
                    <span class="trend-pill {{ $customerTrend['direction'] === 'up' ? 'trend-up' : 'trend-down' }}">
                        {{ $customerTrend['direction'] === 'up' ? '↑' : '↓' }} {{ $customerTrend['percentage'] }}%
                    </span>
                @else
                    <span>—</span>
                @endif
            </div>
        </div>

        {{-- Team Members --}}
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Team Members</span>
                <span class="kpi-badge" style="background:#eff6ff;color:#2563eb;">▣</span>
            </div>
            <div class="kpi-value">{{ number_format($staffCount) }}</div>
            <div class="kpi-foot">
                <span>Active staff in scope</span>
                @if ($staffTrend)
                    <span class="trend-pill {{ $staffTrend['direction'] === 'up' ? 'trend-up' : 'trend-down' }}">
                        {{ $staffTrend['direction'] === 'up' ? '↑' : '↓' }} {{ $staffTrend['percentage'] }}%
                    </span>
                @else
                    <span>—</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Appointment Status Breakdown (Stacked Bar + Stat Pills) --}}
    @php
        $statusConfig = [
            'completed'   => ['label' => 'Completed',   'bar' => '#10b981', 'dot' => '#10b981', 'bg' => '#ecfdf5', 'border' => '#a7f3d0', 'text' => '#065f46'],
            'confirmed'   => ['label' => 'Confirmed',   'bar' => '#14b8a6', 'dot' => '#14b8a6', 'bg' => '#f0fdfa', 'border' => '#99f6e4', 'text' => '#115e59'],
            'checked_in'  => ['label' => 'Checked In',  'bar' => '#06b6d4', 'dot' => '#06b6d4', 'bg' => '#ecfeff', 'border' => '#a5f3fc', 'text' => '#155e75'],
            'pending'     => ['label' => 'Pending',     'bar' => '#f59e0b', 'dot' => '#f59e0b', 'bg' => '#fffbeb', 'border' => '#fde68a', 'text' => '#92400e'],
            'rescheduled' => ['label' => 'Rescheduled', 'bar' => '#8b5cf6', 'dot' => '#8b5cf6', 'bg' => '#f5f3ff', 'border' => '#ddd6fe', 'text' => '#5b21b6'],
            'cancelled'   => ['label' => 'Cancelled',   'bar' => '#f43f5e', 'dot' => '#f43f5e', 'bg' => '#fff1f2', 'border' => '#fecdd3', 'text' => '#9f1239'],
            'no_show'     => ['label' => 'No-Show',     'bar' => '#9ca3af', 'dot' => '#9ca3af', 'bg' => '#f9fafb', 'border' => '#e5e7eb', 'text' => '#374151'],
        ];
    @endphp
    <div class="card-panel">
        <div class="card-panel-header">
            <div>
                <h2 class="card-panel-title">Appointment Status Distribution</h2>
                <p class="card-panel-subtitle">Lifecycle breakdown of bookings in the selected period.</p>
            </div>
            <span style="font-size:11px;font-weight:700;padding:3px 9px;background:#f0f1f6;border-radius:999px;color:#494d5e;">{{ number_format($appointmentCount) }} Total</span>
        </div>

        @if ($appointmentCount > 0)
            {{-- Stacked Progress Bar --}}
            <div class="status-bar-track">
                @foreach ($statusConfig as $sKey => $cfg)
                    @php
                        $cnt = $statusDistribution[$sKey]['count'] ?? 0;
                        $pct = $appointmentCount > 0 ? ($cnt / $appointmentCount) * 100 : 0;
                    @endphp
                    @if ($pct > 0)
                        <div class="status-bar-segment" style="width: {{ $pct }}%; background: {{ $cfg['bar'] }};" title="{{ $cfg['label'] }}: {{ $cnt }} ({{ round($pct, 1) }}%)"></div>
                    @endif
                @endforeach
            </div>

            {{-- Compact Pills Grid --}}
            <div class="status-pills-row">
                @foreach ($statusConfig as $sKey => $cfg)
                    @php
                        $sData = $statusDistribution[$sKey] ?? ['count' => 0, 'percentage' => 0];
                    @endphp
                    <div class="status-stat-pill" style="background:{{ $cfg['bg'] }}; border-color:{{ $cfg['border'] }};">
                        <div class="status-pill-head" style="color:{{ $cfg['text'] }};">
                            <span class="status-indicator-dot" style="background:{{ $cfg['dot'] }};"></span>
                            <span>{{ $cfg['label'] }}</span>
                        </div>
                        <div class="status-pill-numbers">
                            <span class="status-pill-count" style="color:{{ $cfg['text'] }};">{{ number_format($sData['count']) }}</span>
                            <span class="status-pill-pct" style="color:{{ $cfg['text'] }}; opacity:0.8;">{{ $sData['percentage'] }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div style="padding:20px;text-align:center;color:#9295a4;font-size:12px;">No appointments recorded in the selected period.</div>
        @endif
    </div>

    {{-- Revenue Trend & Financial Breakdown --}}
    <div class="card-panel">
        <div class="card-panel-header" style="flex-wrap:wrap;gap:8px;">
            <div>
                <h2 class="card-panel-title">Revenue Trend and Financial Breakdown</h2>
                <p class="card-panel-subtitle">Gross collected revenue timeline alongside pending and refunded amounts.</p>
            </div>
            <div style="display:flex;align-items:center;gap:12px;font-size:11px;">
                <div style="display:flex;align-items:center;gap:5px;">
                    <span style="width:7px;height:7px;border-radius:50%;background:#10b981;"></span>
                    <span style="font-weight:600;color:#171a2b;">Paid: ${{ number_format($revenue / 100, 2) }}</span>
                </div>
                @if ($pendingPaymentAmount > 0)
                    <div style="display:flex;align-items:center;gap:5px;">
                        <span style="width:7px;height:7px;border-radius:50%;background:#f59e0b;"></span>
                        <span style="font-weight:600;color:#92400e;">Pending: ${{ number_format($pendingPaymentAmount / 100, 2) }}</span>
                    </div>
                @endif
                @if ($refundedPaymentAmount > 0)
                    <div style="display:flex;align-items:center;gap:5px;">
                        <span style="width:7px;height:7px;border-radius:50%;background:#f43f5e;"></span>
                        <span style="font-weight:600;color:#9f1239;">Refunds: ${{ number_format($refundedPaymentAmount / 100, 2) }}</span>
                    </div>
                @endif
            </div>
        </div>

        @php
            $maxDaily = collect($revenueTimeline)->max('amount_cents') ?: 1;
        @endphp
        @if (count($revenueTimeline) > 0)
            <div class="chart-container">
                @foreach ($revenueTimeline as $point)
                    @php
                        $heightPct = max(6, round(($point['amount_cents'] / $maxDaily) * 100));
                    @endphp
                    <div class="chart-column-wrap">
                        <div class="chart-tooltip">
                            {{ $point['label'] }}: ${{ number_format($point['amount_cents'] / 100, 2) }}
                        </div>
                        <div class="chart-column-bar" style="height: {{ $heightPct }}%; background: {{ $point['amount_cents'] > 0 ? '#10b981' : '#e6e8f0' }};"></div>
                    </div>
                @endforeach
            </div>
            <div class="chart-axis-labels">
                <span>{{ $revenueTimeline[0]['label'] ?? '' }}</span>
                @if (count($revenueTimeline) > 2)
                    <span>{{ $revenueTimeline[(int)(count($revenueTimeline)/2)]['label'] ?? '' }}</span>
                @endif
                <span>{{ end($revenueTimeline)['label'] ?? '' }}</span>
            </div>
        @else
            <div style="padding:20px;text-align:center;color:#9295a4;font-size:12px;">No payment activity during this period.</div>
        @endif
    </div>

    {{-- Side-by-Side Bento Grid: Top Services & Staff Performance --}}
    <div class="bento-grid">
        {{-- Services Breakdown --}}
        <div class="saas-table-card">
            <div class="saas-table-card-header">
                <div>
                    <h3 style="margin:0;font-size:13px;font-weight:700;color:#171a2b;">Services Breakdown</h3>
                    <p style="margin:2px 0 0;font-size:10px;color:#8a8e9e;">Booking volume and attributable revenue.</p>
                </div>
                <span style="font-size:10px;font-weight:700;padding:2px 7px;background:#f0f1f6;border-radius:6px;color:#55596b;">{{ $servicesReport->count() }} Services</span>
            </div>

            @if ($servicesReport->count() > 0)
                <div class="saas-table-wrap">
                    <table class="saas-table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th style="text-align:center;">Bookings</th>
                                <th style="text-align:right;">Share</th>
                                <th style="text-align:right;">Paid Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($servicesReport->take(5) as $service)
                                <tr>
                                    <td>
                                        <div style="font-weight:700;color:#171a2b;">{{ $service->name }}</div>
                                        <div style="font-size:10px;color:#8a8e9e;">{{ $service->duration_minutes }} mins · ${{ number_format(($service->price_cents ?? 0) / 100, 2) }}</div>
                                    </td>
                                    <td style="text-align:center;font-weight:700;">{{ number_format($service->appointment_count) }}</td>
                                    <td style="text-align:right;color:#6f7487;">{{ $service->booking_share }}%</td>
                                    <td style="text-align:right;font-weight:750;color:#059669;">${{ number_format(($service->revenue ?? 0) / 100, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="padding:20px;text-align:center;color:#9295a4;font-size:12px;">No services matching active filters.</div>
            @endif
        </div>

        {{-- Staff Performance --}}
        <div class="saas-table-card">
            <div class="saas-table-card-header">
                <div>
                    <h3 style="margin:0;font-size:13px;font-weight:700;color:#171a2b;">Staff Performance</h3>
                    <p style="margin:2px 0 0;font-size:10px;color:#8a8e9e;">Bookings, completion rate, and revenue.</p>
                </div>
                <span style="font-size:10px;font-weight:700;padding:2px 7px;background:#f0f1f6;border-radius:6px;color:#55596b;">{{ $staffReport->count() }} Members</span>
            </div>

            @if ($staffReport->count() > 0)
                <div class="saas-table-wrap">
                    <table class="saas-table">
                        <thead>
                            <tr>
                                <th>Team Member</th>
                                <th style="text-align:center;">Bookings</th>
                                <th style="text-align:right;">Completion</th>
                                <th style="text-align:right;">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($staffReport->take(5) as $staffMember)
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:7px;">
                                            @if ($staffMember->avatar_url)
                                                <img src="{{ $staffMember->avatar_url }}" alt="{{ $staffMember->name }}" class="table-avatar-badge" style="object-fit:cover;padding:0;">
                                            @else
                                                <div class="table-avatar-badge">{{ $staffMember->initials ?? strtoupper(substr($staffMember->name, 0, 1)) }}</div>
                                            @endif
                                            <div>
                                                <div style="font-weight:700;color:#171a2b;">{{ $staffMember->name }}</div>
                                                <div style="font-size:10px;color:#8a8e9e;">{{ $staffMember->branch->name ?? 'All Branches' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="text-align:center;font-weight:700;">{{ number_format($staffMember->appointment_count) }}</td>
                                    <td style="text-align:right;font-weight:600;{{ $staffMember->completion_rate >= 80 ? 'color:#059669;' : '' }}">{{ $staffMember->completion_rate }}%</td>
                                    <td style="text-align:right;font-weight:750;color:#059669;">${{ number_format(($staffMember->revenue ?? 0) / 100, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="padding:20px;text-align:center;color:#9295a4;font-size:12px;">No team members matching active filters.</div>
            @endif
        </div>
    </div>

    {{-- Condensed Data Sections Tab Bar: Appointments, Customers, Payment Breakdown --}}
    <div class="reports-tabs-card">
        <div class="reports-tabs-header">
            <div class="tab-pills-nav">
                <button type="button" class="tab-pill-btn active" onclick="switchReportTab('tab-appointments', this)">
                    <span>Appointments</span>
                    <span class="tab-badge">{{ number_format($appointmentCount) }}</span>
                </button>
                <button type="button" class="tab-pill-btn" onclick="switchReportTab('tab-revenue', this)">
                    <span>Revenue Breakdown</span>
                    <span class="tab-badge">{{ $paymentMethods->count() + $branchPerformance->count() }}</span>
                </button>
                <button type="button" class="tab-pill-btn" onclick="switchReportTab('tab-customers', this)">
                    <span>Customers</span>
                    <span class="tab-badge">{{ number_format($customerCount) }}</span>
                </button>
            </div>
        </div>

        {{-- Tab 1: Appointments Table --}}
        <div id="tab-appointments" class="tab-pane active">
            @if ($appointmentCount > 0)
                <div class="saas-table-wrap">
                    <table class="saas-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Time</th>
                                <th>Customer</th>
                                <th>Staff</th>
                                <th>Service</th>
                                <th>Branch</th>
                                <th>Status</th>
                                <th style="text-align:right;">Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentAppointments as $appointment)
                                @php
                                    $stVal = is_object($appointment->status) ? $appointment->status->value : (string) $appointment->status;
                                    $badgeStyles = match($stVal) {
                                        'confirmed', 'completed' => 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;',
                                        'checked_in'  => 'background:#ecfeff;color:#155e75;border:1px solid #a5f3fc;',
                                        'pending'     => 'background:#fffbeb;color:#92400e;border:1px solid #fde68a;',
                                        'cancelled', 'no_show' => 'background:#fff1f2;color:#9f1239;border:1px solid #fecdd3;',
                                        default => 'background:#f4f5f8;color:#55596b;border:1px solid #e2e4ed;',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <strong style="color:#171a2b;">{{ is_object($appointment->date) ? $appointment->date->format('M d, Y') : $appointment->date }}</strong>
                                        <div style="font-size:10px;color:#8a8e9e;">{{ is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr((string) $appointment->start_time, 0, 5) }}</div>
                                    </td>
                                    <td>
                                        <strong style="color:#171a2b;">{{ $appointment->customer->name ?? 'Guest / Unknown' }}</strong>
                                        @if (!empty($appointment->customer?->phone))
                                            <div style="font-size:10px;color:#8a8e9e;">{{ $appointment->customer->phone }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $appointment->staff->name ?? 'Unassigned' }}</td>
                                    <td><strong>{{ $appointment->service->name ?? 'Service' }}</strong></td>
                                    <td>{{ $appointment->branch->name ?? 'Branch' }}</td>
                                    <td>
                                        <span class="table-status-pill" style="{{ $badgeStyles }}">
                                            {{ ucfirst(str_replace('_', ' ', $stVal)) }}
                                        </span>
                                    </td>
                                    <td style="text-align:right;font-weight:700;">
                                        ${{ number_format(($appointment->price_cents ?? 0) / 100, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="padding:24px;text-align:center;color:#9295a4;font-size:12px;">No appointments found.</div>
            @endif
        </div>

        {{-- Tab 2: Revenue (Method & Branch Side-by-Side Inside Tab) --}}
        <div id="tab-revenue" class="tab-pane">
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));gap:0;">
                {{-- Payment Methods --}}
                <div style="border-right:1px solid #f0f1f6;">
                    <div style="padding:10px 14px;background:#fafafc;font-size:11px;font-weight:700;color:#6d7182;text-transform:uppercase;">By Payment Method</div>
                    @if ($paymentMethods->count() > 0)
                        <table class="saas-table">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th style="text-align:center;">Txns</th>
                                    <th style="text-align:right;">Share</th>
                                    <th style="text-align:right;">Total Paid</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($paymentMethods as $pm)
                                    <tr>
                                        <td><strong style="color:#171a2b;">{{ ucfirst($pm->method) }}</strong></td>
                                        <td style="text-align:center;font-weight:700;">{{ number_format($pm->count) }}</td>
                                        <td style="text-align:right;color:#6f7487;">{{ $pm->percentage }}%</td>
                                        <td style="text-align:right;font-weight:750;color:#059669;">${{ number_format($pm->total_amount / 100, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div style="padding:20px;text-align:center;color:#9295a4;font-size:12px;">No transactions recorded.</div>
                    @endif
                </div>

                {{-- Branch Revenue --}}
                <div>
                    <div style="padding:10px 14px;background:#fafafc;font-size:11px;font-weight:700;color:#6d7182;text-transform:uppercase;">By Branch</div>
                    @if ($branchPerformance->count() > 0)
                        <table class="saas-table">
                            <thead>
                                <tr>
                                    <th>Branch</th>
                                    <th style="text-align:center;">Bookings</th>
                                    <th style="text-align:right;">Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($branchPerformance as $branch)
                                    <tr>
                                        <td><strong style="color:#171a2b;">{{ $branch->name }}</strong></td>
                                        <td style="text-align:center;font-weight:700;">{{ number_format($branch->appointment_count) }}</td>
                                        <td style="text-align:right;font-weight:750;color:#059669;">${{ number_format(($branch->revenue ?? 0) / 100, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div style="padding:20px;text-align:center;color:#9295a4;font-size:12px;">No branch activity recorded.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Tab 3: Customers Table --}}
        <div id="tab-customers" class="tab-pane">
            @if ($customersReport->count() > 0)
                <div class="saas-table-wrap">
                    <table class="saas-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Contact</th>
                                <th style="text-align:center;">Appointments</th>
                                <th style="text-align:right;">Total Spent</th>
                                <th style="text-align:right;">Last Visit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($customersReport as $client)
                                <tr>
                                    <td><strong style="color:#171a2b;">{{ $client->name }}</strong></td>
                                    <td>
                                        @if ($client->email)
                                            <div style="color:#494d5e;">{{ $client->email }}</div>
                                        @endif
                                        @if ($client->phone)
                                            <div style="font-size:10px;color:#8a8e9e;">{{ $client->phone }}</div>
                                        @endif
                                    </td>
                                    <td style="text-align:center;font-weight:700;">{{ number_format($client->appointment_count) }}</td>
                                    <td style="text-align:right;font-weight:750;color:#059669;">${{ number_format($client->total_spent / 100, 2) }}</td>
                                    <td style="text-align:right;color:#6f7487;">{{ $client->last_appointment_date ? \Carbon\Carbon::parse($client->last_appointment_date)->format('M d, Y') : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="padding:24px;text-align:center;color:#9295a4;font-size:12px;">No customer activity recorded.</div>
            @endif
        </div>
    </div>
</div>

<script>
    function toggleMoreFilters() {
        const dropdown = document.getElementById('more-filters-dropdown');
        if (dropdown) {
            dropdown.classList.toggle('hidden');
        }
    }

    // Dismiss dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const btn = document.getElementById('more-filters-btn');
        const dropdown = document.getElementById('more-filters-dropdown');
        if (dropdown && !dropdown.classList.contains('hidden')) {
            if (!btn.contains(event.target) && !dropdown.contains(event.target)) {
                dropdown.classList.add('hidden');
            }
        }
    });

    // Tab switcher function
    function switchReportTab(tabId, buttonElement) {
        document.querySelectorAll('.tab-pane').forEach(function(el) {
            el.classList.remove('active');
        });
        document.querySelectorAll('.tab-pill-btn').forEach(function(el) {
            el.classList.remove('active');
        });

        const targetPane = document.getElementById(tabId);
        if (targetPane) {
            targetPane.classList.add('active');
        }
        if (buttonElement) {
            buttonElement.classList.add('active');
        }
    }
</script>
@endsection
