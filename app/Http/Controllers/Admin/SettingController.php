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

        return view('settings.index', compact('settings', 'branches', 'features', 'availableFeatures'));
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

        return redirect()
            ->route('settings.index')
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

        return redirect()
            ->route('settings.index')
            ->with('success', 'Features updated successfully.');
    }
}
