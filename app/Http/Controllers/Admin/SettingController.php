<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SettingUpdateRequest;
use App\Models\Branch;
use App\Models\Setting;
use App\Models\TenantFeature;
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

        $availableFeatures = [
            'branches' => 'Branches',
            'customers' => 'Customers',
            'services' => 'Services',
            'staff' => 'Staff',
            'appointments' => 'Appointments',
            'online_booking' => 'Online Booking',
            'payments' => 'Payments',
            'reports' => 'Reports',
            'website' => 'Website',
            'notifications' => 'Notifications',
        ];

        return view('settings.index', compact('settings', 'branches', 'features', 'availableFeatures'));
    }

    public function update(SettingUpdateRequest $request): RedirectResponse
    {
        $this->authorize('updateSettings', Setting::class);

        $tenantId = auth()->user()->tenant_id;

        $data = $request->validated();

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $value]
            );
        }

        $this->logAudit('settings_updated', null, ['keys' => array_keys($data)]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Settings saved successfully.');
    }

    public function updateFeatures(Request $request): RedirectResponse
    {
        $this->authorize('updateSettings', Setting::class);

        $validated = $request->validate([
            'features' => ['required', 'array'],
            'features.*' => ['string', 'in:branches,customers,services,staff,appointments,online_booking,payments,reports,website,notifications'],
        ]);

        $tenantId = auth()->user()->tenant_id;
        $requestedFeatures = $validated['features'];

        TenantFeature::query()
            ->where('tenant_id', $tenantId)
            ->update(['enabled' => false]);

        foreach ($requestedFeatures as $feature) {
            TenantFeature::updateOrCreate(
                ['tenant_id' => $tenantId, 'feature' => $feature],
                ['enabled' => true]
            );
        }

        $this->logAudit('features_updated', null, ['features' => $requestedFeatures]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Features updated successfully.');
    }
}
