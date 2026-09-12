<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\TwoFactorAuthService;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class AuthController extends Controller
{
    use Auditable;

    public function showLogin(): View
    {
        return view('auth.login', [
            'allowRegistration' => \App\Services\RegistrationService::isRegistrationAllowed(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(array_merge($credentials, ['is_active' => true]), $request->boolean('remember'))) {
            $this->logAudit('auth_login_failed', null, [
                'email' => $credentials['email'],
                'reason' => 'Invalid credentials or inactive account',
            ], 'authentication');

            return back()
                ->withErrors(['email' => 'The email or password is incorrect.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        // If Two-Factor Authentication is enabled, hold login and challenge for 2FA
        if ($user->hasTwoFactorEnabled()) {
            $userId = $user->id;
            $remember = $request->boolean('remember');

            Auth::logout();
            $request->session()->put('login.2fa.user_id', $userId);
            $request->session()->put('login.2fa.remember', $remember);

            return redirect()->route('2fa.challenge');
        }

        $request->session()->regenerate();

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        $this->logAudit('user_logged_in', null, [
            'role' => $user->role,
            'tenant_id' => $user->tenant_id,
        ]);

        if ($user->role === 'root') {
            return redirect()->route('platform.dashboard');
        }

        if ($user->role === 'customer') {
            if ($user->tenant && $user->tenant->status === 'active' && $user->tenant->is_active) {
                return redirect()->route('customer.dashboard', $user->tenant->slug);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Your barbershop workspace is not active. Please contact support.']);
        }

        if ($user->tenant && $user->tenant->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Your tenant workspace is not active. Please contact support.']);
        }

        $intended = session()->pull('url.intended');

        if ($intended && str_starts_with($intended, url('/trimly-root'))) {
            return redirect()->route('dashboard');
        }

        if ($intended) {
            return redirect()->to($intended);
        }

        return redirect()->route('dashboard');
    }

    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('login.2fa.user_id')) {
            return redirect()->route('login');
        }

        $user = User::find($request->session()->get('login.2fa.user_id'));
        if (! $user) {
            $request->session()->forget(['login.2fa.user_id', 'login.2fa.remember']);
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge', [
            'user' => $user,
        ]);
    }

    public function verifyTwoFactorChallenge(Request $request, TwoFactorAuthService $tfaService): RedirectResponse
    {
        if (! $request->session()->has('login.2fa.user_id')) {
            return redirect()->route('login');
        }

        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = User::find($request->session()->get('login.2fa.user_id'));
        if (! $user || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['login.2fa.user_id', 'login.2fa.remember']);
            return redirect()->route('login');
        }

        $inputCode = trim($request->code);
        $remember = $request->session()->get('login.2fa.remember', false);
        $verified = false;
        $usedRecoveryCode = false;

        // 1. Try TOTP code verification
        try {
            $secret = Crypt::decryptString($user->two_factor_secret);
            if ($tfaService->verifyCode($secret, $inputCode)) {
                $verified = true;
            }
        } catch (\Throwable $e) {
            // Secret decryption failed
        }

        // 2. Try Recovery Codes if TOTP code did not match
        if (! $verified && ! empty($user->two_factor_recovery_codes)) {
            try {
                $recoveryCodes = json_decode(Crypt::decryptString($user->two_factor_recovery_codes), true) ?: [];
                $normalizedInput = strtoupper(str_replace([' ', '-'], '', $inputCode));

                foreach ($recoveryCodes as $idx => $storedCode) {
                    $normalizedStored = strtoupper(str_replace([' ', '-'], '', $storedCode));
                    if (hash_equals($normalizedStored, $normalizedInput)) {
                        $verified = true;
                        $usedRecoveryCode = true;
                        unset($recoveryCodes[$idx]);

                        $user->update([
                            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(array_values($recoveryCodes))),
                        ]);
                        break;
                    }
                }
            } catch (\Throwable $e) {
                // Recovery codes decryption failed
            }
        }

        if (! $verified) {
            $this->logAudit('auth_2fa_failed', $user, [
                'email' => $user->email,
                'reason' => 'Invalid 2FA code or recovery code',
            ], 'authentication', 'high');

            return back()->withErrors(['code' => 'The provided authentication code or recovery code is invalid.']);
        }

        // Complete login
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->forget(['login.2fa.user_id', 'login.2fa.remember']);

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        if ($usedRecoveryCode) {
            $this->logAudit('auth_2fa_recovery_code_used', $user, [
                'email' => $user->email,
            ], 'security_events', 'warning');

            session()->flash('info', 'You logged in using an emergency recovery code. We recommend reviewing your remaining recovery codes in Account & Security.');
        } else {
            $this->logAudit('auth_2fa_verified', $user, [
                'email' => $user->email,
            ], 'authentication', 'info');
        }

        $this->logAudit('user_logged_in', null, [
            'role' => $user->role,
            'tenant_id' => $user->tenant_id,
            'method' => '2fa',
        ]);

        if ($user->role === 'root') {
            return redirect()->route('platform.dashboard');
        }

        return redirect()->route('dashboard');
    }

    public function cancelTwoFactorChallenge(Request $request): RedirectResponse
    {
        $request->session()->forget(['login.2fa.user_id', 'login.2fa.remember']);
        return redirect()->route('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->logAudit('user_logged_out');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Cookie::queue(Cookie::forget(Auth::guard()->getRecallerName()));

        return redirect('/login');
    }
}
