@php
    $websiteSettings = method_exists($tenant, 'websiteSettingsMap') ? $tenant->websiteSettingsMap() : collect();
    $primaryColor = $websiteSettings->get('primary_color', root_setting('appearance_primary_color', '#ab3030'));
    $secondaryColor = $websiteSettings->get('secondary_color', root_setting('appearance_secondary_color', '#8a2424'));
    $accentColor = $websiteSettings->get('accent_color', '#efedff');
    $primaryRgb = hex_to_rgb($primaryColor, '171, 48, 48');
    $secondaryRgb = hex_to_rgb($secondaryColor, '138, 36, 36');

    // Calculate perceptual luminance to ensure accessible text contrast (WCAG)
    $cleanHex = ltrim($primaryColor, '#');
    if (strlen($cleanHex) === 3) {
        $cleanHex = $cleanHex[0].$cleanHex[0].$cleanHex[1].$cleanHex[1].$cleanHex[2].$cleanHex[2];
    }
    $r = hexdec(substr($cleanHex, 0, 2)) / 255;
    $g = hexdec(substr($cleanHex, 2, 2)) / 255;
    $b = hexdec(substr($cleanHex, 4, 2)) / 255;
    $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    $primaryForeground = $luminance > 0.55 ? '#0f172a' : '#ffffff';
@endphp

<style>
    :root {
        --bg: #f8fafc;
        --surface: #ffffff;
        --surface-subtle: #f8fafc;
        --surface-hover: #f1f5f9;
        --text: #0f172a;
        --text-secondary: #475569;
        --muted: #64748b;
        --border: #e2e8f0;
        --border-light: #f1f5f9;
        --border-focus: rgba({{ $primaryRgb }}, 0.6);
        --primary: {{ $primaryColor }};
        --primary-dark: {{ $secondaryColor }};
        --primary-foreground: {{ $primaryForeground }};
        --primary-rgb: {{ $primaryRgb }};
        --primary-dark-rgb: {{ $secondaryRgb }};
        --primary-soft: rgba({{ $primaryRgb }}, 0.08);
        --primary-soft-strong: rgba({{ $primaryRgb }}, 0.16);
        --accent: {{ $accentColor }};
        
        --danger: #ef4444;
        --danger-dark: #dc2626;
        --danger-soft: #fef2f2;
        --danger-border: #fecaca;
        
        --success: #10b981;
        --success-dark: #059669;
        --success-soft: #ecfdf5;
        --success-border: #a7f3d0;
        
        --warning: #f59e0b;
        --warning-soft: #fffbeb;
        --warning-border: #fde68a;
        
        --radius-sm: 8px;
        --radius-md: 12px;
        --radius-lg: 16px;
        --radius-xl: 20px;
        --radius-full: 9999px;
        
        --shadow-xs: 0 1px 2px rgba(15, 23, 42, 0.04);
        --shadow-sm: 0 2px 6px rgba(15, 23, 42, 0.05);
        --shadow-md: 0 4px 16px rgba(15, 23, 42, 0.07);
        --shadow-lg: 0 10px 30px rgba(15, 23, 42, 0.09);
        --shadow-focus: 0 0 0 4px rgba({{ $primaryRgb }}, 0.14);
        
        --font-sans: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    html, body {
        min-height: 100%;
        font-family: var(--font-sans);
        color: var(--text);
        background: var(--bg);
        line-height: 1.5;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-rendering: optimizeLegibility;
    }

    /* Shell & Containers */
    .customer-portal-shell,
    .booking-shell {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        background: var(--bg);
    }

    .customer-portal-main,
    .booking-main {
        flex: 1;
        padding: 36px 20px 60px;
        max-width: 980px;
        margin: 0 auto;
        width: 100%;
    }

    /* Header Component */
    .customer-portal-header {
        background: #ffffff;
        border-bottom: 1px solid var(--border);
        position: sticky;
        top: 0;
        z-index: 50;
        box-shadow: var(--shadow-xs);
        backdrop-filter: blur(10px);
        background: rgba(255, 255, 255, 0.96);
    }

    .customer-header-inner {
        max-width: 1120px;
        margin: 0 auto;
        padding: 12px 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }

    .customer-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        color: var(--text);
        transition: opacity 0.15s;
    }

    .customer-brand:hover {
        opacity: 0.92;
    }

    .customer-logo-mark {
        width: 38px;
        height: 38px;
        border-radius: var(--radius-md);
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--primary-foreground);
        display: grid;
        place-items: center;
        font-weight: 800;
        font-size: 17px;
        box-shadow: 0 4px 12px rgba(var(--primary-rgb), 0.25);
        flex-shrink: 0;
        letter-spacing: -0.5px;
    }

    .customer-logo-img {
        max-height: 38px;
        max-width: 140px;
        object-fit: contain;
    }

    .customer-brand-meta {
        display: flex;
        flex-direction: column;
    }

    .customer-brand-name {
        font-size: 16px;
        font-weight: 800;
        letter-spacing: -0.4px;
        color: var(--text);
        line-height: 1.2;
    }

    .customer-portal-tag {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.3px;
        color: var(--muted);
        margin-top: 1px;
    }

    .customer-nav {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .customer-nav-link {
        padding: 8px 14px;
        border-radius: var(--radius-sm);
        font-size: 13px;
        font-weight: 600;
        color: var(--text-secondary);
        text-decoration: none;
        transition: all 0.15s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .customer-nav-link:hover {
        color: var(--text);
        background: var(--surface-hover);
    }

    .customer-nav-link.active {
        color: var(--primary);
        background: var(--primary-soft);
        font-weight: 700;
    }

    .customer-nav-divider {
        width: 1px;
        height: 24px;
        background: var(--border);
        margin: 0 6px;
    }

    /* Customer User Badge */
    .customer-user-badge {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 4px 12px 4px 6px;
        background: var(--surface-subtle);
        border: 1px solid var(--border);
        border-radius: var(--radius-full);
        font-size: 12px;
    }

    .customer-user-avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: var(--primary-soft);
        color: var(--primary);
        display: grid;
        place-items: center;
        font-weight: 750;
        font-size: 12px;
        border: 1px solid rgba(var(--primary-rgb), 0.2);
        flex-shrink: 0;
    }

    .customer-user-info {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
        text-align: left;
    }

    .customer-user-name {
        font-weight: 700;
        color: var(--text);
        font-size: 12px;
        max-width: 130px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .customer-user-role {
        font-size: 10px;
        font-weight: 600;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .customer-btn-signout {
        background: none;
        border: none;
        cursor: pointer;
        padding: 7px 12px;
        font: inherit;
        font-size: 13px;
        font-weight: 600;
        color: var(--muted);
        border-radius: var(--radius-sm);
        transition: all 0.15s ease;
        text-decoration: none;
    }

    .customer-btn-signout:hover {
        color: var(--danger);
        background: var(--danger-soft);
    }

    .customer-mobile-toggle {
        display: none;
        background: none;
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        padding: 8px 10px;
        cursor: pointer;
        color: var(--text);
        transition: background 0.15s;
    }

    .customer-mobile-toggle:hover {
        background: var(--surface-hover);
    }

    /* Cards */
    .card,
    .booking-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 32px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
        margin-bottom: 24px;
        position: relative;
    }

    .auth-card {
        max-width: 460px;
        margin: 40px auto;
        padding: 36px 32px;
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
        background: var(--surface);
        box-shadow: 0 10px 30px -4px rgba(15, 23, 42, 0.06), 0 4px 10px -2px rgba(15, 23, 42, 0.03);
    }

    .auth-header {
        text-align: center;
        margin-bottom: 28px;
    }

    .auth-icon-badge {
        width: 48px;
        height: 48px;
        border-radius: var(--radius-md);
        background: var(--primary-soft);
        color: var(--primary);
        display: grid;
        place-items: center;
        margin: 0 auto 16px;
        border: 1px solid rgba(var(--primary-rgb), 0.15);
    }

    .auth-title {
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -0.6px;
        color: var(--text);
        margin-bottom: 8px;
        line-height: 1.25;
    }

    .auth-subtitle {
        font-size: 14px;
        color: var(--muted);
        line-height: 1.5;
        margin: 0;
    }

    .booking-card h1,
    .card h1 {
        margin: 0 0 6px;
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -0.5px;
        color: var(--text);
        line-height: 1.25;
    }

    .booking-card p,
    .card p {
        margin: 0 0 24px;
        color: var(--muted);
        font-size: 14px;
        line-height: 1.5;
    }

    /* Step Progress Indicator */
    .steps-bar {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        margin-bottom: 28px;
    }

    .step-pill {
        height: 6px;
        border-radius: 4px;
        background: var(--border);
        transition: background 0.25s ease;
        position: relative;
    }

    .step-pill.active {
        background: var(--primary);
    }

    /* Selected Service/Staff Summary Callout */
    .booking-summary-pill {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 14px 18px;
        background: var(--primary-soft);
        border: 1px solid rgba(var(--primary-rgb), 0.15);
        border-radius: var(--radius-md);
        margin-bottom: 24px;
        gap: 12px;
    }

    .booking-summary-pill .title {
        font-size: 15px;
        font-weight: 750;
        color: var(--text);
    }

    .booking-summary-pill .meta {
        font-size: 12px;
        color: var(--muted);
        margin-top: 2px;
    }

    .booking-summary-pill .price {
        font-size: 16px;
        font-weight: 800;
        color: var(--primary);
        text-align: right;
        white-space: nowrap;
    }

    /* Service Cards Grid */
    .service-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 14px;
        margin-bottom: 24px;
    }

    .service-card {
        border: 1.5px solid var(--border);
        border-radius: var(--radius-md);
        padding: 20px;
        cursor: pointer;
        transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        background: var(--surface);
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }

    .service-card:hover {
        border-color: rgba(var(--primary-rgb), 0.5);
        box-shadow: 0 6px 18px rgba(var(--primary-rgb), 0.08);
        transform: translateY(-2px);
    }

    .service-card.selected {
        border-color: var(--primary);
        background: var(--primary-soft);
        box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.14);
    }

    .service-card input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .service-card strong {
        display: block;
        font-size: 15px;
        font-weight: 750;
        margin-bottom: 6px;
        color: var(--text);
        line-height: 1.3;
    }

    .service-card small {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.45;
        margin-bottom: 16px;
        display: block;
    }

    .service-card .price-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-top: auto;
        padding-top: 10px;
        border-top: 1px solid var(--border-light);
    }

    .service-card .price {
        font-size: 16px;
        font-weight: 800;
        color: var(--primary);
    }

    .service-card .duration {
        font-size: 12px;
        color: var(--muted);
        font-weight: 600;
    }

    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 9px 18px;
        min-height: 42px;
        border-radius: var(--radius-sm);
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        border: 0;
        text-decoration: none;
        transition: all 0.15s ease;
        line-height: 1;
        white-space: nowrap;
    }

    .btn:disabled,
    .btn[disabled] {
        opacity: 0.55;
        cursor: not-allowed;
        pointer-events: none;
    }

    .btn-primary {
        color: var(--primary-foreground) !important;
        background: var(--primary);
        box-shadow: 0 2px 8px rgba(var(--primary-rgb), 0.25);
    }

    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(var(--primary-rgb), 0.32);
    }

    .btn-secondary {
        color: var(--text-secondary);
        background: #ffffff;
        border: 1px solid var(--border);
    }

    .btn-secondary:hover {
        background: var(--surface-hover);
        color: var(--text);
        border-color: #cbd5e1;
    }

    .btn-danger {
        color: #ffffff !important;
        background: var(--danger);
    }

    .btn-danger:hover {
        background: var(--danger-dark);
    }

    /* Action Bars */
    .booking-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        margin-top: 32px;
        padding-top: 22px;
        border-top: 1px solid var(--border);
        flex-wrap: wrap;
    }

    /* Forms & Fields */
    .field {
        margin-bottom: 20px;
    }

    .field label {
        display: block;
        margin-bottom: 7px;
        font-size: 13px;
        font-weight: 600;
        color: var(--text);
    }

    .field input,
    .field select,
    .field textarea {
        width: 100%;
        min-height: 44px;
        padding: 10px 14px;
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        outline: none;
        background: #ffffff;
        color: var(--text);
        font: inherit;
        font-size: 14px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .field input::placeholder,
    .field textarea::placeholder {
        color: #94a3b8;
    }

    .field input:focus,
    .field select:focus,
    .field textarea:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.18);
    }

    .form-grid-2col {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    /* Time Slots */
    .time-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
        gap: 10px;
        margin-top: 10px;
    }

    .time-slot {
        padding: 12px 10px;
        border: 1.5px solid var(--border);
        border-radius: var(--radius-sm);
        text-align: center;
        cursor: pointer;
        font-size: 13px;
        font-weight: 650;
        background: var(--surface);
        transition: all 0.15s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
    }

    .time-slot:hover {
        border-color: var(--primary);
        background: var(--primary-soft);
    }

    .time-slot.selected {
        background: var(--primary);
        color: #ffffff;
        border-color: var(--primary);
        box-shadow: 0 3px 10px rgba(var(--primary-rgb), 0.28);
    }

    .time-slot.unavailable {
        opacity: 0.35;
        cursor: not-allowed;
        text-decoration: line-through;
    }

    .time-slot input[type="radio"] {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    /* Badges */
    .badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border-radius: var(--radius-full);
        font-size: 11px;
        font-weight: 750;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        line-height: 1.2;
    }

    .badge-pending {
        background: var(--warning-soft);
        color: #b45309;
        border: 1px solid var(--warning-border);
    }

    .badge-confirmed {
        background: var(--success-soft);
        color: #047857;
        border: 1px solid var(--success-border);
    }

    .badge-cancelled {
        background: var(--danger-soft);
        color: #b91c1c;
        border: 1px solid var(--danger-border);
    }

    .badge-completed {
        background: #eef2ff;
        color: #4338ca;
        border: 1px solid #c7d2fe;
    }

    /* Alerts */
    .alert-error {
        padding: 14px 18px;
        border-radius: var(--radius-md);
        background: var(--danger-soft);
        border: 1px solid var(--danger-border);
        color: #b91c1c;
        font-size: 13px;
        margin-bottom: 24px;
        font-weight: 500;
        line-height: 1.5;
    }

    .alert-success {
        padding: 14px 18px;
        border-radius: var(--radius-md);
        background: var(--success-soft);
        border: 1px solid var(--success-border);
        color: #065f46;
        font-size: 13px;
        margin-bottom: 24px;
        font-weight: 500;
        line-height: 1.5;
    }

    /* Success Panel */
    .success-panel {
        text-align: center;
        padding: 24px 16px;
    }

    .success-panel .check-circle {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: var(--success-soft);
        color: var(--success);
        display: grid;
        place-items: center;
        margin: 0 auto 18px;
        font-size: 30px;
        border: 2px solid var(--success-border);
        box-shadow: 0 4px 14px rgba(16, 185, 129, 0.15);
    }

    /* Modals */
    .waitlist-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(4px);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 16px;
        overflow-y: auto;
    }

    .waitlist-modal-dialog {
        background: #ffffff;
        border-radius: var(--radius-lg);
        max-width: 480px;
        width: 100%;
        margin: auto;
        padding: 28px;
        box-shadow: var(--shadow-lg);
        position: relative;
    }

    /* Footer Component */
    .customer-portal-footer {
        border-top: 1px solid var(--border);
        background: #ffffff;
        padding: 24px;
        margin-top: auto;
    }

    .customer-footer-inner {
        max-width: 1040px;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        font-size: 13px;
        color: var(--muted);
    }

    .customer-footer-links {
        display: flex;
        gap: 18px;
        align-items: center;
        flex-wrap: wrap;
    }

    .customer-footer-link {
        color: var(--muted);
        text-decoration: none;
        transition: color 0.15s;
    }

    .customer-footer-link:hover {
        color: var(--text);
    }

    /* Responsive Styling */
    @media (max-width: 860px) {
        .customer-header-inner {
            flex-wrap: wrap;
            padding: 12px 18px;
        }

        .customer-mobile-toggle {
            display: block;
        }

        .customer-nav {
            display: none;
            width: 100%;
            flex-direction: column;
            align-items: stretch;
            padding-top: 12px;
            border-top: 1px solid var(--border);
            gap: 6px;
        }

        .customer-nav.mobile-open {
            display: flex;
        }

        .customer-nav-divider {
            display: none;
        }

        .customer-portal-main,
        .booking-main {
            padding: 24px 16px 40px;
        }

        .card,
        .booking-card {
            padding: 22px 18px;
        }

        .customer-footer-inner {
            flex-direction: column;
            text-align: center;
            gap: 12px;
        }

        .customer-footer-links {
            justify-content: center;
        }

        .service-grid {
            grid-template-columns: 1fr;
        }

        .form-grid-2col {
            grid-template-columns: 1fr;
            gap: 0;
        }
    }

    @media (max-width: 540px) {
        .booking-actions {
            flex-direction: column-reverse;
            gap: 10px;
            width: 100%;
        }

        .booking-actions .btn,
        .booking-actions a,
        .booking-actions button {
            width: 100%;
            text-align: center;
            justify-content: center;
        }

        .time-grid {
            grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
            gap: 8px;
        }

        .steps-bar {
            gap: 4px;
            margin-bottom: 20px;
        }
    }

    /* Service Search & Filter */
    .service-filter-bar {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-bottom: 22px;
    }
    .service-search-wrap {
        position: relative;
        width: 100%;
    }
    .service-search-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--muted);
        pointer-events: none;
        font-size: 14px;
    }
    .service-search-input {
        width: 100%;
        padding: 10px 38px 10px 38px;
        font-size: 14px;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--surface);
        color: var(--text);
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .service-search-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: var(--shadow-focus);
    }
    .service-search-clear {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: var(--muted);
        font-size: 16px;
        cursor: pointer;
        padding: 4px;
        display: none;
    }
    .category-chips {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        padding-bottom: 4px;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
    }
    .category-chips::-webkit-scrollbar { display: none; }
    .category-chip {
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 5px 14px;
        border-radius: var(--radius-full);
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .category-chip:hover {
        background: var(--surface-hover);
        border-color: var(--muted);
        color: var(--text);
    }
    .category-chip.active {
        background: var(--primary);
        color: var(--primary-foreground) !important;
        border-color: var(--primary);
        box-shadow: 0 2px 8px rgba(var(--primary-rgb), 0.25);
    }

    /* Date Strip Carousel */
    .date-strip-wrapper {
        position: relative;
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 18px;
        width: 100%;
    }
    .date-strip {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        scroll-behavior: smooth;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
        padding: 4px 2px;
        flex: 1;
    }
    .date-strip::-webkit-scrollbar { display: none; }
    .date-strip-nav {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--text);
        cursor: pointer;
        flex-shrink: 0;
        font-size: 16px;
        font-weight: 700;
        transition: all 0.15s ease;
    }
    .date-strip-nav:hover {
        background: var(--surface-hover);
        border-color: var(--muted);
    }
    .date-pill {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-width: 68px;
        padding: 9px 8px;
        border-radius: var(--radius-md);
        border: 1px solid var(--border);
        background: var(--surface);
        cursor: pointer;
        transition: all 0.15s ease;
        flex-shrink: 0;
        text-align: center;
        color: var(--text);
        text-decoration: none;
    }
    .date-pill:hover {
        border-color: var(--primary);
        background: var(--surface-hover);
        transform: translateY(-1px);
    }
    .date-pill.active {
        background: var(--primary);
        border-color: var(--primary);
        color: var(--primary-foreground) !important;
        box-shadow: 0 4px 12px rgba(var(--primary-rgb), 0.25);
    }
    .date-pill.active .date-pill-day,
    .date-pill.active .date-pill-num,
    .date-pill.active .date-pill-month {
        color: var(--primary-foreground) !important;
    }
    .date-pill-day {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.85;
        line-height: 1;
        margin-bottom: 3px;
        color: var(--muted);
    }
    .date-pill-num {
        font-size: 17px;
        font-weight: 800;
        line-height: 1.1;
        color: var(--text);
    }
    .date-pill-month {
        font-size: 11px;
        font-weight: 600;
        opacity: 0.85;
        margin-top: 2px;
        color: var(--muted);
    }

    /* Time Slot Grouping & Tabs */
    .time-period-tabs {
        display: flex;
        gap: 6px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }
    .time-period-tab {
        border: 1px solid var(--border);
        background: var(--surface-subtle);
        color: var(--text-secondary);
        font-size: 12px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: var(--radius-full);
        cursor: pointer;
        transition: all 0.15s;
    }
    .time-period-tab:hover {
        background: var(--surface-hover);
        color: var(--text);
    }
    .time-period-tab.active {
        background: var(--text);
        color: #ffffff !important;
        border-color: var(--text);
    }
    .period-group {
        margin-bottom: 20px;
    }
    .period-header {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 750;
        color: var(--muted);
        margin-bottom: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .period-badge {
        font-size: 11px;
        font-weight: 600;
        color: var(--muted);
        background: var(--surface-subtle);
        padding: 1px 6px;
        border-radius: 10px;
        border: 1px solid var(--border);
    }

    /* Customer Portal Relative Urgency Badge */
    .urgency-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 12px;
        line-height: 1.4;
    }
    .urgency-badge.urgency-today {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }
    .urgency-badge.urgency-tomorrow {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }
    .urgency-badge.urgency-upcoming {
        background: #f3f4f6;
        color: #374151;
        border: 1px solid #e5e7eb;
    }

    /* Unified Staff & User Avatars in Customer Experience */
    .avatar-unified {
        background: var(--primary-soft);
        color: var(--primary);
        border: 1px solid rgba(var(--primary-rgb), 0.2);
    }
    .avatar-unified.avatar-manager {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid rgba(34, 197, 94, 0.25);
    }

    /* Minimal Floating Scroll-to-Top Button */
    .floating-scroll-top {
        position: fixed;
        bottom: 24px;
        right: 24px;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(17, 24, 39, 0.82);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        opacity: 0;
        visibility: hidden;
        transform: translateY(10px) scale(0.95);
        transition: opacity 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                    transform 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                    visibility 0.2s cubic-bezier(0.16, 1, 0.3, 1),
                    background-color 0.15s ease,
                    border-color 0.15s ease,
                    box-shadow 0.15s ease;
        z-index: 990;
        padding: 0;
    }

    .floating-scroll-top.visible {
        opacity: 1;
        visibility: visible;
        transform: translateY(0) scale(1);
    }

    .floating-scroll-top:hover {
        background: var(--primary, #0f172a);
        color: #ffffff;
        border-color: var(--primary, #0f172a);
        transform: translateY(-2px) scale(1.05);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.28);
    }

    .floating-scroll-top:active {
        transform: translateY(0) scale(0.96);
    }

    .floating-scroll-top svg {
        width: 18px;
        height: 18px;
        stroke: currentColor;
        stroke-width: 2.4;
        fill: none;
        display: block;
        pointer-events: none;
        transition: transform 0.15s ease;
    }

    .floating-scroll-top:hover svg {
        transform: translateY(-1px);
    }

    @media (max-width: 768px) {
        .floating-scroll-top {
            bottom: 20px;
            right: 20px;
            width: 36px;
            height: 36px;
        }
    }
</style>
