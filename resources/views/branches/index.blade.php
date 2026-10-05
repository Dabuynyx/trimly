@extends('layouts.app')

@section('title', 'Branches')
@section('heading', 'Branches')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage your workspace locations.</p>
    </div>
    <a href="{{ route('branches.create') }}" class="primary-button">
        <span>+</span> New Branch
    </a>
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="error">{{ session('error') }}</div>
@endif

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:12px;">
    <div style="display:flex;align-items:center;gap:6px;">
        <a href="{{ route('branches.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'active'])) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.15s;{{ !$isArchived ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
            Active
            @if ($activeCount > 0)
                <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ !$isArchived ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">{{ $activeCount }}</span>
            @endif
        </a>
        <a href="{{ route('branches.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'archived'])) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.15s;{{ $isArchived ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.8"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
            Recycle Bin
            @if ($archivedCount > 0)
                <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ $isArchived ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">{{ $archivedCount }}</span>
            @endif
        </a>
    </div>

    @if (Route::has('workspace.recycle-bin.index') && auth()->user()->can('viewAny', \App\Models\AuditLog::class))
        <a href="{{ route('workspace.recycle-bin.index', ['tab' => 'branches']) }}" style="font-size:12px;color:var(--primary);text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:4px;">
            <span>Open in Central Recycle Bin</span> →
        </a>
    @endif
</div>

<section class="panel branch-panel">
    <form method="GET" action="{{ route('branches.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:20px">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div style="flex:1;min-width:200px">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Search branch name, address, or phone..."
                style="width:100%;height:40px;padding:0 14px;border:1px solid var(--border);border-radius:10px;font-size:13px;background:var(--surface);color:var(--text);outline:none"
            >
        </div>
        <button type="submit" class="primary-button" style="min-height:40px;padding:0 18px">Filter</button>
        @if (request()->filled('search'))
            <a href="{{ route('branches.index', ['tab' => $tab]) }}" class="secondary-button" style="min-height:40px;padding:0 14px">Clear</a>
        @endif
    </form>

    @if ($branches->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Branch</th>
                        <th>Contact</th>
                        <th>Status</th>
                        @if ($isArchived)
                            <th>Deleted At</th>
                        @endif
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($branches as $branch)
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($branch->name, 0, 1)) }}</div>
                                    <div>
                                        <strong>{{ $branch->name }}</strong>
                                        <span>/{{ $branch->slug }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="branch-contact">
                                    <span>{{ $branch->address ?: 'No address' }}</span>
                                    <small>{{ $branch->phone ?: 'No phone' }}</small>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge {{ $branch->is_active ? 'active' : 'inactive' }}">
                                    <span></span>
                                    {{ $branch->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            @if ($isArchived)
                                <td>
                                    <span class="branch-contact">
                                        {{ \Carbon\Carbon::parse($branch->deleted_at)->format('M j, Y H:i') }}
                                    </span>
                                </td>
                            @endif
                            <td>
                                <div class="branch-actions">
                                    @if ($isArchived)
                                        @can('restoreBranch', $branch)
                                            <form method="POST" action="{{ route('branches.restore', $branch) }}" style="display:inline" onsubmit="return confirm('Restore this branch back to your active list?');">
                                                @csrf
                                                <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">Restore</button>
                                            </form>
                                        @endcan
                                        @can('forceDeleteBranch', $branch)
                                            <form method="POST" action="{{ route('branches.force-destroy', [$branch, 'tab' => $tab]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this branch? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">Delete Permanently</button>
                                            </form>
                                        @endcan
                                    @else
                                        <form method="POST" action="{{ route('branches.toggle', $branch) }}" style="display:inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="{{ $branch->is_active ? 'danger-action' : '' }}">
                                                {{ $branch->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        <a href="{{ route('branches.edit', $branch) }}">Edit</a>
                                        @can('deleteBranch', $branch)
                                            <form method="POST" action="{{ route('branches.destroy', $branch) }}" style="display:inline" onsubmit="return confirm('Move this branch to the Recycle Can? You can restore it later.');">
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
            {{ $branches->links() }}
        </div>
    @elseif (request()->filled('search'))
        <div class="branch-empty">
            <div class="empty-icon">🔍</div>
            <h3>No matching branches found</h3>
            <p>No branches match your search query.</p>
            <a href="{{ route('branches.index', ['tab' => $tab]) }}" class="secondary-button">Clear search</a>
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">{{ $isArchived ? '🗑️' : '▤' }}</div>
            <h3>{{ $isArchived ? 'Recycle Bin is empty' : 'No branches yet' }}</h3>
            <p>{{ $isArchived ? 'Deleted branches will appear here where you can restore them.' : 'Create your first branch to get started.' }}</p>
            @if (!$isArchived)
                <a href="{{ route('branches.create') }}" class="primary-button">New Branch</a>
            @endif
        </div>
    @endif
</section>
@endsection
