<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== 'root' || $user->tenant_id !== null || ! $user->is_active) {
            abort(403, 'You do not have access to the Trimly Root area.');
        }

        return $next($request);
    }
}
