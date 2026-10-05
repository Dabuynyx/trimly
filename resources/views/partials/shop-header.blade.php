@php
    $isWebsitePage = request()->routeIs('tenant.website');
    $websiteBaseUrl = $hasWebsite ? route('tenant.website', $tenant->slug) : route('booking.index', $tenant->slug);
    $reviewsUrl = $isWebsitePage ? '#reviews' : $websiteBaseUrl . '#reviews';
    $servicesUrl = $isWebsitePage ? '#services' : $websiteBaseUrl . '#services';
    $galleryUrl = $isWebsitePage ? '#gallery' : $websiteBaseUrl . '#gallery';
    $teamUrl = $isWebsitePage ? '#team' : $websiteBaseUrl . '#team';
    $aboutUrl = $isWebsitePage ? '#about' : $websiteBaseUrl . '#about';
    $contactUrl = $isWebsitePage ? '#contact' : $websiteBaseUrl . '#contact';

    $showServices = isset($settings) ? (bool) $settings->get('show_services_section', '1') : true;
    $showGallery = isset($settings) ? (bool) $settings->get('show_gallery_section', '1') : true;
    $showTeam = isset($settings) ? (bool) $settings->get('show_team_section', '1') : true;
    $showAbout = isset($settings) ? (bool) $settings->get('show_about_section', '1') : true;
    $showContact = isset($settings) ? (bool) $settings->get('show_contact_section', '1') : true;
    $showReviews = isset($settings) ? (bool) $settings->get('show_reviews', '1') : true;

    $rawOrder = isset($settings) ? $settings->get('sections_order', '') : '';
    $defaultOrder = ['reviews', 'services', 'gallery', 'team', 'about', 'contact'];
    $sectionsOrder = array_values(array_unique(array_filter(array_map('trim', explode(',', $rawOrder ?: implode(',', $defaultOrder))))));
    // Ensure all standard sections are represented
    foreach ($defaultOrder as $sec) {
        if (!in_array($sec, $sectionsOrder)) {
            $sectionsOrder[] = $sec;
        }
    }

    $navSectionDefinitions = [
        'reviews' => ['url' => $reviewsUrl, 'label' => 'Reviews', 'show' => $showReviews],
        'services' => ['url' => $servicesUrl, 'label' => 'Services', 'show' => $showServices],
        'gallery' => ['url' => $galleryUrl, 'label' => 'Gallery', 'show' => $showGallery && isset($galleryMedia) && $galleryMedia->isNotEmpty()],
        'team' => ['url' => $teamUrl, 'label' => 'Our Team', 'show' => $showTeam && (!isset($staff) || (is_object($staff) && $staff->isNotEmpty()))],
        'about' => ['url' => $aboutUrl, 'label' => 'About', 'show' => $showAbout],
        'contact' => ['url' => $contactUrl, 'label' => 'Contact & Hours', 'show' => $showContact],
    ];
@endphp
<header class="site-header">
    <div class="container nav-wrapper">
        <div class="nav-brand-group">
            <a href="{{ $isWebsitePage ? '#' : $websiteBaseUrl }}" class="brand-logo">
                @if(!empty($logoUrl))
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="logo-img">
                @else
                    <div class="logo-mark">{{ substr($brandName, 0, 1) }}</div>
                    <span>{{ $brandName }}</span>
                @endif
            </a>

            @if($hasWebsite)
                <nav class="nav-sections" aria-label="Page sections">
                    <a href="{{ $isWebsitePage ? '#' : $websiteBaseUrl }}" class="nav-section-link active" data-section="home">Home</a>
                    @foreach($sectionsOrder as $secKey)
                        @if(isset($navSectionDefinitions[$secKey]) && $navSectionDefinitions[$secKey]['show'])
                            <a href="{{ $navSectionDefinitions[$secKey]['url'] }}" class="nav-section-link" data-section="{{ $secKey }}">{{ $navSectionDefinitions[$secKey]['label'] }}</a>
                        @endif
                    @endforeach
                </nav>
            @endif
        </div>

        <div class="nav-actions-group">
            {{-- Client utilities -- separate from page sections --}}
            <div class="nav-utility-links">
                <a href="{{ route('booking.lookup', $tenant->slug) }}" class="nav-utility-link {{ request()->routeIs('booking.lookup*') ? 'current' : '' }}">Find Booking</a>
                @if($isCustomer)
                    <a href="{{ route('customer.dashboard', $tenant->slug) }}" class="nav-utility-link nav-account-link">My Account</a>
                @else
                    <a href="{{ route('customer.login', $tenant->slug) }}" class="nav-utility-link">Customer Sign In</a>
                @endif
            </div>

            <div class="nav-cta-wrapper">
                @if($hasBooking && ($showBookingButton ?? true))
                    <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="white-space:nowrap">Book Now</a>
                @endif

                <button type="button" class="shop-mobile-toggle" onclick="var m = document.getElementById('shop-mobile-nav'); if(m) m.classList.toggle('open');" aria-label="Toggle navigation menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Clean mobile menu drawer --}}
    <div id="shop-mobile-nav" class="shop-mobile-menu">
        @if($hasWebsite)
            <div class="shop-mobile-group">
                <div class="shop-mobile-group-title">Page Navigation</div>
                <a href="{{ $isWebsitePage ? '#' : $websiteBaseUrl }}" onclick="var m = document.getElementById('shop-mobile-nav'); if(m) m.classList.remove('open');">Home</a>
                @foreach($sectionsOrder as $secKey)
                    @if(isset($navSectionDefinitions[$secKey]) && $navSectionDefinitions[$secKey]['show'])
                        <a href="{{ $navSectionDefinitions[$secKey]['url'] }}" onclick="var m = document.getElementById('shop-mobile-nav'); if(m) m.classList.remove('open');">{{ $navSectionDefinitions[$secKey]['label'] }}</a>
                    @endif
                @endforeach
            </div>
        @endif

        <div class="shop-mobile-group shop-mobile-utilities">
            <div class="shop-mobile-group-title">Account &amp; Booking</div>
            <a href="{{ route('booking.lookup', $tenant->slug) }}">Find Booking</a>
            @if($isCustomer)
                <a href="{{ route('customer.dashboard', $tenant->slug) }}" style="color:var(--primary);font-weight:700">My Account</a>
            @else
                <a href="{{ route('customer.login', $tenant->slug) }}">Customer Sign In</a>
            @endif
        </div>

        @if($hasBooking && ($showBookingButton ?? true))
            <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="text-align:center;margin-top:6px;width:100%">Book Now</a>
        @endif
    </div>
</header>
