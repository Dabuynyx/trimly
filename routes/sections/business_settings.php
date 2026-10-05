<?php

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BusinessHourController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\RecycleBinController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffAvailabilityController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\WebsiteSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RegistrationController;
use App\Services\TenantDomainService;
use App\Services\TenantProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Section: Business Operations & Workspace Management
|--------------------------------------------------------------------------
|
| This file manages daily business tools for barbershop managers and staff:
| 1. Staff authentication (login, logout, 2FA, manager registration).
| 2. Manager Dashboard.
| 3. Day-to-day operations: Appointments, Services, Staff & Availability, Customers, Branches, Payments, Reports.
| 4. Business Configuration: Opening hours, shop website branding/builder, feature switches, audit logs.
|
*/

// Canonical Workspace Routes
Route::prefix('workspace')->name('workspace.')->middleware('platform.domain')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
        Route::get('/login/2fa', [AuthController::class, 'showTwoFactorChallenge'])->name('2fa.challenge');
        Route::post('/login/2fa', [AuthController::class, 'verifyTwoFactorChallenge'])->name('2fa.verify');
        Route::post('/login/2fa/cancel', [AuthController::class, 'cancelTwoFactorChallenge'])->name('2fa.cancel');

        Route::get('/register', [RegistrationController::class, 'create'])->name('register');
        Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:10,1')->name('register.submit');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });

    Route::middleware(['auth', 'tenant.user'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Multi-branch management
        Route::middleware('feature:branches')->group(function () {
            Route::resource('branches', BranchController::class)->except(['show']);
            Route::patch('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');
            Route::post('/branches/{branch}/restore', [BranchController::class, 'restore'])->name('branches.restore')->withTrashed();
            Route::delete('/branches/{branch}/force', [BranchController::class, 'forceDestroy'])->name('branches.force-destroy')->withTrashed();
        });

        // Staff & Availability management
        Route::middleware('feature:staff')->group(function () {
            Route::resource('staff', StaffController::class)->except(['show']);
            Route::patch('/staff/{staff}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
            Route::get('/staff/{staff}/availability', [StaffAvailabilityController::class, 'index'])->name('staff.availability.index');
            Route::post('/staff/{staff}/availability', [StaffAvailabilityController::class, 'store'])->name('staff.availability.store');
            Route::delete('/staff/{staff}/availability/{availability}', [StaffAvailabilityController::class, 'destroy'])->name('staff.availability.destroy');
            Route::post('/staff/{staff}/restore', [StaffController::class, 'restore'])->name('staff.restore')->withTrashed();
            Route::delete('/staff/{staff}/force', [StaffController::class, 'forceDestroy'])->name('staff.force-destroy')->withTrashed();
        });

        // Client / Customer Database
        Route::middleware('feature:customers')->group(function () {
            Route::resource('customers', CustomerController::class)->except(['show']);
            Route::post('/customers/{customer}/restore', [CustomerController::class, 'restore'])->name('customers.restore')->withTrashed();
            Route::delete('/customers/{customer}/force', [CustomerController::class, 'forceDestroy'])->name('customers.force-destroy')->withTrashed();
        });

        // Catalog of Services offered
        Route::middleware('feature:services')->group(function () {
            Route::resource('services', ServiceController::class)->except(['show']);
            Route::patch('/services/{service}/toggle', [ServiceController::class, 'toggle'])->name('services.toggle');
            Route::post('/services/{service}/restore', [ServiceController::class, 'restore'])->name('services.restore')->withTrashed();
            Route::delete('/services/{service}/force', [ServiceController::class, 'forceDestroy'])->name('services.force-destroy')->withTrashed();
        });

        // Calendar Appointments & Bookings
        Route::middleware('feature:appointments')->group(function () {
            Route::resource('appointments', AppointmentController::class)->except(['show']);
            Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status.update');
            Route::post('/appointments/{appointment}/restore', [AppointmentController::class, 'restore'])->name('appointments.restore')->withTrashed();
            Route::post('/appointments/{appointment}/archive', [AppointmentController::class, 'archive'])->name('appointments.archive');
            Route::delete('/appointments/{appointment}/force', [AppointmentController::class, 'forceDestroy'])->name('appointments.force-destroy')->withTrashed();
        });

        // Payments & Billing
        Route::middleware('feature:payments')->group(function () {
            Route::resource('payments', PaymentController::class)->except(['show', 'edit', 'update']);
        });

        // Analytics & Business Reports
        Route::middleware('feature:reports')->group(function () {
            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        });

        // Business Activity & Audit Log
        Route::get('/audit', [AuditLogController::class, 'index'])
            ->middleware('can:viewAny,App\Models\AuditLog')
            ->name('audit.index');

        Route::get('/audit/{auditLog}', [AuditLogController::class, 'show'])
            ->middleware('can:view,auditLog')
            ->name('audit.show');

        // Central Recycle Bin
        Route::get('/recycle-bin', [RecycleBinController::class, 'index'])->name('recycle-bin.index');
        Route::post('/recycle-bin/{type}/{id}/restore', [RecycleBinController::class, 'restore'])->name('recycle-bin.restore');
        Route::delete('/recycle-bin/{type}/{id}/force', [RecycleBinController::class, 'forceDestroy'])->name('recycle-bin.force-destroy');
        Route::delete('/recycle-bin/empty', [RecycleBinController::class, 'emptyBin'])->name('recycle-bin.empty');

        // Business Settings (Features, Policies)
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::match(['POST', 'PUT'], '/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/settings/features', [SettingController::class, 'features'])->name('settings.features.index');
        Route::match(['POST', 'PUT'], '/settings/features', [SettingController::class, 'updateFeatures'])->name('settings.features.update');

        // Working Hours & Schedule Settings
        Route::get('/settings/business-hours', [BusinessHourController::class, 'index'])->name('settings.business-hours.index');
        Route::match(['POST', 'PUT'], '/settings/business-hours', [BusinessHourController::class, 'update'])->name('settings.business-hours.update');

        // Website Builder & Branding Customization
        Route::get('/settings/website', [WebsiteSettingController::class, 'index'])->name('settings.website.index');
        Route::match(['POST', 'PUT'], '/settings/website', [WebsiteSettingController::class, 'update'])->name('settings.website.update');
        Route::get('/settings/website/media', [WebsiteSettingController::class, 'listMedia'])->name('settings.website.media.list');
        Route::post('/settings/website/media', [WebsiteSettingController::class, 'uploadMedia'])->name('settings.website.media.upload');
        Route::put('/settings/website/media/{media}', [WebsiteSettingController::class, 'updateMedia'])->name('settings.website.media.update');
        Route::delete('/settings/website/media/{media}', [WebsiteSettingController::class, 'deleteMedia'])->name('settings.website.media.delete');
    });
});

// Legacy register routing
Route::middleware('guest')->group(function () {
    Route::get('/register', function (Request $request) {
        $tenant = TenantDomainService::resolveTenantFromHost($request);
        if ($tenant) {
            return redirect()->route('customer.register', $tenant->slug);
        }

        $host = TenantDomainService::normalizeHost($request);
        if (! TenantDomainService::isPlatformHost($host)) {
            abort(404);
        }

        return app(RegistrationController::class)->create($request);
    })->name('register');

    Route::post('/register', function (Request $request) {
        $tenant = TenantDomainService::resolveTenantFromHost($request);
        if ($tenant) {
            return redirect()->route('customer.register', $tenant->slug);
        }

        $host = TenantDomainService::normalizeHost($request);
        if (! TenantDomainService::isPlatformHost($host)) {
            abort(404);
        }

        return app(RegistrationController::class)->store($request, app(TenantProvisioningService::class));
    })->middleware('throttle:10,1')->name('register.submit');
});

// Top-level authenticated logout
Route::middleware(['platform.domain', 'auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// Direct alias routes for workspace dashboard and modules
Route::middleware(['platform.domain', 'auth', 'tenant.user'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('feature:branches')->group(function () {
        Route::resource('branches', BranchController::class)->except(['show']);
        Route::patch('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');
        Route::post('/branches/{branch}/restore', [BranchController::class, 'restore'])->name('branches.restore')->withTrashed();
        Route::delete('/branches/{branch}/force', [BranchController::class, 'forceDestroy'])->name('branches.force-destroy')->withTrashed();
    });

    Route::middleware('feature:staff')->group(function () {
        Route::resource('staff', StaffController::class)->except(['show']);
        Route::patch('/staff/{staff}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
        Route::get('/staff/{staff}/availability', [StaffAvailabilityController::class, 'index'])->name('staff.availability.index');
        Route::post('/staff/{staff}/availability', [StaffAvailabilityController::class, 'store'])->name('staff.availability.store');
        Route::delete('/staff/{staff}/availability/{availability}', [StaffAvailabilityController::class, 'destroy'])->name('staff.availability.destroy');
        Route::post('/staff/{staff}/restore', [StaffController::class, 'restore'])->name('staff.restore')->withTrashed();
        Route::delete('/staff/{staff}/force', [StaffController::class, 'forceDestroy'])->name('staff.force-destroy')->withTrashed();
    });

    Route::middleware('feature:customers')->group(function () {
        Route::resource('customers', CustomerController::class)->except(['show']);
        Route::post('/customers/{customer}/restore', [CustomerController::class, 'restore'])->name('customers.restore')->withTrashed();
        Route::delete('/customers/{customer}/force', [CustomerController::class, 'forceDestroy'])->name('customers.force-destroy')->withTrashed();
    });

    Route::middleware('feature:services')->group(function () {
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::patch('/services/{service}/toggle', [ServiceController::class, 'toggle'])->name('services.toggle');
        Route::post('/services/{service}/restore', [ServiceController::class, 'restore'])->name('services.restore')->withTrashed();
        Route::delete('/services/{service}/force', [ServiceController::class, 'forceDestroy'])->name('services.force-destroy')->withTrashed();
    });

    Route::middleware('feature:appointments')->group(function () {
        Route::resource('appointments', AppointmentController::class)->except(['show']);
        Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status.update');
        Route::post('/appointments/{appointment}/restore', [AppointmentController::class, 'restore'])->name('appointments.restore')->withTrashed();
        Route::post('/appointments/{appointment}/archive', [AppointmentController::class, 'archive'])->name('appointments.archive');
        Route::delete('/appointments/{appointment}/force', [AppointmentController::class, 'forceDestroy'])->name('appointments.force-destroy')->withTrashed();
    });

    Route::middleware('feature:payments')->group(function () {
        Route::resource('payments', PaymentController::class)->except(['show', 'edit', 'update']);
    });

    Route::middleware('feature:reports')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::get('/audit', [AuditLogController::class, 'index'])
        ->middleware('can:viewAny,App\Models\AuditLog')
        ->name('audit.index');

    Route::get('/audit/{auditLog}', [AuditLogController::class, 'show'])
        ->middleware('can:view,auditLog')
        ->name('audit.show');

    Route::get('/recycle-bin', [RecycleBinController::class, 'index'])->name('recycle-bin.index');
    Route::post('/recycle-bin/{type}/{id}/restore', [RecycleBinController::class, 'restore'])->name('recycle-bin.restore');
    Route::delete('/recycle-bin/{type}/{id}/force', [RecycleBinController::class, 'forceDestroy'])->name('recycle-bin.force-destroy');
    Route::delete('/recycle-bin/empty', [RecycleBinController::class, 'emptyBin'])->name('recycle-bin.empty');

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::match(['POST', 'PUT'], '/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/settings/features', [SettingController::class, 'features'])->name('settings.features.index');
    Route::match(['POST', 'PUT'], '/settings/features', [SettingController::class, 'updateFeatures'])->name('settings.features.update');

    Route::get('/settings/business-hours', [BusinessHourController::class, 'index'])->name('settings.business-hours.index');
    Route::match(['POST', 'PUT'], '/settings/business-hours', [BusinessHourController::class, 'update'])->name('settings.business-hours.update');

    Route::get('/settings/website', [WebsiteSettingController::class, 'index'])->name('settings.website.index');
    Route::match(['POST', 'PUT'], '/settings/website', [WebsiteSettingController::class, 'update'])->name('settings.website.update');
    Route::get('/settings/website/media', [WebsiteSettingController::class, 'listMedia'])->name('settings.website.media.list');
    Route::post('/settings/website/media', [WebsiteSettingController::class, 'uploadMedia'])->name('settings.website.media.upload');
    Route::put('/settings/website/media/{media}', [WebsiteSettingController::class, 'updateMedia'])->name('settings.website.media.update');
    Route::delete('/settings/website/media/{media}', [WebsiteSettingController::class, 'deleteMedia'])->name('settings.website.media.delete');
});
