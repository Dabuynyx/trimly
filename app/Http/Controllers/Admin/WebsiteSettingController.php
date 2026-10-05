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

        $media = \App\Models\TenantMedia::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('sort_order')
            ->latest()
            ->get();

        return view('settings.website', compact('settings', 'tenant', 'media'));
    }

    public function update(WebsiteSettingUpdateRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $this->authorize('updateWebsiteSetting', WebsiteSetting::class);

        $tenant = auth()->user()->tenant;
        $tenantId = $tenant->id;

        $data = $request->validated();

        // Enforce restriction: brand_name can strictly only be modified by root users
        if ($request->user()?->role !== 'root') {
            unset($data['brand_name']);
        } elseif (array_key_exists('brand_name', $data)) {
            // Also keep tenant settings brand_name in sync if updated by root
            $tenantSettings = $tenant->settings ?? [];
            $tenantSettings['brand_name'] = $data['brand_name'];
            $tenant->update(['settings' => $tenantSettings]);
        }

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

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Website settings saved successfully.',
            ]);
        }

        $redirectUrl = $request->input('_redirect')
            ?: (request()->is('workspace/*') ? url('/workspace/settings/website') : route('settings.website.index'));

        return redirect($redirectUrl)
            ->with('success', 'Website settings saved successfully.');
    }

    public function listMedia(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->authorize('viewAnyWebsiteSetting', WebsiteSetting::class);

        $tenantId = auth()->user()->tenant_id;
        $collection = $request->query('collection');
        $search = $request->query('q');

        $media = \App\Models\TenantMedia::query()
            ->where('tenant_id', $tenantId)
            ->when($collection && $collection !== 'all', fn ($q) => $q->where('collection', $collection))
            ->when($search, fn ($q) => $q->where(fn ($sub) => $sub->where('file_name', 'like', "%{$search}%")->orWhere('caption', 'like', "%{$search}%")->orWhere('alt_text', 'like', "%{$search}%")))
            ->orderBy('sort_order')
            ->latest()
            ->get()
            ->map(function ($item) {
                $placements = $item->getActivePlacements();
                return [
                    'id' => $item->id,
                    'file_name' => $item->file_name,
                    'filename' => $item->file_name,
                    'collection' => $item->collection,
                    'category' => $item->collection,
                    'url' => $item->url,
                    'file_size' => $item->human_size,
                    'human_size' => $item->human_size,
                    'caption' => $item->caption,
                    'alt_text' => $item->alt_text,
                    'created_at' => $item->created_at?->format('M d, Y'),
                    'placements' => $placements,
                    'active_placements' => $placements,
                ];
            });

        return response()->json([
            'success' => true,
            'media' => $media,
        ]);
    }

    public function uploadMedia(Request $request): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $this->authorize('updateWebsiteSetting', WebsiteSetting::class);

        $request->validate([
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg,gif,ico', 'max:5120'], // 5MB max
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp,svg,gif,ico', 'max:5120'],
            'collection' => ['nullable', 'string', 'in:logo,favicon,hero,banner,gallery,service,about,general'],
            'caption' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);

        $tenant = auth()->user()->tenant;
        $collection = $request->input('collection', 'gallery');

        // Handle multiple uploads if files[] or images[] provided
        $uploadedFiles = [];
        if ($request->hasFile('images')) {
            $uploadedFiles = $request->file('images');
        } elseif ($request->hasFile('image')) {
            $uploadedFiles = [$request->file('image')];
        }

        if (empty($uploadedFiles)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'No image file provided.'], 422);
            }
            return back()->withErrors(['image' => 'No image file provided.']);
        }

        $createdMediaList = [];
        $lastUrl = '';

        foreach ($uploadedFiles as $file) {
            $path = $file->store("tenants/{$tenant->id}/media", 'public');
            $media = \App\Models\TenantMedia::create([
                'tenant_id' => $tenant->id,
                'collection' => $collection,
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'caption' => $request->input('caption'),
                'alt_text' => $request->input('alt_text'),
            ]);

            $url = \Illuminate\Support\Facades\Storage::disk('public')->url($path);
            $lastUrl = $url;

            $createdMediaList[] = [
                'id' => $media->id,
                'file_name' => $media->file_name,
                'collection' => $media->collection,
                'url' => $url,
                'file_size' => $media->human_size,
                'caption' => $media->caption,
                'alt_text' => $media->alt_text,
                'created_at' => $media->created_at?->format('M d, Y'),
                'placements' => $media->getActivePlacements(),
            ];

            // Auto-sync settings if uploaded specifically for a singular placement
            if ($collection === 'logo') {
                WebsiteSetting::updateOrCreate(['tenant_id' => $tenant->id, 'key' => 'logo_url'], ['value' => $url]);
            } elseif ($collection === 'favicon') {
                WebsiteSetting::updateOrCreate(['tenant_id' => $tenant->id, 'key' => 'favicon_url'], ['value' => $url]);
            } elseif ($collection === 'hero') {
                WebsiteSetting::updateOrCreate(['tenant_id' => $tenant->id, 'key' => 'hero_image_url'], ['value' => $url]);
            } elseif ($collection === 'banner') {
                WebsiteSetting::updateOrCreate(['tenant_id' => $tenant->id, 'key' => 'banner_image_url'], ['value' => $url]);
            } elseif ($collection === 'about') {
                WebsiteSetting::updateOrCreate(['tenant_id' => $tenant->id, 'key' => 'about_image_url'], ['value' => $url]);
            }

            $this->logAudit('website_media_uploaded', $media, ['file_name' => $media->file_name, 'collection' => $collection], 'settings_and_configuration');
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'media' => count($createdMediaList) === 1 ? $createdMediaList[0] : $createdMediaList,
                'media_list' => $createdMediaList,
                'url' => $lastUrl,
                'message' => count($createdMediaList) > 1 ? count($createdMediaList) . ' images uploaded successfully.' : 'Image uploaded successfully.',
            ]);
        }

        $redirectUrl = request()->is('workspace/*') ? url('/workspace/settings/website') : route('settings.website.index');
        return redirect($redirectUrl)->with('success', 'Images uploaded successfully.');
    }

    public function updateMedia(Request $request, \App\Models\TenantMedia $media): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $this->authorize('updateWebsiteSetting', WebsiteSetting::class);

        $tenant = auth()->user()->tenant;
        if ((int) $media->tenant_id !== (int) $tenant->id) {
            abort(403, 'Unauthorized media action.');
        }

        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $media->update($data);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Media details updated successfully.',
                'media' => [
                    'id' => $media->id,
                    'file_name' => $media->file_name,
                    'caption' => $media->caption,
                    'alt_text' => $media->alt_text,
                    'sort_order' => $media->sort_order,
                ],
            ]);
        }

        return back()->with('success', 'Media details updated.');
    }

    public function deleteMedia(Request $request, \App\Models\TenantMedia $media): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $this->authorize('updateWebsiteSetting', WebsiteSetting::class);

        $tenant = auth()->user()->tenant;
        if ((int) $media->tenant_id !== (int) $tenant->id) {
            abort(403, 'Unauthorized media action.');
        }

        $mediaUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($media->file_path);

        // Check if file is still used anywhere
        $force = filter_var($request->input('force', false), FILTER_VALIDATE_BOOLEAN);
        $activePlacements = $media->getActivePlacements();
        $dedicatedPlacements = array_diff($activePlacements, ['Photo Gallery']);

        // If it is used in dedicated placements and force is not set, reject deletion with explanatory message
        if (!empty($dedicatedPlacements) && !$force) {
            $placementNames = implode(', ', $dedicatedPlacements);
            $msg = "This image is currently active in {$placementNames}. Please remove or replace it in those sections first, or confirm forced deletion.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'in_use' => true,
                    'placements' => array_values($dedicatedPlacements),
                    'message' => $msg,
                ], 422);
            }
            return back()->withErrors(['media' => $msg]);
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($media->file_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($media->file_path);
        }

        // Clean up any settings referencing this exact media URL
        WebsiteSetting::where('tenant_id', $tenant->id)
            ->whereIn('key', ['logo_url', 'favicon_url', 'hero_image_url', 'banner_image_url', 'about_image_url'])
            ->where('value', $mediaUrl)
            ->update(['value' => '']);

        $media->delete();

        $this->logAudit('website_media_deleted', null, ['id' => $media->id, 'collection' => $media->collection], 'settings_and_configuration');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Image removed from library successfully.',
            ]);
        }

        $redirectUrl = request()->is('workspace/*') ? url('/workspace/settings/website') : route('settings.website.index');
        return redirect($redirectUrl)->with('success', 'Image removed from library successfully.');
    }
}
