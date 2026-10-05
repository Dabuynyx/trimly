@extends('layouts.app')

@section('title', 'Add Staff')
@section('heading', 'Add Staff')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <a href="{{ route('staff.index') }}" class="back-link">← Back to staff</a>
        <p>Add a new team member to your workspace.</p>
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

    <form method="POST" action="{{ route('staff.store') }}" enctype="multipart/form-data">
        @csrf
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Team member details</h2>
                <p>Basic information, photo avatar, and access for this user.</p>

                <!-- Profile Picture / Avatar Upload Component -->
                <div style="margin-bottom: 24px;">
                    <x-avatar-uploader name="avatar" :allowRemove="false" />
                </div>

                <div class="form-grid">
                    <div class="field full">
                        <label for="name">Full name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="e.g. Jane Doe"
                            required
                        >
                    </div>

                    <div class="field full">
                        <label for="email">Email address</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="jane@example.com"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Min 8 characters"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirm password</label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            placeholder="Repeat password"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="staff" {{ old('role') === 'staff' ? 'selected' : '' }}>Staff</option>
                            <option value="manager" {{ old('role') === 'manager' ? 'selected' : '' }}>Manager</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id">
                            <option value="">Unassigned</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('staff.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Add staff member</button>
            </div>
        </section>
    </form>
</div>
@endsection
