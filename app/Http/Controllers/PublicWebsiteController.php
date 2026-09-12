<?php

namespace App\Http\Controllers;

use App\Models\BusinessHour;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\ReservedSlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicWebsiteController extends Controller
{
    public function show(Request $request, string $tenant): View|RedirectResponse
    {
        if (ReservedSlugService::isReserved($tenant)) {
            abort(404);
        }

        $tenantModel = Tenant::query()
            ->where(function ($q) use ($tenant) {
                $q->where('slug', $tenant)
                  ->orWhere('domain', $tenant);
            })
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();

        if (! $tenantModel) {
            abort(404);
        }

        if (! $tenantModel->hasFeature('website')) {
            if ($tenantModel->hasFeature('online_booking')) {
                return redirect()->route('booking.index', $tenantModel->slug);
            }

            abort(404);
        }

        $settings = WebsiteSetting::where('tenant_id', $tenantModel->id)->pluck('value', 'key');
        $branches = $tenantModel->branches()->where('is_active', true)->get();
        $services = Service::query()
            ->where('tenant_id', $tenantModel->id)
            ->where('status', 'active')
            ->with('branch')
            ->get();
        $staff = User::query()
            ->where('tenant_id', $tenantModel->id)
            ->where('is_active', true)
            ->whereIn('role', ['staff', 'manager'])
            ->get();
        $businessHours = BusinessHour::query()
            ->where('tenant_id', $tenantModel->id)
            ->orderBy('day_of_week')
            ->get();

        return view('website.show', [
            'tenant' => $tenantModel,
            'settings' => $settings,
            'branches' => $branches,
            'services' => $services,
            'staff' => $staff,
            'businessHours' => $businessHours,
            'hasBooking' => $tenantModel->hasFeature('online_booking'),
        ]);
    }
}
