<!DOCTYPE html>
@php
    $websiteSettings = method_exists($tenant, 'websiteSettingsMap') ? $tenant->websiteSettingsMap() : collect();
    $brandName = $brandName ?? $websiteSettings->get('brand_name', $tenant->name);
    $logoUrl = $websiteSettings->get('logo_url', '');
    $faviconUrl = $websiteSettings->get('favicon_url', '');
    $currentUser = auth()->user();
    $isCustomer = $currentUser && $currentUser->role === 'customer' && (int) $currentUser->tenant_id === (int) $tenant->id;
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>@yield('title', 'Customer Portal') — {{ $brandName }}</title>
    @if($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif

    {{-- Unified Customer Theme & Stylesheet --}}
    @include('partials.customer-styles')
</head>
<body>
    <div class="customer-portal-shell">
        {{-- Unified Customer Header --}}
        @include('partials.customer-header')

        {{-- Main Portal Content --}}
        <main class="customer-portal-main">
            @if(session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert-error">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>

        {{-- Unified Customer Footer --}}
        @include('partials.customer-footer')
    </div>
</body>
</html>
