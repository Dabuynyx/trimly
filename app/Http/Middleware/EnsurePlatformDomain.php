<?php

namespace App\Http\Middleware;

use App\Services\TenantDomainService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformDomain
{
    /**
     * Handle an incoming request.
     * Ensure that the route is accessed from a platform domain and NEVER from a customer custom domain.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (TenantDomainService::isCustomerDomain($request)) {
            abort(404);
        }

        return $next($request);
    }
}
