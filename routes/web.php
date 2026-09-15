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
use App\Http\Controllers\Platform\BackupController;
use App\Http\Controllers\Platform\ClientController;
use App\Http\Controllers\Platform\CredentialVaultController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\FeatureController;
use App\Http\Controllers\Platform\LiveStatusController;
use App\Http\Controllers\Platform\MaintenanceController;
use App\Http\Controllers\Platform\NotificationController as PlatformNotificationController;
use App\Http\Controllers\Platform\PlatformSettingsController;
use App\Http\Controllers\Platform\RootAccountController;
use App\Http\Controllers\Platform\SecurityCenterController;
use App\Http\Controllers\Platform\SystemHealthController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\PublicWebsiteController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function (\Illuminate\Http\Request $request) {
    $host = preg_replace('/:\d+$/', '', (string) ($request->server('HTTP_HOST') ?: $request->getHost()));
    if ($host && ! in_array($host, ['localhost', '127.0.0.1', 'trimly.test', 'trimly.app'], true)) {
        $tenant = \App\Models\Tenant::where('domain', $host)
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();
        if ($tenant) {
            return app(PublicWebsiteController::class)->show($request, $tenant->slug);
        }
    }

    return redirect()->route('login');
});

Route::get('/booking', function (\Illuminate\Http\Request $request) {
    $host = preg_replace('/:\d+$/', '', (string) ($request->server('HTTP_HOST') ?: $request->getHost()));
    if ($host && ! in_array($host, ['localhost', '127.0.0.1', 'trimly.test', 'trimly.app'], true)) {
        $tenant = \App\Models\Tenant::where('domain', $host)
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();
        if ($tenant) {
            return redirect()->route('booking.index', $tenant->slug);
        }
    }

    abort(404);
});

Route::get('/portal', function (\Illuminate\Http\Request $request) {
    $host = preg_replace('/:\d+$/', '', (string) ($request->server('HTTP_HOST') ?: $request->getHost()));
    if ($host && ! in_array($host, ['localhost', '127.0.0.1', 'trimly.test', 'trimly.app'], true)) {
        $tenant = \App\Models\Tenant::where('domain', $host)
            ->where('status', 'active')
            ->where('is_active', true)
            ->first();
        if ($tenant) {
            return redirect()->route('customer.login', $tenant->slug);
        }
    }

    abort(404);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/login/2fa', [AuthController::class, 'showTwoFactorChallenge'])->name('2fa.challenge');
    Route::post('/login/2fa', [AuthController::class, 'verifyTwoFactorChallenge'])->name('2fa.verify');
    Route::post('/login/2fa/cancel', [AuthController::class, 'cancelTwoFactorChallenge'])->name('2fa.cancel');

    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:10,1');
});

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

// Dedicated Customer Portal Routes
Route::prefix('portal/{tenant:slug}')->name('customer.')->group(function () {
    Route::get('/login', [CustomerPortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [CustomerPortalController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::get('/register', [CustomerPortalController::class, 'showRegister'])->name('register');
    Route::post('/register', [CustomerPortalController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
    Route::post('/logout', [CustomerPortalController::class, 'logout'])->name('logout');

    // Password Reset Routes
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

Route::prefix('trimly-root')->name('platform.')->middleware(['auth', 'platform.admin'])->group(function () {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
    Route::resource('clients', ClientController::class)->parameters(['clients' => 'tenant'])->except(['destroy']);
    Route::post('clients/{tenant}/activate', [ClientController::class, 'activate'])->name('clients.activate');
    Route::post('clients/{tenant}/deactivate', [ClientController::class, 'deactivate'])->name('clients.deactivate');
    Route::post('clients/{tenant}/suspend', [ClientController::class, 'suspend'])->name('clients.suspend');
    // ROOT Features
    Route::get('features', [FeatureController::class, 'index'])->name('features.index');
    Route::get('features/{feature}', [FeatureController::class, 'show'])->name('features.show');
    Route::post('features/{feature}/toggle-default', [FeatureController::class, 'toggleDefault'])->name('features.toggle-default');
    Route::post('features/{feature}/tenants/{tenant}/toggle', [FeatureController::class, 'toggleTenant'])->name('features.toggle-tenant');
    Route::put('features/{tenant}', [FeatureController::class, 'update'])->name('features.update');

    // Platform-wide Live Status
    Route::get('live-status', [LiveStatusController::class, 'index'])->name('live-status');
    Route::get('dashboard/live', [PlatformDashboardController::class, 'live'])->name('dashboard.live');

    // ROOT Maintenance
    Route::get('maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('maintenance/live', [MaintenanceController::class, 'live'])->name('maintenance.live');
    Route::post('maintenance/enable', [MaintenanceController::class, 'enable'])->name('maintenance.enable');
    Route::post('maintenance/disable', [MaintenanceController::class, 'disable'])->name('maintenance.disable');
    Route::post('maintenance/cancel', [MaintenanceController::class, 'cancel'])->name('maintenance.cancel');
    Route::post('maintenance/extend', [MaintenanceController::class, 'extend'])->name('maintenance.extend');
    Route::post('maintenance/scope', [MaintenanceController::class, 'toggleScope'])->name('maintenance.scope');

    // ROOT Notification Center
    Route::get('notifications', [PlatformNotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/live', [PlatformNotificationController::class, 'live'])->name('notifications.live');
    Route::post('notifications/{notification}/read', [PlatformNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [PlatformNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('notifications/{notification}/dismiss', [PlatformNotificationController::class, 'dismiss'])->name('notifications.dismiss');
    Route::post('notifications/dismiss-all', [PlatformNotificationController::class, 'dismissAll'])->name('notifications.dismiss-all');

    // System Settings
    Route::get('settings', [PlatformSettingsController::class, 'index'])->name('settings.index');
    Route::post('settings/appearance', [PlatformSettingsController::class, 'updateAppearance'])->name('settings.appearance');
    Route::post('settings/general', [PlatformSettingsController::class, 'updateSettings'])->name('settings.update');

    // Backward compatibility for legacy settings endpoints
    Route::post('features/appearance', [PlatformSettingsController::class, 'updateAppearance'])->name('features.appearance');
    Route::post('features/settings', [PlatformSettingsController::class, 'updateSettings'])->name('features.settings');
    Route::get('audit', [PlatformAuditLogController::class, 'index'])->name('audit.index');
    Route::get('audit/live', [PlatformAuditLogController::class, 'live'])->name('audit.live');
    Route::get('audit/{auditLog}', [PlatformAuditLogController::class, 'show'])->name('audit.show');
    Route::get('security', [SecurityCenterController::class, 'index'])->name('security.index');
    Route::get('security/live', [SecurityCenterController::class, 'live'])->name('security.live');
    Route::get('security/{auditLog}', [SecurityCenterController::class, 'show'])->name('security.show');
    Route::get('health', [SystemHealthController::class, 'index'])->name('health.index');
    Route::get('health/live', [SystemHealthController::class, 'live'])->name('health.live');
    Route::post('health/refresh', [SystemHealthController::class, 'refresh'])->name('health.refresh');
    Route::get('vault', [CredentialVaultController::class, 'index'])->name('vault.index');
    Route::get('vault/{user}', [CredentialVaultController::class, 'show'])->name('vault.show');
    Route::post('vault/{user}/reveal', [CredentialVaultController::class, 'reveal'])->name('vault.reveal');
    Route::post('vault/{user}/reset-password', [CredentialVaultController::class, 'resetPassword'])->name('vault.reset-password');
    Route::post('vault/{user}/freeze', [CredentialVaultController::class, 'freeze'])->name('vault.freeze');
    Route::post('vault/{user}/unfreeze', [CredentialVaultController::class, 'unfreeze'])->name('vault.unfreeze');
    Route::delete('vault/{user}', [CredentialVaultController::class, 'destroy'])->name('vault.destroy');

    // ROOT Backups & Recovery
    Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
    Route::get('backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
    Route::post('backups/{backup}/restore', [BackupController::class, 'restore'])->name('backups.restore');
    Route::delete('backups/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');
    Route::post('backups/settings', [BackupController::class, 'updateSettings'])->name('backups.settings');

    // ROOT Account & Security
    Route::get('account', [RootAccountController::class, 'index'])->name('account.index');
    Route::put('account/profile', [RootAccountController::class, 'updateProfile'])->name('account.profile');
    Route::post('account/avatar', [RootAccountController::class, 'uploadAvatar'])->name('account.avatar.upload');
    Route::delete('account/avatar', [RootAccountController::class, 'removeAvatar'])->name('account.avatar.remove');
    Route::put('account/email', [RootAccountController::class, 'updateEmail'])->name('account.email');
    Route::put('account/password', [RootAccountController::class, 'updatePassword'])->name('account.password');
    Route::post('account/2fa/setup', [RootAccountController::class, 'setupTwoFactor'])->name('account.2fa.setup');
    Route::post('account/2fa/cancel', [RootAccountController::class, 'cancelSetupTwoFactor'])->name('account.2fa.cancel');
    Route::post('account/2fa/enable', [RootAccountController::class, 'enableTwoFactor'])->name('account.2fa.enable');
    Route::post('account/2fa/disable', [RootAccountController::class, 'disableTwoFactor'])->name('account.2fa.disable');
    Route::post('account/2fa/recovery-codes', [RootAccountController::class, 'regenerateRecoveryCodes'])->name('account.2fa.recovery-codes');
    Route::post('account/2fa/recovery-codes/view', [RootAccountController::class, 'viewRecoveryCodes'])->name('account.2fa.recovery-codes.view');
    Route::post('account/sessions/{session}/revoke', [RootAccountController::class, 'revokeSession'])->name('account.sessions.revoke');
    Route::post('account/sessions/revoke-others', [RootAccountController::class, 'revokeOtherSessions'])->name('account.sessions.revoke-others');
});

Route::middleware('auth')->get('/maintenance-check', [LiveStatusController::class, 'check'])->name('maintenance.check');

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
        Route::post('/customers/{customer}/restore', [CustomerController::class, 'restore'])->name('customers.restore')->withTrashed();
    });

    Route::middleware('feature:services')->group(function () {
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::patch('/services/{service}/toggle', [ServiceController::class, 'toggle'])->name('services.toggle');
        Route::post('/services/{service}/restore', [ServiceController::class, 'restore'])->name('services.restore')->withTrashed();
    });

    Route::middleware('feature:appointments')->group(function () {
        Route::resource('appointments', AppointmentController::class)->except(['show']);
        Route::post('/appointments/{appointment}/restore', [AppointmentController::class, 'restore'])->name('appointments.restore')->withTrashed();
        Route::post('/appointments/{appointment}/archive', [AppointmentController::class, 'archive'])->name('appointments.archive');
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

    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/features', [SettingController::class, 'updateFeatures'])->name('settings.features.update');

    Route::get('/settings/business-hours', [BusinessHourController::class, 'index'])->name('settings.business-hours.index');
    Route::post('/settings/business-hours', [BusinessHourController::class, 'update'])->name('settings.business-hours.update');

    Route::get('/settings/website', [WebsiteSettingController::class, 'index'])->name('settings.website.index');
    Route::post('/settings/website', [WebsiteSettingController::class, 'update'])->name('settings.website.update');
});

// Public Tenant Website (Customer Interface)
Route::get('/shop/{tenant}', [PublicWebsiteController::class, 'show'])->name('tenant.website');
Route::get('/{tenant}', [PublicWebsiteController::class, 'show'])->where('tenant', '[a-zA-Z0-9\-_\.]+')->name('tenant.home');
