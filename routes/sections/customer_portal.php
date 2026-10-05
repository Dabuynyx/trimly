<?php

use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\PublicBookingController;
use App\Services\ReservedSlugService;
use App\Services\TenantDomainService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Section: Customer Portal & Public Booking
|--------------------------------------------------------------------------
|
| This file manages everything the end customer or visitor sees:
| 1. Root redirect shortcuts for customer portal and booking.
| 2. Appointment Booking flow (service selection, staff, date/time, details).
| 3. Guest Self-Service (look up appointment by reference, reschedule, cancel).
| 4. Customer Portal (client login, registration, appointments history, profile).
|
*/

// Convenience shortcuts for visitors
Route::get('/booking', function (Request $request) {
    $tenant = TenantDomainService::resolveTenantFromHost($request);
    if ($tenant) {
        return redirect()->route('booking.index', $tenant->slug);
    }

    abort(404);
});

Route::get('/portal', function (Request $request) {
    $tenant = TenantDomainService::resolveTenantFromHost($request);
    if ($tenant) {
        return redirect()->route('customer.login', $tenant->slug);
    }

    abort(404);
});

Route::get('/portal/login', function (Request $request) {
    $tenant = TenantDomainService::resolveTenantFromHost($request);
    if ($tenant) {
        return redirect()->route('customer.login', $tenant->slug);
    }

    abort(404);
});

Route::get('/portal/register', function (Request $request) {
    $tenant = TenantDomainService::resolveTenantFromHost($request);
    if ($tenant) {
        return redirect()->route('customer.register', $tenant->slug);
    }

    abort(404);
});

Route::get('/portal/dashboard', function (Request $request) {
    $tenant = TenantDomainService::resolveTenantFromHost($request);
    if ($tenant) {
        return redirect()->route('customer.dashboard', $tenant->slug);
    }

    abort(404);
});

// --- Public Booking Engine ---
Route::prefix('booking/{tenant:slug}')->name('booking.')->group(function () {
    Route::get('/', [PublicBookingController::class, 'index'])->name('index');
    Route::post('/service', [PublicBookingController::class, 'storeService'])->name('select-service');
    Route::get('/staff', [PublicBookingController::class, 'selectStaff'])->name('select-staff');
    Route::post('/staff', [PublicBookingController::class, 'storeStaff'])->name('store-staff');
    Route::get('/datetime', [PublicBookingController::class, 'selectDateTime'])->name('datetime');
    Route::post('/datetime', [PublicBookingController::class, 'storeDateTime'])->name('store-datetime');
    Route::get('/details', [PublicBookingController::class, 'details'])->name('details');
    Route::post('/details', [PublicBookingController::class, 'storeDetails'])->name('store-details');
    Route::get('/confirmation/{appointment}', [PublicBookingController::class, 'confirmation'])->name('confirmation');

    // Guest Self-Service & Lookup
    Route::get('/lookup', [PublicBookingController::class, 'lookup'])->name('lookup');
    Route::post('/lookup', [PublicBookingController::class, 'findAppointment'])->name('lookup.find');
    Route::get('/manage/{reference}', [PublicBookingController::class, 'manage'])->name('manage');
    Route::post('/manage/{reference}/cancel', [PublicBookingController::class, 'cancelGuestAppointment'])->name('manage.cancel');
    Route::get('/manage/{reference}/reschedule', [PublicBookingController::class, 'showGuestReschedule'])->name('manage.reschedule');
    Route::post('/manage/{reference}/reschedule', [PublicBookingController::class, 'guestReschedule'])->name('manage.reschedule.submit');
    Route::get('/calendar/{reference}', [PublicBookingController::class, 'downloadCalendar'])->name('calendar');
    Route::post('/waitlist', [PublicBookingController::class, 'joinWaitlist'])->name('waitlist.join');
});

// --- Dedicated Customer Account Portal ---
Route::prefix('portal/{tenant:slug}')->name('customer.')->group(function () {
    Route::get('/login', [CustomerPortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerPortalController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::get('/register', [CustomerPortalController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomerPortalController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
    Route::post('/logout', [CustomerPortalController::class, 'logout'])->name('logout');

    // Customer Password Reset Routes
    Route::get('/forgot-password', [CustomerPortalController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [CustomerPortalController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password', [CustomerPortalController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [CustomerPortalController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');

    Route::middleware(['auth', 'customer.user'])->group(function () {
        Route::get('/', [CustomerPortalController::class, 'dashboard'])->name('home');
        Route::get('/dashboard', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/appointments/{reference}', [CustomerPortalController::class, 'showAppointment'])->name('appointments.show');
        Route::post('/appointments/{reference}/cancel', [CustomerPortalController::class, 'cancelAppointment'])->name('appointments.cancel');
        Route::get('/appointments/{reference}/reschedule', [CustomerPortalController::class, 'showReschedule'])->name('appointments.reschedule');
        Route::post('/appointments/{reference}/reschedule', [CustomerPortalController::class, 'reschedule'])->name('appointments.reschedule.submit');
        Route::post('/waitlist/{id}/cancel', [CustomerPortalController::class, 'cancelWaitlist'])->name('waitlist.cancel');
        Route::get('/profile', [CustomerPortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [CustomerPortalController::class, 'updateProfile'])->name('profile.update');
        Route::get('/profile/export', [CustomerPortalController::class, 'exportData'])->name('profile.export');
        Route::post('/profile/delete', [CustomerPortalController::class, 'deleteAccount'])->name('profile.delete');
    });
});
