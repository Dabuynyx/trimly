@extends('platform.layouts.app')

@section('title', 'Domains & Brand Names')
@section('heading', 'Domains & Branding')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage tenant custom domains, subdomains, brand names, and full lifecycle statuses (activate, suspend, archive, delete).</p>
    </div>
</div>

<div class="stat-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px">
    <div class="panel" style="padding:18px;border-radius:12px;display:flex;align-items:center;gap:14px">
        <div style="width:44px;height:44px;border-radius:10px;background:#eef2ff;color:#4f46e5;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700">🏢</div>
        <div>
            <div style="font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">Active Workspaces</div>
            <div style="font-size:22px;font-weight:700;color:#0f172a">{{ $stats['active'] }}</div>
        </div>
    </div>
    <div class="panel" style="padding:18px;border-radius:12px;display:flex;align-items:center;gap:14px">
        <div style="width:44px;height:44px;border-radius:10px;background:#ecfdf5;color:#059669;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700">🌐</div>
        <div>
            <div style="font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">Custom Domains</div>
            <div style="font-size:22px;font-weight:700;color:#059669">{{ $stats['custom_domains'] }}</div>
        </div>
    </div>
    <div class="panel" style="padding:18px;border-radius:12px;display:flex;align-items:center;gap:14px">
        <div style="width:44px;height:44px;border-radius:10px;background:#fef2f2;color:#ef4444;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700">⛔</div>
        <div>
            <div style="font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">Suspended</div>
            <div style="font-size:22px;font-weight:700;color:#ef4444">{{ $stats['suspended'] }}</div>
        </div>
    </div>
    <div class="panel" style="padding:18px;border-radius:12px;display:flex;align-items:center;gap:14px">
        <div style="width:44px;height:44px;border-radius:10px;background:#f8fafc;color:#64748b;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700">📦</div>
        <div>
            <div style="font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:0.5px">Archived</div>
            <div style="font-size:22px;font-weight:700;color:#64748b">{{ $stats['archived'] }}</div>
        </div>
    </div>
</div>

{{-- Tab navigation: Active vs Archived --}}
<div style="display:flex;align-items:center;gap:8px;margin-bottom:16px;border-bottom:1px solid #e2e8f0;padding-bottom:10px">
    <a href="{{ route('platform.domains.index', ['tab' => 'active']) }}" style="padding:8px 16px;border-radius:8px;font-weight:600;font-size:14px;text-decoration:none;transition:all 0.15s;{{ $tab !== 'archived' ? 'background:#1e293b;color:#ffffff;' : 'background:#f1f5f9;color:#64748b;' }}">
        Active Workspaces ({{ $stats['total'] }})
    </a>
    <a href="{{ route('platform.domains.index', ['tab' => 'archived']) }}" style="padding:8px 16px;border-radius:8px;font-weight:600;font-size:14px;text-decoration:none;transition:all 0.15s;{{ $tab === 'archived' ? 'background:#1e293b;color:#ffffff;' : 'background:#f1f5f9;color:#64748b;' }}">
        Archived Workspaces ({{ $stats['archived'] }})
    </a>
</div>

<section class="panel branch-panel">
    <form method="GET" action="{{ route('platform.domains.index') }}" style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="text" name="search" placeholder="Search business, brand, domain or slug..." value="{{ request('search') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit;min-width:280px">
        
        @if($tab !== 'archived')
            <select name="status" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>
        @endif

        <select name="filter" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
            <option value="">All Domains</option>
            <option value="custom" {{ request('filter') === 'custom' ? 'selected' : '' }}>Custom Domain Configured</option>
            <option value="subdomain" {{ request('filter') === 'subdomain' ? 'selected' : '' }}>Slug / Subdomain Only</option>
        </select>
        <button type="submit" class="secondary-button" style="height:40px;padding:0 16px;border-radius:8px">Filter</button>
        @if(request()->filled('search') || request()->filled('filter') || request()->filled('status'))
            <a href="{{ route('platform.domains.index', ['tab' => $tab]) }}" class="secondary-button" style="height:40px;padding:0 16px;border-radius:8px;display:inline-flex;align-items:center;text-decoration:none">Clear</a>
        @endif
    </form>

    @if ($tenants->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Workspace / Business</th>
                        <th>Domain Website (Locked)</th>
                        <th>Path / Subdomain Slug</th>
                        <th>Custom Domain</th>
                        <th>Status</th>
                        <th class="actions-heading" style="text-align:right">Actions & Lifecycle</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tenants as $tenant)
                        @php
                            $brandName = $tenant->websiteSettings->firstWhere('key', 'brand_name')?->value ?? ($tenant->settings['brand_name'] ?? $tenant->name);
                            $isArchived = $tenant->trashed();
                        @endphp
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar" style="{{ $isArchived ? 'filter:grayscale(1);opacity:0.6' : '' }}">{{ strtoupper(substr($tenant->name, 0, 1)) }}</div>
                                    <div>
                                        <strong style="{{ $isArchived ? 'text-decoration:line-through;color:#94a3b8' : '' }}">{{ $tenant->name }}</strong>
                                        <span style="font-size:12px;color:#94a3b8">ID #{{ $tenant->id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px">
                                    <span style="font-weight:600;color:#1e293b">{{ $brandName }}</span>
                                    <span title="Locked for manager accounts" style="display:inline-flex;color:#94a3b8">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                        </svg>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <code style="padding:3px 6px;border-radius:6px;background:#f1f5f9;font-size:12px;color:#475569">/shop/{{ $tenant->slug }}</code>
                            </td>
                            <td>
                                @if($tenant->domain)
                                    <div style="display:flex;align-items:center;gap:6px">
                                        <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#10b981"></span>
                                        <strong style="color:#0f172a;font-size:13px">{{ $tenant->domain }}</strong>
                                    </div>
                                @else
                                    <span style="color:#94a3b8;font-size:13px;font-style:italic">None (subdomain only)</span>
                                @endif
                            </td>
                            <td>
                                @if($isArchived)
                                    <span class="status-badge inactive" style="background:#f1f5f9;color:#64748b">
                                        <span></span> Archived
                                    </span>
                                @else
                                    <span class="status-badge {{ $tenant->status }}">
                                        <span></span>
                                        {{ ucfirst($tenant->status) }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="branch-actions" style="display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap">
                                    @if(! $isArchived)
                                        <a href="{{ route('platform.domains.edit', $tenant) }}" class="secondary-button" style="padding:4px 10px;font-size:12px;border-radius:6px;text-decoration:none;font-weight:600;color:#4f46e5;display:inline-flex;align-items:center;gap:4px">
                                            Edit
                                        </a>

                                        {{-- Lifecycle state controls --}}
                                        @if($tenant->status === 'active')
                                            <form method="POST" action="{{ route('platform.domains.suspend', $tenant) }}" style="display:inline" onsubmit="return confirm('Suspend workspace {{ $tenant->name }}?')">
                                                @csrf
                                                <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#b91c1c;border-color:#fecaca" title="Suspend access">
                                                    Suspend
                                                </button>
                                            </form>
                                        @elseif($tenant->status === 'suspended')
                                            <form method="POST" action="{{ route('platform.domains.activate', $tenant) }}" style="display:inline">
                                                @csrf
                                                <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#059669;border-color:#a7f3d0" title="Reactivate workspace">
                                                    Activate
                                                </button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('platform.domains.activate', $tenant) }}" style="display:inline">
                                                @csrf
                                                <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#059669" title="Activate workspace">
                                                    Activate
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('platform.domains.archive', $tenant) }}" style="display:inline" onsubmit="return confirm('Archive workspace {{ $tenant->name }}? It will be deactivated and moved to archive.')">
                                            @csrf
                                            <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#64748b" title="Archive workspace">
                                                Archive
                                            </button>
                                        </form>
                                    @else
                                        {{-- Restore action for archived tenants --}}
                                        <form method="POST" action="{{ route('platform.domains.restore', $tenant->id) }}" style="display:inline">
                                            @csrf
                                            <button type="submit" class="secondary-button" style="padding:4px 10px;font-size:12px;border-radius:6px;color:#059669;font-weight:600">
                                                Restore
                                            </button>
                                        </form>

                                        {{-- Force delete action --}}
                                        <form method="POST" action="{{ route('platform.domains.force-destroy', $tenant->id) }}" style="display:inline" onsubmit="return confirm('Permanently delete workspace {{ $tenant->name }}? This CANNOT be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="secondary-button" style="padding:4px 10px;font-size:12px;border-radius:6px;color:#dc2626;border-color:#fca5a5;font-weight:600">
                                                Delete Forever
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination" style="margin-top:20px">
            {{ $tenants->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">🌐</div>
            <h3>No {{ $tab === 'archived' ? 'archived' : 'matching' }} workspaces found</h3>
            <p>{{ $tab === 'archived' ? 'Archived workspaces will appear here.' : 'Try adjusting your search or filter terms.' }}</p>
        </div>
    @endif
</section>
@endsection
