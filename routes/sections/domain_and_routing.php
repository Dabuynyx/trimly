<?php

use App\Http\Controllers\PublicWebsiteController;
use App\Services\ReservedSlugService;
use App\Services\TenantDomainService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Section: Domain Routing & Public Websites
|--------------------------------------------------------------------------
|
| This file handles:
| 1. Root domain / custom subdomain routing resolution.
| 2. Public business storefront / website pages (/shop/{tenant} and /{tenant}).
| 3. Customer reviews and ratings on the storefront.
|
*/

// Root domain resolver: Detects if visitor is accessing a custom tenant domain or the main platform
Route::get('/', function (Request $request) {
    $tenant = TenantDomainService::resolveTenantFromHost($request);
    if ($tenant) {
        return app(PublicWebsiteController::class)->show($request, $tenant->slug);
    }

    $host = TenantDomainService::normalizeHost($request);
    if (! TenantDomainService::isPlatformHost($host)) {
        abort(404);
    }

    return redirect()->route('workspace.login');
});

// Shortcut redirect to tenant website
Route::get('/shop', function (Request $request) {
    $tenant = TenantDomainService::resolveTenantFromHost($request);
    if ($tenant) {
        return redirect()->route('tenant.website', $tenant->slug);
    }

    abort(404);
});

// Public Tenant Website (Storefront view and customer reviews)
Route::get('/shop/{tenant}', [PublicWebsiteController::class, 'show'])->name('tenant.website');
Route::post('/shop/{tenant}/reviews', [PublicWebsiteController::class, 'storeReview'])->name('tenant.reviews.store');
Route::put('/shop/{tenant}/reviews/{review}', [PublicWebsiteController::class, 'updateReview'])->name('tenant.reviews.update');
Route::delete('/shop/{tenant}/reviews/{review}', [PublicWebsiteController::class, 'destroyReview'])->name('tenant.reviews.destroy');

Route::get('/t/{tenant}', function (string $tenant) {
    return redirect()->route('tenant.home', $tenant);
});

Route::post('/{tenant}/reviews', [PublicWebsiteController::class, 'storeReview'])->where('tenant', ReservedSlugService::routeConstraint());
Route::put('/{tenant}/reviews/{review}', [PublicWebsiteController::class, 'updateReview'])->where('tenant', ReservedSlugService::routeConstraint());
Route::delete('/{tenant}/reviews/{review}', [PublicWebsiteController::class, 'destroyReview'])->where('tenant', ReservedSlugService::routeConstraint());
Route::get('/{tenant}', [PublicWebsiteController::class, 'show'])->where('tenant', ReservedSlugService::routeConstraint())->name('tenant.home');
