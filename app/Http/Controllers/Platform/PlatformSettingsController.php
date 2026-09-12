<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\MaintenanceModeService;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlatformSettingsController extends Controller
{
    use Auditable;

    public function index(MaintenanceModeService $maintenanceService): View
    {
        return view('platform.settings.index', [
            'primaryColor' => root_setting('appearance_primary_color', '#5b4bff'),
            'secondaryColor' => root_setting('appearance_secondary_color', '#4939e8'),
            'allowRegistration' => filter_var(root_setting('general_allow_registration', true), FILTER_VALIDATE_BOOLEAN),
            'maintenanceMode' => $maintenanceService->isActive(),
            'isScheduled' => $maintenanceService->isScheduled(),
            'scheduledDetails' => $maintenanceService->getScheduledDetails(),
        ]);
    }

    public function updateAppearance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'primary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        set_root_setting('appearance_primary_color', $validated['primary_color']);
        set_root_setting('appearance_secondary_color', $validated['secondary_color']);

        $this->logAudit('root_appearance_updated', null, [
            'primary_color' => $validated['primary_color'],
            'secondary_color' => $validated['secondary_color'],
        ], 'platform_administration');

        return back()->with('success', 'Appearance settings updated successfully.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $allowRegistration = $request->boolean('allow_registration');

        set_root_setting('general_allow_registration', $allowRegistration);

        $this->logAudit('root_settings_updated', null, [
            'allow_registration' => $allowRegistration,
        ], 'platform_administration');

        return back()->with('success', 'Platform settings updated successfully.');
    }
}
