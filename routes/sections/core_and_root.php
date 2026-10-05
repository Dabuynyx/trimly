<?php

use App\Http\Controllers\Platform\AuditLogController as PlatformAuditLogController;
use App\Http\Controllers\Platform\BackupController;
use App\Http\Controllers\Platform\ClientController;
use App\Http\Controllers\Platform\CredentialVaultController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\DomainController;
use App\Http\Controllers\Platform\FeatureController;
use App\Http\Controllers\Platform\LiveStatusController;
use App\Http\Controllers\Platform\MaintenanceController;
use App\Http\Controllers\Platform\NotificationController as PlatformNotificationController;
use App\Http\Controllers\Platform\PlatformSettingsController;
use App\Http\Controllers\Platform\RootAccountController;
use App\Http\Controllers\Platform\SecurityCenterController;
use App\Http\Controllers\Platform\SystemHealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Section: Platform Core & Root Admin Controls
|--------------------------------------------------------------------------
|
| This file manages high-level system controls for Super Administrators:
| 1. System-wide maintenance mode & live status polling.
| 2. Tenant client provisioning & account suspensions.
| 3. Domain mappings & SSL/subdomain configurations.
| 4. Global feature flag catalog & per-tenant toggles.
| 5. Security Center, Credential Vault, and Audit logs.
| 6. Database Backups, Restores, & System Health monitoring.
| 7. Super-Admin account profiles, 2FA security, and session management.
|
*/

// Platform Maintenance Polling Endpoint
Route::middleware('auth')->get('/maintenance-check', [LiveStatusController::class, 'check'])->name('maintenance.check');

// Super Admin / Platform Root Controls
Route::prefix('trimly-root')->name('platform.')->middleware(['platform.domain', 'auth', 'platform.admin'])->group(function () {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');

    // Tenant / Client Management
    Route::resource('clients', ClientController::class)->parameters(['clients' => 'tenant']);
    Route::post('clients/{tenant}/activate', [ClientController::class, 'activate'])->name('clients.activate');
    Route::post('clients/{tenant}/deactivate', [ClientController::class, 'deactivate'])->name('clients.deactivate');
    Route::post('clients/{tenant}/suspend', [ClientController::class, 'suspend'])->name('clients.suspend');
    Route::post('clients/{tenant}/archive', [ClientController::class, 'archive'])->name('clients.archive');
    Route::post('clients/{id}/restore', [ClientController::class, 'restore'])->name('clients.restore');

    // Domains & Brand Names Mapping
    Route::get('domains', [DomainController::class, 'index'])->name('domains.index');
    Route::get('domains/{tenant}/edit', [DomainController::class, 'edit'])->name('domains.edit');
    Route::put('domains/{tenant}', [DomainController::class, 'update'])->name('domains.update');
    Route::post('domains/{tenant}/activate', [DomainController::class, 'activate'])->name('domains.activate');
    Route::post('domains/{tenant}/deactivate', [DomainController::class, 'deactivate'])->name('domains.deactivate');
    Route::post('domains/{tenant}/suspend', [DomainController::class, 'suspend'])->name('domains.suspend');
    Route::post('domains/{tenant}/archive', [DomainController::class, 'archive'])->name('domains.archive');
    Route::post('domains/{id}/restore', [DomainController::class, 'restore'])->name('domains.restore');
    Route::delete('domains/{id}/force', [DomainController::class, 'forceDestroy'])->name('domains.force-destroy');

    // Feature Flags & Module Toggles
    Route::get('features', [FeatureController::class, 'index'])->name('features.index');
    Route::get('features/{feature}', [FeatureController::class, 'show'])->name('features.show');
    Route::post('features/{feature}/toggle-default', [FeatureController::class, 'toggleDefault'])->name('features.toggle-default');
    Route::post('features/{feature}/tenants/{tenant}/toggle', [FeatureController::class, 'toggleTenant'])->name('features.toggle-tenant');
    Route::put('features/{tenant}', [FeatureController::class, 'update'])->name('features.update');

    // Platform Live Status
    Route::get('live-status', [LiveStatusController::class, 'index'])->name('live-status');
    Route::get('dashboard/live', [PlatformDashboardController::class, 'live'])->name('dashboard.live');

    // System Maintenance Control
    Route::get('maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('maintenance/live', [MaintenanceController::class, 'live'])->name('maintenance.live');
    Route::post('maintenance/enable', [MaintenanceController::class, 'enable'])->name('maintenance.enable');
    Route::post('maintenance/disable', [MaintenanceController::class, 'disable'])->name('maintenance.disable');
    Route::post('maintenance/cancel', [MaintenanceController::class, 'cancel'])->name('maintenance.cancel');
    Route::post('maintenance/extend', [MaintenanceController::class, 'extend'])->name('maintenance.extend');
    Route::post('maintenance/scope', [MaintenanceController::class, 'toggleScope'])->name('maintenance.scope');

    // Alert & Notification Center
    Route::get('notifications', [PlatformNotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/live', [PlatformNotificationController::class, 'live'])->name('notifications.live');
    Route::post('notifications/{notification}/read', [PlatformNotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [PlatformNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('notifications/{notification}/dismiss', [PlatformNotificationController::class, 'dismiss'])->name('notifications.dismiss');
    Route::post('notifications/dismiss-all', [PlatformNotificationController::class, 'dismissAll'])->name('notifications.dismiss-all');

    // System Settings & Branding
    Route::get('settings', [PlatformSettingsController::class, 'index'])->name('settings.index');
    Route::post('settings/appearance', [PlatformSettingsController::class, 'updateAppearance'])->name('settings.appearance');
    Route::post('settings/general', [PlatformSettingsController::class, 'updateSettings'])->name('settings.update');

    // Backward compatibility for legacy settings endpoints
    Route::post('features/appearance', [PlatformSettingsController::class, 'updateAppearance'])->name('features.appearance');
    Route::post('features/settings', [PlatformSettingsController::class, 'updateSettings'])->name('features.settings');

    // Security & Audit Log Inspection
    Route::get('audit', [PlatformAuditLogController::class, 'index'])->name('audit.index');
    Route::get('audit/live', [PlatformAuditLogController::class, 'live'])->name('audit.live');
    Route::get('audit/{auditLog}', [PlatformAuditLogController::class, 'show'])->name('audit.show');
    Route::get('security', [SecurityCenterController::class, 'index'])->name('security.index');
    Route::get('security/live', [SecurityCenterController::class, 'live'])->name('security.live');
    Route::get('security/{auditLog}', [SecurityCenterController::class, 'show'])->name('security.show');

    // System Health Diagnostics
    Route::get('health', [SystemHealthController::class, 'index'])->name('health.index');
    Route::get('health/live', [SystemHealthController::class, 'live'])->name('health.live');
    Route::post('health/refresh', [SystemHealthController::class, 'refresh'])->name('health.refresh');

    // Emergency Credential Vault
    Route::get('vault', [CredentialVaultController::class, 'index'])->name('vault.index');
    Route::get('vault/{user}', [CredentialVaultController::class, 'show'])->name('vault.show');
    Route::post('vault/{user}/reveal', [CredentialVaultController::class, 'reveal'])->name('vault.reveal');
    Route::post('vault/{user}/reset-password', [CredentialVaultController::class, 'resetPassword'])->name('vault.reset-password');
    Route::post('vault/{user}/freeze', [CredentialVaultController::class, 'freeze'])->name('vault.freeze');
    Route::post('vault/{user}/unfreeze', [CredentialVaultController::class, 'unfreeze'])->name('vault.unfreeze');
    Route::delete('vault/{user}', [CredentialVaultController::class, 'destroy'])->name('vault.destroy');

    // Database Backups & Snapshots
    Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
    Route::post('backups', [BackupController::class, 'store'])->name('backups.store');
    Route::get('backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
    Route::post('backups/{backup}/restore', [BackupController::class, 'restore'])->name('backups.restore');
    Route::delete('backups/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');
    Route::post('backups/settings', [BackupController::class, 'updateSettings'])->name('backups.settings');

    // Root Administrator Account & 2FA Security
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
