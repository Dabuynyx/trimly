@extends('layouts.app')

@section('title', 'Edit Service')
@section('heading', 'Edit Service')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <a href="{{ route('services.index') }}" class="back-link">← Back to services</a>
        <p>Update service information.</p>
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

    <form method="POST" action="{{ route('services.update', $service) }}">
        @csrf
        @method('PUT')
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Service details</h2>
                <p>Update information about this service.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="name">Service name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $service->name) }}"
                            required
                        >
                    </div>

                    <div class="field full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3">{{ old('description', $service->description) }}</textarea>
                    </div>

                    <div class="field">
                        <label for="duration_minutes">Duration (minutes)</label>
                        <input
                            id="duration_minutes"
                            type="number"
                            name="duration_minutes"
                            value="{{ old('duration_minutes', $service->duration_minutes) }}"
                            min="1"
                            max="480"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="price_cents">Price ($)</label>
                        <input
                            id="price_cents"
                            type="number"
                            name="price_cents"
                            value="{{ old('price_cents', $service->price_cents) }}"
                            min="0"
                            step="1"
                            required
                        >
                        <small style="color:#9699a7;font-size:10px;margin-top:4px;display:block">Enter amount in cents (e.g. 2500 = $25.00)</small>
                    </div>

                    <div class="field">
                        <label for="branch_id">Branch</label>
                        <select id="branch_id" name="branch_id">
                            <option value="">All branches</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id', $service->branch_id) == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @php
                        $currentStatus = old('status', $service->status instanceof \App\Enums\ServiceStatus ? $service->status->value : (string)$service->status);
                    @endphp
                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('services.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Save changes</button>
            </div>
        </section>
    </form>
</div>
@endsection
