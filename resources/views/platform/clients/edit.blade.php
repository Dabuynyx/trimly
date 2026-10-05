@extends('platform.layouts.app')

@section('title', 'Edit Client')
@section('heading', 'Edit Client')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <p>Update every part of this client workspace.</p>
    </div>

    <form method="POST" action="{{ route('platform.clients.update', $tenant) }}">
        @csrf
        @method('PUT')

        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Business Information</h2>
                <p>Basic details and lifecycle settings for the workspace.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="name">Business Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $tenant->name) }}" required>
                    </div>

                    <div class="field">
                        <label for="slug">Slug</label>
                        <input id="slug" type="text" name="slug" value="{{ old('slug', $tenant->slug) }}" required>
                    </div>

                    <div class="field">
                        <label for="domain">Custom Domain</label>
                        <input id="domain" type="text" name="domain" value="{{ old('domain', $tenant->domain) }}" placeholder="e.g. barbershop.com">
                    </div>

                    <div class="field">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <option value="active" {{ old('status', $tenant->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $tenant->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="suspended" {{ old('status', $tenant->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>

                    @php($selectedTimezone = old('timezone', $tenant->settings['timezone'] ?? 'Asia/Amman'))
                    <div class="field full">
                        <label for="timezone-search">Timezone</label>
                        <div class="timezone-combobox" data-timezone-combobox>
                            <div class="timezone-search-wrap">
                                <input
                                    id="timezone-search"
                                    type="search"
                                    placeholder="Search timezones by city or region..."
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-controls="timezone-options"
                                    aria-expanded="false"
                                    aria-haspopup="listbox"
                                    autocomplete="off"
                                    data-timezone-input
                                >
                            </div>
                            <select id="timezone" name="timezone" class="timezone-native-select" data-timezone-value required>
                                @foreach($timezones as $tz)
                                    <option value="{{ $tz }}" {{ $selectedTimezone === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                                @endforeach
                            </select>
                            <div id="timezone-options" class="timezone-options" role="listbox" data-timezone-options>
                                @foreach($timezones as $tz)
                                    <div
                                        id="timezone-option-{{ $loop->index }}"
                                        class="timezone-option"
                                        role="option"
                                        aria-selected="{{ $selectedTimezone === $tz ? 'true' : 'false' }}"
                                        data-timezone-option
                                        data-value="{{ $tz }}"
                                        data-label="{{ $tz }}"
                                    >{{ $tz }}</div>
                                @endforeach
                                <div class="timezone-empty" data-timezone-empty hidden>No matching timezones.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Manager Account</h2>
                <p>Update the primary manager details. Leave the password blank to keep it unchanged.</p>

                @if ($manager)
                    <div class="form-grid">
                        <div class="field">
                            <label for="manager_name">Manager Name</label>
                            <input id="manager_name" type="text" name="manager_name" value="{{ old('manager_name', $manager->name) }}" required autocomplete="name">
                        </div>

                        <div class="field">
                            <label for="manager_email">Manager Email</label>
                            <input id="manager_email" type="email" name="manager_email" value="{{ old('manager_email', $manager->email) }}" required autocomplete="email">
                        </div>

                        <div class="field">
                            <label for="manager_password">New Password</label>
                            <input id="manager_password" type="password" name="manager_password" minlength="8" autocomplete="new-password">
                        </div>

                        <div class="field">
                            <label for="manager_password_confirmation">Confirm New Password</label>
                            <input id="manager_password_confirmation" type="password" name="manager_password_confirmation" minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                @else
                    <p class="page-description">No manager is assigned to this client.</p>
                @endif
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Primary Branch</h2>
                <p>Update the first branch provisioned for this workspace.</p>

                @if ($branch)
                    <div class="form-grid">
                        <div class="field full">
                            <label for="branch_name">Branch Name</label>
                            <input id="branch_name" type="text" name="branch_name" value="{{ old('branch_name', $branch->name) }}" required>
                        </div>

                        <div class="field">
                            <label for="branch_address">Address</label>
                            <input id="branch_address" type="text" name="branch_address" value="{{ old('branch_address', $branch->address) }}">
                        </div>

                        <div class="field">
                            <label for="branch_phone">Phone</label>
                            <input id="branch_phone" type="text" name="branch_phone" value="{{ old('branch_phone', $branch->phone) }}">
                        </div>
                    </div>
                @else
                    <p class="page-description">No primary branch is assigned to this client.</p>
                @endif
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Branding</h2>
                <p>Update the visual identity used by this workspace.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="brand_name">Brand Name</label>
                        <input id="brand_name" type="text" name="brand_name" value="{{ old('brand_name', $websiteSettings->get('brand_name', $tenant->name)) }}">
                    </div>

                    <div class="field">
                        <label for="primary_color">Primary Color</label>
                        <input id="primary_color" type="color" name="primary_color" value="{{ old('primary_color', $websiteSettings->get('primary_color', '#5b4bff')) }}" style="height:44px;padding:4px">
                    </div>

                    <div class="field">
                        <label for="secondary_color">Secondary Color</label>
                        <input id="secondary_color" type="color" name="secondary_color" value="{{ old('secondary_color', $websiteSettings->get('secondary_color', '#4939e8')) }}" style="height:44px;padding:4px">
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Feature Access</h2>
                <p>Choose which features are enabled for this client.</p>

                <input type="hidden" name="features_present" value="1">
                <div class="feature-controls" data-feature-controls>
                    <span class="feature-selection-count" data-feature-selection-count aria-live="polite"></span>
                    <div class="feature-control-actions">
                        <button type="button" class="secondary-button feature-control" data-features-select-all>Select all</button>
                        <button type="button" class="secondary-button feature-control" data-features-clear>Remove all</button>
                    </div>
                </div>
                <div class="form-grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr))">
                    @foreach ($availableFeatures as $key => $label)
                        <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer">
                            <input type="checkbox" name="features[]" value="{{ $key }}" {{ in_array($key, old('features', $features->where('enabled', true)->keys()->all()), true) ? 'checked' : '' }}>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('platform.clients.show', $tenant) }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Save Changes</button>
            </div>
        </section>
    </form>
</div>
@endsection
