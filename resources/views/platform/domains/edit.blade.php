@extends('platform.layouts.app')

@section('title', 'Configure Domain & Brand - ' . $tenant->name)
@section('heading', 'Configure Domain & Brand')

@section('content')
<div class="form-page">
    <div class="form-page-header" style="margin-bottom:24px">
        <a href="{{ route('platform.domains.index') }}" style="display:inline-flex;align-items:center;gap:6px;color:#64748b;font-size:13px;text-decoration:none;margin-bottom:12px;font-weight:500">
            &larr; Back to Domains
        </a>
        <h1 style="font-size:24px;font-weight:700;color:#0f172a;margin:0 0 6px">Domain, Brand & Lifecycle Configuration</h1>
        <p style="color:#64748b;font-size:14px;margin:0">
            Configure the canonical brand name, custom domain, workspace slug, and active lifecycle status for <strong>{{ $tenant->name }}</strong>.
        </p>
    </div>

    <form method="POST" action="{{ route('platform.domains.update', $tenant) }}">
        @csrf
        @method('PUT')

        <section class="panel branch-form-card" style="padding:24px;border-radius:12px;background:#ffffff;border:1px solid #e2e8f0;max-width:760px;margin-bottom:24px">
            <div class="form-section">
                <h2 style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 4px">Identity & Routing</h2>
                <p style="font-size:13px;color:#64748b;margin:0 0 20px">
                    Barbershop managers and client staff cannot edit the Domain Website in their website settings. Only platform root administrators can update this value here.
                </p>

                <div class="form-grid" style="display:grid;gap:18px">
                    <div class="field full">
                        <label for="name" style="display:block;font-size:13px;font-weight:600;color:#1e293b;margin-bottom:6px">
                            Workspace / Business Name
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $tenant->name) }}"
                            placeholder="e.g. Trimly Barbers Ltd"
                            style="width:100%;height:44px;padding:0 14px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;color:#0f172a"
                        >
                        @error('name')
                            <p style="margin:5px 0 0;font-size:12px;color:#ef4444">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field full">
                        <label for="brand_name" style="display:block;font-size:13px;font-weight:600;color:#1e293b;margin-bottom:6px">
                            Domain Website <span style="color:#ef4444">*</span>
                        </label>
                        <input
                            id="brand_name"
                            type="text"
                            name="brand_name"
                            value="{{ old('brand_name', $brandName) }}"
                            required
                            placeholder="e.g. Trimly Premier Barbers"
                            style="width:100%;height:44px;padding:0 14px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;color:#0f172a"
                        >
                        @error('brand_name')
                            <p style="margin:5px 0 0;font-size:12px;color:#ef4444">{{ $message }}</p>
                        @enderror
                        <p style="margin:6px 0 0;font-size:12px;color:#64748b">
                            This name is displayed across the public storefront, appointment booking flow, and notification emails.
                        </p>
                    </div>

                    <div class="field full">
                        <label for="status" style="display:block;font-size:13px;font-weight:600;color:#1e293b;margin-bottom:6px">
                            Workspace Status <span style="color:#ef4444">*</span>
                        </label>
                        <select
                            id="status"
                            name="status"
                            style="width:100%;height:44px;padding:0 14px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;color:#0f172a;background:white"
                        >
                            <option value="active" {{ old('status', $tenant->status) === 'active' ? 'selected' : '' }}>Active (Full Access)</option>
                            <option value="inactive" {{ old('status', $tenant->status) === 'inactive' ? 'selected' : '' }}>Inactive (Temporarily Offline)</option>
                            <option value="suspended" {{ old('status', $tenant->status) === 'suspended' ? 'selected' : '' }}>Suspended (Access Blocked)</option>
                        </select>
                        @error('status')
                            <p style="margin:5px 0 0;font-size:12px;color:#ef4444">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field full">
                        <label for="slug" style="display:block;font-size:13px;font-weight:600;color:#1e293b;margin-bottom:6px">
                            Workspace Subdomain / URL Slug <span style="color:#ef4444">*</span>
                        </label>
                        <div style="display:flex;align-items:center">
                            <span style="height:44px;padding:0 12px;background:#f8fafc;border:1px solid #cbd5e1;border-right:none;border-radius:8px 0 0 8px;display:flex;align-items:center;color:#64748b;font-size:13px;font-family:ui-monospace,monospace">
                                /shop/
                            </span>
                            <input
                                id="slug"
                                type="text"
                                name="slug"
                                value="{{ old('slug', $tenant->slug) }}"
                                required
                                placeholder="barbershop-slug"
                                style="flex:1;height:44px;padding:0 14px;border-radius:0 8px 8px 0;border:1px solid #cbd5e1;font-size:14px;color:#0f172a;font-family:ui-monospace,monospace"
                            >
                        </div>
                        @error('slug')
                            <p style="margin:5px 0 0;font-size:12px;color:#ef4444">{{ $message }}</p>
                        @enderror
                        <p style="margin:6px 0 0;font-size:12px;color:#64748b">
                            Unique platform identifier used for default shop routing.
                        </p>
                    </div>

                    <div class="field full">
                        <label for="domain" style="display:block;font-size:13px;font-weight:600;color:#1e293b;margin-bottom:6px">
                            Custom Apex / Subdomain
                        </label>
                        <input
                            id="domain"
                            type="text"
                            name="domain"
                            value="{{ old('domain', $tenant->domain) }}"
                            placeholder="e.g. cuts.example.com or examplebarbers.com"
                            style="width:100%;height:44px;padding:0 14px;border-radius:8px;border:1px solid #cbd5e1;font-size:14px;color:#0f172a;font-family:ui-monospace,monospace"
                        >
                        @error('domain')
                            <p style="margin:5px 0 0;font-size:12px;color:#ef4444">{{ $message }}</p>
                        @enderror
                        <p style="margin:6px 0 0;font-size:12px;color:#64748b">
                            Enter the fully qualified domain (FQDN) without protocol or trailing slash. Leave blank to use platform subpath only.
                        </p>
                    </div>
                </div>
            </div>

            <div style="margin-top:28px;padding-top:20px;border-top:1px solid #e2e8f0;display:flex;align-items:center;gap:12px">
                <button type="submit" class="primary-button" style="padding:10px 24px;border-radius:8px;font-weight:600;font-size:14px">
                    Save Changes
                </button>
                <a href="{{ route('platform.domains.index') }}" class="secondary-button" style="padding:10px 20px;border-radius:8px;font-size:14px;text-decoration:none">
                    Cancel
                </a>
            </div>
        </section>
    </form>

    {{-- Dangerous Zone: Archive / Delete Actions --}}
    <section class="panel branch-form-card" style="padding:24px;border-radius:12px;background:#ffffff;border:1px solid #fee2e2;max-width:760px">
        <h2 style="font-size:16px;font-weight:700;color:#991b1b;margin:0 0 4px">Workspace Lifecycle Actions</h2>
        <p style="font-size:13px;color:#64748b;margin:0 0 20px">
            Quickly alter workspace accessibility, archive into cold storage, or permanently purge this workspace.
        </p>

        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
            @if($tenant->status === 'active')
                <form method="POST" action="{{ route('platform.domains.suspend', $tenant) }}" onsubmit="return confirm('Suspend workspace {{ $tenant->name }}?')">
                    @csrf
                    <button type="submit" class="secondary-button" style="padding:8px 16px;border-radius:8px;color:#b91c1c;border-color:#fca5a5;font-weight:600">
                        Suspend Workspace
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('platform.domains.activate', $tenant) }}">
                    @csrf
                    <button type="submit" class="secondary-button" style="padding:8px 16px;border-radius:8px;color:#059669;border-color:#6ee7b7;font-weight:600">
                        Activate Workspace
                    </button>
                </form>
            @endif

            <form method="POST" action="{{ route('platform.domains.archive', $tenant) }}" onsubmit="return confirm('Archive workspace {{ $tenant->name }}? It will be deactivated and moved to archive.')">
                @csrf
                <button type="submit" class="secondary-button" style="padding:8px 16px;border-radius:8px;color:#475569;font-weight:600">
                    Archive Workspace
                </button>
            </form>

            <form method="POST" action="{{ route('platform.domains.force-destroy', $tenant->id) }}" onsubmit="return confirm('Permanently delete workspace {{ $tenant->name }} and ALL related data? This CANNOT be recovered.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="secondary-button" style="padding:8px 16px;border-radius:8px;color:#dc2626;border-color:#ef4444;font-weight:600">
                    Delete Workspace Permanently
                </button>
            </form>
        </div>
    </section>
</div>
@endsection
