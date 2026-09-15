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

<section class="panel branch-panel">
    <form method="GET" action="{{ route('customers.index') }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:20px">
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
        <div style="min-width:140px">
            <select
                name="status"
                style="width:100%;height:40px;padding:0 32px 0 12px;border:1px solid var(--border);border-radius:10px;font-size:13px;background:var(--surface);color:var(--text);outline:none"
            >
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
            </select>
        </div>
        <button type="submit" class="primary-button" style="min-height:40px;padding:0 18px">Filter</button>
        @if (request()->filled('search') || request()->filled('status') || request()->filled('branch_id'))
            <a href="{{ route('customers.index') }}" class="secondary-button" style="min-height:40px;padding:0 14px">Clear</a>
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
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $customer)
                        @php
                            $statusVal = $customer->status instanceof \App\Enums\CustomerStatus ? $customer->status->value : (string) $customer->status;
                            $isArchived = $statusVal === 'archived' || $customer->trashed();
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
                                <span class="status-badge {{ $isArchived ? 'inactive' : 'active' }}">
                                    <span></span>
                                    {{ $customer->status instanceof \App\Enums\CustomerStatus ? $customer->status->label() : ($isArchived ? 'Archived' : 'Active') }}
                                </span>
                            </td>
                            <td>
                                <div class="branch-actions">
                                    @if ($isArchived)
                                        @can('restoreCustomer', $customer)
                                            <form method="POST" action="{{ route('customers.restore', $customer) }}" style="display:inline">
                                                @csrf
                                                <button type="submit" style="color:var(--primary);background:none;border:none;cursor:pointer;font-size:12px;font-weight:600">Restore</button>
                                            </form>
                                        @endcan
                                    @else
                                        @can('updateCustomer', $customer)
                                            <a href="{{ route('customers.edit', $customer) }}">Edit</a>
                                        @endcan
                                        @can('deleteCustomer', $customer)
                                            <form method="POST" action="{{ route('customers.destroy', $customer) }}" style="display:inline" onsubmit="return confirm('Archive this customer?')">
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
            {{ $customers->links() }}
        </div>
    @elseif (request()->filled('search') || request()->filled('status') || request()->filled('branch_id'))
        <div class="branch-empty">
            <div class="empty-icon">🔍</div>
            <h3>No matching customers found</h3>
            <p>No customers match your search filters.</p>
            <a href="{{ route('customers.index') }}" class="secondary-button">Clear filters</a>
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
</section>
@endsection
