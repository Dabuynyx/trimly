<?php

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BusinessHourController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffAvailabilityController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\WebsiteSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Platform\AuditLogController as PlatformAuditLogController;
use App\Http\Controllers\Platform\ClientController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\FeatureController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::prefix('booking/{tenant:slug}')->name('booking.')->group(function () {
    Route::get('/', [App\Http\Controllers\PublicBookingController::class, 'index'])->name('index');
    Route::post('/service', [App\Http\Controllers\PublicBookingController::class, 'storeService'])->name('select-service');
    Route::get('/staff', [App\Http\Controllers\PublicBookingController::class, 'selectStaff'])->name('select-staff');
    Route::post('/staff', [App\Http\Controllers\PublicBookingController::class, 'storeStaff'])->name('store-staff');
    Route::get('/datetime', [App\Http\Controllers\PublicBookingController::class, 'selectDateTime'])->name('datetime');
    Route::post('/datetime', [App\Http\Controllers\PublicBookingController::class, 'storeDateTime'])->name('store-datetime');
    Route::get('/details', [App\Http\Controllers\PublicBookingController::class, 'details'])->name('details');
    Route::post('/details', [App\Http\Controllers\PublicBookingController::class, 'storeDetails'])->name('store-details');
    Route::get('/confirmation/{appointment}', [App\Http\Controllers\PublicBookingController::class, 'confirmation'])->name('confirmation');
});

Route::prefix('trimly-root')->name('platform.')->middleware(['auth', 'platform.admin'])->group(function () {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
    Route::resource('clients', ClientController::class)->parameters(['clients' => 'tenant']);
    Route::post('clients/{tenant}/activate', [ClientController::class, 'activate'])->name('clients.activate');
    Route::post('clients/{tenant}/deactivate', [ClientController::class, 'deactivate'])->name('clients.deactivate');
    Route::post('clients/{tenant}/suspend', [ClientController::class, 'suspend'])->name('clients.suspend');
    Route::get('features', [FeatureController::class, 'index'])->name('features.index');
    Route::put('features/{tenant}', [FeatureController::class, 'update'])->name('features.update');
    Route::get('audit', [PlatformAuditLogController::class, 'index'])->name('audit.index');
});

Route::middleware(['auth', 'tenant.user'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('feature:branches')->group(function () {
        Route::resource('branches', BranchController::class)->except(['show']);
        Route::patch('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->name('branches.toggle');
    });

    Route::middleware('feature:staff')->group(function () {
        Route::resource('staff', StaffController::class)->except(['show']);
        Route::patch('/staff/{staff}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
        Route::get('/staff/{staff}/availability', [StaffAvailabilityController::class, 'index'])->name('staff.availability.index');
        Route::post('/staff/{staff}/availability', [StaffAvailabilityController::class, 'store'])->name('staff.availability.store');
        Route::delete('/staff/{staff}/availability/{availability}', [StaffAvailabilityController::class, 'destroy'])->name('staff.availability.destroy');
    });

    Route::middleware('feature:customers')->group(function () {
        Route::resource('customers', CustomerController::class)->except(['show']);
    });

    Route::middleware('feature:services')->group(function () {
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::patch('/services/{service}/toggle', [ServiceController::class, 'toggle'])->name('services.toggle');
    });

    Route::middleware('feature:appointments')->group(function () {
        Route::resource('appointments', AppointmentController::class)->except(['show']);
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

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/features', [SettingController::class, 'updateFeatures'])->name('settings.features.update');

    Route::get('/settings/business-hours', [BusinessHourController::class, 'index'])->name('settings.business-hours.index');
    Route::post('/settings/business-hours', [BusinessHourController::class, 'update'])->name('settings.business-hours.update');

    Route::get('/settings/website', [WebsiteSettingController::class, 'index'])->name('settings.website.index');
    Route::post('/settings/website', [WebsiteSettingController::class, 'update'])->name('settings.website.update');
});
