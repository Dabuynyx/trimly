@extends('layouts.app')

@section('title', 'Customers')
@section('heading', 'Customers')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage your customer database.</p>
    </div>
    <a href="{{ route('customers.create') }}" class="primary-button">
        <span>+</span> New Customer
    </a>
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

<section class="panel branch-panel">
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
                                <span class="status-badge {{ $customer->status === 'active' ? 'active' : 'inactive' }}">
                                    <span></span>
                                    {{ ucfirst($customer->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="branch-actions">
                                    <a href="{{ route('customers.edit', $customer) }}">Edit</a>
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" style="display:inline" onsubmit="return confirm('Archive this customer?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger-action">Archive</button>
                                    </form>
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
    @else
        <div class="branch-empty">
            <div class="empty-icon">♙</div>
            <h3>No customers yet</h3>
            <p>Add your first customer to get started.</p>
            <a href="{{ route('customers.create') }}" class="primary-button">New Customer</a>
        </div>
    @endif
</section>
@endsection
