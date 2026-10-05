@extends('platform.layouts.app')

@section('title', 'Clients')
@section('heading', 'Clients')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage Trimly clients, business workspaces, and lifecycle states.</p>
    </div>
    <a href="{{ route('platform.clients.create') }}" class="primary-button">
        <span>+</span> Provision Client
    </a>
</div>

{{-- Tabs: Active vs Archived --}}
<div style="display:flex;align-items:center;gap:8px;margin-bottom:16px;border-bottom:1px solid #e2e8f0;padding-bottom:10px">
    <a href="{{ route('platform.clients.index', ['tab' => 'active']) }}" style="padding:8px 16px;border-radius:8px;font-weight:600;font-size:14px;text-decoration:none;transition:all 0.15s;{{ ($tab ?? 'active') !== 'archived' ? 'background:#1e293b;color:#ffffff;' : 'background:#f1f5f9;color:#64748b;' }}">
        Active Workspaces ({{ $counts['active_total'] ?? 0 }})
    </a>
    <a href="{{ route('platform.clients.index', ['tab' => 'archived']) }}" style="padding:8px 16px;border-radius:8px;font-weight:600;font-size:14px;text-decoration:none;transition:all 0.15s;{{ ($tab ?? 'active') === 'archived' ? 'background:#1e293b;color:#ffffff;' : 'background:#f1f5f9;color:#64748b;' }}">
        Archived ({{ $counts['archived_total'] ?? 0 }})
    </a>
</div>

<section class="panel branch-panel">
    <form method="GET" action="{{ route('platform.clients.index') }}" style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap">
        <input type="hidden" name="tab" value="{{ $tab ?? 'active' }}">
        <input type="text" name="search" placeholder="Search business or manager..." value="{{ request('search') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit;min-width:240px">
        
        @if(($tab ?? 'active') !== 'archived')
            <select name="status" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
                <option value="">All statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>
        @endif

        <button type="submit" class="secondary-button" style="height:40px;padding:0 16px;border-radius:8px">Filter</button>
        @if(request()->filled('search') || request()->filled('status'))
            <a href="{{ route('platform.clients.index', ['tab' => $tab ?? 'active']) }}" class="secondary-button" style="height:40px;padding:0 16px;border-radius:8px;display:inline-flex;align-items:center;text-decoration:none">Clear</a>
        @endif
    </form>

    @if ($clients->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Business</th>
                        <th>Manager</th>
                        <th>Status</th>
                        <th>Branches</th>
                        <th>Created</th>
                        <th class="actions-heading" style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($clients as $client)
                        @php
                            $manager = $client->users()->where('role', 'manager')->first();
                            $isArchived = $client->trashed();
                            $displayStatus = $maintenanceMode ? 'inactive' : $client->status;
                            $displayLabel = $maintenanceMode ? 'Inactive (Maintenance)' : ucfirst($client->status);
                        @endphp
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar" style="{{ $isArchived ? 'filter:grayscale(1);opacity:0.6' : '' }}">{{ strtoupper(substr($client->name, 0, 1)) }}</div>
                                    <div>
                                        @if($isArchived)
                                            <strong style="text-decoration:line-through;color:#94a3b8">{{ $client->name }}</strong>
                                        @else
                                            <strong>{{ $client->name }}</strong>
                                        @endif
                                        <span>{{ $client->slug }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="branch-contact">
                                    <span>{{ $manager?->name ?? 'Unassigned' }}</span>
                                    <small>{{ $manager?->email ?? '' }}</small>
                                </div>
                            </td>
                            <td>
                                @if($isArchived)
                                    <span class="status-badge inactive" style="background:#f1f5f9;color:#64748b">
                                        <span></span> Archived
                                    </span>
                                @else
                                    <span class="status-badge {{ $displayStatus }}">
                                        <span></span>
                                        {{ $displayLabel }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="branch-contact">{{ $client->branches_count ?? $client->branches()->count() }}</span>
                            </td>
                            <td>
                                <span class="branch-contact">{{ $client->created_at->format('M j, Y') }}</span>
                            </td>
                            <td>
                                <div class="branch-actions" style="display:flex;align-items:center;justify-content:flex-end;gap:6px;flex-wrap:wrap">
                                    @if(! $isArchived)
                                        <a href="{{ route('platform.clients.show', $client) }}" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;text-decoration:none">View</a>
                                        <a href="{{ route('platform.clients.edit', $client) }}" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;text-decoration:none;font-weight:600;color:#4f46e5">Edit</a>
                                        
                                        @if($client->status === 'active')
                                            <form method="POST" action="{{ route('platform.clients.suspend', $client) }}" style="display:inline" onsubmit="return confirm('Suspend client {{ $client->name }}?')">
                                                @csrf
                                                <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#b91c1c;border-color:#fecaca">Suspend</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('platform.clients.activate', $client) }}" style="display:inline">
                                                @csrf
                                                <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#059669">Activate</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('platform.clients.archive', $client) }}" style="display:inline" onsubmit="return confirm('Archive client {{ $client->name }}?')">
                                            @csrf
                                            <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#64748b">Archive</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('platform.clients.restore', $client->id) }}" style="display:inline">
                                            @csrf
                                            <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#059669;font-weight:600">Restore</button>
                                        </form>
                                        <form method="POST" action="{{ route('platform.clients.destroy', $client->id) }}" style="display:inline" onsubmit="return confirm('Permanently delete {{ $client->name }}? This CANNOT be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="secondary-button" style="padding:4px 9px;font-size:12px;border-radius:6px;color:#dc2626;border-color:#fca5a5;font-weight:600">Delete Forever</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $clients->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">♙</div>
            <h3>No {{ ($tab ?? 'active') === 'archived' ? 'archived' : '' }} clients found</h3>
            <p>{{ ($tab ?? 'active') === 'archived' ? 'Archived workspaces will be listed here.' : 'Provision your first client to get started.' }}</p>
            @if(($tab ?? 'active') !== 'archived')
                <a href="{{ route('platform.clients.create') }}" class="primary-button">Provision Client</a>
            @endif
        </div>
    @endif
</section>
@endsection
