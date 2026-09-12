<!DOCTYPE html>
@php
    $primaryColor = $settings->get('primary_color', '#5b4bff');
    $secondaryColor = $settings->get('secondary_color', '#4939e8');
    $accentColor = $settings->get('accent_color', '#efedff');
    $brandName = $settings->get('brand_name', $tenant->name);
    $tagline = $settings->get('tagline', '');
    $description = $settings->get('description', '');
    $heroTitle = $settings->get('hero_title', 'Welcome to ' . $brandName);
    $heroSubtitle = $settings->get('hero_subtitle', $tagline ?: 'Premium grooming services tailored for you.');
    $aboutText = $settings->get('about_text', '');
    $showBookingButton = (bool) $settings->get('show_booking_button', '1');
    $contactEmail = $settings->get('contact_email', '');
    $contactPhone = $settings->get('contact_phone', '');
    $address = $settings->get('address', '');
    $socialFb = $settings->get('social_facebook', '');
    $socialInsta = $settings->get('social_instagram', '');
    $socialTw = $settings->get('social_twitter', '');
    $logoUrl = $settings->get('logo_url', '');
    $faviconUrl = $settings->get('favicon_url', '');
    $currentUser = auth()->user();
    $isCustomer = $currentUser && $currentUser->role === 'customer' && (int) $currentUser->tenant_id === (int) $tenant->id;
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $brandName }} @if($tagline)— {{ $tagline }}@endif</title>
    @if($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <style>
        :root {
            --bg: #ffffff;
            --surface: #f9fafb;
            --surface-card: #ffffff;
            --text: #111827;
            --muted: #6b7280;
            --border: #e5e7eb;
            --primary: {{ $primaryColor }};
            --primary-dark: {{ $secondaryColor }};
            --accent: {{ $accentColor }};
            --radius: 12px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, sans-serif; color: var(--text); background: var(--bg); line-height: 1.6; }
        a { color: inherit; text-decoration: none; }
        
        .container { max-width: 1120px; margin: 0 auto; padding: 0 24px; }
        
        /* Navigation */
        .site-header { border-bottom: 1px solid var(--border); position: sticky; top: 0; background: rgba(255,255,255,0.95); backdrop-filter: blur(8px); z-index: 50; }
        .nav-wrapper { display: flex; align-items: center; justify-content: space-between; height: 72px; }
        .brand-logo { font-size: 20px; font-weight: 800; letter-spacing: -0.5px; display: flex; align-items: center; gap: 10px; color: var(--text); }
        .logo-mark { width: 36px; height: 36px; border-radius: 10px; background: var(--primary); color: white; display: grid; place-items: center; font-weight: 800; font-size: 16px; }
        .logo-img { max-height: 36px; max-width: 140px; object-fit: contain; }
        .nav-links { display: flex; align-items: center; gap: 24px; list-style: none; }
        .nav-links a { font-size: 14px; font-weight: 500; color: var(--muted); transition: color 0.15s; }
        .nav-links a:hover { color: var(--text); }
        
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 10px 22px; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.15s; border: none; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
        .btn-secondary { background: #f3f4f6; color: #374151; }
        .btn-secondary:hover { background: #e5e7eb; }
        
        /* Hero Section */
        .hero { padding: 90px 0 80px; background: radial-gradient(circle at top right, var(--accent), transparent 50%), var(--bg); text-align: center; }
        .hero-content { max-width: 760px; margin: 0 auto; }
        .hero-badge { display: inline-block; padding: 6px 14px; background: var(--accent); color: var(--primary-dark); border-radius: 20px; font-size: 12px; font-weight: 700; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 0.5px; }
        .hero h1 { font-size: 48px; font-weight: 800; letter-spacing: -1.5px; line-height: 1.15; margin-bottom: 20px; color: var(--text); }
        .hero p { font-size: 18px; color: var(--muted); margin-bottom: 32px; line-height: 1.6; }
        .hero-actions { display: flex; align-items: center; justify-content: center; gap: 14px; flex-wrap: wrap; }
        
        /* Services Section */
        .section { padding: 80px 0; }
        .section-alt { background: var(--surface); }
        .section-header { text-align: center; max-width: 640px; margin: 0 auto 50px; }
        .section-header h2 { font-size: 32px; font-weight: 800; letter-spacing: -0.8px; margin-bottom: 12px; }
        .section-header p { font-size: 16px; color: var(--muted); }
        
        .services-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; }
        .service-card { background: var(--surface-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; transition: transform 0.15s, box-shadow 0.15s; display: flex; flex-direction: column; justify-content: space-between; }
        .service-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.06); border-color: var(--primary); }
        .service-title { font-size: 17px; font-weight: 700; margin-bottom: 6px; }
        .service-desc { font-size: 13px; color: var(--muted); margin-bottom: 16px; flex: 1; }
        .service-meta { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--border); padding-top: 14px; margin-top: auto; }
        .service-duration { font-size: 12px; color: var(--muted); font-weight: 500; }
        .service-price { font-size: 17px; font-weight: 800; color: var(--primary); }

        /* Team Grid */
        .team-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .team-card { background: var(--surface-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; text-align: center; }
        .team-avatar { width: 56px; height: 56px; border-radius: 50%; background: var(--accent); color: var(--primary-dark); font-weight: 800; font-size: 20px; display: grid; place-items: center; margin: 0 auto 12px; }
        
        /* About & Information */
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 48px; align-items: start; }
        .about-box p { font-size: 16px; color: #374151; line-height: 1.8; margin-bottom: 16px; }
        .hours-card, .contact-card { background: var(--surface-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 28px; margin-bottom: 24px; }
        .hours-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .hours-table td { padding: 8px 0; border-bottom: 1px solid #f3f4f6; }
        .hours-table tr:last-child td { border-bottom: none; }
        .hours-table .day { font-weight: 600; color: var(--text); }
        .hours-table .time { text-align: right; color: var(--muted); }
        
        /* Footer */
        .site-footer { border-top: 1px solid var(--border); padding: 48px 0 32px; background: #0f1117; color: #9ca3af; font-size: 14px; }
        .footer-wrapper { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
        .social-links { display: flex; gap: 16px; }
        .social-links a { color: #d1d5db; transition: color 0.15s; }
        .social-links a:hover { color: white; }
        
        @media (max-width: 768px) {
            .hero h1 { font-size: 34px; }
            .info-grid { grid-template-columns: 1fr; }
            .nav-links { display: none; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-wrapper">
            <a href="{{ route('tenant.website', $tenant->slug) }}" class="brand-logo">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }}" class="logo-img">
                @else
                    <div class="logo-mark">{{ substr($brandName, 0, 1) }}</div>
                    <span>{{ $brandName }}</span>
                @endif
            </a>
            
            <ul class="nav-links">
                @if($services->isNotEmpty())
                    <li><a href="#services">Services</a></li>
                @endif
                @if(!empty($staff) && $staff->isNotEmpty())
                    <li><a href="#team">Our Team</a></li>
                @endif
                @if($aboutText || $description)
                    <li><a href="#about">About</a></li>
                @endif
                <li><a href="#hours">Hours &amp; Locations</a></li>
                <li><a href="{{ route('booking.lookup', $tenant->slug) }}">Find Booking</a></li>
                @if($isCustomer)
                    <li><a href="{{ route('customer.dashboard', $tenant->slug) }}" style="color:var(--primary);font-weight:700">My Account</a></li>
                @else
                    <li><a href="{{ route('customer.login', $tenant->slug) }}">Client Sign In</a></li>
                @endif
            </ul>

            <div style="display:flex;align-items:center;gap:10px">
                @if($hasBooking && $showBookingButton)
                    <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary">Book Now</a>
                @endif
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="container hero-content">
            <span class="hero-badge">Welcome</span>
            <h1>{{ $heroTitle }}</h1>
            <p>{{ $heroSubtitle }}</p>
            <div class="hero-actions">
                @if($hasBooking && $showBookingButton)
                    <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="padding: 14px 32px; font-size: 16px;">Book an Appointment &rarr;</a>
                @endif
                <a href="{{ route('booking.lookup', $tenant->slug) }}" class="btn btn-secondary" style="padding: 14px 24px; font-size: 16px;">Find My Booking</a>
            </div>
        </div>
    </section>

    @if($services->isNotEmpty())
        <section class="section section-alt" id="services">
            <div class="container">
                <div class="section-header">
                    <h2>Our Services</h2>
                    <p>Professional grooming services tailored to elevate your personal style.</p>
                </div>

                <div class="services-grid">
                    @foreach($services as $service)
                        <div class="service-card">
                            <div>
                                <h3 class="service-title">{{ $service->name }}</h3>
                                @if($service->description)
                                    <p class="service-desc">{{ $service->description }}</p>
                                @endif
                            </div>
                            <div class="service-meta">
                                <span class="service-duration">{{ $service->duration_minutes }} mins</span>
                                <span class="service-price">${{ number_format($service->price_cents / 100, 2) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
                
                @if($hasBooking && $showBookingButton)
                    <div style="text-align:center; margin-top: 40px;">
                        <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary">View All &amp; Book Online</a>
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if(!empty($staff) && $staff->isNotEmpty())
        <section class="section" id="team">
            <div class="container">
                <div class="section-header">
                    <h2>Meet Our Barbers &amp; Stylists</h2>
                    <p>Skilled professionals dedicated to master craftsmanship and personal care.</p>
                </div>

                <div class="team-grid">
                    @foreach($staff as $member)
                        <div class="team-card">
                            <div class="team-avatar">{{ substr($member->name, 0, 1) }}</div>
                            <strong style="display:block;font-size:15px;color:var(--text)">{{ $member->name }}</strong>
                            <span style="font-size:12px;color:var(--muted)">{{ $member->roleLabel() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section {{ (!empty($staff) && $staff->isNotEmpty()) ? 'section-alt' : '' }}" id="about">
        <div class="container">
            <div class="info-grid">
                <div class="about-box">
                    <h2 style="font-size: 28px; font-weight: 800; margin-bottom: 20px;">About {{ $brandName }}</h2>
                    @if($aboutText)
                        <p>{!! nl2br(e($aboutText)) !!}</p>
                    @elseif($description)
                        <p>{!! nl2br(e($description)) !!}</p>
                    @else
                        <p>Welcome to {{ $brandName }}. We are dedicated to providing the highest quality haircutting, styling, and grooming experiences.</p>
                    @endif

                    @if($contactEmail || $contactPhone || $address)
                        <div style="margin-top: 32px;">
                            <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 12px;">Contact Information</h3>
                            @if($address)
                                <p style="margin-bottom: 8px; color: var(--muted); font-size: 14px;"><strong>Address:</strong> {{ $address }}</p>
                            @endif
                            @if($contactPhone)
                                <p style="margin-bottom: 8px; color: var(--muted); font-size: 14px;"><strong>Phone:</strong> {{ $contactPhone }}</p>
                            @endif
                            @if($contactEmail)
                                <p style="margin-bottom: 8px; color: var(--muted); font-size: 14px;"><strong>Email:</strong> <a href="mailto:{{ $contactEmail }}" style="color: var(--primary);">{{ $contactEmail }}</a></p>
                            @endif
                        </div>
                    @endif
                </div>

                <div id="hours">
                    <div class="hours-card">
                        <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 16px;">Business Hours</h3>
                        @if($businessHours->isNotEmpty())
                            @php
                                $daysMap = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 'sunday' => 'Sunday', 'monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday'];
                            @endphp
                            <table class="hours-table">
                                @foreach($businessHours as $hour)
                                    <tr>
                                        <td class="day">{{ $daysMap[strtolower((string) $hour->day_of_week)] ?? ucfirst((string) $hour->day_of_week) }}</td>
                                        <td class="time">
                                            @if($hour->is_closed)
                                                <span style="color: #ef4444; font-weight: 600;">Closed</span>
                                            @else
                                                {{ is_object($hour->open_time) ? $hour->open_time->format('H:i') : substr($hour->open_time, 0, 5) }} &ndash; {{ is_object($hour->close_time) ? $hour->close_time->format('H:i') : substr($hour->close_time, 0, 5) }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        @else
                            <p style="color: var(--muted); font-size: 14px;">Open regular weekly hours. Please check booking for exact availability.</p>
                        @endif
                    </div>

                    @if($branches->isNotEmpty())
                        <div class="contact-card">
                            <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 12px;">Locations</h3>
                            @foreach($branches as $b)
                                <div style="margin-bottom: 12px;">
                                    <strong style="font-size: 14px; display:block;">{{ $b->name }}</strong>
                                    @if($b->address)
                                        <span style="font-size: 13px; color: var(--muted);">{{ $b->address }}</span>
                                    @endif
                                    @if($b->phone)
                                        <span style="font-size: 12px; color: var(--muted); display:block;">{{ $b->phone }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <footer class="site-footer">
        <div class="container footer-wrapper">
            <div>
                <p>&copy; {{ date('Y') }} {{ $brandName }}. Powered by Trimly.</p>
                <div style="margin-top:8px;font-size:12px;display:flex;gap:16px">
                    <a href="{{ route('booking.index', $tenant->slug) }}">Book Online</a>
                    <a href="{{ route('booking.lookup', $tenant->slug) }}">Find Booking</a>
                    <a href="{{ route('customer.login', $tenant->slug) }}">Client Portal</a>
                </div>
            </div>

            @if($socialFb || $socialInsta || $socialTw)
                <div class="social-links">
                    @if($socialFb)
                        <a href="{{ $socialFb }}" target="_blank" rel="noopener">Facebook</a>
                    @endif
                    @if($socialInsta)
                        <a href="{{ $socialInsta }}" target="_blank" rel="noopener">Instagram</a>
                    @endif
                    @if($socialTw)
                        <a href="{{ $socialTw }}" target="_blank" rel="noopener">Twitter</a>
                    @endif
                </div>
            @endif
        </div>
    </footer>
</body>
</html>
