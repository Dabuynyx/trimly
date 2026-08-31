<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\WebsiteSettingUpdateRequest;
use App\Models\WebsiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteSettingController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAnyWebsiteSetting', WebsiteSetting::class);

        $tenantId = auth()->user()->tenant_id;

        $settings = WebsiteSetting::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->pluck('value', 'key');

        return view('settings.website', compact('settings'));
    }

    public function update(WebsiteSettingUpdateRequest $request): RedirectResponse
    {
        $this->authorize('updateWebsiteSetting', WebsiteSetting::class);

        $tenantId = auth()->user()->tenant_id;

        $data = $request->validated();

        foreach ($data as $key => $value) {
            WebsiteSetting::updateOrCreate(
                ['tenant_id' => $tenantId, 'key' => $key],
                ['value' => $value]
            );
        }

        return redirect()
            ->route('settings.website.index')
            ->with('success', 'Website settings saved successfully.');
    }
}
