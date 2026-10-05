@extends('layouts.app')

@section('title', 'Edit Staff')
@section('heading', 'Edit Staff')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <a href="{{ route('staff.index') }}" class="back-link">← Back to staff</a>
        <p>Update team member information and access.</p>
    </div>

    @if ($errors->any())
        <div class="error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('staff.update', $staff) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Team member details</h2>
                <p>Update information, photo avatar, and access for this user.</p>

                <!-- Profile Picture / Avatar Upload Component -->
                <div style="margin-bottom: 24px;">
                    <x-avatar-uploader name="avatar"
                                       :currentAvatarUrl="$staff->avatar_url"
                                       :currentInitials="$staff->initials"
                                       :allowRemove="true" />
                </div>

                <div class="form-grid">
                    <div class="field full">
                        <label for="name">Full name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $staff->name) }}"
                            required
                        >
                    </div>

                    <div class="field full">
                        <label for="email">Email address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email', $staff->email) }}"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="password">New password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Leave blank to keep current"
                        >
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirm new password</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            placeholder="Repeat new password"
                        >
                    </div>

                    <div class="field">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="staff" {{ old('role', $staff->role) === 'staff' ? 'selected' : '' }}>Staff</option>
                            <option value="manager" {{ old('role', $staff->role) === 'manager' ? 'selected' : '' }}>Manager</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id">
                            <option value="">Unassigned</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id', $staff->branch_id) == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="is_active">Status</label>
                        <select id="is_active" name="is_active">
                            <option value="1" {{ old('is_active', $staff->is_active) ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ ! old('is_active', $staff->is_active) ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('staff.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Save changes</button>
            </div>
        </section>
    </form>
</div>
@endsection
