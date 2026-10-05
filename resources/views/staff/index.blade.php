@extends('layouts.app')

@section('title', 'Staff')
@section('eyebrow', 'OVERVIEW')
@section('heading', 'Staff')

@section('content')
<style>
    /* Modern SaaS Staff Management Styles */
    .staff-container {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .staff-subtitle-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .staff-subtitle {
        color: #64748b;
        font-size: 14px;
        margin: 0;
    }

    /* Pill Segmented Controls */
    .staff-tabs {
        display: inline-flex;
        align-items: center;
        background: #e2e8f0;
        padding: 3px;
        border-radius: 12px;
        gap: 2px;
    }

    .staff-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
        color: #64748b;
    }

    .staff-tab-btn.active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    }

    .staff-tab-badge {
        font-size: 11px;
        padding: 1px 7px;
        border-radius: 10px;
        font-weight: 600;
    }

    .staff-tab-badge.active {
        background: #dcfce7;
        color: #15803d;
    }

    .staff-tab-badge.inactive {
        background: #cbd5e1;
        color: #475569;
    }

    /* Unified Toolbar */
    .staff-toolbar-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 12px 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .staff-search-box {
        position: relative;
        flex: 1;
        min-width: 220px;
    }

    .staff-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        pointer-events: none;
        display: flex;
    }

    .staff-search-input {
        width: 100%;
        height: 40px;
        padding: 0 14px 0 38px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13px;
        color: #1e293b;
        outline: none;
        transition: border-color 0.15s, background-color 0.15s, box-shadow 0.15s;
    }

    .staff-search-input:focus {
        background: #ffffff;
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.15);
    }

    .staff-select {
        height: 40px;
        padding: 0 32px 0 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13px;
        color: #334155;
        outline: none;
        cursor: pointer;
        min-width: 140px;
        transition: border-color 0.15s, background-color 0.15s;
    }

    .staff-select:focus {
        background: #ffffff;
        border-color: #22c55e;
    }

    .staff-btn-filter {
        height: 40px;
        padding: 0 16px;
        background: #f1f5f9;
        color: #334155;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
    }

    .staff-btn-filter:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .staff-btn-clear {
        height: 40px;
        padding: 0 14px;
        background: transparent;
        color: #64748b;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .staff-btn-clear:hover {
        background: #f8fafc;
        color: #0f172a;
    }

    .staff-toolbar-divider {
        width: 1px;
        height: 28px;
        background: #e2e8f0;
        margin: 0 4px;
    }

    .staff-btn-add {
        height: 40px;
        padding: 0 18px;
        background: #22c55e;
        color: #ffffff;
        border: none;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        box-shadow: 0 1px 3px rgba(34, 197, 94, 0.25);
        transition: background 0.15s ease, transform 0.1s ease;
        margin-left: auto;
    }

    .staff-btn-add:hover {
        background: #16a34a;
    }

    /* Staff Table Styling */
    .staff-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        overflow: visible;
    }

    .staff-table-wrap {
        overflow-x: auto;
    }

    .staff-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    .staff-table th {
        padding: 14px 20px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .staff-table th:first-child {
        border-top-left-radius: 16px;
    }

    .staff-table th:last-child {
        border-top-right-radius: 16px;
        text-align: right;
    }

    .staff-table td {
        padding: 16px 20px;
        font-size: 13px;
        color: #334155;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .staff-table tr:last-child td {
        border-bottom: none;
    }

    .staff-table tr:hover td {
        background: #fafbfd;
    }

    /* Row Avatar & Info */
    .staff-user-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .staff-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 13px;
        flex-shrink: 0;
        background: #e0f2fe;
        color: #0369a1;
        box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.1);
    }

    .staff-avatar.manager-avatar {
        background: #dcfce7;
        color: #15803d;
        box-shadow: 0 0 0 2px rgba(34, 197, 94, 0.15);
    }

    .staff-name-title {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .staff-name {
        font-weight: 600;
        font-size: 14px;
        color: #0f172a;
    }

    .staff-role-subtext {
        font-size: 12px;
        color: #64748b;
    }

    .staff-email-cell {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        color: #475569;
    }

    /* Pill Badges */
    .badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
    }

    .badge-role-manager {
        background: #f3e8ff;
        color: #7e22ce;
        border: 1px solid #e9d5ff;
    }

    .badge-role-staff {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }

    .badge-status-active {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .badge-status-inactive {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #e2e8f0;
    }

    .badge-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    /* Kebab Action Dropdown Menu */
    .kebab-container {
        position: relative;
        display: inline-block;
        text-align: right;
    }

    .kebab-trigger {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: transparent;
        border: 1px solid transparent;
        color: #64748b;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .kebab-trigger:hover,
    .kebab-trigger.active {
        background: #f1f5f9;
        border-color: #e2e8f0;
        color: #0f172a;
    }

    .kebab-menu {
        display: none;
        position: absolute;
        right: 0;
        top: calc(100% + 4px);
        width: 180px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.08);
        padding: 6px 0;
        z-index: 50;
        text-align: left;
    }

    .kebab-menu.show {
        display: block;
        animation: menuFadeIn 0.15s ease;
    }

    @keyframes menuFadeIn {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .kebab-item {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 8px 14px;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        background: none;
        border: none;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.12s ease;
        box-sizing: border-box;
    }

    .kebab-item:hover {
        background: #f8fafc;
        color: #0f172a;
    }

    .kebab-item.warning {
        color: #b45309;
    }

    .kebab-item.warning:hover {
        background: #fffbeb;
        color: #92400e;
    }

    .kebab-item.danger {
        color: #e11d48;
    }

    .kebab-item.danger:hover {
        background: #fff1f2;
        color: #be123c;
    }

    .kebab-divider {
        height: 1px;
        background: #f1f5f9;
        margin: 4px 0;
    }

    /* Table Footer */
    .staff-table-footer {
        padding: 14px 20px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        border-bottom-left-radius: 16px;
        border-bottom-right-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        color: #64748b;
    }

    /* Empty State */
    .staff-empty-card {
        padding: 60px 20px;
        text-align: center;
    }

    .staff-empty-icon {
        font-size: 36px;
        margin-bottom: 12px;
    }
</style>

<div class="staff-container">

    @if (session('success'))
        <div class="success-message">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="error">{{ session('error') }}</div>
    @endif

    <!-- Subtitle & View Segmented Controls -->
    <div class="staff-subtitle-row">
        <p class="staff-subtitle">Manage your team members, branch assignments, and schedules.</p>

        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
            <!-- Modern Pill Tabs -->
            <div class="staff-tabs">
                <a href="{{ route('staff.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'active'])) }}"
                   class="staff-tab-btn {{ !$isArchived ? 'active' : '' }}">
                    Active
                    @if ($activeCount > 0)
                        <span class="staff-tab-badge {{ !$isArchived ? 'active' : 'inactive' }}">{{ $activeCount }}</span>
                    @endif
                </a>
                <a href="{{ route('staff.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'archived'])) }}"
                   class="staff-tab-btn {{ $isArchived ? 'active' : '' }}">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.8"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    Archived / Recycle Bin
                    @if ($archivedCount > 0)
                        <span class="staff-tab-badge {{ $isArchived ? 'active' : 'inactive' }}">{{ $archivedCount }}</span>
                    @endif
                </a>
            </div>

            @can('viewAny', \App\Models\AuditLog::class)
                <a href="{{ route('workspace.recycle-bin.index', ['tab' => 'staff']) }}" style="font-size:12px;color:var(--primary);text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:4px;">
                    <span>Open in Central Recycle Bin</span> →
                </a>
            @endcan
        </div>
    </div>

    <!-- Unified Command Toolbar -->
    <div class="staff-toolbar-card">
        <form method="GET" action="{{ route('staff.index') }}" style="display:contents">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <!-- Search Field -->
            <div class="staff-search-box">
                <span class="staff-search-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                    </svg>
                </span>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search staff by name or email..."
                    class="staff-search-input"
                >
            </div>

            <!-- Branch Dropdown -->
            <select name="branch_id" class="staff-select">
                <option value="">All Branches</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>

            <!-- Role Dropdown -->
            <select name="role" class="staff-select">
                <option value="">All Roles</option>
                <option value="manager" {{ request('role') === 'manager' ? 'selected' : '' }}>Manager</option>
                <option value="staff" {{ request('role') === 'staff' ? 'selected' : '' }}>Staff</option>
            </select>

            <!-- Filter CTA -->
            <button type="submit" class="staff-btn-filter">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
                Filter
            </button>

            @if (request()->filled('search') || request()->filled('role') || request()->filled('branch_id'))
                <a href="{{ route('staff.index', ['tab' => $tab]) }}" class="staff-btn-clear">Clear</a>
            @endif
        </form>

        <div class="staff-toolbar-divider"></div>

        <!-- Add Staff CTA -->
        <a href="{{ route('staff.create') }}" class="staff-btn-add">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            Add Staff
        </a>
    </div>

    <!-- Main Staff Table Card -->
    <div class="staff-table-card">
        @if ($staff->count())
            <div class="staff-table-wrap">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Branch</th>
                            <th>Status</th>
                            @if ($isArchived)
                                <th>Archived Date</th>
                            @endif
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            @php
                                $isItemArchived = $member->trashed();
                                $initials = strtoupper(substr($member->name, 0, 1));
                                if (strpos($member->name, ' ') !== false) {
                                    $parts = explode(' ', $member->name);
                                    $initials = strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
                                }
                            @endphp
                            <tr>
                                <!-- NAME & AVATAR (NO RAW DB TAGS) -->
                                <td>
                                    <div class="staff-user-cell">
                                        <div class="staff-avatar {{ $member->role === 'manager' ? 'manager-avatar' : '' }}" style="overflow:hidden;padding:0;">
                                            @if ($member->avatar_url)
                                                <img src="{{ $member->avatar_url }}" alt="{{ $member->name }}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block;" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center;">{{ $initials }}</span>
                                            @else
                                                {{ $initials }}
                                            @endif
                                        </div>
                                        <div class="staff-name-title">
                                            <span class="staff-name">{{ $member->name }}</span>
                                            <span class="staff-role-subtext">
                                                {{ $member->role === 'manager' ? 'Manager' : 'Staff / Barber' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- EMAIL -->
                                <td>
                                    <span class="staff-email-cell">{{ $member->email }}</span>
                                </td>

                                <!-- ROLE -->
                                <td>
                                    <span class="badge-pill {{ $member->role === 'manager' ? 'badge-role-manager' : 'badge-role-staff' }}">
                                        {{ ucfirst($member->role) }}
                                    </span>
                                </td>

                                <!-- BRANCH -->
                                <td>
                                    <span style="font-weight: 500; color: #334155;">
                                        {{ $member->branch?->name ?? 'Unassigned' }}
                                    </span>
                                </td>

                                <!-- STATUS -->
                                <td>
                                    @if ($isItemArchived)
                                        <span class="badge-pill badge-status-inactive">
                                            <span class="badge-dot"></span>
                                            Archived
                                        </span>
                                    @else
                                        <span class="badge-pill {{ $member->is_active ? 'badge-status-active' : 'badge-status-inactive' }}">
                                            <span class="badge-dot"></span>
                                            {{ $member->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    @endif
                                </td>

                                @if ($isArchived)
                                    <td>
                                        <span style="color: #64748b; font-size: 12px;">
                                            {{ $member->deleted_at ? \Carbon\Carbon::parse($member->deleted_at)->format('M j, Y H:i') : '—' }}
                                        </span>
                                    </td>
                                @endif

                                <!-- ACTIONS: KEBAB MENU -->
                                <td style="text-align: right;">
                                    <div class="kebab-container">
                                        <button type="button" class="kebab-trigger" onclick="toggleKebabMenu(event, 'kebab-menu-{{ $member->id }}')" title="More actions">
                                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                                            </svg>
                                        </button>

                                        <!-- Floating Context Popover -->
                                        <div id="kebab-menu-{{ $member->id }}" class="kebab-menu">
                                            @if ($isArchived)
                                                @can('restoreStaff', $member)
                                                    <form method="POST" action="{{ route('staff.restore', $member) }}" style="margin:0" onsubmit="return confirm('Restore this team member back to your active roster?');">
                                                        @csrf
                                                        <button type="submit" class="kebab-item">
                                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                            Restore
                                                        </button>
                                                    </form>
                                                @endcan
                                                @can('deleteStaff', $member)
                                                    <form method="POST" action="{{ route('staff.force-destroy', [$member, 'tab' => $tab]) }}" style="margin:0" onsubmit="return confirm('Permanently delete this team member? This cannot be undone.');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="kebab-item danger">
                                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                            Delete permanently
                                                        </button>
                                                    </form>
                                                @endcan
                                            @else
                                                <form method="POST" action="{{ route('staff.toggle', $member) }}" style="margin:0">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="kebab-item">
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                        {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>

                                                <a href="{{ route('staff.availability.index', $member) }}" class="kebab-item">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    Schedule
                                                </a>

                                                <a href="{{ route('staff.edit', $member) }}" class="kebab-item">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    Edit
                                                </a>

                                                @can('deleteStaff', $member)
                                                    <div class="kebab-divider"></div>

                                                    <form method="POST" action="{{ route('staff.destroy', $member) }}" style="margin:0" onsubmit="return confirm('Move this team member to the Recycle Can? You can restore them later.');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="kebab-item danger">
                                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                            Delete
                                                        </button>
                                                    </form>
                                                @endcan
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Table Footer -->
            <div class="staff-table-footer">
                <div>
                    Showing <span style="font-weight: 600; color: #1e293b;">{{ $staff->firstItem() ?? 0 }}</span>
                    to <span style="font-weight: 600; color: #1e293b;">{{ $staff->lastItem() ?? 0 }}</span>
                    of <span style="font-weight: 600; color: #1e293b;">{{ $staff->total() }}</span> team members
                </div>
                <div>
                    {{ $staff->links() }}
                </div>
            </div>

        @elseif (request()->filled('search') || request()->filled('role') || request()->filled('branch_id'))
            <div class="staff-empty-card">
                <div class="staff-empty-icon">🔍</div>
                <h3 style="font-size: 15px; font-weight: 600; color: #0f172a; margin-bottom: 6px;">No matching team members found</h3>
                <p style="font-size: 13px; color: #64748b; margin-bottom: 16px;">No team members match your filter criteria.</p>
                <a href="{{ route('staff.index', ['tab' => $tab]) }}" class="staff-btn-clear" style="display:inline-flex;">Clear filters</a>
            </div>
        @else
            @if ($isArchived)
                <div class="staff-empty-card">
                    <div class="staff-empty-icon">📦</div>
                    <h3 style="font-size: 15px; font-weight: 600; color: #0f172a; margin-bottom: 6px;">No archived team members</h3>
                    <p style="font-size: 13px; color: #64748b;">Team members archived from your active team will appear here.</p>
                </div>
            @else
                <div class="staff-empty-card">
                    <div class="staff-empty-icon">👥</div>
                    <h3 style="font-size: 15px; font-weight: 600; color: #0f172a; margin-bottom: 6px;">No team members yet</h3>
                    <p style="font-size: 13px; color: #64748b; margin-bottom: 16px;">Add your first team member to get started.</p>
                    <a href="{{ route('staff.create') }}" class="staff-btn-add" style="display:inline-flex;">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                        </svg>
                        Add Staff
                    </a>
                </div>
            @endif
        @endif
    </div>

</div>

<script>
    function toggleKebabMenu(e, menuId) {
        e.stopPropagation();
        var menu = document.getElementById(menuId);
        var trigger = e.currentTarget;
        var isShowing = menu.classList.contains('show');

        // Close all other open menus
        document.querySelectorAll('.kebab-menu').forEach(function(m) {
            m.classList.remove('show');
        });
        document.querySelectorAll('.kebab-trigger').forEach(function(t) {
            t.classList.remove('active');
        });

        if (!isShowing) {
            menu.classList.add('show');
            trigger.classList.add('active');
        }
    }

    // Close menu on click anywhere outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.kebab-container')) {
            document.querySelectorAll('.kebab-menu').forEach(function(m) {
                m.classList.remove('show');
            });
            document.querySelectorAll('.kebab-trigger').forEach(function(t) {
                t.classList.remove('active');
            });
        }
    });

    // Close menu on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.kebab-menu').forEach(function(m) {
                m.classList.remove('show');
            });
            document.querySelectorAll('.kebab-trigger').forEach(function(t) {
                t.classList.remove('active');
            });
        }
    });
</script>
@endsection
