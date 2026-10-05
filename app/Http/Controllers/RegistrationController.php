<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\RegistrationService;
use App\Services\TenantProvisioningService;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    use Auditable;

    public function create(Request $request): View|Response|RedirectResponse
    {
        $tenant = \App\Services\TenantDomainService::resolveTenantFromHost($request);
        if ($tenant) {
            return redirect()->route('customer.register', $tenant->slug);
        }

        if (! RegistrationService::isRegistrationAllowed()) {
            return response()->view('auth.registration-unavailable', [
                'message' => 'Public registration is currently unavailable. Please contact an administrator.',
            ], 403);
        }

        return view('auth.register');
    }

    public function store(Request $request, TenantProvisioningService $provisioner): RedirectResponse|Response
    {
        $tenant = \App\Services\TenantDomainService::resolveTenantFromHost($request);
        if ($tenant) {
            return redirect()->route('customer.register', $tenant->slug);
        }

        if (! RegistrationService::isRegistrationAllowed()) {
            return response()->view('auth.registration-unavailable', [
                'message' => 'Public registration is currently unavailable. Please contact an administrator.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'business_name' => ['required_without:workspace_name', 'nullable', 'string', 'max:255'],
            'workspace_name' => ['required_without:business_name', 'nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:tenants,slug', new \App\Rules\NotReservedSlug()],
        ]);

        $businessName = trim($validated['business_name'] ?? $validated['workspace_name']);

        if (! empty($validated['slug'])) {
            $slug = Str::slug($validated['slug']);
        } else {
            $baseSlug = Str::slug($businessName);
            if (empty($baseSlug)) {
                $baseSlug = 'workspace';
            }
            $slug = $baseSlug;
            $counter = 1;
            while (Tenant::withTrashed()->where('slug', $slug)->exists() || \App\Services\ReservedSlugService::isReserved($slug)) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }
        }

        $tenant = $provisioner->provision([
            'name' => $businessName,
            'slug' => $slug,
            'manager_name' => $validated['name'],
            'manager_email' => $validated['email'],
            'manager_password' => $validated['password'],
            'branch_name' => $businessName . ' - Main',
            'branch_address' => null,
            'branch_phone' => null,
            'timezone' => 'Asia/Amman',
            'brand_name' => $businessName,
            'primary_color' => '#5b4bff',
            'secondary_color' => '#4939e8',
        ]);

        $manager = $tenant->users()->where('role', 'manager')->firstOrFail();

        Auth::login($manager);
        $request->session()->regenerate();

        $manager->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->logAudit('public_registration_completed', $tenant, [
            'tenant_id' => $tenant->id,
            'manager_id' => $manager->id,
            'business_name' => $tenant->name,
            'email' => $manager->email,
        ], 'client_management');

        $redirectRoute = $request->is('workspace/*') ? 'workspace.dashboard' : 'dashboard';
        return redirect()->route($redirectRoute)->with('success', 'Welcome to Trimly! Your workspace is ready.');
    }
}
