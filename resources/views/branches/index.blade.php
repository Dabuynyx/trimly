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

<section class="panel branch-panel">
    @if ($branches->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Branch</th>
                        <th>Contact</th>
                        <th>Status</th>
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
                            <td>
                                <div class="branch-actions">
                                    <form method="POST" action="{{ route('branches.toggle', $branch) }}" style="display:inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="{{ $branch->is_active ? 'danger-action' : '' }}">
                                            {{ $branch->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('branches.edit', $branch) }}">Edit</a>
                                    <form method="POST" action="{{ route('branches.destroy', $branch) }}" style="display:inline" onsubmit="return confirm('Delete this branch? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="danger-action">Delete</button>
                                    </form>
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
    @else
        <div class="branch-empty">
            <div class="empty-icon">▤</div>
            <h3>No branches yet</h3>
            <p>Create your first branch to get started.</p>
            <a href="{{ route('branches.create') }}" class="primary-button">New Branch</a>
        </div>
    @endif
</section>
@endsection
