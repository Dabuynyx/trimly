    <style>
        /* Sleek custom scrollbars to fix opaque, bulky scrollbars (Issue 9) */
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: rgba(241, 245, 249, 0.6);
            border-radius: 8px;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.45);
            border-radius: 8px;
            transition: background 0.2s ease;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(100, 116, 139, 0.7);
        }
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.45) rgba(241, 245, 249, 0.6);
        }

        .builder-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 18px;
            margin-bottom: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            flex-wrap: wrap;
            gap: 12px;
        }
        .builder-category-tabs {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            padding-bottom: 4px;
            margin-bottom: 16px;
        }
        .builder-tab-btn {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .builder-tab-btn:hover {
            color: #0f172a;
            border-color: #cbd5e1;
            background: #f8fafc;
        }
        .builder-tab-btn.active {
            color: #ffffff;
            background: #5b4bff;
            border-color: #5b4bff;
            box-shadow: 0 4px 12px rgba(91,75,255,0.25);
        }
        .builder-tab-pane {
            display: none;
        }
        .builder-tab-pane.active {
            display: block;
        }
        .template-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
            margin-top: 14px;
        }
        .template-card {
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #ffffff;
            position: relative;
        }
        .template-card:hover {
            border-color: #cbd5e1;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.06);
        }
        .template-card.selected {
            border-color: #5b4bff;
            background: #faf9ff;
            box-shadow: 0 4px 14px rgba(91,75,255,0.15);
        }
        .template-card input[type="radio"] {
            position: absolute;
            top: 16px;
            right: 16px;
        }
        .media-uploader-box {
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            background: #f8fafc;
            transition: all 0.15s ease;
        }
        .media-uploader-box:hover {
            border-color: #5b4bff;
            background: #faf9ff;
        }
        .gallery-admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 16px;
            margin-top: 18px;
        }
        .gallery-admin-item {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            aspect-ratio: 4/3;
            background: #f1f5f9;
        }
        .gallery-admin-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .gallery-admin-item-actions {
            position: absolute;
            bottom: 8px;
            left: 8px;
            right: 8px;
            display: flex;
            justify-content: space-between;
            gap: 6px;
        }
        .gallery-admin-item-delete {
            background: rgba(220, 38, 38, 0.9);
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 4px 8px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }
        .gallery-admin-item-delete:hover {
            background: #dc2626;
        }
        .btn-gallery-use {
            background: rgba(15, 23, 42, 0.85);
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 4px 8px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-gallery-use:hover {
            background: #5b4bff;
        }
        .image-preview-wrapper {
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 10px 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }
        .image-preview-thumb {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #cbd5e1;
            background: #ffffff;
        }
        .builder-section-header-flex {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .builder-save-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #5b4bff;
            color: #ffffff;
            border: 1px solid #5b4bff;
            border-radius: 8px;
            padding: 7px 15px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            box-shadow: 0 1px 3px rgba(91,75,255,0.2);
        }
        .builder-save-btn:hover {
            background: #4939e8;
            border-color: #4939e8;
            transform: translateY(-1px);
        }
        .builder-save-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }
        .builder-spinner {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Unified Media Library Modal */
        .media-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(4px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .media-modal-backdrop.open {
            display: flex;
        }
        .media-modal-dialog {
            background: #ffffff;
            border-radius: 16px;
            width: 100%;
            max-width: 900px;
            max-height: 85vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            animation: modalFadeIn 0.2s ease-out;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.96); }
            to { opacity: 1; transform: scale(1); }
        }
        .media-modal-header {
            padding: 18px 24px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .media-modal-body {
            padding: 20px 24px;
            overflow-y: auto;
            flex: 1;
        }
        .media-picker-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 14px;
            margin-top: 16px;
        }
        .media-picker-card {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.15s ease;
            position: relative;
            background: #f8fafc;
        }
        .media-picker-card:hover {
            border-color: #5b4bff;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(91,75,255,0.15);
        }
        .media-picker-card.selected {
            border-color: #5b4bff;
            background: #faf9ff;
            box-shadow: 0 0 0 2px #5b4bff;
        }
        .media-picker-thumb {
            width: 100%;
            aspect-ratio: 4/3;
            object-fit: cover;
            display: block;
        }
        .media-picker-meta {
            padding: 8px 10px;
            font-size: 11px;
            color: #64748b;
            background: #ffffff;
            border-top: 1px solid #f1f5f9;
        }
        .media-picker-name {
            font-weight: 600;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-bottom: 2px;
        }
        .media-placement-pill {
            display: inline-block;
            background: #e0e7ff;
            color: #4338ca;
            font-size: 10px;
            font-weight: 600;
            padding: 1px 6px;
            border-radius: 4px;
            margin-top: 3px;
        }

        /* Section Ordering UI (Tab 5) */
        .section-reorder-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 14px;
            margin-bottom: 24px;
        }
        .section-reorder-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        }
        .section-reorder-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 12px rgba(0,0,0,0.04);
        }
        .section-order-rank {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background: #f1f5f9;
            color: #475569;
            border-radius: 50%;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
            margin-right: 12px;
        }
        .section-reorder-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-order-move {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #475569;
            transition: all 0.15s ease;
        }
        .btn-order-move:hover:not(:disabled) {
            background: #e2e8f0;
            color: #0f172a;
            border-color: #cbd5e1;
        }
        .btn-order-move:disabled {
            opacity: 0.35;
            cursor: not-allowed;
        }
    </style>

<div id="website" style="margin-top:20px">
    {{-- Builder Topbar with Redesigned Preview Website and Quick Actions (Issues 4 & 6) --}}
    <div class="builder-topbar">
        <div>
            <h2 style="font-size:18px;font-weight:800;color:#0f172a;margin:0 0 4px">Website Design &amp; Builder</h2>
            <p style="font-size:13px;color:#64748b;margin:0">Customize colors, typography, hero photos, gallery, and section layouts for your public customer portal.</p>
        </div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            {{-- Responsive Device Preview Switcher --}}
            <div style="display:inline-flex;align-items:center;background:#f1f5f9;border:1px solid #e2e8f0;border-radius:10px;padding:3px;gap:2px">
                <button type="button" class="device-preview-btn active" data-device="desktop" onclick="setDevicePreviewMode('desktop', this)" title="Desktop Preview (100% width)" style="background:#ffffff;border:none;border-radius:7px;padding:6px 10px;font-size:12px;font-weight:600;color:#0f172a;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,0.06);display:inline-flex;align-items:center;gap:5px">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    <span>Desktop</span>
                </button>
                <button type="button" class="device-preview-btn" data-device="tablet" onclick="setDevicePreviewMode('tablet', this)" title="Tablet Preview (768px)" style="background:transparent;border:none;border-radius:7px;padding:6px 10px;font-size:12px;font-weight:600;color:#64748b;cursor:pointer;display:inline-flex;align-items:center;gap:5px">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    <span>Tablet</span>
                </button>
                <button type="button" class="device-preview-btn" data-device="mobile" onclick="setDevicePreviewMode('mobile', this)" title="Mobile Preview (375px)" style="background:transparent;border:none;border-radius:7px;padding:6px 10px;font-size:12px;font-weight:600;color:#64748b;cursor:pointer;display:inline-flex;align-items:center;gap:5px">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                    <span>Mobile</span>
                </button>
            </div>

            <a href="{{ $publicWebsiteUrl }}" target="_blank" class="btn btn-secondary" style="padding:10px 18px;font-size:13px;border-radius:10px;display:inline-flex;align-items:center;gap:8px;font-weight:600;color:#334155;border-color:#cbd5e1;box-shadow:0 1px 2px rgba(0,0,0,0.03)">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="2" y1="12" x2="22" y2="12"></line>
                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                </svg>
                <span>Preview Website</span>
            </a>
            <button type="button" onclick="saveWebsiteSettings(this)" class="primary-button builder-save-btn" style="padding:10px 22px;font-size:13px;border-radius:10px;font-weight:600">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                <span>Save All Changes</span>
            </button>
        </div>
    </div>

    {{-- Interactive Category Tabs with data-tab attributes for state persistence (Issues 1 & 3) --}}
    <div class="builder-category-tabs" role="tablist">
        <button type="button" class="builder-tab-btn active" data-tab="templates" onclick="switchBuilderTab('templates', this)">
            <span>🎨</span> Templates &amp; Styles
        </button>
        <button type="button" class="builder-tab-btn" data-tab="branding" onclick="switchBuilderTab('branding', this)">
            <span>💈</span> Branding &amp; Logo
        </button>
        <button type="button" class="builder-tab-btn" data-tab="hero" onclick="switchBuilderTab('hero', this)">
            <span>✨</span> Hero &amp; Banner
        </button>
        <button type="button" class="builder-tab-btn" data-tab="gallery" onclick="switchBuilderTab('gallery', this)">
            <span>📸</span> Photo Gallery
        </button>
        <button type="button" class="builder-tab-btn" data-tab="sections" onclick="switchBuilderTab('sections', this)">
            <span>📑</span> Section Layout
        </button>
        <button type="button" class="builder-tab-btn" data-tab="contact" onclick="switchBuilderTab('contact', this)">
            <span>📍</span> Contact &amp; Hours
        </button>
        <button type="button" class="builder-tab-btn" data-tab="domain" onclick="switchBuilderTab('domain', this)">
            <span>🌐</span> Custom Domain
        </button>
    </div>

    @php
        $websiteRedirectUrl = request()->is('workspace/*') ? url('/workspace/settings/website') : route('settings.website.index');
    @endphp

    <form id="website-settings-form" method="POST" action="{{ $updateAction }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="_redirect" value="{{ $websiteRedirectUrl }}">
        <input type="hidden" id="active-builder-tab-input" name="_active_tab" value="templates">

        {{-- TAB 1: Templates & Design Styling --}}
        <div id="tab-templates" class="builder-tab-pane active">
            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Website Templates</h2>
                        <p>Choose an overall design aesthetic that represents your barbershop.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                </div>

                @php
                    $activeTemplate = old('theme_template', $settings['theme_template'] ?? 'classic');
                @endphp
                <div class="template-card-grid">
                    <label class="template-card {{ $activeTemplate === 'classic' ? 'selected' : '' }}" onclick="selectTemplate('classic', this)">
                        <input type="radio" name="theme_template" value="classic" {{ $activeTemplate === 'classic' ? 'checked' : '' }}>
                        <div style="font-weight:700;font-size:15px;color:#0f172a;margin-bottom:4px">Modern Crisp (Default)</div>
                        <p style="font-size:12.5px;color:#64748b;line-height:1.5">Clean light design, high contrast typography, vibrant accents, suitable for contemporary studios.</p>
                        <div style="display:flex;gap:6px;margin-top:12px">
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#5b4bff"></span>
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#f9fafb;border:1px solid #cbd5e1"></span>
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#111827"></span>
                        </div>
                    </label>

                    <label class="template-card {{ $activeTemplate === 'luxury' ? 'selected' : '' }}" onclick="selectTemplate('luxury', this)">
                        <input type="radio" name="theme_template" value="luxury" {{ $activeTemplate === 'luxury' ? 'checked' : '' }}>
                        <div style="font-weight:700;font-size:15px;color:#0f172a;margin-bottom:4px">Dark Luxury / Barber Club</div>
                        <p style="font-size:12.5px;color:#64748b;line-height:1.5">Deep obsidian dark mode with gold and bronze highlights, sleek card borders, inspired by high-end gentleman clubs.</p>
                        <div style="display:flex;gap:6px;margin-top:12px">
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#090a0f"></span>
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#d97706"></span>
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#f3f4f6"></span>
                        </div>
                    </label>

                    <label class="template-card {{ $activeTemplate === 'vintage' ? 'selected' : '' }}" onclick="selectTemplate('vintage', this)">
                        <input type="radio" name="theme_template" value="vintage" {{ $activeTemplate === 'vintage' ? 'checked' : '' }}>
                        <div style="font-weight:700;font-size:15px;color:#0f172a;margin-bottom:4px">Vintage Classic Craft</div>
                        <p style="font-size:12.5px;color:#64748b;line-height:1.5">Warm cream paper tones, classic serifs, traditional barber heritage aesthetic.</p>
                        <div style="display:flex;gap:6px;margin-top:12px">
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#fcf9f2"></span>
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#92400e"></span>
                            <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:#2c221e"></span>
                        </div>
                    </label>
                </div>
            </section>

            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Color Palette &amp; Typography</h2>
                        <p>Fine-tune button colors, backgrounds, and fonts.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="primary_color" style="font-weight:600;font-size:13px;color:#1e293b">Primary Color</label>
                        <div style="display:flex;align-items:center;gap:10px">
                            <input
                                type="color"
                                value="{{ old('primary_color', $settings['primary_color'] ?? '#5b4bff') }}"
                                style="width:44px;height:44px;padding:0;border:1px solid #cbd5e1;border-radius:10px;cursor:pointer;background:transparent"
                                onchange="document.getElementById('primary_color').value = this.value"
                            >
                            <input
                                id="primary_color"
                                type="text"
                                name="primary_color"
                                value="{{ old('primary_color', $settings['primary_color'] ?? '#5b4bff') }}"
                                placeholder="#5b4bff"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;font-family:ui-monospace,monospace"
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="secondary_color" style="font-weight:600;font-size:13px;color:#1e293b">Secondary Color</label>
                        <div style="display:flex;align-items:center;gap:10px">
                            <input
                                type="color"
                                value="{{ old('secondary_color', $settings['secondary_color'] ?? '#4939e8') }}"
                                style="width:44px;height:44px;padding:0;border:1px solid #cbd5e1;border-radius:10px;cursor:pointer;background:transparent"
                                onchange="document.getElementById('secondary_color').value = this.value"
                            >
                            <input
                                id="secondary_color"
                                type="text"
                                name="secondary_color"
                                value="{{ old('secondary_color', $settings['secondary_color'] ?? '#4939e8') }}"
                                placeholder="#4939e8"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;font-family:ui-monospace,monospace"
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="accent_color" style="font-weight:600;font-size:13px;color:#1e293b">Accent Highlight Color</label>
                        <div style="display:flex;align-items:center;gap:10px">
                            <input
                                type="color"
                                value="{{ old('accent_color', $settings['accent_color'] ?? '#efedff') }}"
                                style="width:44px;height:44px;padding:0;border:1px solid #cbd5e1;border-radius:10px;cursor:pointer;background:transparent"
                                onchange="document.getElementById('accent_color').value = this.value"
                            >
                            <input
                                id="accent_color"
                                type="text"
                                name="accent_color"
                                value="{{ old('accent_color', $settings['accent_color'] ?? '#efedff') }}"
                                placeholder="#efedff"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;font-family:ui-monospace,monospace"
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="background_color" style="font-weight:600;font-size:13px;color:#1e293b">Custom Page Background</label>
                        <div style="display:flex;align-items:center;gap:10px">
                            <input
                                type="color"
                                value="{{ old('background_color', $settings['background_color'] ?? '#ffffff') }}"
                                style="width:44px;height:44px;padding:0;border:1px solid #cbd5e1;border-radius:10px;cursor:pointer;background:transparent"
                                onchange="document.getElementById('background_color').value = this.value"
                            >
                            <input
                                id="background_color"
                                type="text"
                                name="background_color"
                                value="{{ old('background_color', $settings['background_color'] ?? '#ffffff') }}"
                                placeholder="#ffffff"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;font-family:ui-monospace,monospace"
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="font_family" style="font-weight:600;font-size:13px;color:#1e293b">Font Family</label>
                        <select id="font_family" name="font_family" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="inter" {{ old('font_family', $settings['font_family'] ?? 'inter') === 'inter' ? 'selected' : '' }}>Inter (Modern Sans)</option>
                            <option value="playfair" {{ old('font_family', $settings['font_family'] ?? '') === 'playfair' ? 'selected' : '' }}>Playfair Display (Luxury Serif)</option>
                            <option value="serif" {{ old('font_family', $settings['font_family'] ?? '') === 'serif' ? 'selected' : '' }}>Georgia (Classic Vintage Serif)</option>
                            <option value="poppins" {{ old('font_family', $settings['font_family'] ?? '') === 'poppins' ? 'selected' : '' }}>Poppins (Geometric Sans)</option>
                            <option value="monospace" {{ old('font_family', $settings['font_family'] ?? '') === 'monospace' ? 'selected' : '' }}>Monospace (Technical)</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="text_color" style="font-weight:600;font-size:13px;color:#1e293b">Body Text Color</label>
                        <div style="display:flex;align-items:center;gap:10px">
                            <input
                                type="color"
                                value="{{ old('text_color', $settings['text_color'] ?? '#111827') }}"
                                style="width:44px;height:44px;padding:0;border:1px solid #cbd5e1;border-radius:10px;cursor:pointer;background:transparent"
                                onchange="document.getElementById('text_color').value = this.value"
                            >
                            <input
                                id="text_color"
                                type="text"
                                name="text_color"
                                value="{{ old('text_color', $settings['text_color'] ?? '') }}"
                                placeholder="#111827"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;font-family:ui-monospace,monospace"
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="button_style" style="font-weight:600;font-size:13px;color:#1e293b">Button Corner Style</label>
                        <select id="button_style" name="button_style" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="rounded" {{ old('button_style', $settings['button_style'] ?? 'rounded') === 'rounded' ? 'selected' : '' }}>Rounded Corners (Modern 10px)</option>
                            <option value="pill" {{ old('button_style', $settings['button_style'] ?? '') === 'pill' ? 'selected' : '' }}>Pill Shaped (Capsule)</option>
                            <option value="square" {{ old('button_style', $settings['button_style'] ?? '') === 'square' ? 'selected' : '' }}>Sharp Square Corners (Minimal)</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="card_style" style="font-weight:600;font-size:13px;color:#1e293b">Card Presentation Style</label>
                        <select id="card_style" name="card_style" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="elevated" {{ old('card_style', $settings['card_style'] ?? 'elevated') === 'elevated' ? 'selected' : '' }}>Elevated (Soft Shadow &amp; Border)</option>
                            <option value="subtle" {{ old('card_style', $settings['card_style'] ?? '') === 'subtle' ? 'selected' : '' }}>Subtle (Gentle Depth)</option>
                            <option value="bordered" {{ old('card_style', $settings['card_style'] ?? '') === 'bordered' ? 'selected' : '' }}>Crisp Outline (2px Border, Flat)</option>
                            <option value="flat" {{ old('card_style', $settings['card_style'] ?? '') === 'flat' ? 'selected' : '' }}>Flat Minimalist (No Border/Shadow)</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="section_spacing" style="font-weight:600;font-size:13px;color:#1e293b">Section Spacing &amp; Padding</label>
                        <select id="section_spacing" name="section_spacing" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="comfortable" {{ old('section_spacing', $settings['section_spacing'] ?? 'comfortable') === 'comfortable' ? 'selected' : '' }}>Comfortable (80px - Balanced)</option>
                            <option value="compact" {{ old('section_spacing', $settings['section_spacing'] ?? '') === 'compact' ? 'selected' : '' }}>Compact (50px - Dense)</option>
                            <option value="spacious" {{ old('section_spacing', $settings['section_spacing'] ?? '') === 'spacious' ? 'selected' : '' }}>Spacious (120px - Premium Airy)</option>
                        </select>
                    </div>
                </div>
            </section>
        </div>

        {{-- TAB 2: Branding & Logo --}}
        <div id="tab-branding" class="builder-tab-pane">
            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Shop Identity &amp; Logo</h2>
                        <p>Set your brand name, description, and upload your custom shop logo.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                </div>

                <div class="form-grid">
                    <div class="field full">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
                            <label for="brand_name" style="font-weight:600;font-size:13px;color:#1e293b;margin:0">Domain Website</label>
                            @if(auth()->user()?->role !== 'root')
                                <span style="display:inline-flex;align-items:center;gap:4px;padding:3px 8px;border-radius:6px;background:#f1f5f9;color:#64748b;font-size:11px;font-weight:600;border:1px solid #e2e8f0">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                    </svg>
                                    Locked (Root Only)
                                </span>
                            @endif
                        </div>
                        <input
                            id="brand_name"
                            type="text"
                            name="{{ auth()->user()?->role === 'root' ? 'brand_name' : '' }}"
                            value="{{ old('brand_name', $settings['brand_name'] ?? '') }}"
                            placeholder="Trimly Cuts"
                            @if(auth()->user()?->role !== 'root')
                                readonly
                                disabled
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;background-color:#f8fafc;color:#64748b;cursor:not-allowed"
                            @else
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                            @endif
                        >
                        @if(auth()->user()?->role !== 'root')
                            <p style="margin:6px 0 0;font-size:12px;color:#64748b">
                                Shop and brand identity is locked to prevent domain mismatches. Contact a platform administrator to update.
                            </p>
                        @endif
                    </div>

                    <div class="field full">
                        <label for="tagline" style="font-weight:600;font-size:13px;color:#1e293b">Tagline</label>
                        <input
                            id="tagline"
                            type="text"
                            name="tagline"
                            value="{{ old('tagline', $settings['tagline'] ?? '') }}"
                            placeholder="Craftsmanship &amp; Style"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    <div class="field full">
                        <label for="description" style="font-weight:600;font-size:13px;color:#1e293b">Shop Short Summary</label>
                        <textarea
                            id="description"
                            name="description"
                            rows="3"
                            placeholder="A premier barbershop catering to gentlemen who value grooming..."
                            style="border-radius:10px;font-size:13px;border-color:#e2e8f0;padding:12px"
                        >{{ old('description', $settings['description'] ?? '') }}</textarea>
                    </div>

                    {{-- Dedicated Logo Upload & Preview (Issue 2) --}}
                    <div class="field full" style="margin-top:10px" id="preview-logo-container">
                        <label style="font-weight:600;font-size:13px;color:#1e293b;display:block;margin-bottom:6px">Shop Logo Image</label>
                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                            <input
                                id="logo_url"
                                type="text"
                                name="logo_url"
                                value="{{ old('logo_url', $settings['logo_url'] ?? '') }}"
                                placeholder="https://example.com/logo.png"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;flex:1;min-width:240px"
                            >
                            <button type="button" onclick="openMediaPickerModal('logo', 'logo_url')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                <span>Choose from Library</span>
                            </button>
                            <button type="button" onclick="triggerDirectUpload('logo')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <span>Upload New</span>
                            </button>
                            <button type="button" onclick="removeImageField('logo')" class="btn btn-secondary" style="height:46px;padding:0 12px;border-radius:10px;color:#dc2626">
                                Remove
                            </button>
                        </div>
                        @if(!empty($settings['logo_url']))
                            <div class="image-preview-wrapper" id="preview-logo-box">
                                <img src="{{ $settings['logo_url'] }}" class="image-preview-thumb" alt="Current Logo">
                                <div style="flex:1">
                                    <strong style="font-size:12.5px;color:#0f172a;display:block">Active Logo</strong>
                                    <div style="font-size:11px;color:#64748b">Displayed in header navigation and footer</div>
                                </div>
                                <button type="button" onclick="removeImageField('logo')" class="btn btn-secondary" style="height:32px;padding:0 10px;font-size:12px;border-radius:6px;color:#dc2626">
                                    Remove
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Redesigned Browser Tab Icon / Favicon (Issue 5) --}}
                    <div class="field full" style="margin-top:14px" id="preview-favicon-container">
                        <label style="font-weight:600;font-size:13px;color:#1e293b;display:block;margin-bottom:4px">Browser Tab Icon (Favicon)</label>
                        <p style="font-size:12px;color:#64748b;margin:0 0 10px">The small icon displayed in browser tabs and bookmark bars (recommended square 32x32 or 64x64 PNG or ICO).</p>
                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                            <input
                                id="favicon_url"
                                type="text"
                                name="favicon_url"
                                value="{{ old('favicon_url', $settings['favicon_url'] ?? '') }}"
                                placeholder="https://example.com/favicon.png"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;flex:1;min-width:240px"
                            >
                            <button type="button" onclick="openMediaPickerModal('favicon', 'favicon_url')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                <span>Choose from Library</span>
                            </button>
                            <button type="button" onclick="triggerDirectUpload('favicon')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <span>Upload New</span>
                            </button>
                            <button type="button" onclick="removeImageField('favicon')" class="btn btn-secondary" style="height:46px;padding:0 12px;border-radius:10px;color:#dc2626">
                                Remove
                            </button>
                        </div>
                        @if(!empty($settings['favicon_url']))
                            <div class="image-preview-wrapper" id="preview-favicon-box">
                                <img src="{{ $settings['favicon_url'] }}" class="image-preview-thumb" alt="Current Favicon" style="width:36px;height:36px;padding:2px">
                                <div style="flex:1">
                                    <strong style="font-size:12.5px;color:#0f172a;display:block">Active Browser Icon</strong>
                                    <div style="font-size:11px;color:#64748b">Displayed in visitor browser tab and bookmark menu</div>
                                </div>
                                <button type="button" onclick="removeImageField('favicon')" class="btn btn-secondary" style="height:32px;padding:0 10px;font-size:12px;border-radius:6px;color:#dc2626">
                                    Remove
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        {{-- TAB 3: Hero & Banner --}}
        <div id="tab-hero" class="builder-tab-pane">
            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Hero Banner &amp; Layout</h2>
                        <p>Customize the high-impact headline, background photography, and call-to-actions.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="hero_layout" style="font-weight:600;font-size:13px;color:#1e293b">Hero Banner Layout</label>
                        <select id="hero_layout" name="hero_layout" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="centered" {{ old('hero_layout', $settings['hero_layout'] ?? 'centered') === 'centered' ? 'selected' : '' }}>Centered Headlines &amp; Actions</option>
                            <option value="split" {{ old('hero_layout', $settings['hero_layout'] ?? '') === 'split' ? 'selected' : '' }}>Split Grid (Headline Left + Image Right)</option>
                            <option value="banner" {{ old('hero_layout', $settings['hero_layout'] ?? '') === 'banner' ? 'selected' : '' }}>Full Background Image Banner</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="hero_title" style="font-weight:600;font-size:13px;color:#1e293b">Hero Main Headline</label>
                        <input
                            id="hero_title"
                            type="text"
                            name="hero_title"
                            value="{{ old('hero_title', $settings['hero_title'] ?? '') }}"
                            placeholder="Welcome to Trimly"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    <div class="field full">
                        <label for="hero_subtitle" style="font-weight:600;font-size:13px;color:#1e293b">Hero Subtitle</label>
                        <input
                            id="hero_subtitle"
                            type="text"
                            name="hero_subtitle"
                            value="{{ old('hero_subtitle', $settings['hero_subtitle'] ?? '') }}"
                            placeholder="Premium grooming services tailored for you."
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    {{-- Hero Photo Upload & Replace (Issue 2) --}}
                    <div class="field full" id="preview-hero-container">
                        <label style="font-weight:600;font-size:13px;color:#1e293b;display:block;margin-bottom:6px">Hero Showcase / Split Image</label>
                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                            <input
                                id="hero_image_url"
                                type="text"
                                name="hero_image_url"
                                value="{{ old('hero_image_url', $settings['hero_image_url'] ?? '') }}"
                                placeholder="https://example.com/barbershop-hero.jpg"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;flex:1;min-width:240px"
                            >
                            <button type="button" onclick="openMediaPickerModal('hero', 'hero_image_url')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                <span>Choose from Library</span>
                            </button>
                            <button type="button" onclick="triggerDirectUpload('hero')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <span>Upload New</span>
                            </button>
                            <button type="button" onclick="removeImageField('hero')" class="btn btn-secondary" style="height:46px;padding:0 12px;border-radius:10px;color:#dc2626">
                                Remove
                            </button>
                        </div>
                        @if(!empty($settings['hero_image_url']))
                            <div class="image-preview-wrapper" id="preview-hero-box">
                                <img src="{{ $settings['hero_image_url'] }}" class="image-preview-thumb" alt="Hero Preview">
                                <div style="flex:1">
                                    <strong style="font-size:12.5px;color:#0f172a;display:block">Active Hero Photo</strong>
                                    <div style="font-size:11px;color:#64748b">Featured in hero section or split display</div>
                                </div>
                                <button type="button" onclick="removeImageField('hero')" class="btn btn-secondary" style="height:32px;padding:0 10px;font-size:12px;border-radius:6px;color:#dc2626">
                                    Remove
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Banner Background Image --}}
                    <div class="field full" id="preview-banner-container">
                        <label style="font-weight:600;font-size:13px;color:#1e293b;display:block;margin-bottom:6px">Full Banner Background Image</label>
                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                            <input
                                id="banner_image_url"
                                type="text"
                                name="banner_image_url"
                                value="{{ old('banner_image_url', $settings['banner_image_url'] ?? '') }}"
                                placeholder="https://example.com/banner-bg.jpg"
                                style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;flex:1;min-width:240px"
                            >
                            <button type="button" onclick="openMediaPickerModal('banner', 'banner_image_url')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                <span>Choose from Library</span>
                            </button>
                            <button type="button" onclick="triggerDirectUpload('banner')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <span>Upload New</span>
                            </button>
                            <button type="button" onclick="removeImageField('banner')" class="btn btn-secondary" style="height:46px;padding:0 12px;border-radius:10px;color:#dc2626">
                                Remove
                            </button>
                        </div>
                        @if(!empty($settings['banner_image_url']))
                            <div class="image-preview-wrapper" id="preview-banner-box">
                                <img src="{{ $settings['banner_image_url'] }}" class="image-preview-thumb" alt="Banner Preview">
                                <div style="flex:1">
                                    <strong style="font-size:12.5px;color:#0f172a;display:block">Active Banner Background</strong>
                                    <div style="font-size:11px;color:#64748b">Applied as background when Banner layout is selected</div>
                                </div>
                                <button type="button" onclick="removeImageField('banner')" class="btn btn-secondary" style="height:32px;padding:0 10px;font-size:12px;border-radius:6px;color:#dc2626">
                                    Remove
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="field">
                        <label for="hero_height" style="font-weight:600;font-size:13px;color:#1e293b">Hero Section Height</label>
                        <select id="hero_height" name="hero_height" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="medium" {{ old('hero_height', $settings['hero_height'] ?? 'medium') === 'medium' ? 'selected' : '' }}>Medium (Standard balanced 90px)</option>
                            <option value="compact" {{ old('hero_height', $settings['hero_height'] ?? '') === 'compact' ? 'selected' : '' }}>Compact (Sleek 60px)</option>
                            <option value="tall" {{ old('hero_height', $settings['hero_height'] ?? '') === 'tall' ? 'selected' : '' }}>Tall (Substantial 130px)</option>
                            <option value="full" {{ old('hero_height', $settings['hero_height'] ?? '') === 'full' ? 'selected' : '' }}>Full Screen Impact (180px)</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="hero_text_align" style="font-weight:600;font-size:13px;color:#1e293b">Hero Text Alignment</label>
                        <select id="hero_text_align" name="hero_text_align" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="center" {{ old('hero_text_align', $settings['hero_text_align'] ?? 'center') === 'center' ? 'selected' : '' }}>Centered (Default)</option>
                            <option value="left" {{ old('hero_text_align', $settings['hero_text_align'] ?? '') === 'left' ? 'selected' : '' }}>Left-Aligned</option>
                            <option value="right" {{ old('hero_text_align', $settings['hero_text_align'] ?? '') === 'right' ? 'selected' : '' }}>Right-Aligned</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="hero_focal_point" style="font-weight:600;font-size:13px;color:#1e293b">Background Focal Position</label>
                        <select id="hero_focal_point" name="hero_focal_point" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="center" {{ old('hero_focal_point', $settings['hero_focal_point'] ?? 'center') === 'center' ? 'selected' : '' }}>Center Focus</option>
                            <option value="top" {{ old('hero_focal_point', $settings['hero_focal_point'] ?? '') === 'top' ? 'selected' : '' }}>Top Focus</option>
                            <option value="bottom" {{ old('hero_focal_point', $settings['hero_focal_point'] ?? '') === 'bottom' ? 'selected' : '' }}>Bottom Focus</option>
                            <option value="left" {{ old('hero_focal_point', $settings['hero_focal_point'] ?? '') === 'left' ? 'selected' : '' }}>Left Focus</option>
                            <option value="right" {{ old('hero_focal_point', $settings['hero_focal_point'] ?? '') === 'right' ? 'selected' : '' }}>Right Focus</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="hero_overlay_opacity" style="font-weight:600;font-size:13px;color:#1e293b">Background Dark Overlay Opacity</label>
                        <select id="hero_overlay_opacity" name="hero_overlay_opacity" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="0" {{ old('hero_overlay_opacity', $settings['hero_overlay_opacity'] ?? '60') === '0' ? 'selected' : '' }}>No Overlay (0% - Original Picture)</option>
                            <option value="20" {{ old('hero_overlay_opacity', $settings['hero_overlay_opacity'] ?? '') === '20' ? 'selected' : '' }}>Light Tint (20%)</option>
                            <option value="40" {{ old('hero_overlay_opacity', $settings['hero_overlay_opacity'] ?? '') === '40' ? 'selected' : '' }}>Medium Subtle (40%)</option>
                            <option value="60" {{ old('hero_overlay_opacity', $settings['hero_overlay_opacity'] ?? '60') === '60' ? 'selected' : '' }}>Balanced Contrast (60% - Recommended)</option>
                            <option value="80" {{ old('hero_overlay_opacity', $settings['hero_overlay_opacity'] ?? '') === '80' ? 'selected' : '' }}>High Contrast Dark (80%)</option>
                        </select>
                    </div>

                    <div class="field full">
                        <div class="feature-toggle-row">
                            <div>
                                <div style="font-size:13.5px;font-weight:650;color:#0f172a">Hero Booking Call-To-Action Button</div>
                                <div class="field-helper">Display a prominent "Book Appointment" button directly in the hero banner.</div>
                            </div>
                            <label class="settings-ios-toggle">
                                <input type="hidden" name="show_booking_button" value="0">
                                <input
                                    type="checkbox"
                                    name="show_booking_button"
                                    value="1"
                                    {{ old('show_booking_button', $settings['show_booking_button'] ?? false) ? 'checked' : '' }}
                                >
                                <span class="toggle-track">
                                    <span class="toggle-thumb"></span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- TAB 4: Photo Gallery & Media Library (Issue 8: flexible usage) --}}
        <div id="tab-gallery" class="builder-tab-pane">
            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Barbershop Photo Gallery &amp; Media Library</h2>
                        <p>Upload photos of haircut styles, shop interior, chairs, and happy clients. You can also re-use them in Hero, Banner, or Logo.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                </div>

                <div class="form-grid" style="margin-top:16px;padding-top:16px;border-top:1px solid #f1f5f9">
                    <div class="field">
                        <label for="gallery_title" style="font-weight:600;font-size:13px;color:#1e293b">Gallery Section Heading</label>
                        <input
                            id="gallery_title"
                            type="text"
                            name="gallery_title"
                            value="{{ old('gallery_title', $settings['gallery_title'] ?? 'Photo Gallery') }}"
                            placeholder="Photo Gallery"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    <div class="field">
                        <label for="gallery_subtitle" style="font-weight:600;font-size:13px;color:#1e293b">Gallery Section Subtitle</label>
                        <input
                            id="gallery_subtitle"
                            type="text"
                            name="gallery_subtitle"
                            value="{{ old('gallery_subtitle', $settings['gallery_subtitle'] ?? 'Take a closer look at our cuts, styles, and shop atmosphere.') }}"
                            placeholder="Take a closer look at our cuts, styles, and shop atmosphere."
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    <div class="field">
                        <label for="gallery_layout" style="font-weight:600;font-size:13px;color:#1e293b">Gallery Layout Columns</label>
                        <select id="gallery_layout" name="gallery_layout" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="grid-3" {{ old('gallery_layout', $settings['gallery_layout'] ?? 'grid-3') === 'grid-3' ? 'selected' : '' }}>Standard Grid (3 Columns Desktop)</option>
                            <option value="grid-4" {{ old('gallery_layout', $settings['gallery_layout'] ?? '') === 'grid-4' ? 'selected' : '' }}>Spacious Grid (4 Columns Desktop)</option>
                            <option value="compact" {{ old('gallery_layout', $settings['gallery_layout'] ?? '') === 'compact' ? 'selected' : '' }}>Compact Showcase (5+ Columns)</option>
                        </select>
                    </div>

                    <div class="field">
                        <label for="gallery_aspect_ratio" style="font-weight:600;font-size:13px;color:#1e293b">Image Display Aspect Ratio</label>
                        <select id="gallery_aspect_ratio" name="gallery_aspect_ratio" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                            <option value="4-3" {{ old('gallery_aspect_ratio', $settings['gallery_aspect_ratio'] ?? '4-3') === '4-3' ? 'selected' : '' }}>Landscape Classic (4:3)</option>
                            <option value="1-1" {{ old('gallery_aspect_ratio', $settings['gallery_aspect_ratio'] ?? '') === '1-1' ? 'selected' : '' }}>Square Modern (1:1 - Instagram Style)</option>
                            <option value="16-9" {{ old('gallery_aspect_ratio', $settings['gallery_aspect_ratio'] ?? '') === '16-9' ? 'selected' : '' }}>Cinematic Wide (16:9)</option>
                        </select>
                    </div>
                </div>

                {{-- Direct Upload Drag/Click Box --}}
                <div class="media-uploader-box" style="margin-top:18px">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#5b4bff" stroke-width="2" style="margin-bottom:8px">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <polyline points="21 15 16 10 5 21"/>
                    </svg>
                    <div style="font-weight:700;font-size:14px;color:#0f172a;margin-bottom:4px">Upload Photos to Your Website</div>
                    <p style="font-size:12px;color:#64748b;margin-bottom:12px">Supports multiple JPG, PNG, WEBP, GIF up to 5MB. Files are strictly isolated to your business.</p>
                    <button type="button" onclick="triggerDirectUpload('gallery')" class="primary-button" style="padding:8px 20px;font-size:13px;border-radius:8px">
                        Select Photos to Upload
                    </button>
                </div>

                <div style="margin-top:24px" id="gallery-items-container">
                    <div style="display:flex;align-items:center;justify-content:space-between">
                        <strong style="font-size:14px;color:#0f172a">Uploaded Media <span id="gallery-count-badge">({{ $media->where('collection', 'gallery')->count() }})</span></strong>
                        <span style="font-size:12px;color:#64748b">Click "Use In..." to apply or "Edit" to customize captions &amp; SEO alt-text</span>
                    </div>

                    @if($media->where('collection', 'gallery')->isNotEmpty())
                        <div class="gallery-admin-grid">
                            @foreach($media->where('collection', 'gallery') as $item)
                                <div class="gallery-admin-item" id="gallery-item-{{ $item->id }}" data-id="{{ $item->id }}" data-caption="{{ e($item->caption) }}" data-alt="{{ e($item->alt_text) }}" data-sort="{{ $item->sort_order ?? 0 }}">
                                    <img src="{{ $item->url }}" alt="{{ $item->caption ?: 'Gallery Image' }}">
                                    <div class="gallery-admin-item-actions">
                                        <button type="button" class="btn-gallery-use" onclick="openMediaEditModal({{ $item->id }}, '{{ addslashes($item->caption ?? '') }}', '{{ addslashes($item->alt_text ?? '') }}', {{ (int)($item->sort_order ?? 0) }})" title="Edit Caption / SEO Alt Text">Edit</button>
                                        <button type="button" class="btn-gallery-use" onclick="useGalleryImage('{{ $item->url }}')" title="Use in Hero, Banner, or Logo">Use In...</button>
                                        <button type="button" class="gallery-admin-item-delete" onclick="deleteMediaItem({{ $item->id }})">Delete</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div id="gallery-empty-notice" style="text-align:center;padding:32px 20px;background:#f8fafc;border:1px dashed #e2e8f0;border-radius:12px;margin-top:14px">
                            <span style="font-size:24px;display:block;margin-bottom:6px">📸</span>
                            <div style="font-size:13.5px;font-weight:600;color:#1e293b">No gallery photos uploaded yet</div>
                            <p style="font-size:12px;color:#64748b;margin:4px 0 0">Click the upload button above to add your first photo.</p>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- TAB 5: Section Layout & Order --}}
        <div id="tab-sections" class="builder-tab-pane">
            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Website Sections &amp; Visibility</h2>
                        <p>Show or hide specific sections on your public website without code.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                @php
                    $rawSectionsOrder = old('sections_order', $settings['sections_order'] ?? '');
                    $defaultOrderKeys = ['reviews', 'services', 'promo', 'gallery', 'team', 'about', 'contact'];
                    $parsedOrder = array_values(array_unique(array_filter(array_map('trim', explode(',', $rawSectionsOrder ?: implode(',', $defaultOrderKeys))))));
                    foreach ($defaultOrderKeys as $dok) {
                        if (!in_array($dok, $parsedOrder)) {
                            $parsedOrder[] = $dok;
                        }
                    }
                    $sectionMeta = [
                        'reviews' => ['name' => 'Customer Reviews & Ratings', 'icon' => '★', 'desc' => 'Social proof, star rating chips, verified client feedback'],
                        'services' => ['name' => 'Services Menu & Pricing', 'icon' => '✂️', 'desc' => 'Price cards, durations, and direct booking links'],
                        'promo' => ['name' => 'Promotional Callout Banner', 'icon' => '🎁', 'desc' => 'Eye-catching discount, bundle, or special offer callout'],
                        'gallery' => ['name' => 'Photo Gallery', 'icon' => '📸', 'desc' => 'High-resolution haircuts and atmosphere showcase'],
                        'team' => ['name' => 'Our Barbers & Stylists', 'icon' => '💈', 'desc' => 'Staff profiles and craftsmanship credentials'],
                        'about' => ['name' => 'About & Heritage Story', 'icon' => '📖', 'desc' => 'Shop story, background, and business overview'],
                        'contact' => ['name' => 'Contact & Operating Hours', 'icon' => '📍', 'desc' => 'Live open/closed badge, weekly schedule, and locations'],
                    ];
                @endphp

                <input type="hidden" id="sections_order_input" name="sections_order" value="{{ implode(',', $parsedOrder) }}">

                <div style="margin-bottom:28px;padding-bottom:24px;border-bottom:1px solid #f1f5f9">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
                        <div>
                            <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0 0 2px">Display Order on Storefront</h3>
                            <p style="font-size:12.5px;color:#64748b;margin:0">Arrange which sections appear first on your homepage using Move Up / Move Down.</p>
                        </div>
                        <button type="button" onclick="resetSectionOrder()" class="btn btn-secondary" style="height:32px;padding:0 12px;font-size:12px;border-radius:6px">
                            Reset Default Order
                        </button>
                    </div>

                    <div id="section-reorder-container" class="section-reorder-list">
                        @foreach($parsedOrder as $idx => $sKey)
                            @if(isset($sectionMeta[$sKey]))
                                <div class="section-reorder-card" data-key="{{ $sKey }}">
                                    <div style="display:flex;align-items:center">
                                        <span class="section-order-rank">{{ $idx + 1 }}</span>
                                        <div>
                                            <div style="font-weight:700;font-size:13.5px;color:#0f172a;display:flex;align-items:center;gap:6px">
                                                <span>{{ $sectionMeta[$sKey]['icon'] }}</span>
                                                <span>{{ $sectionMeta[$sKey]['name'] }}</span>
                                            </div>
                                            <div style="font-size:11.5px;color:#64748b;margin-top:2px">{{ $sectionMeta[$sKey]['desc'] }}</div>
                                        </div>
                                    </div>
                                    <div class="section-reorder-actions">
                                        <button type="button" class="btn-order-move btn-order-up" onclick="moveSectionCard('{{ $sKey }}', -1)" title="Move Up">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"></polyline></svg>
                                        </button>
                                        <button type="button" class="btn-order-move btn-order-down" onclick="moveSectionCard('{{ $sKey }}', 1)" title="Move Down">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Section Content Blocks: Announcement & Promotional Callout --}}
                <div style="margin-bottom:28px;padding-bottom:24px;border-bottom:1px solid #f1f5f9">
                    <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0 0 4px">Announcement &amp; Promotional Blocks</h3>
                    <p style="font-size:12.5px;color:#64748b;margin:0 0 16px">Display top banners and dedicated promotional callout blocks for seasonal specials or alerts.</p>

                    <div style="display:flex;flex-direction:column;gap:18px">
                        {{-- Top Announcement Bar --}}
                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px 20px">
                            <div class="feature-toggle-row" style="margin-bottom:14px">
                                <div>
                                    <div style="font-size:13.5px;font-weight:700;color:#0f172a">Top Header Announcement Bar</div>
                                    <div class="field-helper">Display a prominent bar at the very top of your website above navigation.</div>
                                </div>
                                <label class="settings-ios-toggle">
                                    <input type="hidden" name="show_announcement_bar" value="0">
                                    <input
                                        type="checkbox"
                                        name="show_announcement_bar"
                                        value="1"
                                        {{ old('show_announcement_bar', $settings['show_announcement_bar'] ?? '0') == '1' ? 'checked' : '' }}
                                    >
                                    <span class="toggle-track"><span class="toggle-thumb"></span></span>
                                </label>
                            </div>
                            <div class="form-grid">
                                <div class="field">
                                    <label for="announcement_badge" style="font-weight:600;font-size:12.5px;color:#1e293b">Badge Tag</label>
                                    <input id="announcement_badge" type="text" name="announcement_badge" value="{{ old('announcement_badge', $settings['announcement_badge'] ?? 'Special Offer') }}" placeholder="Special Offer" style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1">
                                </div>
                                <div class="field">
                                    <label for="announcement_link" style="font-weight:600;font-size:12.5px;color:#1e293b">Clickable URL / Link (Optional)</label>
                                    <input id="announcement_link" type="text" name="announcement_link" value="{{ old('announcement_link', $settings['announcement_link'] ?? '') }}" placeholder="https://example.com/promo or #services" style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1">
                                </div>
                                <div class="field full">
                                    <label for="announcement_text" style="font-weight:600;font-size:12.5px;color:#1e293b">Announcement Text</label>
                                    <input id="announcement_text" type="text" name="announcement_text" value="{{ old('announcement_text', $settings['announcement_text'] ?? '') }}" placeholder="e.g. Free beard oil sample with every Executive Cut booked this month!" style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1">
                                </div>
                            </div>
                        </div>

                        {{-- Promotional Callout Card Block --}}
                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px 20px">
                            <div class="feature-toggle-row" style="margin-bottom:14px">
                                <div>
                                    <div style="font-size:13.5px;font-weight:700;color:#0f172a">Promotional Callout Card Block</div>
                                    <div class="field-helper">A high-conversion card block highlighting a promotion, deal, or bundle.</div>
                                </div>
                                <label class="settings-ios-toggle">
                                    <input type="hidden" name="show_promo_block" value="0">
                                    <input
                                        type="checkbox"
                                        name="show_promo_block"
                                        value="1"
                                        {{ old('show_promo_block', $settings['show_promo_block'] ?? '0') == '1' ? 'checked' : '' }}
                                    >
                                    <span class="toggle-track"><span class="toggle-thumb"></span></span>
                                </label>
                            </div>
                            <div class="form-grid">
                                <div class="field">
                                    <label for="promo_title" style="font-weight:600;font-size:12.5px;color:#1e293b">Promo Headline</label>
                                    <input id="promo_title" type="text" name="promo_title" value="{{ old('promo_title', $settings['promo_title'] ?? 'First-Time Client Special') }}" placeholder="First-Time Client Special" style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1">
                                </div>
                                <div class="field">
                                    <label for="promo_badge" style="font-weight:600;font-size:12.5px;color:#1e293b">Badge Tag</label>
                                    <input id="promo_badge" type="text" name="promo_badge" value="{{ old('promo_badge', $settings['promo_badge'] ?? 'Limited Time') }}" placeholder="Limited Time" style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1">
                                </div>
                                <div class="field full">
                                    <label for="promo_subtitle" style="font-weight:600;font-size:12.5px;color:#1e293b">Promo Details / Description</label>
                                    <input id="promo_subtitle" type="text" name="promo_subtitle" value="{{ old('promo_subtitle', $settings['promo_subtitle'] ?? 'Enjoy 15% off your first cut and grooming package.') }}" placeholder="Enjoy 15% off your first cut and grooming package." style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1">
                                </div>
                                <div class="field">
                                    <label for="promo_cta_text" style="font-weight:600;font-size:12.5px;color:#1e293b">Button Text</label>
                                    <input id="promo_cta_text" type="text" name="promo_cta_text" value="{{ old('promo_cta_text', $settings['promo_cta_text'] ?? 'Book Special Now') }}" placeholder="Book Special Now" style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1">
                                </div>
                                <div class="field">
                                    <label for="promo_cta_url" style="font-weight:600;font-size:12.5px;color:#1e293b">Button Target URL (Optional)</label>
                                    <input id="promo_cta_url" type="text" name="promo_cta_url" value="{{ old('promo_cta_url', $settings['promo_cta_url'] ?? '') }}" placeholder="Default links to booking" style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1">
                                </div>
                                <div class="field">
                                    <label for="promo_bg_color" style="font-weight:600;font-size:12.5px;color:#1e293b">Custom Card Background Color</label>
                                    <div style="display:flex;align-items:center;gap:10px">
                                        <input type="color" value="{{ old('promo_bg_color', $settings['promo_bg_color'] ?? '#5b4bff') }}" style="width:40px;height:40px;padding:0;border:1px solid #cbd5e1;border-radius:8px;cursor:pointer;background:transparent" onchange="document.getElementById('promo_bg_color').value = this.value">
                                        <input id="promo_bg_color" type="text" name="promo_bg_color" value="{{ old('promo_bg_color', $settings['promo_bg_color'] ?? '') }}" placeholder="Theme Default" style="border-radius:8px;height:42px;font-size:13px;border-color:#cbd5e1;font-family:ui-monospace,monospace">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Layout Variants for Sections --}}
                <div style="margin-bottom:28px;padding-bottom:24px;border-bottom:1px solid #f1f5f9">
                    <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0 0 4px">Section Layout Variants</h3>
                    <p style="font-size:12.5px;color:#64748b;margin:0 0 16px">Choose how services and about sections are visually structured.</p>

                    <div class="form-grid">
                        <div class="field">
                            <label for="services_layout" style="font-weight:600;font-size:13px;color:#1e293b">Services Menu Layout</label>
                            <select id="services_layout" name="services_layout" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                                <option value="grid" {{ old('services_layout', $settings['services_layout'] ?? 'grid') === 'grid' ? 'selected' : '' }}>Multi-Column Cards Grid (Default)</option>
                                <option value="list" {{ old('services_layout', $settings['services_layout'] ?? '') === 'list' ? 'selected' : '' }}>Horizontal Detailed List</option>
                                <option value="compact" {{ old('services_layout', $settings['services_layout'] ?? '') === 'compact' ? 'selected' : '' }}>Compact Quick View (Dense)</option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="about_layout" style="font-weight:600;font-size:13px;color:#1e293b">About Story Layout</label>
                            <select id="about_layout" name="about_layout" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                                <option value="image-right" {{ old('about_layout', $settings['about_layout'] ?? 'image-right') === 'image-right' ? 'selected' : '' }}>Split: Text Left + Photo Right</option>
                                <option value="image-left" {{ old('about_layout', $settings['about_layout'] ?? '') === 'image-left' ? 'selected' : '' }}>Split: Photo Left + Text Right</option>
                                <option value="centered" {{ old('about_layout', $settings['about_layout'] ?? '') === 'centered' ? 'selected' : '' }}>Centered Story Headline &amp; Bio</option>
                                <option value="text-only" {{ old('about_layout', $settings['about_layout'] ?? '') === 'text-only' ? 'selected' : '' }}>Editorial Text Only (No Photo)</option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="services_title" style="font-weight:600;font-size:13px;color:#1e293b">Services Section Heading</label>
                            <input id="services_title" type="text" name="services_title" value="{{ old('services_title', $settings['services_title'] ?? 'Our Services') }}" placeholder="Our Services" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                        </div>

                        <div class="field">
                            <label for="about_title" style="font-weight:600;font-size:13px;color:#1e293b">About Section Heading</label>
                            <input id="about_title" type="text" name="about_title" value="{{ old('about_title', $settings['about_title'] ?? 'About ' . ($settings['brand_name'] ?? 'Us')) }}" placeholder="About Us" style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                        </div>

                        <div class="field full">
                            <label for="services_subtitle" style="font-weight:600;font-size:13px;color:#1e293b">Services Section Subtitle</label>
                            <input id="services_subtitle" type="text" name="services_subtitle" value="{{ old('services_subtitle', $settings['services_subtitle'] ?? 'Professional grooming services tailored to elevate your personal style.') }}" placeholder="Professional grooming services tailored to elevate your personal style." style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0">
                        </div>
                    </div>
                </div>

                <div style="margin-bottom:12px">
                    <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0 0 2px">Section Visibility Toggles</h3>
                    <p style="font-size:12.5px;color:#64748b;margin:0">Turn sections on or off completely from your published storefront.</p>
                </div>

                <div style="display:flex;flex-direction:column;gap:14px">
                    <div class="feature-toggle-row">
                        <div>
                            <div style="font-size:13.5px;font-weight:650;color:#0f172a">Services &amp; Pricing Section</div>
                            <div class="field-helper">Display your service menu with prices, durations, and instant "Book Now" buttons.</div>
                        </div>
                        <label class="settings-ios-toggle">
                            <input type="hidden" name="show_services_section" value="0">
                            <input
                                type="checkbox"
                                name="show_services_section"
                                value="1"
                                {{ old('show_services_section', $settings['show_services_section'] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <span class="toggle-track"><span class="toggle-thumb"></span></span>
                        </label>
                    </div>

                    <div class="feature-toggle-row">
                        <div>
                            <div style="font-size:13.5px;font-weight:650;color:#0f172a">Promotional Callout Block Section</div>
                            <div class="field-helper">Feature your promotional banner card in the section flow.</div>
                        </div>
                        <label class="settings-ios-toggle">
                            <input type="hidden" name="show_promo_block" value="0">
                            <input
                                type="checkbox"
                                name="show_promo_block"
                                value="1"
                                {{ old('show_promo_block', $settings['show_promo_block'] ?? '0') == '1' ? 'checked' : '' }}
                            >
                            <span class="toggle-track"><span class="toggle-thumb"></span></span>
                        </label>
                    </div>

                    <div class="feature-toggle-row">
                        <div>
                            <div style="font-size:13.5px;font-weight:650;color:#0f172a">Photo Gallery Section</div>
                            <div class="field-helper">Display uploaded gallery images showcasing your cuts, chairs, and shop vibes.</div>
                        </div>
                        <label class="settings-ios-toggle">
                            <input type="hidden" name="show_gallery_section" value="0">
                            <input
                                type="checkbox"
                                name="show_gallery_section"
                                value="1"
                                {{ old('show_gallery_section', $settings['show_gallery_section'] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <span class="toggle-track"><span class="toggle-thumb"></span></span>
                        </label>
                    </div>

                    <div class="feature-toggle-row">
                        <div>
                            <div style="font-size:13.5px;font-weight:650;color:#0f172a">Our Barbers &amp; Stylists Team Section</div>
                            <div class="field-helper">Introduce your team of skilled professionals to visiting clients.</div>
                        </div>
                        <label class="settings-ios-toggle">
                            <input type="hidden" name="show_team_section" value="0">
                            <input
                                type="checkbox"
                                name="show_team_section"
                                value="1"
                                {{ old('show_team_section', $settings['show_team_section'] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <span class="toggle-track"><span class="toggle-thumb"></span></span>
                        </label>
                    </div>

                    <div class="feature-toggle-row">
                        <div>
                            <div style="font-size:13.5px;font-weight:650;color:#0f172a">About &amp; Story Section</div>
                            <div class="field-helper">Share your background, heritage, values, and story with clients.</div>
                        </div>
                        <label class="settings-ios-toggle">
                            <input type="hidden" name="show_about_section" value="0">
                            <input
                                type="checkbox"
                                name="show_about_section"
                                value="1"
                                {{ old('show_about_section', $settings['show_about_section'] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <span class="toggle-track"><span class="toggle-thumb"></span></span>
                        </label>
                    </div>

                    <div class="feature-toggle-row">
                        <div>
                            <div style="font-size:13.5px;font-weight:650;color:#0f172a">Customer Reviews &amp; Social Proof</div>
                            <div class="field-helper">Show real client reviews, star ratings, and review submission form.</div>
                        </div>
                        <label class="settings-ios-toggle">
                            <input type="hidden" name="show_reviews" value="0">
                            <input
                                type="checkbox"
                                name="show_reviews"
                                value="1"
                                {{ old('show_reviews', $settings['show_reviews'] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <span class="toggle-track"><span class="toggle-thumb"></span></span>
                        </label>
                    </div>

                    <div class="feature-toggle-row">
                        <div>
                            <div style="font-size:13.5px;font-weight:650;color:#0f172a">Contact &amp; Operating Hours Section</div>
                            <div class="field-helper">Showcase branch locations, live open/closed status, and business hours.</div>
                        </div>
                        <label class="settings-ios-toggle">
                            <input type="hidden" name="show_contact_section" value="0">
                            <input
                                type="checkbox"
                                name="show_contact_section"
                                value="1"
                                {{ old('show_contact_section', $settings['show_contact_section'] ?? '1') == '1' ? 'checked' : '' }}
                            >
                            <span class="toggle-track"><span class="toggle-thumb"></span></span>
                        </label>
                    </div>
                </div>

                <div class="field full" style="margin-top:20px">
                    <label for="about_text" style="font-weight:600;font-size:13px;color:#1e293b">About Story Content</label>
                    <textarea
                        id="about_text"
                        name="about_text"
                        rows="4"
                        placeholder="Tell your customers about your business heritage, barbers, and values..."
                        style="border-radius:10px;font-size:13px;border-color:#e2e8f0;padding:12px"
                    >{{ old('about_text', $settings['about_text'] ?? '') }}</textarea>
                </div>

                {{-- Dedicated About Section Image --}}
                <div class="field full" style="margin-top:16px" id="preview-about-container">
                    <label style="font-weight:600;font-size:13px;color:#1e293b;display:block;margin-bottom:6px">About Section Story Photo</label>
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                        <input
                            id="about_image_url"
                            type="text"
                            name="about_image_url"
                            value="{{ old('about_image_url', $settings['about_image_url'] ?? '') }}"
                            placeholder="https://example.com/shop-interior.jpg"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0;flex:1;min-width:240px"
                        >
                        <button type="button" onclick="openMediaPickerModal('about', 'about_image_url')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <span>Choose from Library</span>
                        </button>
                        <button type="button" onclick="triggerDirectUpload('about')" class="btn btn-secondary" style="height:46px;padding:0 14px;border-radius:10px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            <span>Upload New</span>
                        </button>
                        <button type="button" onclick="removeImageField('about')" class="btn btn-secondary" style="height:46px;padding:0 12px;border-radius:10px;color:#dc2626">
                            Remove
                        </button>
                    </div>
                    @if(!empty($settings['about_image_url']))
                        <div class="image-preview-wrapper" id="preview-about-box">
                            <img src="{{ $settings['about_image_url'] }}" class="image-preview-thumb" alt="About Photo Preview">
                            <div style="flex:1">
                                <strong style="font-size:12.5px;color:#0f172a;display:block">Active About Photo</strong>
                                <div style="font-size:11px;color:#64748b">Featured alongside your about story content</div>
                            </div>
                            <button type="button" onclick="removeImageField('about')" class="btn btn-secondary" style="height:32px;padding:0 10px;font-size:12px;border-radius:6px;color:#dc2626">
                                Remove
                            </button>
                        </div>
                    @endif
                </div>
            </section>
        </div>

        {{-- TAB 6: Contact & Social Details --}}
        <div id="tab-contact" class="builder-tab-pane">
            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Public Contact Details</h2>
                        <p>Public business contact information shown on your website and appointment confirmations.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="contact_email" style="font-weight:600;font-size:13px;color:#1e293b">Contact Email</label>
                        <input
                            id="contact_email"
                            type="email"
                            name="contact_email"
                            value="{{ old('contact_email', $settings['contact_email'] ?? '') }}"
                            placeholder="hello@example.com"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    <div class="field">
                        <label for="contact_phone" style="font-weight:600;font-size:13px;color:#1e293b">Contact Phone</label>
                        <input
                            id="contact_phone"
                            type="text"
                            name="contact_phone"
                            value="{{ old('contact_phone', $settings['contact_phone'] ?? '') }}"
                            placeholder="+1 (555) 000-0000"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    <div class="field full">
                        <label for="address" style="font-weight:600;font-size:13px;color:#1e293b">Physical Address</label>
                        <input
                            id="address"
                            type="text"
                            name="address"
                            value="{{ old('address', $settings['address'] ?? '') }}"
                            placeholder="123 Main Street, City, Country"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>
                </div>
            </section>

            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Social Media Channels</h2>
                        <p>Direct links to your active social networks displayed in website footer.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="social_facebook" style="font-weight:600;font-size:13px;color:#1e293b">Facebook</label>
                        <input
                            id="social_facebook"
                            type="text"
                            name="social_facebook"
                            value="{{ old('social_facebook', $settings['social_facebook'] ?? '') }}"
                            placeholder="https://facebook.com/yourbusiness"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    <div class="field">
                        <label for="social_instagram" style="font-weight:600;font-size:13px;color:#1e293b">Instagram</label>
                        <input
                            id="social_instagram"
                            type="text"
                            name="social_instagram"
                            value="{{ old('social_instagram', $settings['social_instagram'] ?? '') }}"
                            placeholder="https://instagram.com/yourbusiness"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>

                    <div class="field full">
                        <label for="social_twitter" style="font-weight:600;font-size:13px;color:#1e293b">Twitter / X</label>
                        <input
                            id="social_twitter"
                            type="text"
                            name="social_twitter"
                            value="{{ old('social_twitter', $settings['social_twitter'] ?? '') }}"
                            placeholder="https://x.com/yourbusiness"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                    </div>
                </div>
            </section>
        </div>

        {{-- TAB 7: Custom Domain Setup --}}
        <div id="tab-domain" class="builder-tab-pane">
            <section class="settings-bento-card">
                <div class="builder-section-header-flex">
                    <div>
                        <h2>Custom Domain Setup</h2>
                        <p>Connect your own custom domain to your barbershop website and online customer portal.</p>
                    </div>
                    <button type="button" onclick="saveWebsiteSettings(this)" class="builder-save-btn">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save
                    </button>
                </div>

                <div class="form-grid">
                    <div class="field full">
                        <label for="custom_domain" style="font-weight:600;font-size:13px;color:#1e293b">Custom Domain</label>
                        <input
                            id="custom_domain"
                            type="text"
                            name="custom_domain"
                            value="{{ old('custom_domain', $tenant->domain ?? '') }}"
                            placeholder="booking.mybarbershop.com"
                            style="border-radius:10px;height:46px;font-size:13px;border-color:#e2e8f0"
                        >
                        <span class="field-helper">
                            Enter your fully qualified domain name (without https://). Leave blank to use your default Trimly tenant slug (<code>/shop/{{ $tenant->slug }}</code>).
                        </span>
                    </div>
                </div>

                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px 20px;margin-top:16px">
                    <div style="font-weight:700;font-size:13px;color:#1e293b;margin-bottom:6px">DNS Configuration Instructions</div>
                    <p style="font-size:12px;color:#64748b;margin-bottom:12px">
                        To point your domain to Trimly, log into your domain registrar / DNS provider and add a CNAME record:
                    </p>
                    <div style="overflow-x:auto">
                        <table style="width:100%;font-size:12px;border-collapse:collapse">
                            <thead>
                                <tr style="text-align:left;border-bottom:1px solid #cbd5e1;color:#64748b">
                                    <th style="padding:8px 10px;font-weight:600">Type</th>
                                    <th style="padding:8px 10px;font-weight:600">Host / Name</th>
                                    <th style="padding:8px 10px;font-weight:600">Target / Value</th>
                                    <th style="padding:8px 10px;font-weight:600">TTL</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;background:#ffffff">
                                    <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a">CNAME</td>
                                    <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;color:#0f172a">{{ old('custom_domain', $tenant->domain) ? explode('.', old('custom_domain', $tenant->domain))[0] : 'booking' }}</td>
                                    <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;color:#0f172a">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'trimly.app' }}</td>
                                    <td style="padding:8px 10px;border-bottom:1px solid #f1f5f9;color:#64748b">Automatic (300)</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

        {{-- Persistent Save Footer with clean Preview Website button (Issues 4, 6 & 7) --}}
        <div style="display:flex;align-items:center;justify-content:space-between;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;padding:16px 24px;margin-top:24px;box-shadow:0 1px 3px rgba(0,0,0,0.03);flex-wrap:wrap;gap:12px">
            <a href="{{ $publicWebsiteUrl }}" target="_blank" class="btn btn-secondary" style="font-size:13px;padding:9px 16px;border-radius:8px;display:inline-flex;align-items:center;gap:6px">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                <span>Preview Website</span>
            </a>
            <div style="display:flex;gap:12px">
                <button type="button" onclick="saveWebsiteSettings(this)" class="primary-button builder-save-btn" style="padding:10px 24px;font-size:13.5px;font-weight:600;border-radius:10px">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Save Website Settings
                </button>
            </div>
        </div>
    </form>

    {{-- Hidden File Upload Form with Multiple File Upload Support --}}
    <form id="media-upload-form" action="{{ $uploadMediaAction }}" method="POST" enctype="multipart/form-data" style="display:none">
        @csrf
        <input type="file" id="media-file-input" name="images[]" multiple accept="image/*" onchange="submitMediaUpload()">
        <input type="hidden" id="media-collection-input" name="collection" value="gallery">
    </form>

    {{-- Media Metadata Edit Modal (Captions, SEO Alt-Text, Sort Order) --}}
    <div id="media-edit-modal" class="media-modal-backdrop" onclick="if(event.target===this) closeMediaEditModal()">
        <div class="media-modal-dialog" style="max-width:480px">
            <div class="media-modal-header">
                <div>
                    <h3 style="margin:0 0 2px;font-size:16px;font-weight:700;color:#0f172a">Edit Image Details</h3>
                    <p style="margin:0;font-size:12px;color:#64748b">Update image caption, SEO alt text, and display sort order.</p>
                </div>
                <button type="button" onclick="closeMediaEditModal()" style="background:none;border:none;font-size:20px;line-height:1;color:#64748b;cursor:pointer;padding:4px 8px;border-radius:6px">&times;</button>
            </div>

            <form id="media-edit-form" onsubmit="submitMediaEdit(event)">
                <input type="hidden" id="media-edit-id">
                <div style="padding:20px 24px;display:flex;flex-direction:column;gap:16px">
                    <div>
                        <label for="media-edit-caption" style="display:block;font-size:12.5px;font-weight:600;color:#1e293b;margin-bottom:6px">Caption (Displayed on hover)</label>
                        <input type="text" id="media-edit-caption" placeholder="e.g. Skin Fade with Textured Crop" style="width:100%;height:40px;padding:0 12px;font-size:13px;border:1px solid #cbd5e1;border-radius:8px">
                    </div>
                    <div>
                        <label for="media-edit-alt" style="display:block;font-size:12.5px;font-weight:600;color:#1e293b;margin-bottom:6px">SEO Alt Text (Accessibility &amp; Search)</label>
                        <input type="text" id="media-edit-alt" placeholder="e.g. Master barber styling client hair at chair" style="width:100%;height:40px;padding:0 12px;font-size:13px;border:1px solid #cbd5e1;border-radius:8px">
                    </div>
                    <div>
                        <label for="media-edit-sort" style="display:block;font-size:12.5px;font-weight:600;color:#1e293b;margin-bottom:6px">Sort Order (Lower appears first)</label>
                        <input type="number" id="media-edit-sort" value="0" style="width:100%;height:40px;padding:0 12px;font-size:13px;border:1px solid #cbd5e1;border-radius:8px">
                    </div>
                </div>
                <div style="padding:14px 24px;border-top:1px solid #e2e8f0;display:flex;justify-content:flex-end;gap:10px;background:#f8fafc">
                    <button type="button" onclick="closeMediaEditModal()" class="btn btn-secondary" style="height:36px;padding:0 16px;font-size:12.5px;border-radius:8px">Cancel</button>
                    <button type="submit" id="btn-save-media-edit" class="primary-button" style="height:36px;padding:0 18px;font-size:12.5px;border-radius:8px">Save Details</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Unified Media Library Picker Modal --}}
    <div id="media-picker-modal" class="media-modal-backdrop" onclick="handleMediaModalBackdropClick(event)">
        <div class="media-modal-dialog">
            <div class="media-modal-header">
                <div>
                    <h3 style="margin:0 0 2px;font-size:16px;font-weight:700;color:#0f172a">Select from Media Library</h3>
                    <p style="margin:0;font-size:12px;color:#64748b">Choose an existing photo or upload a new one to apply to your website.</p>
                </div>
                <button type="button" onclick="closeMediaPickerModal()" style="background:none;border:none;font-size:20px;line-height:1;color:#64748b;cursor:pointer;padding:4px 8px;border-radius:6px">&times;</button>
            </div>

            <div style="padding:14px 24px;border-bottom:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:#f8fafc">
                <div style="display:flex;align-items:center;gap:8px;flex:1;max-width:320px">
                    <input type="text" id="media-picker-search" placeholder="Search by filename or caption..." oninput="filterMediaLibrary()" style="width:100%;height:38px;padding:0 12px;font-size:12.5px;border:1px solid #cbd5e1;border-radius:8px">
                </div>
                <div style="display:flex;align-items:center;gap:8px">
                    <select id="media-picker-filter" onchange="filterMediaLibrary()" style="height:38px;padding:0 10px;font-size:12.5px;border:1px solid #cbd5e1;border-radius:8px">
                        <option value="all">All Media Items</option>
                        <option value="gallery">Gallery Photos</option>
                        <option value="hero">Hero Images</option>
                        <option value="banner">Banners</option>
                        <option value="logo">Logos</option>
                        <option value="about">About Photos</option>
                    </select>
                    <button type="button" onclick="triggerModalUpload()" class="primary-button" style="height:38px;padding:0 14px;font-size:12.5px;border-radius:8px;display:inline-flex;align-items:center;gap:6px">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <span>Upload to Library</span>
                    </button>
                </div>
            </div>

            <div class="media-modal-body">
                <div id="media-picker-grid" class="media-picker-grid">
                    <div style="grid-column:1/-1;text-align:center;padding:40px 20px;color:#64748b;font-size:13px">Loading library assets...</div>
                </div>
            </div>

            <div style="padding:14px 24px;border-top:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;background:#f8fafc">
                <span id="media-picker-selection-info" style="font-size:12.5px;color:#64748b">No image selected</span>
                <div style="display:flex;gap:10px">
                    <button type="button" onclick="closeMediaPickerModal()" class="btn btn-secondary" style="height:38px;padding:0 16px;font-size:12.5px;border-radius:8px">Cancel</button>
                    <button type="button" id="media-picker-apply-btn" onclick="applySelectedMedia()" class="primary-button" style="height:38px;padding:0 18px;font-size:12.5px;border-radius:8px" disabled>Use Selected Image</button>
                </div>
            </div>
        </div>
    </div>
</div>
