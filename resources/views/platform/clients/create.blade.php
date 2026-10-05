@extends('platform.layouts.app')

@section('title', 'Provision Client')
@section('heading', 'Provision New Client')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <p>Create a new Trimly client workspace. This will provision the tenant, manager, branch, and default configuration.</p>
    </div>

    <form method="POST" action="{{ route('platform.clients.store') }}">
        @csrf
        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Business Information</h2>
                <p>Basic details about the barbershop.</p>

                <div class="form-grid">
                    <div class="field">
                        <label for="name">Business Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required>
                    </div>

                    <div class="field">
                        <label for="slug">Slug</label>
                        <input id="slug" type="text" name="slug" value="{{ old('slug') }}" required>
                    </div>

                    <div class="field">
                        <label for="domain">Custom Domain</label>
                        <input id="domain" type="text" name="domain" value="{{ old('domain') }}" placeholder="e.g. barbershop.com">
                    </div>

                    @php($selectedTimezone = old('timezone', 'Asia/Amman'))
                    <div class="field">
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
                <p>The primary workspace manager credentials.</p>

                <div class="form-grid">
                    <div class="field">
                        <label for="manager_name">Manager Name</label>
                        <input id="manager_name" type="text" name="manager_name" value="{{ old('manager_name') }}" required>
                    </div>

                    <div class="field">
                        <label for="manager_email">Manager Email</label>
                        <input id="manager_email" type="email" name="manager_email" value="{{ old('manager_email') }}" required>
                    </div>

                    <div class="field">
                        <label for="manager_password">Password</label>
                        <input id="manager_password" type="password" name="manager_password" required>
                    </div>

                    <div class="field">
                        <label for="manager_password_confirmation">Confirm Password</label>
                        <input id="manager_password_confirmation" type="password" name="manager_password_confirmation" required>
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Initial Branch</h2>
                <p>The first branch for this workspace.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="branch_name">Branch Name</label>
                        <input id="branch_name" type="text" name="branch_name" value="{{ old('branch_name') }}" required>
                    </div>

                    <div class="field">
                        <label for="branch_address">Address</label>
                        <input id="branch_address" type="text" name="branch_address" value="{{ old('branch_address') }}">
                    </div>

                    <div class="field">
                        <label for="branch_phone">Phone</label>
                        <input id="branch_phone" type="tel" name="branch_phone" value="{{ old('branch_phone') }}">
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Initial Branding</h2>
                <p>Default visual configuration.</p>

                <div class="form-grid">
                    <div class="field">
                        <label for="brand_name">Brand Name</label>
                        <input id="brand_name" type="text" name="brand_name" value="{{ old('brand_name') }}">
                    </div>

                    <div class="field">
                        <label for="primary_color">Primary Color</label>
                        <input id="primary_color" type="color" name="primary_color" value="{{ old('primary_color', '#5b4bff') }}" style="height:44px;padding:4px">
                    </div>

                    <div class="field">
                        <label for="secondary_color">Secondary Color</label>
                        <input id="secondary_color" type="color" name="secondary_color" value="{{ old('secondary_color', '#4939e8') }}" style="height:44px;padding:4px">
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Initial Features</h2>
                <p>Features enabled for this client on day one.</p>

                <div class="form-grid" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr))">
                    @foreach ($availableFeatures as $key => $label)
                        <label style="display:flex;align-items:center;gap:8px;font-size:12px;cursor:pointer">
                            <input type="checkbox" name="features[]" value="{{ $key }}" {{ in_array($key, old('features', $defaultFeatures), true) ? 'checked' : '' }}>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('platform.clients.index') }}" class="secondary-button">Cancel</a>
                <button type="submit" class="primary-button">Provision Client</button>
            </div>
        </section>
    </form>
</div>
@endsection
