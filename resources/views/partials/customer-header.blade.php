@php
    $portalTag = trim($__env->yieldContent('portal-tag', request()->routeIs('customer.*') ? 'Customer Portal' : 'Online Booking'));
@endphp

<header class="site-header customer-portal-header">
    <div class="customer-header-inner">
        <a href="{{ route('tenant.website', $tenant->slug) }}" class="customer-brand" title="{{ $brandName }} Website">
            @if(!empty($logoUrl))
                <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="customer-logo-img">
            @else
                <div class="customer-logo-mark">{{ substr($brandName, 0, 1) }}</div>
            @endif
            <div class="customer-brand-meta">
                <span class="customer-brand-name">{{ $brandName }}</span>
                <span class="customer-portal-tag">{{ $portalTag }}</span>
            </div>
        </a>

        <button class="customer-mobile-toggle" type="button" onclick="document.getElementById('customer-nav-menu').classList.toggle('mobile-open')" aria-label="Toggle Navigation">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>

        <nav id="customer-nav-menu" class="customer-nav">
            @if($isCustomer)
                <a href="{{ route('customer.dashboard', $tenant->slug) }}" class="customer-nav-link {{ request()->routeIs('customer.dashboard*') || request()->routeIs('customer.appointments*') ? 'active' : '' }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    Appointments
                </a>

                <a href="{{ route('customer.profile', $tenant->slug) }}" class="customer-nav-link {{ request()->routeIs('customer.profile*') ? 'active' : '' }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    Profile
                </a>

                <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="min-height:36px;padding:6px 14px;font-size:12px">
                    + Book Appointment
                </a>

                <div class="customer-nav-divider"></div>

                <div class="customer-user-badge">
                    @if ($currentUser->avatar_url)
                        <img src="{{ $currentUser->avatar_url }}" alt="{{ $currentUser->name }}" class="customer-user-avatar" style="object-fit: cover;">
                    @else
                        <div class="customer-user-avatar">{{ $currentUser->initials }}</div>
                    @endif
                    <div class="customer-user-info">
                        <span class="customer-user-name">{{ $currentUser->name }}</span>
                        <span class="customer-user-role">Customer</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('customer.logout', $tenant->slug) }}" style="display:inline">
                    @csrf
                    <button type="submit" class="customer-btn-signout" title="Sign out of customer portal">
                        Sign Out
                    </button>
                </form>
            @else
                <a href="{{ route('tenant.website', $tenant->slug) }}" class="customer-nav-link">
                    {{ $brandName }} Website
                </a>
                <a href="{{ route('booking.lookup', $tenant->slug) }}" class="customer-nav-link {{ request()->routeIs('booking.lookup*') ? 'active' : '' }}">
                    Find Booking
                </a>
                <a href="{{ route('customer.login', $tenant->slug) }}" class="customer-nav-link {{ request()->routeIs('customer.login*') ? 'active' : '' }}">
                    Sign In
                </a>
                <a href="{{ route('customer.register', $tenant->slug) }}" class="customer-nav-link {{ request()->routeIs('customer.register*') ? 'active' : '' }}">
                    Register
                </a>
                <div class="customer-nav-divider"></div>
                <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="min-height:36px;padding:6px 16px;font-size:13px">
                    Book Now
                </a>
            @endif
        </nav>
    </div>
</header>
