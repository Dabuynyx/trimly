<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantParam = $request->route('tenant');
        $tenantSlug = is_object($tenantParam) ? $tenantParam->slug : (string) $tenantParam;

        if (! Auth::check()) {
            return redirect()->route('customer.login', $tenantSlug);
        }

        $user = $request->user();

        if ($user->role !== 'customer') {
            // If staff/manager/root, they should not access customer portal as ordinary customer
            if (\App\Services\TenantDomainService::isCustomerDomain($request)) {
                abort(403, 'Workplace users cannot access the customer portal.');
            }
            if ($user->role === 'root') {
                return redirect()->route('platform.dashboard');
            }
            return redirect()->route('workspace.dashboard');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Your customer account is deactivated.');
        }

        // Validate tenant match
        $tenant = is_object($tenantParam) ? $tenantParam : Tenant::where('slug', $tenantSlug)->first();

        if (! $tenant || (int) $user->tenant_id !== (int) $tenant->id) {
            abort(403, 'Unauthorized account for this barbershop.');
        }

        if ($tenant->status !== 'active' || ! $tenant->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'This barbershop is currently unavailable.');
        }

        return $next($request);
    }
}
