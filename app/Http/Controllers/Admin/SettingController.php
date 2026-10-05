<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingUpdateRequest;
use App\Models\Branch;
use App\Models\Setting;
use App\Models\TenantFeature;
use App\Services\FeatureCatalog;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    use Auditable;

    public function index(): View
    {
        $this->authorize('viewSettings', Setting::class);

        $tenantId = auth()->user()->tenant_id;

        $settings = Setting::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->pluck('value', 'key');

        $branches = Branch::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $features = TenantFeature::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->keyBy('feature');

        $availableFeatures = FeatureCatalog::names();

        // Business Hours Data
        $selectedBranchId = request('branch_id', $branches->first()?->id);
        $hours = \App\Models\BusinessHour::query()
            ->where('tenant_id', $tenantId)
            ->when($selectedBranchId, fn ($q, $branchId) => $q->where('branch_id', $branchId))
            ->orderByRaw("
                CASE day_of_week
                    WHEN 'monday' THEN 1
                    WHEN 'tuesday' THEN 2
                    WHEN 'wednesday' THEN 3
                    WHEN 'thursday' THEN 4
                    WHEN 'friday' THEN 5
                    WHEN 'saturday' THEN 6
                    WHEN 'sunday' THEN 7
                END
            ")
            ->get()
            ->keyBy('day_of_week');

        $days = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday',
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday',
        ];

        // Website & Branding Data
        $tenant = auth()->user()->tenant;
        $websiteSettings = \App\Models\WebsiteSetting::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->pluck('value', 'key');

        $media = \App\Models\TenantMedia::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('sort_order')
            ->latest()
            ->get();

        return view('settings.index', compact(
            'settings',
            'branches',
            'features',
            'availableFeatures',
            'selectedBranchId',
            'hours',
            'days',
            'tenant',
            'websiteSettings',
            'media'
        ));
    }

    public function features(): View
    {
        $this->authorize('viewSettings', Setting::class);

        $tenantId = auth()->user()->tenant_id;

        $features = TenantFeature::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->keyBy('feature');

        $availableFeatures = FeatureCatalog::names();

        return view('settings.features', compact('features', 'availableFeatures'));
    }

    public function update(SettingUpdateRequest $request): RedirectResponse
    {
        $this->authorize('updateSettings', Setting::class);

        $tenantId = auth()->user()->tenant_id;

        $oldSettings = Setting::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->pluck('value', 'key')
            ->toArray();

        $data = $request->validated();

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $value]
            );
        }

        $this->logAudit('settings_updated', null, [
            'keys' => array_keys($data),
            'before' => $oldSettings,
            'after' => $data,
        ]);

        $redirectUrl = $request->input('_redirect')
            ?: (request()->is('workspace/*') ? url('/workspace/settings') : route('settings.index'));

        return redirect($redirectUrl)
            ->with('success', 'Settings saved successfully.');
    }

    public function updateFeatures(Request $request): RedirectResponse
    {
        $this->authorize('updateSettings', Setting::class);

        $validated = $request->validate([
            'features' => ['nullable', 'array'],
            'features.*' => ['string', FeatureCatalog::validationRule()],
        ]);

        $tenantId = auth()->user()->tenant_id;
        $selectedFeatures = array_unique($validated['features'] ?? []);

        foreach (FeatureCatalog::keys() as $feature) {
            TenantFeature::updateOrCreate(
                ['tenant_id' => $tenantId, 'feature' => $feature],
                ['enabled' => in_array($feature, $selectedFeatures, true)]
            );
        }

        $this->logAudit('features_updated', null, ['features' => $selectedFeatures]);

        $redirectUrl = $request->input('_redirect');
        if (! $redirectUrl) {
            if (request()->is('workspace/*')) {
                $redirectUrl = url('/workspace/settings/features');
            } else {
                $redirectUrl = route('settings.index');
            }
        }

        return redirect($redirectUrl)
            ->with('success', 'Features updated successfully.');
    }
}
