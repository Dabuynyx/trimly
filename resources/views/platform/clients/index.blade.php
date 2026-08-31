@extends('platform.layouts.app')

@section('title', 'Clients')
@section('heading', 'Clients')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage Trimly clients and their workspaces.</p>
    </div>
    <a href="{{ route('platform.clients.create') }}" class="primary-button">
        <span>+</span> Provision Client
    </a>
</div>

<section class="panel branch-panel">
    <form method="GET" action="{{ route('platform.clients.index') }}" style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap">
        <input type="text" name="search" placeholder="Search business or manager." value="{{ request('search') }}" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit;min-width:240px">
        <select name="status" style="height:40px;padding:0 14px;border:1px solid #e7e8ef;border-radius:8px;background:white;font:inherit">
            <option value="">All statuses</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
        </select>
        <button type="submit" class="secondary-button" style="height:40px;padding:0 16px;border-radius:8px">Filter</button>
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
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($clients as $client)
                        @php
                            $manager = $client->users()->where('role', 'manager')->first();
                        @endphp
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($client->name, 0, 1)) }}</div>
                                    <div>
                                        <strong>{{ $client->name }}</strong>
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
                                <span class="status-badge {{ $client->status }}">
                                    <span></span>
                                    {{ ucfirst($client->status) }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">{{ $client->branches_count ?? $client->branches()->count() }}</span>
                            </td>
                            <td>
                                <span class="branch-contact">{{ $client->created_at->format('M j, Y') }}</span>
                            </td>
                            <td>
                                <div class="branch-actions">
                                    <a href="{{ route('platform.clients.show', $client) }}">View</a>
                                    <a href="{{ route('platform.clients.edit', $client) }}">Edit</a>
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
            <h3>No clients yet</h3>
            <p>Provision your first client to get started.</p>
            <a href="{{ route('platform.clients.create') }}" class="primary-button">Provision Client</a>
        </div>
    @endif
</section>
@endsection
