<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\WebsiteSetting;
use App\Rules\NotReservedSlug;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DomainController extends Controller
{
    use Auditable;

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'active');
        $query = Tenant::query();

        if ($tab === 'archived') {
            $query->onlyTrashed();
        } else {
            // Active tab includes all non-deleted workspaces
            $query->withoutTrashed();
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%")
                    ->orWhereHas('websiteSettings', function ($wq) use ($search) {
                        $wq->where('key', 'brand_name')->where('value', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if (in_array($status, ['active', 'inactive', 'suspended'], true)) {
                $query->where('status', $status);
            }
        }

        if ($request->filled('filter')) {
            $filter = $request->filter;
            if ($filter === 'custom') {
                $query->whereNotNull('domain')->where('domain', '!=', '');
            } elseif ($filter === 'subdomain') {
                $query->where(function ($q) {
                    $q->whereNull('domain')->orWhere('domain', '');
                });
            }
        }

        $tenants = $query->with('websiteSettings')->latest()->paginate(20)->withQueryString();

        $stats = [
            'total' => Tenant::count(),
            'active' => Tenant::where('status', 'active')->count(),
            'inactive' => Tenant::where('status', 'inactive')->count(),
            'suspended' => Tenant::where('status', 'suspended')->count(),
            'archived' => Tenant::onlyTrashed()->count(),
            'custom_domains' => Tenant::whereNotNull('domain')->where('domain', '!=', '')->count(),
            'default_subdomains' => Tenant::where(function ($q) {
                $q->whereNull('domain')->orWhere('domain', '');
            })->count(),
        ];

        return view('platform.domains.index', compact('tenants', 'stats', 'tab'));
    }

    public function edit(Tenant $tenant): View
    {
        $brandName = WebsiteSetting::where('tenant_id', $tenant->id)
            ->where('key', 'brand_name')
            ->value('value') ?? ($tenant->settings['brand_name'] ?? $tenant->name);

        return view('platform.domains.edit', compact('tenant', 'brandName'));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'brand_name' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', 'required', 'string', 'in:active,inactive,suspended'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tenants', 'slug')->ignore($tenant->id),
                new NotReservedSlug(),
            ],
            'domain' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('tenants', 'domain')->ignore($tenant->id),
                'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9][a-z0-9-]{0,61}[a-z0-9]$/i',
            ],
        ]);

        $normalizedDomain = ! empty($validated['domain'])
            ? strtolower(trim(preg_replace('#^https?://#i', '', $validated['domain'])))
            : null;

        // Update tenant
        $tenantSettings = $tenant->settings ?? [];
        $tenantSettings['brand_name'] = $validated['brand_name'];

        $updateData = [
            'slug' => $validated['slug'],
            'domain' => $normalizedDomain,
            'settings' => $tenantSettings,
        ];

        if (! empty($validated['name'])) {
            $updateData['name'] = $validated['name'];
        }

        if (! empty($validated['status'])) {
            $updateData['status'] = $validated['status'];
        }

        $tenant->update($updateData);

        // Sync WebsiteSetting brand_name
        WebsiteSetting::updateOrCreate(
            ['tenant_id' => $tenant->id, 'key' => 'brand_name'],
            ['value' => $validated['brand_name']]
        );

        $this->logAudit(
            'platform_domain_and_brand_updated',
            $tenant,
            [
                'brand_name' => $validated['brand_name'],
                'slug' => $validated['slug'],
                'domain' => $normalizedDomain,
                'status' => $tenant->status,
            ],
            'settings_and_configuration'
        );

        return redirect()->route('platform.domains.index')
            ->with('success', "Domain, brand, and status settings updated for '{$tenant->name}'.");
    }

    public function activate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'active']);
        $this->logAudit('platform_tenant_activated', $tenant, ['status' => 'active']);

        return back()->with('success', "Workspace '{$tenant->name}' has been activated.");
    }

    public function deactivate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'inactive']);
        $this->logAudit('platform_tenant_deactivated', $tenant, ['status' => 'inactive']);

        return back()->with('success', "Workspace '{$tenant->name}' has been deactivated.");
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'suspended']);
        $this->logAudit('platform_tenant_suspended', $tenant, ['status' => 'suspended']);

        return back()->with('success', "Workspace '{$tenant->name}' has been suspended.");
    }

    public function archive(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'inactive']);
        $tenant->delete();

        $this->logAudit('platform_tenant_archived', $tenant, ['name' => $tenant->name]);

        return redirect()->route('platform.domains.index', ['tab' => 'archived'])
            ->with('success', "Workspace '{$tenant->name}' has been archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $tenant = Tenant::onlyTrashed()->findOrFail($id);
        $tenant->restore();
        $tenant->update(['status' => 'active']);

        $this->logAudit('platform_tenant_restored', $tenant, ['name' => $tenant->name]);

        return redirect()->route('platform.domains.index')
            ->with('success', "Workspace '{$tenant->name}' has been restored to active status.");
    }

    public function forceDestroy(int $id): RedirectResponse
    {
        $tenant = Tenant::withTrashed()->findOrFail($id);
        $name = $tenant->name;

        // Clean up associated resources
        $tenant->websiteSettings()->delete();
        $tenant->media()->delete();
        $tenant->branches()->delete();
        $tenant->users()->delete();
        $tenant->forceDelete();

        $this->logAudit('platform_tenant_force_deleted', null, ['id' => $id, 'name' => $name]);

        return redirect()->route('platform.domains.index')
            ->with('success', "Workspace '{$name}' permanently deleted.");
    }
}
