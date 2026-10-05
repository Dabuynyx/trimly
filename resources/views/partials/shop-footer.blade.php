<footer class="site-footer">
    <div class="container footer-wrapper">
        <div>
            <p>&copy; {{ date('Y') }} {{ $brandName }}. Powered by Trimly.</p>
            <div style="margin-top:8px;font-size:12px;display:flex;gap:16px">
                <a href="{{ route('booking.index', $tenant->slug) }}">Book Online</a>
                <a href="{{ route('booking.lookup', $tenant->slug) }}">Find Booking</a>
                @if($isCustomer)
                    <a href="{{ route('customer.dashboard', $tenant->slug) }}">My Account</a>
                @else
                    <a href="{{ route('customer.login', $tenant->slug) }}">Customer Portal</a>
                @endif
            </div>
        </div>

        @if(!empty($socialFb) || !empty($socialInsta) || !empty($socialTw))
            <div class="social-links">
                @if(!empty($socialFb))
                    <a href="{{ $socialFb }}" target="_blank" rel="noopener">Facebook</a>
                @endif
                @if(!empty($socialInsta))
                    <a href="{{ $socialInsta }}" target="_blank" rel="noopener">Instagram</a>
                @endif
                @if(!empty($socialTw))
                    <a href="{{ $socialTw }}" target="_blank" rel="noopener">Twitter</a>
                @endif
            </div>
        @endif
    </div>
</footer>

@include('partials.scroll-to-top')

