@extends('layouts.app')

@section('title', 'Services')
@section('heading', 'Services')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage your service catalog.</p>
    </div>
    @can('createService', App\Models\Service::class)
        <a href="{{ route('services.create') }}" class="primary-button">
            <span>+</span> New Service
        </a>
    @endcan
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="error">{{ session('error') }}</div>
@endif

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:12px;">
    <div style="display:flex;align-items:center;gap:6px;">
        <a href="{{ route('services.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'active'])) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.15s;{{ !$isArchived ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
            Active
            @if ($activeCount > 0)
                <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ !$isArchived ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">{{ $activeCount }}</span>
            @endif
        </a>
        <a href="{{ route('services.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'archived'])) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.15s;{{ $isArchived ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.8"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
            Archived / Recycle Bin
            @if ($archivedCount > 0)
                <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ $isArchived ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">{{ $archivedCount }}</span>
            @endif
        </a>
    </div>

    @can('viewAny', \App\Models\AuditLog::class)
        <a href="{{ route('workspace.recycle-bin.index', ['tab' => 'services']) }}" style="font-size:12px;color:var(--primary);text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:4px;">
            <span>Open in Central Recycle Bin</span> →
        </a>
    @endcan
</div>

<section class="panel branch-panel">
    <form method="GET" action="{{ route('services.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:20px">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div style="flex:1;min-width:200px">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Search services by name or description..."
                style="width:100%;height:40px;padding:0 14px;border:1px solid var(--border);border-radius:10px;font-size:13px;background:var(--surface);color:var(--text);outline:none"
            >
        </div>
        <div style="min-width:150px">
            <select
                name="branch_id"
                style="width:100%;height:40px;padding:0 32px 0 12px;border:1px solid var(--border);border-radius:10px;font-size:13px;background:var(--surface);color:var(--text);outline:none"
            >
                <option value="">All Branches</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
        </div>
        @if (!$isArchived)
            <div style="min-width:140px">
                <select
                    name="status"
                    style="width:100%;height:40px;padding:0 32px 0 12px;border:1px solid var(--border);border-radius:10px;font-size:13px;background:var(--surface);color:var(--text);outline:none"
                >
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        @endif
        <button type="submit" class="primary-button" style="min-height:40px;padding:0 18px">Filter</button>
        @if (request()->filled('search') || request()->filled('status') || request()->filled('branch_id'))
            <a href="{{ route('services.index', ['tab' => $tab]) }}" class="secondary-button" style="min-height:40px;padding:0 14px">Clear</a>
        @endif
    </form>

    @if ($services->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Duration</th>
                        <th>Price</th>
                        <th>Branch</th>
                        <th>Status</th>
                        @if ($isArchived)
                            <th>Archived Date</th>
                        @endif
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $service)
                        @php
                            $statusVal = $service->status instanceof \App\Enums\ServiceStatus ? $service->status->value : (string) $service->status;
                            $isItemArchived = $service->trashed();
                        @endphp
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($service->name, 0, 1)) }}</div>
                                    <div>
                                        <strong>{{ $service->name }}</strong>
                                        <span>{{ $service->description ? Str::limit($service->description, 40) : '' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $service->duration_minutes }} min
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    ${{ number_format($service->price_cents / 100, 2) }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $service->branch?->name ?? 'All branches' }}
                                </span>
                            </td>
                            <td>
                                @if ($isItemArchived)
                                    <span class="status-badge inactive">
                                        <span></span>
                                        Archived
                                    </span>
                                @elseif ($statusVal === 'active')
                                    <span class="status-badge active">
                                        <span></span>
                                        Active
                                    </span>
                                @else
                                    <span class="status-badge inactive">
                                        <span></span>
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            @if ($isArchived)
                                <td>
                                    <span class="branch-contact">
                                        {{ $service->deleted_at ? \Carbon\Carbon::parse($service->deleted_at)->format('M j, Y H:i') : '—' }}
                                    </span>
                                </td>
                            @endif
                            <td>
                                <div class="branch-actions">
                                    @if ($isArchived)
                                        @can('restoreService', $service)
                                            <form method="POST" action="{{ route('services.restore', $service) }}" style="display:inline" onsubmit="return confirm('Restore this service back to your active catalog?');">
                                                @csrf
                                                <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">Restore</button>
                                            </form>
                                        @endcan
                                        @can('deleteService', $service)
                                            <form method="POST" action="{{ route('services.force-destroy', [$service, 'tab' => $tab]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this service? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">Delete</button>
                                            </form>
                                        @endcan
                                    @else
                                        @can('toggleService', $service)
                                            <form method="POST" action="{{ route('services.toggle', $service) }}" style="display:inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit">
                                                    {{ $statusVal === 'active' ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endcan
                                        @can('updateService', $service)
                                            <a href="{{ route('services.edit', $service) }}">Edit</a>
                                        @endcan
                                        @can('deleteService', $service)
                                            <form method="POST" action="{{ route('services.destroy', $service) }}" style="display:inline" onsubmit="return confirm('Move this service to the Recycle Can? You can restore it later.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="danger-action">Delete</button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $services->links() }}
        </div>
    @elseif (request()->filled('search') || request()->filled('status') || request()->filled('branch_id'))
        <div class="branch-empty">
            <div class="empty-icon">🔍</div>
            <h3>No matching services found</h3>
            <p>No services match your search filters.</p>
            <a href="{{ route('services.index', ['tab' => $tab]) }}" class="secondary-button">Clear filters</a>
        </div>
    @else
        @if ($isArchived)
            <div class="branch-empty">
                <div class="empty-icon">📦</div>
                <h3>No archived services</h3>
                <p>Services removed from your active catalog will appear here.</p>
            </div>
        @else
            <div class="branch-empty">
                <div class="empty-icon">✂</div>
                <h3>No services yet</h3>
                <p>Create your first service to get started.</p>
                @can('createService', App\Models\Service::class)
                    <a href="{{ route('services.create') }}" class="primary-button">New Service</a>
                @endcan
            </div>
        @endif
    @endif
</section>
@endsection
