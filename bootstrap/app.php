<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\CheckMaintenanceMode::class);

        $middleware->alias([
            'feature' => \App\Http\Middleware\FeatureEnabled::class,
            'platform.admin' => \App\Http\Middleware\EnsurePlatformAdmin::class,
            'tenant.user' => \App\Http\Middleware\EnsureTenantUser::class,
            'customer.user' => \App\Http\Middleware\EnsureCustomerUser::class,
            'guest' => \App\Http\Middleware\TrimlyRedirectIfAuthenticated::class,
            'platform.domain' => \App\Http\Middleware\EnsurePlatformDomain::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            $domainTenant = \App\Services\TenantDomainService::resolveTenantFromHost($request);
            if ($domainTenant) {
                return route('customer.login', $domainTenant->slug);
            }

            if ($request->is('portal/*')) {
                $segments = $request->segments();
                if (isset($segments[1])) {
                    return route('customer.login', $segments[1]);
                }
            }

            return route('workspace.login');
        });

        $middleware->prependToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Http\Middleware\EnsurePlatformDomain::class
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
