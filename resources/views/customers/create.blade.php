@extends('layouts.app')

@section('title', 'New Customer')
@section('heading', 'New Customer')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <a href="{{ route('customers.index') }}" class="back-link">← Back to customers</a>
        <p>Add a new customer to your workspace.</p>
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

    <form method="POST" action="{{ route('customers.store') }}">
        @csrf
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Customer details</h2>
                <p>Basic information about this customer.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="name">Full name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="e.g. John Smith"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="john@example.com"
                        >
                    </div>

                    <div class="field">
                        <label for="phone">Phone</label>
                        <input
                            id="phone"
                            type="text"
                            name="phone"
                            value="{{ old('phone') }}"
                            placeholder="+1 (555) 000-0000"
                        >
                    </div>

                    <div class="field full">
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

                    <div class="field full">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="archived" {{ old('status') === 'archived' ? 'selected' : '' }}>Archived</option>
                        </select>
                    </div>

                    <div class="field full">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="4" placeholder="Optional notes about this customer">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('customers.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Create customer</button>
            </div>
        </section>
    </form>
</div>
@endsection
