@extends('layouts.app')

@section('title', 'Staff')
@section('heading', 'Staff')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Manage your team members.</p>
    </div>
    <a href="{{ route('staff.create') }}" class="primary-button">
        <span>+</span> Add Staff
    </a>
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

<section class="panel branch-panel">
    @if ($staff->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Branch</th>
                        <th>Status</th>
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($staff as $member)
                        <tr>
                            <td>
                                <div class="branch-name">
                                    <div class="branch-avatar">{{ strtoupper(substr($member->name, 0, 1)) }}</div>
                                    <div>
                                        <strong>{{ $member->name }}</strong>
                                        <span>#{{ $member->id }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="branch-contact">
                                    <span>{{ $member->email }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge {{ $member->role === 'manager' ? 'active' : ($member->is_active ? 'active' : 'inactive') }}">
                                    <span></span>
                                    {{ ucfirst($member->role) }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $member->branch?->name ?? 'Unassigned' }}
                                </span>
                            </td>
                            <td>
                                <span class="status-badge {{ $member->is_active ? 'active' : 'inactive' }}">
                                    <span></span>
                                    {{ $member->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="branch-actions">
                                    <form method="POST" action="{{ route('staff.toggle', $member) }}" style="display:inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="{{ $member->is_active ? 'danger-action' : '' }}">
                                            {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('staff.availability.index', $member) }}">Schedule</a>
                                    <a href="{{ route('staff.edit', $member) }}">Edit</a>
                                    <form method="POST" action="{{ route('staff.destroy', $member) }}" style="display:inline" onsubmit="return confirm('Remove this team member?')">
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
            {{ $staff->links() }}
        </div>
    @else
        <div class="branch-empty">
            <div class="empty-icon">♙</div>
            <h3>No team members yet</h3>
            <p>Add your first team member to get started.</p>
            <a href="{{ route('staff.create') }}" class="primary-button">Add Staff</a>
        </div>
    @endif
</section>
@endsection
