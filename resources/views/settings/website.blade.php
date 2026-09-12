@extends('layouts.app')

@section('title', 'Website Settings')
@section('heading', 'Website Settings')

@section('content')
<div class="form-page">
    <div class="form-page-header">
        <p>Manage your website branding, content, and appearance.</p>
    </div>

    @if ($errors->any())
        <div class="error">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="success-message">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('settings.website.update') }}">
        @csrf
        @method('PUT')

        <section class="panel branch-form-card" style="margin-bottom:24px">
            <div class="form-section">
                <h2>Custom Domain Setup</h2>
                <p>Connect your own domain to your barbershop website and customer booking portal.</p>

                <div class="form-grid" style="margin-top:16px">
                    <div class="field full">
                        <label for="custom_domain">Custom Domain</label>
                        <input
                            id="custom_domain"
                            type="text"
                            name="custom_domain"
                            value="{{ old('custom_domain', $tenant->domain ?? '') }}"
                            placeholder="booking.mybarbershop.com"
                        >
                        <span style="display:block;font-size:11px;color:#6f7487;margin-top:4px">
                            Enter your fully qualified domain name (without https://). Leave blank to use your default Trimly tenant slug (<code>/t/{{ $tenant->slug }}</code>).
                        </span>
                    </div>
                </div>

                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;margin-top:16px">
                    <div style="font-weight:600;font-size:13px;color:#1e293b;margin-bottom:8px">DNS Configuration Instructions</div>
                    <p style="font-size:12px;color:#475569;margin-bottom:12px">
                        To point your domain to Trimly, log into your domain registrar / DNS provider (Cloudflare, GoDaddy, Namecheap, etc.) and add the following DNS record:
                    </p>
                    <table style="width:100%;font-size:12px;border-collapse:collapse">
                        <thead>
                            <tr style="text-align:left;border-bottom:1px solid #cbd5e1;color:#64748b">
                                <th style="padding:6px 8px">Type</th>
                                <th style="padding:6px 8px">Host / Name</th>
                                <th style="padding:6px 8px">Target / Value</th>
                                <th style="padding:6px 8px">TTL</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="font-family:monospace;background:#ffffff">
                                <td style="padding:8px;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a">CNAME</td>
                                <td style="padding:8px;border-bottom:1px solid #f1f5f9;color:#0f172a">{{ old('custom_domain', $tenant->domain) ? explode('.', old('custom_domain', $tenant->domain))[0] : 'booking' }}</td>
                                <td style="padding:8px;border-bottom:1px solid #f1f5f9;color:#0f172a">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'trimly.app' }}</td>
                                <td style="padding:8px;border-bottom:1px solid #f1f5f9;color:#64748b">Automatic (300)</td>
                            </tr>
                        </tbody>
                    </table>
                    <div style="font-size:11px;color:#64748b;margin-top:10px">
                        Note: DNS changes can take up to 24-48 hours to propagate worldwide. Once connected, your domain resolves directly to your Trimly website.
                    </div>
                </div>
            </div>
        </section>

        <section class="panel branch-form-card">
            <div class="form-section">
                <h2>Branding</h2>
                <p>Brand name, colors, and visual assets.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="brand_name">Brand name</label>
                        <input
                            id="brand_name"
                            type="text"
                            name="brand_name"
                            value="{{ old('brand_name', $settings['brand_name'] ?? '') }}"
                            placeholder="Trimly"
                        >
                    </div>

                    <div class="field full">
                        <label for="tagline">Tagline</label>
                        <input
                            id="tagline"
                            type="text"
                            name="tagline"
                            value="{{ old('tagline', $settings['tagline'] ?? '') }}"
                            placeholder="Premium barbershop experience"
                        >
                    </div>

                    <div class="field full">
                        <label for="description">Description</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="3"
                            placeholder="Short description of your business..."
                        >{{ old('description', $settings['description'] ?? '') }}</textarea>
                    </div>

                    <div class="field">
                        <label for="logo_url">Logo URL</label>
                        <input
                            id="logo_url"
                            type="text"
                            name="logo_url"
                            value="{{ old('logo_url', $settings['logo_url'] ?? '') }}"
                            placeholder="https://example.com/logo.png"
                        >
                    </div>

                    <div class="field">
                        <label for="favicon_url">Favicon URL</label>
                        <input
                            id="favicon_url"
                            type="text"
                            name="favicon_url"
                            value="{{ old('favicon_url', $settings['favicon_url'] ?? '') }}"
                            placeholder="https://example.com/favicon.ico"
                        >
                    </div>

                    <div class="field">
                        <label for="primary_color">Primary color</label>
                        <input
                            id="primary_color"
                            type="text"
                            name="primary_color"
                            value="{{ old('primary_color', $settings['primary_color'] ?? '') }}"
                            placeholder="#5b4bff"
                        >
                    </div>

                    <div class="field">
                        <label for="secondary_color">Secondary color</label>
                        <input
                            id="secondary_color"
                            type="text"
                            name="secondary_color"
                            value="{{ old('secondary_color', $settings['secondary_color'] ?? '') }}"
                            placeholder="#4939e8"
                        >
                    </div>

                    <div class="field">
                        <label for="accent_color">Accent color</label>
                        <input
                            id="accent_color"
                            type="text"
                            name="accent_color"
                            value="{{ old('accent_color', $settings['accent_color'] ?? '') }}"
                            placeholder="#efedff"
                        >
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Contact</h2>
                <p>Public contact details for your website.</p>

                <div class="form-grid">
                    <div class="field">
                        <label for="contact_email">Contact email</label>
                        <input
                            id="contact_email"
                            type="email"
                            name="contact_email"
                            value="{{ old('contact_email', $settings['contact_email'] ?? '') }}"
                            placeholder="hello@example.com"
                        >
                    </div>

                    <div class="field">
                        <label for="contact_phone">Contact phone</label>
                        <input
                            id="contact_phone"
                            type="text"
                            name="contact_phone"
                            value="{{ old('contact_phone', $settings['contact_phone'] ?? '') }}"
                            placeholder="+1 (555) 000-0000"
                        >
                    </div>

                    <div class="field full">
                        <label for="address">Address</label>
                        <input
                            id="address"
                            type="text"
                            name="address"
                            value="{{ old('address', $settings['address'] ?? '') }}"
                            placeholder="123 Main Street, City, Country"
                        >
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Social</h2>
                <p>Links to your social media profiles.</p>

                <div class="form-grid">
                    <div class="field">
                        <label for="social_facebook">Facebook</label>
                        <input
                            id="social_facebook"
                            type="text"
                            name="social_facebook"
                            value="{{ old('social_facebook', $settings['social_facebook'] ?? '') }}"
                            placeholder="https://facebook.com/yourbusiness"
                        >
                    </div>

                    <div class="field">
                        <label for="social_instagram">Instagram</label>
                        <input
                            id="social_instagram"
                            type="text"
                            name="social_instagram"
                            value="{{ old('social_instagram', $settings['social_instagram'] ?? '') }}"
                            placeholder="https://instagram.com/yourbusiness"
                        >
                    </div>

                    <div class="field">
                        <label for="social_twitter">Twitter / X</label>
                        <input
                            id="social_twitter"
                            type="text"
                            name="social_twitter"
                            value="{{ old('social_twitter', $settings['social_twitter'] ?? '') }}"
                            placeholder="https://x.com/yourbusiness"
                        >
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>Hero</h2>
                <p>Content for the hero section of your website.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="hero_title">Hero title</label>
                        <input
                            id="hero_title"
                            type="text"
                            name="hero_title"
                            value="{{ old('hero_title', $settings['hero_title'] ?? '') }}"
                            placeholder="Welcome to Trimly"
                        >
                    </div>

                    <div class="field full">
                        <label for="hero_subtitle">Hero subtitle</label>
                        <input
                            id="hero_subtitle"
                            type="text"
                            name="hero_subtitle"
                            value="{{ old('hero_subtitle', $settings['hero_subtitle'] ?? '') }}"
                            placeholder="Premium grooming services tailored for you."
                        >
                    </div>

                    <div class="field">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                            <input
                                type="hidden"
                                name="show_booking_button"
                                value="0"
                            >
                            <input
                                type="checkbox"
                                name="show_booking_button"
                                value="1"
                                {{ old('show_booking_button', $settings['show_booking_button'] ?? false) ? 'checked' : '' }}
                            >
                            Show booking button
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-section" style="margin-top:24px">
                <h2>About</h2>
                <p>About section content.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label for="about_text">About text</label>
                        <textarea
                            id="about_text"
                            name="about_text"
                            rows="5"
                            placeholder="Tell your customers about your business..."
                        >{{ old('about_text', $settings['about_text'] ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="primary-button">Save website settings</button>
            </div>
        </section>
    </form>
</div>
@endsection
