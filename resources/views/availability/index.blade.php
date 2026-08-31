@extends('layouts.app')

@section('title', 'Availability')
@section('heading', 'Availability')

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">
            Manage working schedule for <strong>{{ $staff->name }}</strong>.
        </p>
    </div>
</div>

@if (session('success'))
    <div class="success-message">{{ session('success') }}</div>
@endif

<section class="panel branch-panel">
    <form method="POST" action="{{ route('staff.availability.store', $staff) }}" style="margin-bottom:24px">
        @csrf
        <div class="form-section">
            <h2 style="margin-bottom:16px">Add schedule slot</h2>
            <div class="form-grid">
                <div class="field">
                    <label for="day_of_week">Day</label>
                    <select id="day_of_week" name="day_of_week" required>
                        @foreach ($days as $key => $label)
                            <option value="{{ $key }}" {{ old('day_of_week') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="branch_id">Branch</label>
                    <select id="branch_id" name="branch_id">
                        <option value="">All branches</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="is_working">Status</label>
                    <select id="is_working" name="is_working" onchange="toggleWorkingHours(this.value)">
                        <option value="1" {{ old('is_working', true) ? 'selected' : '' }}>Working</option>
                        <option value="0" {{ old('is_working', true) ? '' : 'selected' }}>Off</option>
                    </select>
                </div>

                <div class="field" id="start_time_field">
                    <label for="start_time">Start time</label>
                    <input
                        id="start_time"
                        type="time"
                        name="start_time"
                        value="{{ old('start_time', '09:00') }}"
                    >
                </div>

                <div class="field" id="end_time_field">
                    <label for="end_time">End time</label>
                    <input
                        id="end_time"
                        type="time"
                        name="end_time"
                        value="{{ old('end_time', '17:00') }}"
                    >
                </div>
            </div>

            <div class="form-actions" style="margin-top:16px">
                <button type="submit" class="primary-button">Save schedule</button>
            </div>
        </div>
    </form>

    @if ($availability->count())
        <div class="branch-table-wrap">
            <table class="branch-table">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Branch</th>
                        <th>Status</th>
                        <th>Hours</th>
                        <th class="actions-heading">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($availability as $slot)
                        <tr>
                            <td><strong>{{ ucfirst($slot->day_of_week) }}</strong></td>
                            <td>
                                <span class="branch-contact">
                                    {{ $slot->branch?->name ?? 'All branches' }}
                                </span>
                            </td>
                            <td>
                                <span class="status-badge {{ $slot->is_working ? 'active' : 'inactive' }}">
                                    <span></span>
                                    {{ $slot->is_working ? 'Working' : 'Off' }}
                                </span>
                            </td>
                            <td>
                                <span class="branch-contact">
                                    {{ $slot->is_working ? $slot->start_time . ' - ' . $slot->end_time : '—' }}
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('staff.availability.destroy', [$staff, $slot]) }}" style="display:inline" onsubmit="return confirm('Remove this schedule slot?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="danger-action">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="empty-state">
            <div class="empty-icon">◷</div>
            <h3>No schedule defined</h3>
            <p>Add working hours for each day to manage availability.</p>
        </div>
    @endif
</section>

<script>
    function toggleWorkingHours(value) {
        const isWorking = value === '1';
        document.getElementById('start_time_field').style.display = isWorking ? 'block' : 'none';
        document.getElementById('end_time_field').style.display = isWorking ? 'block' : 'none';
    }
    toggleWorkingHours(document.getElementById('is_working').value);
</script>
@endsection
