@extends('layouts.app')

@section('title', 'Edit Branch')
@section('heading', 'Edit Branch')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <a href="{{ route('branches.index') }}" class="back-link">← Back to branches</a>
        <p>Update branch information.</p>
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

    <form method="POST" action="{{ route('branches.update', $branch) }}">
        @csrf
        @method('PUT')
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Branch details</h2>
                <p>Basic information about this location.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="name">Branch name</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $branch->name) }}"
                            placeholder="e.g. Downtown Studio"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="phone">Phone</label>
                        <input
                            id="phone"
                            type="text"
                            name="phone"
                            value="{{ old('phone', $branch->phone) }}"
                            placeholder="+1 (555) 000-0000"
                        >
                    </div>

                    <div class="field">
                        <label for="address">Address</label>
                        <input
                            id="address"
                            type="text"
                            name="address"
                            value="{{ old('address', $branch->address) }}"
                            placeholder="123 Main Street"
                        >
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('branches.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Save changes</button>
            </div>
        </section>
    </form>
</div>
@endsection
