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

<section class="panel branch-panel">
    <form method="GET" action="{{ route('services.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:20px">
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
        <div style="min-width:140px">
            <select
                name="status"
                style="width:100%;height:40px;padding:0 32px 0 12px;border:1px solid var(--border);border-radius:10px;font-size:13px;background:var(--surface);color:var(--text);outline:none"
            >
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
            </select>
        </div>
        <button type="submit" class="primary-button" style="min-height:40px;padding:0 18px">Filter</button>
        @if (request()->filled('search') || request()->filled('status') || request()->filled('branch_id'))
            <a href="{{ route('services.index') }}" class="secondary-button" style="min-height:40px;padding:0 14px">Clear</a>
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
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $service)
                        @php
                            $statusVal = $service->status instanceof \App\Enums\ServiceStatus ? $service->status->value : (string) $service->status;
                            $isArchived = $service->trashed();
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
                                @if ($isArchived)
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
                            <td>
                                <div class="branch-actions">
                                    @if ($isArchived)
                                        @can('restoreService', $service)
                                            <form method="POST" action="{{ route('services.restore', $service) }}" style="display:inline">
                                                @csrf
                                                <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">Restore</button>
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
                                            <form method="POST" action="{{ route('services.destroy', $service) }}" style="display:inline" onsubmit="return confirm('Archive this service?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="danger-action">Archive</button>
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
            <a href="{{ route('services.index') }}" class="secondary-button">Clear filters</a>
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
</section>
@endsection
