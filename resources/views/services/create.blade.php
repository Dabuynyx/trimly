@extends('layouts.app')

@section('title', 'New Service')
@section('heading', 'New Service')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <a href="{{ route('services.index') }}" class="back-link">← Back to services</a>
        <p>Add a new service to your catalog.</p>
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

    <form method="POST" action="{{ route('services.store') }}">
        @csrf
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Service details</h2>
                <p>Basic information about this service.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="name">Service name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="e.g. Haircut"
                            required
                        >
                    </div>

                    <div class="field full">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" placeholder="Brief description">{{ old('description') }}</textarea>
                    </div>

                    <div class="field">
                        <label for="duration_minutes">Duration (minutes)</label>
                        <input
                            id="duration_minutes"
                            type="number"
                            name="duration_minutes"
                            value="{{ old('duration_minutes', 30) }}"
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
                            value="{{ old('price_cents', 2500) }}"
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
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('services.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Create service</button>
            </div>
        </section>
    </form>
</div>
@endsection
