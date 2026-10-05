<!DOCTYPE html>
@php
    $primaryColor = $settings->get('primary_color', '#5b4bff');
    $secondaryColor = $settings->get('secondary_color', '#4939e8');
    $accentColor = $settings->get('accent_color', '#efedff');
    $bgColor = $settings->get('background_color', '#ffffff');
    $themeTemplate = $settings->get('theme_template', 'classic'); // classic, modern, luxury, vintage
    $fontFamily = $settings->get('font_family', 'inter'); // inter, serif, playfair, poppins, monospace
    $buttonStyle = $settings->get('button_style', 'rounded'); // rounded, pill, square
    $heroLayout = $settings->get('hero_layout', 'centered'); // centered, split, minimal, banner
    $heroImageUrl = $settings->get('hero_image_url', '');
    $bannerImageUrl = $settings->get('banner_image_url', '');
    $aboutImageUrl = $settings->get('about_image_url', '');
    $heroOverlayOpacity = (int) $settings->get('hero_overlay_opacity', '60');
    $galleryLayout = $settings->get('gallery_layout', 'grid-3');
    $galleryAspectRatio = $settings->get('gallery_aspect_ratio', '4-3');

    $showServices = (bool) $settings->get('show_services_section', '1');
    $showGallery = (bool) $settings->get('show_gallery_section', '1');
    $showTeam = (bool) $settings->get('show_team_section', '1');
    $showAbout = (bool) $settings->get('show_about_section', '1');
    $showContact = (bool) $settings->get('show_contact_section', '1');
    $showBookingButton = (bool) $settings->get('show_booking_button', '1');
    $showReviews = (bool) $settings->get('show_reviews', '1');

    $brandName = $settings->get('brand_name', $tenant->name);
    $tagline = $settings->get('tagline', '');
    $description = $settings->get('description', '');
    $heroTitle = $settings->get('hero_title', 'Welcome to ' . $brandName);
    $heroSubtitle = $settings->get('hero_subtitle', $tagline ?: 'Premium grooming services tailored for you.');
    $aboutText = $settings->get('about_text', '');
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

    $realReviewsCount = isset($reviews) ? $reviews->count() : 0;
    $realAverageRating = $realReviewsCount > 0 ? round($reviews->avg('rating'), 1) : null;
    $ratingScore = $realAverageRating ?? $settings->get('rating_score', '4.9');
    $ratingCount = $realReviewsCount > 0 ? $realReviewsCount : (int) $settings->get('rating_count', '120');

    // Font stack mapping
    $fontFamilyStyles = [
        'inter' => 'Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
        'serif' => 'Georgia, Cambria, "Times New Roman", Times, serif',
        'playfair' => '"Playfair Display", Didot, "Bodoni MT", serif',
        'poppins' => '"Poppins", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
        'monospace' => 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
    ];
    $activeFont = $fontFamilyStyles[$fontFamily] ?? $fontFamilyStyles['inter'];

    // Button radius mapping
    $btnRadiusStyles = [
        'rounded' => '10px',
        'pill' => '9999px',
        'square' => '2px',
    ];
    $btnRadius = $btnRadiusStyles[$buttonStyle] ?? '10px';

    // Theme preset colors if luxury or vintage
    $isDarkLuxury = $themeTemplate === 'luxury';
    $isVintage = $themeTemplate === 'vintage';

    // Set balanced theme defaults unless custom colors have been specifically changed from default
    $isCustomBg = !empty($bgColor) && $bgColor !== '#ffffff';
    $computedBg = $isCustomBg ? $bgColor : ($isDarkLuxury ? '#090a0f' : ($isVintage ? '#fcf9f2' : '#ffffff'));
    $computedSurface = $isDarkLuxury ? '#11131c' : ($isVintage ? '#f5eee1' : '#f9fafb');
    $computedSurfaceCard = $isDarkLuxury ? '#171a26' : ($isVintage ? '#ffffff' : '#ffffff');
    $computedText = $isDarkLuxury ? '#f3f4f6' : ($isVintage ? '#2c221e' : '#111827');
    $computedMuted = $isDarkLuxury ? '#9ca3af' : ($isVintage ? '#786c65' : '#6b7280');
    $computedBorder = $isDarkLuxury ? '#272b3b' : ($isVintage ? '#e8decb' : '#e5e7eb');
    $headerBg = $isDarkLuxury ? 'rgba(9, 10, 15, 0.94)' : ($isVintage ? 'rgba(252, 249, 242, 0.95)' : 'rgba(255, 255, 255, 0.94)');
    $headerBgScrolled = $isDarkLuxury ? 'rgba(9, 10, 15, 0.98)' : ($isVintage ? 'rgba(252, 249, 242, 0.98)' : 'rgba(255, 255, 255, 0.98)');

    // Aspect ratio and grid columns
    $aspectRatioMap = [
        '4-3' => '4/3',
        '1-1' => '1/1',
        '16-9' => '16/9',
    ];
    $activeAspectRatio = $aspectRatioMap[$galleryAspectRatio] ?? '4/3';
    $galleryColumnsMin = $galleryLayout === 'grid-4' ? '210px' : ($galleryLayout === 'compact' ? '180px' : '260px');

    // Advanced visual settings
    $heroHeight = $settings->get('hero_height', 'medium'); // compact, medium, tall, full
    $heroTextAlign = $settings->get('hero_text_align', 'center'); // left, center, right
    $heroFocalPoint = $settings->get('hero_focal_point', 'center'); // center, top, bottom, left, right
    $cardStyle = $settings->get('card_style', 'elevated'); // subtle, elevated, bordered, flat
    $sectionSpacing = $settings->get('section_spacing', 'comfortable'); // compact, comfortable, spacious
    $aboutLayout = $settings->get('about_layout', 'image-right'); // image-right, image-left, centered, text-only
    $servicesLayout = $settings->get('services_layout', 'grid'); // grid, cards, list, compact

    $showAnnouncementBar = (bool) $settings->get('show_announcement_bar', '0');
    $announcementText = $settings->get('announcement_text', '');
    $announcementLink = $settings->get('announcement_link', '');
    $announcementBadge = $settings->get('announcement_badge', 'Special Offer');

    $showPromoBlock = (bool) $settings->get('show_promo_block', '0');
    $promoTitle = $settings->get('promo_title', 'Special Offer');
    $promoSubtitle = $settings->get('promo_subtitle', 'Book today and get a complimentary hot towel treatment.');
    $promoBadge = $settings->get('promo_badge', 'Limited Time');
    $promoCtaText = $settings->get('promo_cta_text', 'Claim Offer & Book Now');
    $promoCtaUrl = $settings->get('promo_cta_url', '');
    $promoBgColor = $settings->get('promo_bg_color', '');

    $textColorSetting = $settings->get('text_color', '');
    if (!empty($textColorSetting)) {
        $computedText = $textColorSetting;
    }

    $aboutTitle = $settings->get('about_title', 'About ' . $brandName);
    $servicesTitle = $settings->get('services_title', 'Our Services');
    $servicesSubtitle = $settings->get('services_subtitle', 'Professional grooming services tailored to elevate your personal style.');
    $galleryTitle = $settings->get('gallery_title', 'Photo Gallery');
    $gallerySubtitle = $settings->get('gallery_subtitle', 'Take a closer look at our cuts, styles, and shop atmosphere.');

    // Card style mapping
    $cardShadows = [
        'subtle' => '0 1px 3px rgba(0,0,0,0.04)',
        'elevated' => '0 10px 25px rgba(0,0,0,0.06)',
        'bordered' => 'none',
        'flat' => 'none',
    ];
    $cardBorders = [
        'subtle' => '1px solid var(--border)',
        'elevated' => '1px solid var(--border)',
        'bordered' => '2px solid var(--border)',
        'flat' => 'none',
    ];
    $activeCardShadow = $cardShadows[$cardStyle] ?? $cardShadows['elevated'];
    $activeCardBorder = $cardBorders[$cardStyle] ?? $cardBorders['elevated'];

    // Section spacing mapping
    $sectionPaddings = [
        'compact' => '50px 0',
        'comfortable' => '80px 0',
        'spacious' => '120px 0',
    ];
    $activeSectionPadding = $sectionPaddings[$sectionSpacing] ?? $sectionPaddings['comfortable'];

    // Hero height mapping
    $heroPaddingMap = [
        'compact' => '60px 0 40px',
        'medium' => '90px 0 60px',
        'tall' => '130px 0 90px',
        'full' => '180px 0 140px',
    ];
    $activeHeroPadding = $heroPaddingMap[$heroHeight] ?? $heroPaddingMap['medium'];

    // Section ordering resolution
    $rawOrder = $settings->get('sections_order', '');
    $defaultSectionsOrder = ['reviews', 'services', 'gallery', 'team', 'about', 'contact'];
    $sectionsOrder = array_values(array_unique(array_filter(array_map('trim', explode(',', $rawOrder ?: implode(',', $defaultSectionsOrder))))));
    foreach ($defaultSectionsOrder as $defaultSec) {
        if (!in_array($defaultSec, $sectionsOrder)) {
            $sectionsOrder[] = $defaultSec;
        }
    }
@endphp
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">
    <title>{{ $brandName }} @if($tagline)— {{ $tagline }}@endif</title>
    @if($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <style>
        :root {
            --bg: {{ $computedBg }};
            --surface: {{ $computedSurface }};
            --surface-card: {{ $computedSurfaceCard }};
            --text: {{ $computedText }};
            --muted: {{ $computedMuted }};
            --border: {{ $computedBorder }};
            --header-bg: {{ $headerBg }};
            --header-bg-scrolled: {{ $headerBgScrolled }};
            --primary: {{ $primaryColor }};
            --primary-dark: {{ $secondaryColor }};
            --accent: {{ $accentColor }};
            --radius: {{ $isDarkLuxury ? '4px' : ($isVintage ? '8px' : '12px') }};
            --btn-radius: {{ $btnRadius }};
            --site-font: {!! $activeFont !!};
            --card-shadow: {{ $activeCardShadow }};
            --card-border: {{ $activeCardBorder }};
            --section-padding: {{ $activeSectionPadding }};
            --hero-padding: {{ $activeHeroPadding }};
            --hero-text-align: {{ $heroTextAlign }};
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; -webkit-tap-highlight-color: transparent; scroll-behavior: smooth; scroll-padding-top: 80px; }
        html, body { min-height: 100%; font-family: var(--site-font); color: var(--text); background: var(--bg); line-height: 1.6; width: 100%; max-width: 100vw; overflow-x: clip; }
        button, input, select, textarea, a { touch-action: manipulation; }
        img, svg { max-width: 100%; height: auto; }
        a { color: inherit; text-decoration: none; }
        
        .container { max-width: 1120px; margin: 0 auto; padding: 0 24px; }

        /* Announcement Bar */
        .announcement-bar {
            background: var(--primary);
            color: #ffffff;
            font-size: 13.5px;
            font-weight: 500;
            padding: 10px 16px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            z-index: 1001;
            transition: all 0.2s ease;
        }
        .announcement-badge {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .announcement-link {
            text-decoration: underline;
            font-weight: 700;
            margin-left: 4px;
            color: #ffffff;
        }
        
        /* Navigation */
        .site-header {
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            background: var(--header-bg);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            z-index: 1000;
            transition: box-shadow 0.25s ease, border-color 0.25s ease, background 0.25s ease;
        }
        .site-header.scrolled {
            background: var(--header-bg-scrolled);
            border-bottom-color: var(--border);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        }
        .nav-wrapper { display: flex; align-items: center; justify-content: space-between; height: 72px; gap: 20px; }
        
        .nav-brand-group { display: flex; align-items: center; gap: 28px; }
        .brand-logo { font-size: 20px; font-weight: 800; letter-spacing: -0.5px; display: flex; align-items: center; gap: 10px; color: var(--text); flex-shrink: 0; }
        .logo-mark { width: 36px; height: 36px; border-radius: 10px; background: var(--primary); color: white; display: grid; place-items: center; font-weight: 800; font-size: 16px; }
        .logo-img { max-height: 36px; max-width: 140px; object-fit: contain; }

        /* In-page section links */
        .nav-sections { display: flex; align-items: center; gap: 4px; }
        .nav-section-link {
            font-size: 14px;
            font-weight: 500;
            color: var(--muted);
            padding: 6px 12px;
            border-radius: 6px;
            transition: color 0.15s ease, background 0.15s ease;
        }
        .nav-section-link:hover {
            color: var(--text);
            background: rgba(125, 125, 125, 0.1);
        }
        /* Tasteful neutral active indicator */
        .nav-section-link.active {
            color: var(--text);
            font-weight: 600;
            background: rgba(125, 125, 125, 0.15);
        }

        /* Right side: Utilities + Primary CTA */
        .nav-actions-group { display: flex; align-items: center; gap: 14px; }
        .nav-utility-links { display: flex; align-items: center; gap: 4px; padding-right: 14px; border-right: 1px solid var(--border); }
        .nav-utility-link {
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
            padding: 6px 10px;
            border-radius: 6px;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .nav-utility-link:hover {
            color: var(--text);
            background: rgba(125, 125, 125, 0.1);
        }
        .nav-utility-link.current, .nav-account-link {
            color: var(--text);
            font-weight: 600;
        }
        .nav-cta-wrapper { display: flex; align-items: center; gap: 10px; }
        
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 10px 22px; border-radius: var(--btn-radius); font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.15s; border: none; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
        .btn-secondary { background: var(--surface); color: var(--text); border: 1px solid var(--border); }
        .btn-secondary:hover { background: var(--border); }
        
        /* Hero Section */
        .hero {
            padding: var(--hero-padding);
            background: radial-gradient(circle at top right, var(--accent), transparent 50%), var(--bg);
            text-align: var(--hero-text-align);
            position: relative;
        }
        .hero.hero-with-bg {
            background-size: cover;
            background-position: {{ $heroFocalPoint }};
            background-repeat: no-repeat;
            position: relative;
        }
        .hero.hero-with-bg::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(0, 0, 0, {{ $heroOverlayOpacity / 100 }});
            backdrop-filter: blur(2px);
            z-index: 1;
        }
        .hero.hero-with-bg .hero-content {
            position: relative;
            z-index: 2;
            color: #ffffff;
        }
        .hero.hero-with-bg h1 { color: #ffffff !important; text-shadow: 0 2px 10px rgba(0,0,0,0.5); }
        .hero.hero-with-bg p { color: rgba(255,255,255,0.88) !important; }
        .hero-split-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 48px; align-items: center; text-align: left; }
        .hero-split-img { border-radius: var(--radius); width: 100%; height: 380px; object-fit: cover; box-shadow: var(--card-shadow); border: var(--card-border); }
        .hero-content { max-width: 760px; margin: 0 auto; text-align: var(--hero-text-align); }
        .hero-badge { display: inline-block; padding: 6px 14px; background: var(--accent); color: var(--primary-dark); border-radius: 20px; font-size: 12px; font-weight: 700; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 0.5px; }
        .hero h1 { font-size: 48px; font-weight: 800; letter-spacing: -1.5px; line-height: 1.15; margin-bottom: 20px; color: var(--text); }
        .hero p { font-size: 18px; color: var(--muted); margin-bottom: 32px; line-height: 1.6; }
        .hero-actions {
            display: flex;
            align-items: center;
            justify-content: {{ $heroTextAlign === 'left' ? 'flex-start' : ($heroTextAlign === 'right' ? 'flex-end' : 'center') }};
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }
        .hero-split-grid .hero-actions { justify-content: flex-start; }

        /* Gallery Grid */
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax({{ $galleryColumnsMin }}, 1fr)); gap: 20px; margin-top: 24px; }
        .gallery-item { position: relative; border-radius: var(--radius); overflow: hidden; aspect-ratio: {{ $activeAspectRatio }}; background: var(--surface); border: var(--card-border); box-shadow: var(--card-shadow); cursor: pointer; }
        .gallery-item img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease; }
        .gallery-item:hover img { transform: scale(1.04); }
        .gallery-caption { position: absolute; bottom: 0; inset-inline: 0; padding: 12px 14px; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); color: #ffffff; font-size: 13px; font-weight: 500; opacity: 0; transition: opacity 0.2s ease; }
        .gallery-item:hover .gallery-caption { opacity: 1; }

        /* About Section Layout with optional Image */
        .about-split-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 48px; align-items: center; }
        .about-split-grid.reversed { direction: rtl; }
        .about-split-grid.reversed > * { direction: ltr; }
        .about-centered-layout { max-width: 760px; margin: 0 auto; text-align: center; }
        .about-img { width: 100%; border-radius: var(--radius); object-fit: cover; max-height: 420px; box-shadow: var(--card-shadow); border: var(--card-border); }
        @media (max-width: 768px) {
            .about-split-grid { grid-template-columns: 1fr; gap: 28px; }
            .hero-split-grid { grid-template-columns: 1fr; gap: 28px; }
        }

        /* Promo Callout Block */
        .promo-block-wrapper {
            background: {{ !empty($promoBgColor) ? $promoBgColor : 'linear-gradient(135deg, var(--primary), var(--primary-dark))' }};
            color: #ffffff;
            border-radius: var(--radius);
            padding: 44px 36px;
            margin: 40px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 28px;
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
            flex-wrap: wrap;
        }
        .promo-block-content { flex: 1; min-width: 280px; }
        .promo-badge-tag {
            display: inline-block;
            background: rgba(255,255,255,0.25);
            color: #ffffff;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }
        .promo-title-text { font-size: 26px; font-weight: 800; line-height: 1.25; margin-bottom: 8px; color: #ffffff; }
        .promo-subtitle-text { font-size: 15px; color: rgba(255,255,255,0.9); margin: 0; line-height: 1.5; }
        .promo-cta-btn {
            background: #ffffff;
            color: var(--primary);
            font-weight: 700;
            padding: 12px 26px;
            border-radius: var(--btn-radius);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.15s ease;
            white-space: nowrap;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .promo-cta-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.18);
            color: var(--primary-dark);
        }

        /* Social Proof / Reviews Section */
        .social-proof-bar { padding: 24px 0 50px; background: transparent; }
        .rating-badge-container { display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 40px; flex-wrap: wrap; }
        .rating-chip { display: inline-flex; align-items: center; gap: 10px; background: var(--surface-card); border: var(--card-border); border-radius: 9999px; padding: 8px 18px; box-shadow: var(--card-shadow); }
        .stars-row { display: inline-flex; gap: 3px; color: #f59e0b; }
        .stars-row svg { width: 18px; height: 18px; fill: currentColor; }
        .rating-score-num { font-weight: 800; font-size: 15px; color: var(--text); }
        .rating-count-label { font-size: 13px; color: var(--muted); font-weight: 500; }
        .trust-pill { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 9999px; padding: 6px 14px; }
        
        .reviews-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-top: 12px; }
        .review-card { background: var(--surface-card); border: var(--card-border); border-radius: var(--radius); padding: 26px; box-shadow: var(--card-shadow); transition: transform 0.15s, box-shadow 0.15s, border-color 0.15s; display: flex; flex-direction: column; justify-content: space-between; position: relative; }
        .review-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.06); border-color: var(--primary); }
        .review-card-stars { display: flex; gap: 3px; color: #f59e0b; margin-bottom: 14px; }
        .review-card-stars svg { width: 16px; height: 16px; fill: currentColor; }
        .review-quote { font-size: 14.5px; line-height: 1.6; color: var(--text); margin-bottom: 20px; flex-grow: 1; font-style: italic; }
        .review-quote::before { content: '“'; font-size: 20px; font-weight: bold; color: var(--muted); margin-right: 2px; }
        .review-quote::after { content: '”'; font-size: 20px; font-weight: bold; color: var(--muted); margin-left: 2px; }
        .review-author-meta { display: flex; align-items: center; gap: 12px; border-top: 1px solid var(--border); padding-top: 14px; }
        .review-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--accent); color: var(--primary-dark); font-weight: 700; font-size: 15px; display: grid; place-items: center; flex-shrink: 0; }
        .review-author-details { flex-grow: 1; }
        .review-author-name { font-size: 14px; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 6px; }
        .review-verified-badge { display: inline-flex; align-items: center; color: #059669; }
        .review-service-tag { font-size: 12px; color: var(--muted); font-weight: 500; }
        .review-date-tag { font-size: 11px; color: var(--muted); }

        /* Review Submission Card */
        .add-review-card { background: var(--surface-card); border: var(--card-border); border-radius: var(--radius); padding: 32px; max-width: 680px; margin: 32px auto 0; box-shadow: var(--card-shadow); }
        .review-form-group { margin-bottom: 20px; }
        .review-form-group.review-comment-group { margin-top: 24px; margin-bottom: 24px; }
        .review-form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px; }
        .review-form-input, .review-form-textarea, .review-form-select { width: 100%; border: 1px solid var(--border); border-radius: 8px; padding: 11px 14px; font-size: 14px; font-family: inherit; color: var(--text); background: var(--surface-card); transition: border-color 0.15s, box-shadow 0.15s; }
        .review-form-input:focus, .review-form-textarea:focus, .review-form-select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(91, 75, 255, 0.15); }
        .star-rating-selector { display: inline-flex; flex-direction: row-reverse; gap: 6px; }
        .star-rating-selector input { display: none; }
        .star-rating-selector label { cursor: pointer; color: #d1d5db; transition: color 0.15s ease; margin-bottom: 0; }
        .star-rating-selector label svg { width: 28px; height: 28px; fill: currentColor; }
        .star-rating-selector label:hover,
        .star-rating-selector label:hover ~ label,
        .star-rating-selector input:checked ~ label { color: #f59e0b; }
        .reviews-empty-state { text-align: center; padding: 40px 20px; background: var(--surface-card); border: 1px dashed var(--border); border-radius: var(--radius); }

        /* Invisible Honeypot Security Field */
        .website-shield-hp { position: absolute !important; left: -9999px !important; top: -9999px !important; opacity: 0 !important; width: 0 !important; height: 0 !important; padding: 0 !important; margin: 0 !important; pointer-events: none !important; border: 0 !important; }

        /* Review Owner Action Buttons */
        .review-owner-actions { display: none; align-items: center; gap: 8px; margin-top: 14px; border-top: 1px dashed var(--border); padding-top: 12px; }
        .review-owner-actions.visible { display: flex; }
        .btn-review-action { padding: 4px 10px; font-size: 12px; font-weight: 600; border-radius: 6px; cursor: pointer; transition: all 0.15s ease; border: 1px solid var(--border); background: var(--surface-card); }
        .btn-review-edit { color: var(--primary-dark); }
        .btn-review-edit:hover { background: var(--accent); border-color: var(--primary); }
        .btn-review-delete { color: #dc2626; }
        .btn-review-delete:hover { background: #fee2e2; border-color: #fca5a5; }

        /* Edit Review Modal */
        .review-modal-backdrop { display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.65); backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); z-index: 2000; align-items: center; justify-content: center; padding: 16px; }
        .review-modal-backdrop.open { display: flex; }
        .review-modal-content { background: var(--surface-card); color: var(--text); border: 1px solid var(--border); border-radius: 14px; max-width: 540px; width: 100%; padding: 28px; box-shadow: 0 20px 40px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto; }
        .section { padding: var(--section-padding); }
        .section-alt { background: var(--surface); }
        .section-header { text-align: center; max-width: 640px; margin: 0 auto 50px; }
        .section-header h2 { font-size: 32px; font-weight: 800; letter-spacing: -0.8px; margin-bottom: 12px; color: var(--text); }
        .section-header p { font-size: 16px; color: var(--muted); }
        
        /* Services Layout Variations */
        .services-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; }
        .services-layout-list { display: flex; flex-direction: column; gap: 14px; max-width: 820px; margin: 0 auto; }
        .services-layout-list .service-card { flex-direction: row; align-items: center; justify-content: space-between; padding: 18px 24px; }
        .services-layout-list .service-meta { border-top: none; padding-top: 0; margin-top: 0; }
        .services-layout-compact { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px; }
        .services-layout-compact .service-card { padding: 16px; }
        
        .service-card { background: var(--surface-card); border: var(--card-border); border-radius: var(--radius); padding: 24px; box-shadow: var(--card-shadow); transition: transform 0.15s, box-shadow 0.15s; display: flex; flex-direction: column; justify-content: space-between; }
        .service-card:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.06); border-color: var(--primary); }
        .service-title { font-size: 17px; font-weight: 700; margin-bottom: 6px; color: var(--text); }
        .service-desc { font-size: 13px; color: var(--muted); margin-bottom: 16px; flex: 1; }
        .service-meta { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--border); padding-top: 14px; margin-top: auto; gap: 12px; }
        .service-duration { font-size: 12px; color: var(--muted); font-weight: 500; }
        .service-price { font-size: 17px; font-weight: 800; color: var(--primary); }
        .btn-book-service { display: inline-flex; align-items: center; gap: 4px; padding: 6px 14px; font-size: 13px; font-weight: 700; color: #ffffff !important; background: var(--primary); border-radius: 8px; text-decoration: none; transition: all 0.15s ease; white-space: nowrap; }
        .btn-book-service:hover { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }

        /* Live Status Indicator */
        .live-status-badge { display: inline-flex; align-items: center; gap: 7px; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 20px; line-height: 1; }
        .live-status-badge.badge-open { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .live-status-badge.badge-closed { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .status-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; }
        .badge-open .status-dot { background: #10b981; box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25); animation: pulse-status 2s infinite; }
        .badge-closed .status-dot { background: #ef4444; }
        @keyframes pulse-status {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
            70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* Team Grid */
        .team-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; }
        .team-card { background: var(--surface-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; text-align: center; }
        .team-avatar { width: 56px; height: 56px; border-radius: 50%; background: var(--accent); color: var(--primary-dark); font-weight: 800; font-size: 20px; display: grid; place-items: center; margin: 0 auto 12px; }
        
        /* About & Information */
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 48px; align-items: start; }
        .about-box p { font-size: 16px; color: var(--text); line-height: 1.8; margin-bottom: 16px; }
        .hours-card, .contact-card { background: var(--surface-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 28px; margin-bottom: 24px; }
        .hours-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .hours-table td { padding: 8px 0; border-bottom: 1px solid var(--border); }
        .hours-table tr:last-child td { border-bottom: none; }
        .hours-table .day { font-weight: 600; color: var(--text); }
        .hours-table .time { text-align: right; color: var(--muted); }
        
        /* Footer */
        .site-footer { border-top: 1px solid var(--border); padding: 48px 0 32px; background: #0f1117; color: #9ca3af; font-size: 14px; }
        .footer-wrapper { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
        .social-links { display: flex; gap: 16px; }
        .social-links a { color: #d1d5db; transition: color 0.15s; }
        .social-links a:hover { color: white; }
        
        /* Mobile Menu Navigation for Shop Header */
        .shop-mobile-toggle { display: none; background: none; border: 1px solid var(--border); border-radius: 8px; padding: 8px 10px; cursor: pointer; color: var(--text); align-items: center; justify-content: center; }
        .shop-mobile-menu { display: none; width: 100%; flex-direction: column; padding: 16px 24px 20px; background: var(--surface-card); border-top: 1px solid var(--border); gap: 12px; }
        .shop-mobile-menu.open { display: flex; }
        .shop-mobile-group { display: flex; flex-direction: column; gap: 4px; }
        .shop-mobile-group-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--muted); margin-bottom: 4px; }
        .shop-mobile-menu a { padding: 8px 12px; font-size: 14px; font-weight: 500; color: var(--text); border-radius: 8px; transition: all 0.15s; }
        .shop-mobile-menu a:hover, .shop-mobile-menu a.active { color: var(--text); background: var(--surface); font-weight: 600; }
        .shop-mobile-utilities { border-top: 1px solid var(--border); padding-top: 12px; margin-top: 4px; }

        @media (max-width: 1024px) {
            input, select, textarea { font-size: 16px !important; }
        }

        @media (max-width: 900px) {
            .nav-sections { display: none; }
            .nav-utility-links { display: none; }
            .shop-mobile-toggle { display: flex; }
        }

        @media (max-width: 768px) {
            .hero h1 { font-size: 34px; }
            .info-grid { grid-template-columns: 1fr; gap: 28px; }
            .services-grid { grid-template-columns: 1fr; }
            .reviews-grid { grid-template-columns: 1fr; }
            .hero-actions .btn { width: 100%; }
            .section { padding: 50px 0; }
        }

        /* Floating Quick Action / Scroll-to-Top */
        .floating-scroll-top {
            position: fixed;
            bottom: 24px;
            right: 24px;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(17, 24, 39, 0.88);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transform: translateY(8px);
            transition: all 0.2s ease;
            z-index: 999;
        }
        .floating-scroll-top.visible {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .floating-scroll-top:hover {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    @if($showAnnouncementBar && !empty($announcementText))
        <div class="announcement-bar">
            @if(!empty($announcementBadge))
                <span class="announcement-badge">{{ $announcementBadge }}</span>
            @endif
            <span>{{ $announcementText }}</span>
            @if(!empty($announcementLink))
                <a href="{{ $announcementLink }}" class="announcement-link">Learn More &rarr;</a>
            @endif
        </div>
    @endif

    @php
        $hasWebsite = true;
    @endphp
    @include('partials.shop-header')

    @php
        $heroBgStyle = ($heroLayout === 'banner' && !empty($bannerImageUrl)) 
            ? "background-image: url('{$bannerImageUrl}');" 
            : ((!empty($heroImageUrl) && $heroLayout !== 'split') ? "background-image: url('{$heroImageUrl}');" : "");
        $hasHeroBg = !empty($heroBgStyle);
    @endphp

    <section class="hero {{ $hasHeroBg ? 'hero-with-bg' : '' }}" style="{{ $heroBgStyle }}">
        <div class="container {{ $heroLayout === 'split' ? 'hero-split-grid' : 'hero-content' }}">
            <div>
                <div style="display:inline-flex; align-items:center; gap:10px; margin-bottom:14px; flex-wrap:wrap; {{ $heroLayout === 'split' ? 'justify-content:flex-start;' : 'justify-content:center;' }}">
                    <span class="hero-badge" style="margin-bottom:0">Welcome</span>
                    @if(!empty($liveStatus))
                        <span class="live-status-badge {{ $liveStatus['badge_class'] === 'open' ? 'badge-open' : 'badge-closed' }}">
                            <span class="status-dot"></span>
                            <span><strong>{{ $liveStatus['status_text'] }}</strong> &middot; {{ $liveStatus['detail_text'] }}</span>
                        </span>
                    @endif
                </div>
                <h1>{{ $heroTitle }}</h1>
                <p>{{ $heroSubtitle }}</p>
                <div class="hero-actions">
                    @if($hasBooking && $showBookingButton)
                        <a href="{{ route('booking.index', $tenant->slug) }}" class="btn btn-primary" style="padding: 14px 32px; font-size: 16px;">Book an Appointment &rarr;</a>
                    @endif
                    <a href="{{ route('booking.lookup', $tenant->slug) }}" class="btn btn-secondary" style="padding: 14px 24px; font-size: 16px;">Find My Booking</a>
                </div>
            </div>
            @if($heroLayout === 'split' && (!empty($heroImageUrl) || !empty($bannerImageUrl)))
                <div>
                    <img src="{{ $heroImageUrl ?: $bannerImageUrl }}" alt="{{ $brandName }}" class="hero-split-img">
                </div>
            @endif
        </div>
    </section>

    @foreach($sectionsOrder as $sectionKey)
        @if($sectionKey === 'reviews' && $showReviews)
            {{-- Customer Reviews Section --}}
            <section class="section" id="reviews" style="padding-top: 10px; padding-bottom: 70px;">
                <div class="container">
                    @if(session('review_success'))
                        <div style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;border-radius:10px;padding:16px 20px;margin-bottom:28px;text-align:center;font-weight:600;font-size:14px;">
                            {{ session('review_success') }}
                        </div>
                    @endif

                    @if($errors->has('comment') || $errors->has('author_name') || $errors->has('rating'))
                        <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:10px;padding:16px 20px;margin-bottom:28px;font-size:14px;">
                            <ul style="margin:0;padding-left:18px;">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="section-header" style="margin-bottom: 36px;">
                        <h2>Customer Reviews</h2>
                        <p>Authentic feedback and experiences shared by our clients.</p>
                        @if($realReviewsCount > 0)
                            <div class="rating-badge-container" style="margin-top: 16px; margin-bottom: 0;">
                                <div class="rating-chip">
                                    <div class="stars-row" aria-label="{{ $realAverageRating }} out of 5 stars">
                                        @for($i = 1; $i <= 5; $i++)
                                            <svg viewBox="0 0 20 20" fill="{{ $i <= round($realAverageRating) ? 'currentColor' : '#d1d5db' }}">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                        @endfor
                                    </div>
                                    <span class="rating-score-num">{{ number_format($realAverageRating, 1) }}</span>
                                    <span class="rating-count-label">({{ $realReviewsCount }} {{ Str::plural('review', $realReviewsCount) }})</span>
                                </div>
                                <div class="trust-pill">
                                    <svg width="15" height="15" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    <span>Verified Real Reviews</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if($realReviewsCount > 0)
                        <div class="reviews-grid">
                            @foreach($reviews as $review)
                                <div class="review-card" id="review-card-{{ $review->id }}" data-review-id="{{ $review->id }}" data-rating="{{ $review->rating }}" data-author="{{ e($review->author_name) }}" data-service="{{ e($review->service_name ?? '') }}" data-comment="{{ e($review->comment) }}">
                                    <div>
                                        <div class="review-card-stars">
                                            @for($s = 1; $s <= 5; $s++)
                                                <svg viewBox="0 0 20 20" fill="{{ $s <= $review->rating ? 'currentColor' : '#d1d5db' }}">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                            @endfor
                                        </div>
                                        <p class="review-quote">{{ $review->comment }}</p>
                                    </div>
                                    <div class="review-author-meta">
                                        <div class="review-avatar">{{ substr($review->author_name, 0, 1) }}</div>
                                        <div class="review-author-details">
                                            <div class="review-author-name">
                                                <span>{{ $review->author_name }}</span>
                                                @if($review->is_verified)
                                                    <span class="review-verified-badge" title="Verified Customer">
                                                        <svg width="14" height="14" viewBox="0 0 20 20" fill="currentColor">
                                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                                        </svg>
                                                    </span>
                                                @endif
                                            </div>
                                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:2px;">
                                                @if($review->service_name)
                                                    <span class="review-service-tag">{{ $review->service_name }}</span>
                                                @endif
                                                <span class="review-date-tag">{{ $review->created_at->format('M d, Y') }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    @php
                                        $isReviewAuthor = $isCustomer && $currentUser->customer && (int) $currentUser->customer->id === (int) $review->customer_id;
                                    @endphp
                                    <div class="review-owner-actions {{ $isReviewAuthor ? 'visible' : '' }}" id="review-owner-actions-{{ $review->id }}" data-is-author="{{ $isReviewAuthor ? '1' : '0' }}">
                                        <button type="button" class="btn-review-action btn-review-edit" onclick="openEditReviewModal({{ $review->id }})">
                                            ✏️ Edit Review
                                        </button>
                                        <button type="button" class="btn-review-action btn-review-delete" onclick="deleteReview({{ $review->id }})">
                                            🗑️ Delete
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="reviews-empty-state">
                            <div style="font-size: 32px; margin-bottom: 8px;">★</div>
                            <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 6px;">No reviews yet</h3>
                            <p style="color: var(--muted); font-size: 14px; max-width: 440px; margin: 0 auto 16px;">
                                Be the very first to share your grooming experience with {{ $brandName }}!
                            </p>
                            <a href="#add-review-section" class="btn btn-primary" style="padding: 10px 20px; font-size: 14px;">
                                Leave the First Review
                            </a>
                        </div>
                    @endif

                    {{-- Add New Review Form --}}
                    <div class="add-review-card" id="add-review-section">
                        <div style="text-align:center; margin-bottom: 24px;">
                            <h3 style="font-size: 20px; font-weight: 800; color: var(--text); margin-bottom: 4px;">Leave a Review</h3>
                            <p style="font-size: 13px; color: var(--muted);">Share your feedback with fellow clients</p>
                        </div>

                        <form id="new-review-form" action="{{ route('tenant.reviews.store', $tenant->slug) }}" method="POST">
                            @csrf

                            <div class="review-form-group" style="text-align:center; margin-bottom: 20px;">
                                <label style="margin-bottom: 8px;">Your Rating <span style="color:#ef4444">*</span></label>
                                <div class="star-rating-selector" aria-label="Select star rating">
                                    <input type="radio" id="star5" name="rating" value="5" {{ old('rating', '5') == '5' ? 'checked' : '' }} required>
                                    <label for="star5" title="5 stars">
                                        <svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </label>
                                    <input type="radio" id="star4" name="rating" value="4" {{ old('rating') == '4' ? 'checked' : '' }}>
                                    <label for="star4" title="4 stars">
                                        <svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </label>
                                    <input type="radio" id="star3" name="rating" value="3" {{ old('rating') == '3' ? 'checked' : '' }}>
                                    <label for="star3" title="3 stars">
                                        <svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </label>
                                    <input type="radio" id="star2" name="rating" value="2" {{ old('rating') == '2' ? 'checked' : '' }}>
                                    <label for="star2" title="2 stars">
                                        <svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </label>
                                    <input type="radio" id="star1" name="rating" value="1" {{ old('rating') == '1' ? 'checked' : '' }}>
                                    <label for="star1" title="1 star">
                                        <svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </label>
                                </div>
                            </div>

                            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                                <div class="review-form-group">
                                    <label for="author_name">Your Name <span style="color:#ef4444">*</span></label>
                                    <input type="text" id="author_name" name="author_name" class="review-form-input" value="{{ old('author_name', $currentUser?->name ?? '') }}" placeholder="e.g. John Doe" required>
                                </div>

                                <div class="review-form-group">
                                    <label for="author_email">Your Email <span style="font-size:11px;color:var(--muted)">(optional)</span></label>
                                    <input type="email" id="author_email" name="author_email" class="review-form-input" value="{{ old('author_email', $currentUser?->email ?? '') }}" placeholder="john@example.com">
                                </div>
                            </div>

                            {{-- Lightweight Bot Protection: 1. Honeypot Field --}}
                            <div class="website-shield-hp" aria-hidden="true" tabindex="-1">
                                <label for="website_url">Leave this field blank</label>
                                <input type="text" id="website_url" name="website_url" value="" autocomplete="off" tabindex="-1">
                            </div>

                            {{-- Lightweight Bot Protection: 2. Time-Based Validation Token --}}
                            <input type="hidden" name="_form_rendered_at" value="{{ encrypt(time()) }}">

                            <div class="review-form-group">
                                <label for="service_name">Service Received <span style="font-size:11px;color:var(--muted)">(optional)</span></label>
                                @if($services->isNotEmpty())
                                    <select id="service_name" name="service_name" class="review-form-select">
                                        <option value="">Select a service (optional)...</option>
                                        @foreach($services as $srv)
                                            <option value="{{ $srv->name }}" {{ old('service_name') == $srv->name ? 'selected' : '' }}>{{ $srv->name }}</option>
                                        @endforeach
                                        <option value="General Service" {{ old('service_name') == 'General Service' ? 'selected' : '' }}>General Haircut / Grooming</option>
                                    </select>
                                @else
                                    <input type="text" id="service_name" name="service_name" class="review-form-input" value="{{ old('service_name') }}" placeholder="e.g. Haircut & Beard Trim">
                                @endif
                            </div>

                            <div class="review-form-group review-comment-group" style="margin-top: 24px;">
                                <label for="review_comment">Your Review / Comments <span style="font-size:11px;color:var(--muted)">(optional)</span></label>
                                <textarea id="review_comment" name="comment" rows="4" class="review-form-textarea" placeholder="Share your thoughts about your haircut, barber skill, atmosphere, or service...">{{ old('comment') }}</textarea>
                            </div>

                            <div style="text-align:right; margin-top: 24px;">
                                <button type="submit" class="btn btn-primary" style="padding: 12px 28px; font-size: 15px; width: 100%;">
                                    Submit Review
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Edit Review Modal Component --}}
                    <div id="edit-review-modal" class="review-modal-backdrop" onclick="if(event.target===this) closeEditReviewModal();">
                        <div class="review-modal-content">
                            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 20px;">
                                <h3 style="font-size: 18px; font-weight: 800; color: var(--text);">Edit Your Review</h3>
                                <button type="button" onclick="closeEditReviewModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--muted);line-height:1;">&times;</button>
                            </div>

                            <div id="edit-review-error" style="display:none;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px;"></div>

                            <form id="edit-review-form" onsubmit="submitEditReview(event)">
                                <input type="hidden" id="edit-review-id" name="review_id">
                                <input type="hidden" id="edit-review-token" name="edit_token">

                                <div class="review-form-group" style="text-align:center; margin-bottom: 20px;">
                                    <label style="margin-bottom: 8px;">Rating <span style="color:#ef4444">*</span></label>
                                    <div class="star-rating-selector">
                                        <input type="radio" id="edit_star5" name="edit_rating" value="5" required>
                                        <label for="edit_star5" title="5 stars"><svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></label>
                                        <input type="radio" id="edit_star4" name="edit_rating" value="4">
                                        <label for="edit_star4" title="4 stars"><svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></label>
                                        <input type="radio" id="edit_star3" name="edit_rating" value="3">
                                        <label for="edit_star3" title="3 stars"><svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></label>
                                        <input type="radio" id="edit_star2" name="edit_rating" value="2">
                                        <label for="edit_star2" title="2 stars"><svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></label>
                                        <input type="radio" id="edit_star1" name="edit_rating" value="1">
                                        <label for="edit_star1" title="1 star"><svg viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg></label>
                                    </div>
                                </div>

                                <div class="review-form-group">
                                    <label for="edit_author_name">Your Name <span style="color:#ef4444">*</span></label>
                                    <input type="text" id="edit_author_name" name="author_name" class="review-form-input" required>
                                </div>

                                <div class="review-form-group">
                                    <label for="edit_service_name">Service Received</label>
                                    <input type="text" id="edit_service_name" name="service_name" class="review-form-input" placeholder="e.g. Skin Fade">
                                </div>

                                <div class="review-form-group review-comment-group" style="margin-top: 20px;">
                                    <label for="edit_comment">Review / Comments <span style="font-size:11px;color:var(--muted)">(optional)</span></label>
                                    <textarea id="edit_comment" name="comment" rows="4" class="review-form-textarea" placeholder="Share your thoughts about your haircut, barber skill, atmosphere, or service..."></textarea>
                                </div>

                                <div style="display:flex; gap:10px; margin-top:20px;">
                                    <button type="button" onclick="closeEditReviewModal()" class="btn btn-secondary" style="flex:1;">Cancel</button>
                                    <button type="submit" id="btn-save-edit-review" class="btn btn-primary" style="flex:2;">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        @elseif($sectionKey === 'promo' && $showPromoBlock)
            {{-- Promotional Callout Block Section --}}
            <section class="section" id="promo" style="padding-top: 20px; padding-bottom: 20px;">
                <div class="container">
                    <div class="promo-block-wrapper">
                        <div class="promo-block-content">
                            @if(!empty($promoBadge))
                                <span class="promo-badge-tag">{{ $promoBadge }}</span>
                            @endif
                            <h2 class="promo-title-text">{{ $promoTitle }}</h2>
                            <p class="promo-subtitle-text">{{ $promoSubtitle }}</p>
                        </div>
                        @if($hasBooking && $showBookingButton)
                            <div>
                                <a href="{{ !empty($promoCtaUrl) ? $promoCtaUrl : route('booking.index', $tenant->slug) }}" class="promo-cta-btn">
                                    {{ $promoCtaText ?: 'Book Now' }} &rarr;
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @elseif($sectionKey === 'services' && $showServices && $services->isNotEmpty())
            {{-- Services Menu Section --}}
            <section class="section section-alt" id="services">
                <div class="container">
                    <div class="section-header">
                        <h2>{{ $servicesTitle }}</h2>
                        <p>{{ $servicesSubtitle }}</p>
                    </div>

                    @php
                        $servicesContainerClass = 'services-grid';
                        if ($servicesLayout === 'list') {
                            $servicesContainerClass = 'services-layout-list';
                        } elseif ($servicesLayout === 'compact') {
                            $servicesContainerClass = 'services-layout-compact';
                        }
                    @endphp

                    <div class="{{ $servicesContainerClass }}">
                        @foreach($services as $service)
                            <div class="service-card">
                                <div>
                                    <h3 class="service-title">{{ $service->name }}</h3>
                                    @if($service->description)
                                        <p class="service-desc">{{ $service->description }}</p>
                                    @endif
                                </div>
                                <div class="service-meta">
                                    <div>
                                        <span class="service-duration">{{ $service->duration_minutes }} mins</span>
                                        <div class="service-price">${{ number_format($service->price_cents / 100, 2) }}</div>
                                    </div>
                                    @if($hasBooking && $showBookingButton)
                                        <a href="{{ route('booking.index', [$tenant->slug, 'service_id' => $service->id, 'direct' => 1]) }}" class="btn-book-service">
                                            Book Now &rarr;
                                        </a>
                                    @endif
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
        @elseif($sectionKey === 'gallery' && $showGallery && isset($galleryMedia) && $galleryMedia->isNotEmpty())
            {{-- Photo Gallery Section --}}
            <section class="section" id="gallery">
                <div class="container">
                    <div class="section-header">
                        <h2>{{ $galleryTitle }}</h2>
                        <p>{{ $gallerySubtitle }}</p>
                    </div>

                    <div class="gallery-grid">
                        @foreach($galleryMedia as $photo)
                            <div class="gallery-item">
                                <img src="{{ $photo->url }}" alt="{{ $photo->caption ?: $brandName }}" loading="lazy">
                                @if($photo->caption)
                                    <div class="gallery-caption">{{ $photo->caption }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @elseif($sectionKey === 'team' && $showTeam && !empty($staff) && $staff->isNotEmpty())
            {{-- Team Section --}}
            <section class="section" id="team">
                <div class="container">
                    <div class="section-header">
                        <h2>Meet Our Barbers &amp; Stylists</h2>
                        <p>Skilled professionals dedicated to master craftsmanship and personal care.</p>
                    </div>

                    <div class="team-grid">
                        @foreach($staff as $member)
                            <div class="team-card">
                                @if ($member->avatar_url)
                                    <img src="{{ $member->avatar_url }}" alt="{{ $member->name }}" class="team-avatar" style="object-fit:cover;padding:0;display:block;" onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';">
                                    <div class="team-avatar" style="display:none;">{{ $member->initials }}</div>
                                @else
                                    <div class="team-avatar">{{ $member->initials }}</div>
                                @endif
                                <strong style="display:block;font-size:15px;color:var(--text)">{{ $member->name }}</strong>
                                <span style="font-size:12px;color:var(--muted)">{{ $member->roleLabel() }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @elseif($sectionKey === 'about' && $showAbout)
            {{-- Dedicated About Section --}}
            @php
                $hasAboutImg = !empty($aboutImageUrl) && $aboutLayout !== 'text-only';
                $aboutGridClass = '';
                if ($hasAboutImg) {
                    $aboutGridClass = $aboutLayout === 'image-left' ? 'about-split-grid reversed' : 'about-split-grid';
                } elseif ($aboutLayout === 'centered') {
                    $aboutGridClass = 'about-centered-layout';
                }
            @endphp
            <section class="section {{ (!empty($staff) && $staff->isNotEmpty()) ? 'section-alt' : '' }}" id="about">
                <div class="container">
                    <div class="about-box">
                        <div class="{{ $aboutGridClass }}">
                            <div>
                                <h2 style="font-size: 28px; font-weight: 800; margin-bottom: 20px;">{{ $aboutTitle }}</h2>
                                @if($aboutText)
                                    <p>{!! nl2br(e($aboutText)) !!}</p>
                                @elseif($description)
                                    <p>{!! nl2br(e($description)) !!}</p>
                                @else
                                    <p>Welcome to {{ $brandName }}. We are dedicated to providing the highest quality haircutting, styling, and grooming experiences.</p>
                                @endif

                                @if($contactEmail || $contactPhone || $address)
                                    <div style="margin-top: 32px; {{ $aboutLayout === 'centered' ? 'text-align:center;' : '' }}">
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
                            @if($hasAboutImg)
                                <div>
                                    <img src="{{ $aboutImageUrl }}" alt="About {{ $brandName }}" class="about-img" loading="lazy">
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </section>
        @elseif($sectionKey === 'contact' && $showContact)
            {{-- Dedicated Contact & Operating Hours Section --}}
            <section class="section" id="contact">
                <div class="container">
                    <div class="info-grid" style="grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));">
                        <div id="hours" class="hours-card">
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px;">
                                <h3 style="font-size: 18px; font-weight: 700; margin: 0;">Business Hours</h3>
                                @if(!empty($liveStatus))
                                    <span class="live-status-badge {{ $liveStatus['badge_class'] === 'open' ? 'badge-open' : 'badge-closed' }}">
                                        <span class="status-dot"></span>
                                        <span><strong>{{ $liveStatus['status_text'] }}</strong> &middot; {{ $liveStatus['detail_text'] }}</span>
                                    </span>
                                @endif
                            </div>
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
            </section>
        @endif
    @endforeach

    @include('partials.shop-footer')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var header = document.querySelector('.site-header');
            var topBtn = document.getElementById('scrollToTopBtn');

            function handleScroll() {
                var pos = window.pageYOffset || document.documentElement.scrollTop;
                if (pos > 20) {
                    if (header) header.classList.add('scrolled');
                } else {
                    if (header) header.classList.remove('scrolled');
                }

                if (pos > 240) {
                    if (topBtn) topBtn.classList.add('visible');
                } else {
                    if (topBtn) topBtn.classList.remove('visible');
                }
            }

            window.addEventListener('scroll', handleScroll, { passive: true });
            handleScroll();

            // Active section indicator on scroll (tracks page section links in reverse order)
            var sectionLinks = document.querySelectorAll('.nav-section-link, .shop-mobile-group a');
            var sectionIds = @json(array_values(array_reverse($sectionsOrder)));

            function updateActiveSection() {
                var pos = window.pageYOffset || document.documentElement.scrollTop;

                // When near the top, only Home is active
                if (pos < 240) {
                    sectionLinks.forEach(function(l) {
                        var target = l.getAttribute('data-section') || (l.getAttribute('href') || '').replace(/^.*#/, '');
                        if (target === 'home' || l.getAttribute('href') === '#' || l.getAttribute('href') === '') {
                            l.classList.add('active');
                        } else {
                            l.classList.remove('active');
                        }
                    });
                    return;
                }

                // Determine active section from bottom to top
                var activeId = null;
                for (var i = 0; i < sectionIds.length; i++) {
                    var el = document.getElementById(sectionIds[i]);
                    if (el) {
                        var rect = el.getBoundingClientRect();
                        if (rect.top <= 220) {
                            activeId = sectionIds[i];
                            break;
                        }
                    }
                }

                sectionLinks.forEach(function(l) {
                    var target = l.getAttribute('data-section') || (l.getAttribute('href') || '').replace(/^.*#/, '');
                    if (activeId && target === activeId) {
                        l.classList.add('active');
                    } else {
                        l.classList.remove('active');
                    }
                });
            }

            window.addEventListener('scroll', updateActiveSection, { passive: true });
            updateActiveSection();

            // Client-side Anonymous Review Token Management (localStorage)
            var tenantSlug = @json($tenant->slug);
            var storageKey = 'trimly_reviews_' + tenantSlug;

            function getStoredReviewTokens() {
                try {
                    return JSON.parse(localStorage.getItem(storageKey) || '{}');
                } catch (e) {
                    return {};
                }
            }

            function saveReviewToken(reviewId, token) {
                try {
                    var tokens = getStoredReviewTokens();
                    tokens[reviewId] = token;
                    localStorage.setItem(storageKey, JSON.stringify(tokens));
                } catch (e) {
                    console.error('Failed to save review token:', e);
                }
            }

            function removeReviewToken(reviewId) {
                try {
                    var tokens = getStoredReviewTokens();
                    delete tokens[reviewId];
                    localStorage.setItem(storageKey, JSON.stringify(tokens));
                } catch (e) {
                    console.error('Failed to remove review token:', e);
                }
            }

            // If a review was just submitted via traditional POST redirect with session flash
            @if(session('last_created_review_id') && session('last_created_edit_token'))
                saveReviewToken(@json(session('last_created_review_id')), @json(session('last_created_edit_token')));
            @endif

            // Check each rendered review card against stored tokens and show actions if user owns it
            function syncReviewOwnerActions() {
                var tokens = getStoredReviewTokens();
                var cards = document.querySelectorAll('.review-card[data-review-id]');
                cards.forEach(function(card) {
                    var id = card.getAttribute('data-review-id');
                    var actionsBox = document.getElementById('review-owner-actions-' + id);
                    if (actionsBox) {
                        if (tokens[id]) {
                            actionsBox.classList.add('visible');
                        } else {
                            actionsBox.classList.remove('visible');
                        }
                    }
                });
            }

            syncReviewOwnerActions();

            // Intercept submission of new-review-form to store edit_token immediately
            var newReviewForm = document.getElementById('new-review-form');
            if (newReviewForm) {
                newReviewForm.addEventListener('submit', function (e) {
                    // Let form proceed natively or via fetch if preferred; we also have the blade session fallback above!
                });
            }

            // Global functions for Edit & Delete modals
            window.openEditReviewModal = function(reviewId) {
                var tokens = getStoredReviewTokens();
                var token = tokens[reviewId];
                var card = document.getElementById('review-card-' + reviewId);
                if (!card || !token) {
                    alert('You do not have permission to edit this review on this device.');
                    return;
                }

                document.getElementById('edit-review-id').value = reviewId;
                document.getElementById('edit-review-token').value = token;
                document.getElementById('edit_author_name').value = card.getAttribute('data-author') || '';
                document.getElementById('edit_service_name').value = card.getAttribute('data-service') || '';
                document.getElementById('edit_comment').value = card.getAttribute('data-comment') || '';

                var rating = card.getAttribute('data-rating') || '5';
                var starInput = document.getElementById('edit_star' + rating);
                if (starInput) starInput.checked = true;

                var errBox = document.getElementById('edit-review-error');
                if (errBox) { errBox.style.display = 'none'; errBox.textContent = ''; }

                document.getElementById('edit-review-modal').classList.add('open');
            };

            window.closeEditReviewModal = function() {
                var modal = document.getElementById('edit-review-modal');
                if (modal) modal.classList.remove('open');
            };

            window.submitEditReview = function(e) {
                e.preventDefault();
                var reviewId = document.getElementById('edit-review-id').value;
                var token = document.getElementById('edit-review-token').value;
                var ratingEl = document.querySelector('input[name="edit_rating"]:checked');
                var rating = ratingEl ? ratingEl.value : '5';
                var author = document.getElementById('edit_author_name').value;
                var service = document.getElementById('edit_service_name').value;
                var comment = document.getElementById('edit_comment').value;
                var btn = document.getElementById('btn-save-edit-review');
                var errBox = document.getElementById('edit-review-error');

                btn.disabled = true;
                btn.textContent = 'Saving...';

                fetch('/shop/' + encodeURIComponent(tenantSlug) + '/reviews/' + encodeURIComponent(reviewId), {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Review-Token': token
                    },
                    body: JSON.stringify({
                        edit_token: token,
                        rating: rating,
                        author_name: author,
                        service_name: service,
                        comment: comment
                    })
                })
                .then(function(res) {
                    return res.json().then(function(data) {
                        return { ok: res.ok, status: res.status, data: data };
                    });
                })
                .then(function(resp) {
                    btn.disabled = false;
                    btn.textContent = 'Save Changes';

                    if (!resp.ok) {
                        var msg = (resp.data && resp.data.message) ? resp.data.message : 'Failed to update review.';
                        if (errBox) { errBox.style.display = 'block'; errBox.textContent = msg; }
                        return;
                    }

                    closeEditReviewModal();
                    // Reload to update aggregate rating and visual star indicators cleanly
                    window.location.hash = 'reviews';
                    window.location.reload();
                })
                .catch(function(err) {
                    btn.disabled = false;
                    btn.textContent = 'Save Changes';
                    if (errBox) { errBox.style.display = 'block'; errBox.textContent = 'A network error occurred. Please try again.'; }
                });
            };

            window.deleteReview = function(reviewId) {
                var tokens = getStoredReviewTokens();
                var token = tokens[reviewId];
                if (!token) {
                    alert('You do not have permission to delete this review on this device.');
                    return;
                }

                if (!confirm('Are you sure you want to remove your review? This action cannot be undone.')) {
                    return;
                }

                fetch('/shop/' + encodeURIComponent(tenantSlug) + '/reviews/' + encodeURIComponent(reviewId), {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Review-Token': token
                    },
                    body: JSON.stringify({
                        edit_token: token
                    })
                })
                .then(function(res) {
                    return res.json().then(function(data) {
                        return { ok: res.ok, status: res.status, data: data };
                    });
                })
                .then(function(resp) {
                    if (!resp.ok) {
                        alert((resp.data && resp.data.message) ? resp.data.message : 'Could not delete review.');
                        return;
                    }

                    removeReviewToken(reviewId);
                    window.location.hash = 'reviews';
                    window.location.reload();
                })
                .catch(function(err) {
                    alert('Network error while deleting review.');
                });
            };
        });
    </script>
</body>
</html>
