@extends('layouts.app')

@section('title', 'Customers')
@section('heading', 'Customers')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage your customer database.</p>
    </div>
    @can('createCustomer', App\Models\Customer::class)
        <a href="{{ route('customers.create') }}" class="primary-button">
            <span>+</span> New Customer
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
        <a href="{{ route('customers.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'active'])) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.15s;{{ !$isArchived ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
            Active
            @if ($activeCount > 0)
                <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ !$isArchived ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">{{ $activeCount }}</span>
            @endif
        </a>
        <a href="{{ route('customers.index', array_merge(request()->except(['tab', 'page']), ['tab' => 'archived'])) }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.15s;{{ $isArchived ? 'background:#ffffff;color:#1e2238;box-shadow:0 1px 3px rgba(0,0,0,0.08);border:1px solid #e1e2e9;' : 'color:#71758a;background:transparent;border:1px solid transparent;' }}">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.8"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
            Archived / Recycle Bin
            @if ($archivedCount > 0)
                <span style="font-size:10px;padding:1px 6px;border-radius:10px;{{ $isArchived ? 'background:#edf0fa;color:var(--primary);' : 'background:#e7e9f0;color:#8a8e9e;' }}">{{ $archivedCount }}</span>
            @endif
        </a>
    </div>

    @can('viewAny', \App\Models\AuditLog::class)
        <a href="{{ route('workspace.recycle-bin.index', ['tab' => 'customers']) }}" style="font-size:12px;color:var(--primary);text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:4px;">
            <span>Open in Central Recycle Bin</span> →
        </a>
    @endcan
</div>

<section class="panel branch-panel">
    <form method="GET" action="{{ route('customers.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:20px">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div style="flex:1;min-width:200px">
            <input
                type="text"
                name="search"
                value="{{ request('search') }}"
                placeholder="Search by name, email, or phone..."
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
        <button type="submit" class="primary-button" style="min-height:40px;padding:0 18px">Filter</button>
        @if (request()->filled('search') || request()->filled('branch_id'))
            <a href="{{ route('customers.index', ['tab' => $tab]) }}" class="secondary-button" style="min-height:40px;padding:0 14px">Clear</a>
        @endif
    </form>

    @if ($customers->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Branch</th>
                        <th>Status</th>
                        @if ($isArchived)
                            <th>Archived Date</th>
                        @endif
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $customer)
                        @php
                            $statusVal = $customer->status instanceof \App\Enums\CustomerStatus ? $customer->status->value : (string) $customer->status;
                            $isItemArchived = $statusVal === 'archived' || $customer->trashed();
                        @endphp
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($customer->name, 0, 1)) }}</div>
                                    <div>
                                        <strong>{{ $customer->name }}</strong>
                                        <span>#{{ $customer->id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="branch-contact">
                                    <span>{{ $customer->email ?: 'No email' }}</span>
                                    <small>{{ $customer->phone ?: 'No phone' }}</small>
                                </div>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $customer->branch?->name ?? 'Unassigned' }}
                                </span>
                            </td>
                            <td>
                                <span class="status-badge {{ $isItemArchived ? 'inactive' : 'active' }}">
                                    <span></span>
                                    {{ $customer->status instanceof \App\Enums\CustomerStatus ? $customer->status->label() : ($isItemArchived ? 'Archived' : 'Active') }}
                                </span>
                            </td>
                            @if ($isArchived)
                                <td>
                                    <span class="branch-contact">
                                        {{ $customer->deleted_at ? \Carbon\Carbon::parse($customer->deleted_at)->format('M j, Y H:i') : '—' }}
                                    </span>
                                </td>
                            @endif
                            <td>
                                <div class="branch-actions">
                                    @if ($isArchived)
                                        @can('restoreCustomer', $customer)
                                            <form method="POST" action="{{ route('customers.restore', $customer) }}" style="display:inline" onsubmit="return confirm('Restore this customer back to your active list?');">
                                                @csrf
                                                <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">Restore</button>
                                            </form>
                                        @endcan
                                        @can('deleteCustomer', $customer)
                                            <form method="POST" action="{{ route('customers.force-destroy', [$customer, 'tab' => $tab]) }}" style="display:inline" onsubmit="return confirm('Permanently delete this customer? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="danger-action" style="background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">Delete</button>
                                            </form>
                                        @endcan
                                    @else
                                        @can('updateCustomer', $customer)
                                            <a href="{{ route('customers.edit', $customer) }}">Edit</a>
                                        @endcan
                                        @can('deleteCustomer', $customer)
                                            <form method="POST" action="{{ route('customers.destroy', $customer) }}" style="display:inline" onsubmit="return confirm('Move this customer to the Recycle Can? You can restore them later.');">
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
            {{ $customers->links() }}
        </div>
    @elseif (request()->filled('search') || request()->filled('branch_id'))
        <div class="branch-empty">
            <div class="empty-icon">🔍</div>
            <h3>No matching customers found</h3>
            <p>No customers match your search filters.</p>
            <a href="{{ route('customers.index', ['tab' => $tab]) }}" class="secondary-button">Clear filters</a>
        </div>
    @else
        @if ($isArchived)
            <div class="branch-empty">
                <div class="empty-icon">📦</div>
                <h3>No archived customers</h3>
                <p>Customers removed from your active list will appear here.</p>
            </div>
        @else
            <div class="branch-empty">
                <div class="empty-icon">♙</div>
                <h3>No customers yet</h3>
                <p>Add your first customer to get started.</p>
                @can('createCustomer', App\Models\Customer::class)
                    <a href="{{ route('customers.create') }}" class="primary-button">New Customer</a>
                @endcan
            </div>
        @endif
    @endif
</section>
@endsection
