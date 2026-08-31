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
