@extends('platform.layouts.app')

@section('title', $tenant->name)
@section('heading', $tenant->name)

@section('content')
<div class="page-toolbar">
    <div>
        <p class="page-description">Client workspace details and management.</p>
    </div>
    <div style="display:flex;gap:10px">
        <a href="{{ route('platform.clients.edit', $tenant) }}" class="primary-button">Edit</a>
        @if ($tenant->status === 'active')
            <form method="POST" action="{{ route('platform.clients.deactivate', $tenant) }}" style="display:inline" onsubmit="return confirm('Deactivate this client?')">
                @csrf
                <button type="submit" class="secondary-button">Deactivate</button>
            </form>
            <form method="POST" action="{{ route('platform.clients.suspend', $tenant) }}" style="display:inline" onsubmit="return confirm('Suspend this client?')">
                @csrf
                <button type="submit" class="secondary-button">Suspend</button>
            </form>
        @else
            <form method="POST" action="{{ route('platform.clients.activate', $tenant) }}" style="display:inline" onsubmit="return confirm('Activate this client?')">
                @csrf
                <button type="submit" class="primary-button">Activate</button>
            </form>
        @endif
    </div>
</div>

<section class="panel branch-form-card">
    <div class="form-section">
        <h2>Business Information</h2>
        <div class="form-grid">
            <div class="field">
                <label>Business Name</label>
                <div style="font-size:13px;font-weight:650">{{ $tenant->name }}</div>
            </div>
            <div class="field">
                <label>Slug</label>
                <div style="font-size:13px;font-weight:650">{{ $tenant->slug }}</div>
            </div>
            <div class="field">
                <label>Status</label>
                <div>
                    <span class="status-badge {{ $tenant->status }}">
                        <span></span>
                        {{ ucfirst($tenant->status) }}
                    </span>
                </div>
            </div>
            <div class="field">
                <label>Timezone</label>
                <div style="font-size:13px;font-weight:650">{{ $tenant->settings['timezone'] ?? 'UTC' }}</div>
            </div>
        </div>
    </div>

    @if ($branch)
        <div class="form-section" style="margin-top:24px">
            <h2>Primary Branch</h2>
            <div class="form-grid">
                <div class="field">
                    <label>Name</label>
                    <div style="font-size:13px;font-weight:650">{{ $branch->name }}</div>
                </div>
                <div class="field">
                    <label>Phone</label>
                    <div style="font-size:13px;font-weight:650">{{ $branch->phone ?: 'Not provided' }}</div>
                </div>
                <div class="field full">
                    <label>Address</label>
                    <div style="font-size:13px;font-weight:650">{{ $branch->address ?: 'Not provided' }}</div>
                </div>
            </div>
        </div>
    @endif

    <div class="form-section" style="margin-top:24px">
        <h2>Manager</h2>
        @if ($manager)
            <div class="form-grid">
                <div class="field">
                    <label>Name</label>
                    <div style="font-size:13px;font-weight:650">{{ $manager->name }}</div>
                </div>
                <div class="field">
                    <label>Email</label>
                    <div style="font-size:13px;font-weight:650">{{ $manager->email }}</div>
                </div>
                <div class="field">
                    <label>Role</label>
                    <div style="font-size:13px;font-weight:650">{{ ucfirst($manager->role) }}</div>
                </div>
                <div class="field">
                    <label>Status</label>
                    <div>
                        <span class="status-badge {{ $manager->is_active ? 'active' : 'inactive' }}">
                            <span></span>
                            {{ $manager->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>
            </div>
        @else
            <p style="color:var(--muted);font-size:12px">No manager assigned.</p>
        @endif
    </div>

    <div class="form-section" style="margin-top:24px">
        <h2>Branding</h2>
        <div class="form-grid">
            <div class="field">
                <label>Brand Name</label>
                <div style="font-size:13px;font-weight:650">{{ $websiteSettings->get('brand_name', $tenant->name) ?: 'Not provided' }}</div>
            </div>
            <div class="field">
                <label>Primary Color</label>
                <div style="font-size:13px;font-weight:650">{{ $websiteSettings->get('primary_color', '#5b4bff') }}</div>
            </div>
            <div class="field">
                <label>Secondary Color</label>
                <div style="font-size:13px;font-weight:650">{{ $websiteSettings->get('secondary_color', '#4939e8') }}</div>
            </div>
        </div>
    </div>

    <div class="form-section" style="margin-top:24px">
        <h2>Enabled Features</h2>
        <div class="form-grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr))">
            @foreach ($availableFeatures as $key => $label)
                @php($enabled = $features->get($key)?->enabled ?? true)
                <div style="display:flex;align-items:center;gap:8px;font-size:12px">
                    @if ($enabled)
                        <span style="color:#2caa68;font-weight:700">✓</span>
                    @else
                        <span style="color:#d64545;font-weight:700">✗</span>
                    @endif
                    {{ $label }}
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
