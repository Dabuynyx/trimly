<footer class="site-footer customer-portal-footer">
    <div class="customer-footer-inner">
        <div>
            &copy; {{ date('Y') }} <strong>{{ $brandName }}</strong> &middot; Verified Appointments &amp; Customer Services
        </div>
        <div class="customer-footer-links">
            <a href="{{ route('tenant.website', $tenant->slug) }}" class="customer-footer-link">{{ $brandName }} Website</a>
            <a href="{{ route('booking.index', $tenant->slug) }}" class="customer-footer-link">Book Appointment</a>
            <a href="{{ route('booking.lookup', $tenant->slug) }}" class="customer-footer-link">Find Booking</a>
            @if($isCustomer)
                <a href="{{ route('customer.dashboard', $tenant->slug) }}" class="customer-footer-link">My Account</a>
            @else
                <a href="{{ route('customer.login', $tenant->slug) }}" class="customer-footer-link">Customer Sign In</a>
            @endif
        </div>
    </div>
</footer>

@include('partials.scroll-to-top')

