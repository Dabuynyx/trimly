<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SessionManagerService;
use App\Services\TwoFactorAuthService;
use App\Traits\Auditable;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RootAccountController extends Controller
{
    use Auditable;

    public function index(Request $request, SessionManagerService $sessionService, TwoFactorAuthService $tfaService): View
    {
        $user = $request->user();

        // Security overview calculations
        $twoFactorEnabled = $user->hasTwoFactorEnabled();
        $activeSessionsCount = DB::table('sessions')->where('user_id', $user->id)->count();

        $lastLoginLog = AuditLog::where('user_id', $user->id)
            ->whereIn('event', ['user_logged_in', 'auth_2fa_verified'])
            ->latest()
            ->first();

        $passwordChangedAt = $user->password_changed_at;
        $passwordOutdated = $passwordChangedAt ? $passwordChangedAt->lt(Carbon::now()->subDays(90)) : false;

        $recentSecurityEventsCount = AuditLog::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->orWhere(function ($sub) use ($user) {
                  $sub->where('auditable_type', User::class)
                      ->where('auditable_id', $user->id);
              });
        })
        ->where('created_at', '>=', Carbon::now()->subDays(30))
        ->count();

        // Active sessions list
        $activeSessions = $sessionService->getActiveSessions($user, $request->session()->getId());

        // ROOT Account Audit history
        $auditLogs = AuditLog::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->orWhere(function ($sub) use ($user) {
                  $sub->where('auditable_type', User::class)
                      ->where('auditable_id', $user->id);
              });
        })
        ->latest()
        ->paginate(15)
        ->withQueryString();

        // 2FA Setup Data (if in progress)
        $setupSecret = $request->session()->get('2fa_setup_secret');
        $setupQrSvg = null;
        $otpAuthUri = null;

        if ($setupSecret) {
            $otpAuthUri = $tfaService->getOtpAuthUri('Trimly Root', $user->email, $setupSecret);
            $setupQrSvg = $tfaService->generateQrSvg($otpAuthUri, 180);
        }

        return view('platform.account.index', [
            'user' => $user,
            'twoFactorEnabled' => $twoFactorEnabled,
            'activeSessionsCount' => $activeSessionsCount,
            'lastLoginLog' => $lastLoginLog,
            'passwordChangedAt' => $passwordChangedAt,
            'passwordOutdated' => $passwordOutdated,
            'recentSecurityEventsCount' => $recentSecurityEventsCount,
            'activeSessions' => $activeSessions,
            'auditLogs' => $auditLogs,
            'setupSecret' => $setupSecret,
            'setupQrSvg' => $setupQrSvg,
            'otpAuthUri' => $otpAuthUri,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $oldName = $user->name;
        $user->update(['name' => $validated['name']]);

        $this->logAudit('root_profile_updated', $user, [
            'old_name' => $oldName,
            'new_name' => $validated['name'],
        ], 'platform_administration', 'info');

        return back()->with('success', 'Profile information updated successfully.');
    }

    public function uploadAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
        ]);

        // Remove old avatar file if present
        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar_path' => $path]);

        $this->logAudit('root_avatar_uploaded', $user, [
            'path' => $path,
        ], 'platform_administration', 'info');

        return back()->with('success', 'Profile picture updated successfully.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->update(['avatar_path' => null]);

        $this->logAudit('root_avatar_removed', $user, [], 'platform_administration', 'info');

        return back()->with('success', 'Profile picture removed successfully.');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            $this->logAudit('root_reauth_failed', $user, [
                'action' => 'email_change',
            ], 'security_events', 'high');

            return back()->withErrors(['current_password' => 'The current password was incorrect.']);
        }

        $oldEmail = $user->email;
        $user->update(['email' => $validated['email']]);

        $this->logAudit('root_email_updated', $user, [
            'old_email' => $oldEmail,
            'new_email' => $validated['email'],
        ], 'platform_administration', 'warning');

        return back()->with('success', 'Email address updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            $this->logAudit('root_reauth_failed', $user, [
                'action' => 'password_change',
            ], 'security_events', 'high');

            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'vault_secret' => Crypt::encryptString($validated['password']),
            'credential_type' => 'vault_managed',
            'password_changed_at' => now(),
        ]);

        $this->logAudit('root_password_updated', $user, [], 'platform_administration', 'warning');

        return back()->with('success', 'Password updated successfully.');
    }

    public function setupTwoFactor(Request $request, TwoFactorAuthService $tfaService): RedirectResponse
    {
        $secret = $tfaService->generateSecretKey();
        $request->session()->put('2fa_setup_secret', $secret);

        return back()->with('info', 'Scan the QR code or enter the secret key into your authenticator app to complete setup.');
    }

    public function cancelSetupTwoFactor(Request $request): RedirectResponse
    {
        $request->session()->forget('2fa_setup_secret');

        return back()->with('info', 'Two-Factor Authentication setup cancelled.');
    }

    public function enableTwoFactor(Request $request, TwoFactorAuthService $tfaService): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $secret = $request->session()->get('2fa_setup_secret');
        if (! $secret) {
            return back()->withErrors(['code' => 'Two-factor setup has expired. Please start the setup process again.']);
        }

        if (! $tfaService->verifyCode($secret, trim($request->code))) {
            return back()->withErrors(['code' => 'The verification code was invalid. Please check your authenticator clock and try again.']);
        }

        $recoveryCodes = $tfaService->generateRecoveryCodes(8);

        $user->update([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
        ]);

        $request->session()->forget('2fa_setup_secret');
        $request->session()->flash('new_recovery_codes', $recoveryCodes);

        $this->logAudit('root_2fa_enabled', $user, [], 'security_events', 'warning');

        return back()->with('success', 'Two-Factor Authentication has been successfully enabled! Save your recovery codes in a secure location.');
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            $this->logAudit('root_reauth_failed', $user, [
                'action' => '2fa_disable',
            ], 'security_events', 'high');

            return back()->withErrors(['current_password' => 'Incorrect password. Could not disable Two-Factor Authentication.']);
        }

        $user->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        $this->logAudit('root_2fa_disabled', $user, [], 'security_events', 'critical');

        return back()->with('success', 'Two-Factor Authentication has been disabled.');
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactorAuthService $tfaService): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            $this->logAudit('root_reauth_failed', $user, [
                'action' => '2fa_regenerate_codes',
            ], 'security_events', 'high');

            return back()->withErrors(['current_password' => 'Incorrect password. Could not regenerate recovery codes.']);
        }

        $recoveryCodes = $tfaService->generateRecoveryCodes(8);

        $user->update([
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
        ]);

        $request->session()->flash('new_recovery_codes', $recoveryCodes);

        $this->logAudit('root_2fa_recovery_codes_regenerated', $user, [], 'security_events', 'warning');

        return back()->with('success', 'New recovery codes generated. All previous recovery codes are now void.');
    }

    public function viewRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            $this->logAudit('root_reauth_failed', $user, [
                'action' => '2fa_view_codes',
            ], 'security_events', 'high');

            return back()->withErrors(['current_password' => 'Incorrect password. Could not reveal recovery codes.']);
        }

        $codes = [];
        if (! empty($user->two_factor_recovery_codes)) {
            try {
                $codes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true) ?: [];
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        $request->session()->flash('viewed_recovery_codes', $codes);

        $this->logAudit('root_2fa_recovery_codes_viewed', $user, [], 'security_events', 'warning');

        return back()->with('info', 'Recovery codes revealed for this session.');
    }

    public function revokeSession(Request $request, string $sessionId, SessionManagerService $sessionService): RedirectResponse
    {
        $user = $request->user();

        if ($sessionId === $request->session()->getId()) {
            return back()->withErrors(['session' => 'You cannot revoke your active current session to prevent self-lockout. Use Sign Out if you wish to log out.']);
        }

        $targetSession = DB::table('sessions')->where('id', $sessionId)->where('user_id', $user->id)->first();

        $success = $sessionService->revokeSession($user, $sessionId, $request->session()->getId());

        if ($success) {
            $this->logAudit('root_session_revoked', $user, [
                'session_id' => $sessionId,
                'ip_address' => $targetSession?->ip_address,
                'user_agent' => $targetSession?->user_agent,
            ], 'security_events', 'warning');

            return back()->with('success', 'Session revoked successfully.');
        }

        return back()->withErrors(['session' => 'Session not found or already terminated.']);
    }

    public function revokeOtherSessions(Request $request, SessionManagerService $sessionService): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            $this->logAudit('root_reauth_failed', $user, [
                'action' => 'revoke_other_sessions',
            ], 'security_events', 'high');

            return back()->withErrors(['current_password' => 'Incorrect password. Could not revoke other sessions.']);
        }

        $revokedCount = $sessionService->revokeOtherSessions($user, $request->session()->getId());

        $this->logAudit('root_other_sessions_revoked', $user, [
            'revoked_count' => $revokedCount,
        ], 'security_events', 'warning');

        return back()->with('success', "Logged out all other active sessions ({$revokedCount} revoked).");
    }
}
