<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\WebsiteSettingUpdateRequest;
use App\Models\WebsiteSetting;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteSettingController extends Controller
{
    use Auditable;

    public function index(): View
    {
        $this->authorize('viewAnyWebsiteSetting', WebsiteSetting::class);

        $tenant = auth()->user()->tenant;
        $tenantId = $tenant->id;

        $settings = WebsiteSetting::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->pluck('value', 'key');

        return view('settings.website', compact('settings', 'tenant'));
    }

    public function update(WebsiteSettingUpdateRequest $request): RedirectResponse
    {
        $this->authorize('updateWebsiteSetting', WebsiteSetting::class);

        $tenant = auth()->user()->tenant;
        $tenantId = $tenant->id;

        $data = $request->validated();

        if (array_key_exists('custom_domain', $data)) {
            $customDomain = $data['custom_domain'] ?: null;
            $tenant->update(['domain' => $customDomain]);
            unset($data['custom_domain']);
        }

        foreach ($data as $key => $value) {
            WebsiteSetting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $value]
            );
        }

        $this->logAudit('website_settings_updated', null, ['keys' => array_keys($data)], 'settings_and_configuration');

        return redirect()
            ->route('settings.website.index')
            ->with('success', 'Website settings saved successfully.');
    }
}
