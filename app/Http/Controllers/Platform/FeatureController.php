<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\TenantFeature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FeatureController extends Controller
{
    public function index(Request $request): \Illuminate\View\View
    {
        $tenants = Tenant::query()->latest()->paginate(20);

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

        $tenantFeatures = [];
        foreach ($tenants as $tenant) {
            $tenantFeatures[$tenant->id] = TenantFeature::where('tenant_id', $tenant->id)
                ->get()
                ->keyBy('feature');
        }

        return view('platform.features.index', compact('tenants', 'availableFeatures', 'tenantFeatures'));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'features' => ['required', 'array'],
            'features.*' => ['string', 'in:branches,customers,services,staff,appointments,online_booking,payments,reports,website,notifications'],
        ]);

        TenantFeature::where('tenant_id', $tenant->id)
            ->update(['enabled' => false]);

        foreach ($validated['features'] as $feature) {
            TenantFeature::updateOrCreate(
                ['tenant_id' => $tenant->id, 'feature' => $feature],
                ['enabled' => true]
            );
        }

        return back()->with('success', 'Features updated successfully.');
    }
}
