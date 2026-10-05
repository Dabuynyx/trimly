@extends('layouts.app')

@section('title', 'Features')
@section('heading', 'Settings')

@section('content')
<div class="form-page" style="max-width:1100px;margin:0 auto">
    @include('settings._nav')

    @if ($errors->any())
        <div class="error" style="margin-bottom:20px;border-radius:12px;padding:16px 20px">
            <ul style="margin:0;padding-left:18px">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="success-message" style="margin-bottom:20px;border-radius:12px;padding:16px 20px">{{ session('success') }}</div>
    @endif

    @php
        $isWorkspace = request()->is('workspace/*');
        $featuresUpdateAction = $isWorkspace ? url('/workspace/settings/features') : route('settings.features.update');
        $redirectUrl = $isWorkspace ? url('/workspace/settings/features') : route('settings.features.index');
        $catalogFeatures = \App\Services\FeatureCatalog::all();
    @endphp

    {{-- Workspace Features Toggles Form --}}
    <form method="POST" action="{{ $featuresUpdateAction }}" id="features-form">
        @csrf
        <input type="hidden" name="_redirect" value="{{ $redirectUrl }}">
        <input type="hidden" name="features_present" value="1">

        {{-- Sticky / Quick Action Bar --}}
        <div class="settings-floating-action-bar" style="position:sticky;top:16px;z-index:90;display:flex;align-items:center;justify-content:space-between;background:rgba(255,255,255,0.92);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border:1px solid #cbd5e1;border-radius:12px;padding:10px 18px;margin-bottom:20px;box-shadow:0 4px 16px rgba(15,23,42,0.08);flex-wrap:wrap;gap:10px">
            <div style="display:flex;align-items:center;gap:12px">
                <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:8px;background:#fdf4ff;color:#9333ea;font-size:14px">⚡</span>
                <div>
                    <strong style="font-size:13px;color:#0f172a">Workspace Features</strong>
                    <span style="font-size:12px;color:#64748b;margin-left:6px;display:none;font-weight:500" class="sm:inline">Enable or disable operational modules dynamically</span>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:10px">
                <button type="submit" form="features-form" class="primary-button" style="padding:8px 18px;font-size:13px;font-weight:600;border-radius:8px;display:inline-flex;align-items:center;gap:6px;box-shadow:0 1px 3px rgba(0,0,0,0.1)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    <span>Save Features</span>
                </button>
            </div>
        </div>

        <section class="settings-bento-card" id="features">
            <div class="settings-card-header">
                <h2>Features</h2>
                <p>Enable or disable features for your workspace. Toggling features updates your navigation and permissions dynamically.</p>
            </div>

            <div style="display:flex;flex-direction:column;gap:12px;margin-top:16px">
                @foreach ($availableFeatures as $key => $label)
                    @php
                        $isEnabled = old('features_present')
                            ? in_array($key, old('features', []), true)
                            : ($features->get($key)?->enabled ?? true);
                        $description = $catalogFeatures[$key]['description'] ?? ucfirst(str_replace('_', ' ', $key));
                    @endphp
                    <div class="feature-toggle-row">
                        <div>
                            <div style="font-size:14px;font-weight:650;color:#0f172a">{{ $label }}</div>
                            <div class="field-helper">{{ $description }}</div>
                        </div>

                        <label class="settings-ios-toggle">
                            <input
                                type="checkbox"
                                name="features[]"
                                value="{{ $key }}"
                                {{ $isEnabled ? 'checked' : '' }}
                            >
                            <span class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </span>
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="form-actions" style="margin-top:24px;padding-top:18px;border-top:1px solid #f1f3f7">
                <button type="submit" class="primary-button" style="padding:10px 24px;font-size:13px;font-weight:600;border-radius:10px;box-shadow:0 1px 2px 0 rgba(0,0,0,0.05)">Save Features</button>
            </div>
        </section>
    </form>
</div>
@endsection
