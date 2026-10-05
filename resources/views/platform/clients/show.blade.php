@extends('platform.layouts.app')

@section('title', $tenant->name)
@section('eyebrow', 'CLIENT WORKSPACE')
@section('heading', 'Client Details')

@section('content')
<div class="client-header-banner">
    <div class="client-header-title-area">
        <div class="client-header-title-row">
            <h1 class="client-header-title">{{ $tenant->name }}</h1>
            @php
                $displayStatus = $maintenanceMode ? 'inactive' : $tenant->status;
                $displayLabel = $maintenanceMode ? 'Inactive (Maintenance)' : ucfirst($tenant->status);
            @endphp
            <span class="status-badge {{ $displayStatus }}">
                <span></span>
                {{ $displayLabel }}
            </span>
        </div>
        <p class="client-header-subtitle">
            <span>Slug:</span>
            <code>{{ $tenant->slug }}</code>
            <span>•</span>
            <span>Created {{ $tenant->created_at?->format('M j, Y') ?? 'Recently' }}</span>
        </p>
    </div>

    <div class="client-header-actions">
        <a href="{{ route('platform.clients.edit', $tenant) }}" class="primary-button">
            Edit
        </a>
        @if ($tenant->status === 'active')
            <form method="POST" action="{{ route('platform.clients.deactivate', $tenant) }}" style="display:inline" onsubmit="return confirm('Deactivate this client?')">
                @csrf
                <button type="submit" class="secondary-button">Deactivate</button>
            </form>
            <form method="POST" action="{{ route('platform.clients.suspend', $tenant) }}" style="display:inline" onsubmit="return confirm('Suspend this client?')">
                @csrf
                <button type="submit" class="secondary-button" style="color:#b91c1c">Suspend</button>
            </form>
        @else
            <form method="POST" action="{{ route('platform.clients.activate', $tenant) }}" style="display:inline" onsubmit="return confirm('Activate this client?')">
                @csrf
                <button type="submit" class="primary-button">Activate</button>
            </form>
        @endif

        <form method="POST" action="{{ route('platform.clients.archive', $tenant) }}" style="display:inline" onsubmit="return confirm('Archive this client workspace?')">
            @csrf
            <button type="submit" class="secondary-button" style="color:#64748b">Archive</button>
        </form>

        <form method="POST" action="{{ route('platform.clients.destroy', $tenant) }}" style="display:inline" onsubmit="return confirm('Permanently delete this client and all data? This CANNOT be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="secondary-button" style="color:#dc2626;border-color:#fca5a5">Delete Forever</button>
        </form>
    </div>
</div>

<div class="details-cards-grid">
    {{-- Card 1: Business Information --}}
    <section class="details-card">
        <div class="details-card-header">
            <h2 class="details-card-title">Business Information</h2>
        </div>
        <div class="details-grid cols-3">
            <div class="details-field">
                <span class="details-label">Business Name</span>
                <span class="details-value">{{ $tenant->name }}</span>
            </div>
            <div class="details-field">
                <span class="details-label">Slug</span>
                <span class="details-value">{{ $tenant->slug }}</span>
            </div>
            <div class="details-field">
                <span class="details-label">Custom Domain</span>
                <span class="details-value">{{ $tenant->domain ?: 'Not configured' }}</span>
            </div>
            <div class="details-field">
                <span class="details-label">Timezone</span>
                <span class="details-value">{{ $tenant->settings['timezone'] ?? 'UTC' }}</span>
            </div>
        </div>
    </section>

    {{-- Card 2: Primary Branch --}}
    <section class="details-card">
        <div class="details-card-header">
            <h2 class="details-card-title">Primary Branch</h2>
        </div>
        @if ($branch)
            <div class="details-grid cols-3">
                <div class="details-field">
                    <span class="details-label">Branch Name</span>
                    <span class="details-value">{{ $branch->name }}</span>
                </div>
                <div class="details-field">
                    <span class="details-label">Phone</span>
                    <span class="details-value">{{ $branch->phone ?: 'Not provided' }}</span>
                </div>
                <div class="details-field full">
                    <span class="details-label">Address</span>
                    <span class="details-value">{{ $branch->address ?: 'Not provided' }}</span>
                </div>
            </div>
        @else
            <p class="details-empty-text">No primary branch registered.</p>
        @endif
    </section>

    {{-- Card 3: Manager --}}
    <section class="details-card">
        <div class="details-card-header">
            <h2 class="details-card-title">Manager Account</h2>
        </div>
        @if ($manager)
            <div class="details-grid cols-3">
                <div class="details-field">
                    <span class="details-label">Name</span>
                    <span class="details-value">{{ $manager->name }}</span>
                </div>
                <div class="details-field">
                    <span class="details-label">Email</span>
                    <span class="details-value">{{ $manager->email }}</span>
                </div>
                <div class="details-field">
                    <span class="details-label">Role</span>
                    <span class="details-value">{{ ucfirst($manager->role) }}</span>
                </div>
                <div class="details-field">
                    <span class="details-label">Manager Status</span>
                    <div>
                        <span class="status-badge {{ $manager->is_active ? 'active' : 'inactive' }}">
                            <span></span>
                            {{ $manager->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>
                </div>
            </div>
        @else
            <p class="details-empty-text">No manager assigned to this workspace.</p>
        @endif
    </section>

    {{-- Card 4: Branding --}}
    <section class="details-card">
        <div class="details-card-header">
            <h2 class="details-card-title">Branding</h2>
        </div>
        <div class="details-grid cols-3">
            <div class="details-field">
                <span class="details-label">Brand Name</span>
                <span class="details-value">{{ $websiteSettings->get('brand_name', $tenant->name) ?: 'Not provided' }}</span>
            </div>
            <div class="details-field">
                <span class="details-label">Primary Color</span>
                @php($primaryColor = $websiteSettings->get('primary_color', '#5b4bff'))
                <div class="color-swatch-badge">
                    <span class="color-swatch-circle" style="background-color: {{ $primaryColor }};"></span>
                    <span class="color-swatch-code">{{ $primaryColor }}</span>
                </div>
            </div>
            <div class="details-field">
                <span class="details-label">Secondary Color</span>
                @php($secondaryColor = $websiteSettings->get('secondary_color', '#4939e8'))
                <div class="color-swatch-badge">
                    <span class="color-swatch-circle" style="background-color: {{ $secondaryColor }};"></span>
                    <span class="color-swatch-code">{{ $secondaryColor }}</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Card 5: Enabled Features --}}
    <section class="details-card">
        <div class="details-card-header">
            <h2 class="details-card-title">Enabled Features</h2>
        </div>
        <div class="features-pill-grid">
            @foreach ($availableFeatures as $key => $label)
                @php($enabled = $features->get($key)?->enabled ?? true)
                <div class="feature-pill {{ $enabled ? 'enabled' : 'disabled' }}">
                    <span class="feature-pill-icon">{{ $enabled ? '✓' : '—' }}</span>
                    <span>{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
