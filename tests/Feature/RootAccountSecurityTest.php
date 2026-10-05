<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TwoFactorAuthService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RootAccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createRootUser(): User
    {
        return User::factory()->create([
            'name' => 'Root Administrator',
            'email' => 'root@trimly.test',
            'password' => Hash::make('RootPassword123!'),
            'vault_secret' => Crypt::encryptString('RootPassword123!'),
            'credential_type' => 'vault_managed',
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
            'password_changed_at' => now(),
        ]);
    }

    private function createTenantManager(): User
    {
        $tenant = Tenant::create([
            'name' => 'Test Barbershop',
            'slug' => 'test-barbershop',
            'status' => 'active',
        ]);

        return User::factory()->create([
            'name' => 'Shop Manager',
            'email' => 'manager@trimly.test',
            'password' => Hash::make('ManagerPass123!'),
            'role' => 'manager',
            'is_active' => true,
            'tenant_id' => $tenant->id,
        ]);
    }

    // 1. Access Control
    public function test_guest_cannot_access_root_account_security(): void
    {
        $response = $this->get('/trimly-root/account');
        $response->assertRedirect('/workspace/login');
    }

    public function test_tenant_user_cannot_access_root_account_security(): void
    {
        $manager = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/trimly-root/account');
        $response->assertStatus(403);
    }

    public function test_root_can_access_account_security_module(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->get('/trimly-root/account');
        $response->assertOk();
        $response->assertViewIs('platform.account.index');
        $response->assertSee('Root Account & Security');
        $response->assertSee('Profile Information');
        $response->assertSee('Two-Factor Authentication (TOTP)');
        $response->assertSee('Active ROOT Sessions');
        $response->assertSee('ROOT Security');
    }

    // 2. Profile Name Update
    public function test_root_can_update_profile_name(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->put('/trimly-root/account/profile', [
            'name' => 'Master Root Operator',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $root->refresh();
        $this->assertSame('Master Root Operator', $root->name);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_profile_updated',
        ]);
    }

    // 3. Profile Picture (Avatar) Upload, Replace, and Remove
    public function test_root_can_upload_avatar_image(): void
    {
        Storage::fake('public');
        $root = $this->createRootUser();
        $this->actingAs($root);

        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $response = $this->post('/trimly-root/account/avatar', [
            'avatar' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $root->refresh();
        $this->assertNotNull($root->avatar_path);
        Storage::disk('public')->assertExists($root->avatar_path);
        $this->assertNotNull($root->avatar_url);

        // Verify avatar appears in topbar when viewing platform pages
        $pageResponse = $this->get('/trimly-root/account');
        $pageResponse->assertSee($root->avatar_url);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_avatar_uploaded',
        ]);
    }

    public function test_root_avatar_validation_rejects_non_images_and_large_files(): void
    {
        Storage::fake('public');
        $root = $this->createRootUser();
        $this->actingAs($root);

        // Reject non-image
        $pdf = UploadedFile::fake()->create('document.pdf', 500);
        $response = $this->post('/trimly-root/account/avatar', ['avatar' => $pdf]);
        $response->assertSessionHasErrors(['avatar']);

        // Reject file > 2048 KB
        $large = UploadedFile::fake()->image('huge.jpg')->size(3000);
        $response2 = $this->post('/trimly-root/account/avatar', ['avatar' => $large]);
        $response2->assertSessionHasErrors(['avatar']);
    }

    public function test_uploading_new_avatar_deletes_previous_avatar_file(): void
    {
        Storage::fake('public');
        $root = $this->createRootUser();
        $this->actingAs($root);

        // First upload
        $file1 = UploadedFile::fake()->image('first.png');
        $this->post('/trimly-root/account/avatar', ['avatar' => $file1]);
        $root->refresh();
        $firstPath = $root->avatar_path;
        Storage::disk('public')->assertExists($firstPath);

        // Second upload
        $file2 = UploadedFile::fake()->image('second.png');
        $this->post('/trimly-root/account/avatar', ['avatar' => $file2]);
        $root->refresh();
        $secondPath = $root->avatar_path;

        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);
    }

    public function test_root_can_remove_avatar(): void
    {
        Storage::fake('public');
        $root = $this->createRootUser();
        $this->actingAs($root);

        $file = UploadedFile::fake()->image('to-delete.jpg');
        $this->post('/trimly-root/account/avatar', ['avatar' => $file]);
        $root->refresh();
        $path = $root->avatar_path;
        Storage::disk('public')->assertExists($path);

        $response = $this->delete('/trimly-root/account/avatar');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $root->refresh();
        $this->assertNull($root->avatar_path);
        Storage::disk('public')->assertMissing($path);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_avatar_removed',
        ]);
    }

    // 4. Email Change with Reauthentication
    public function test_root_cannot_change_email_with_invalid_password(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->put('/trimly-root/account/email', [
            'email' => 'new-root-email@trimly.test',
            'current_password' => 'WrongPassword!',
        ]);

        $response->assertSessionHasErrors(['current_password']);
        $root->refresh();
        $this->assertSame('root@trimly.test', $root->email);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_reauth_failed',
        ]);
    }

    public function test_root_can_change_email_with_valid_password(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->put('/trimly-root/account/email', [
            'email' => 'new-root-email@trimly.test',
            'current_password' => 'RootPassword123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $root->refresh();
        $this->assertSame('new-root-email@trimly.test', $root->email);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_email_updated',
        ]);
    }

    // 5. Password Change with Current Password Confirmation
    public function test_root_cannot_change_password_with_incorrect_current_password(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->put('/trimly-root/account/password', [
            'current_password' => 'BadPass!',
            'password' => 'SuperNewPass2026!',
            'password_confirmation' => 'SuperNewPass2026!',
        ]);

        $response->assertSessionHasErrors(['current_password']);
        $this->assertTrue(Hash::check('RootPassword123!', $root->fresh()->password));
    }

    public function test_root_can_change_password_with_valid_confirmation(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->put('/trimly-root/account/password', [
            'current_password' => 'RootPassword123!',
            'password' => 'SuperNewPass2026!',
            'password_confirmation' => 'SuperNewPass2026!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $root->refresh();
        $this->assertTrue(Hash::check('SuperNewPass2026!', $root->password));
        $this->assertSame('SuperNewPass2026!', Crypt::decryptString($root->vault_secret));
        $this->assertNotNull($root->password_changed_at);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_password_updated',
        ]);
    }

    // 6. Two-Factor Authentication (2FA) Lifecycle
    public function test_2fa_setup_initialization(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $response = $this->post('/trimly-root/account/2fa/setup');
        $response->assertRedirect();
        $response->assertSessionHas('2fa_setup_secret');

        $secret = session('2fa_setup_secret');
        $this->assertNotEmpty($secret);
        $this->assertSame(32, strlen($secret));

        // Follow redirect and check QR SVG and secret key render
        $viewResponse = $this->get('/trimly-root/account');
        $viewResponse->assertSee('Scan Authenticator QR Code');
        $viewResponse->assertSee($secret);
    }

    public function test_2fa_cannot_be_enabled_with_invalid_code(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        // Setup
        $this->post('/trimly-root/account/2fa/setup');

        $response = $this->post('/trimly-root/account/2fa/enable', [
            'code' => '999999',
        ]);

        $response->assertSessionHasErrors(['code']);
        $this->assertFalse($root->fresh()->hasTwoFactorEnabled());
    }

    public function test_2fa_can_be_enabled_with_valid_totp_code_and_generates_recovery_codes(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        // Setup
        $this->post('/trimly-root/account/2fa/setup');
        $secret = session('2fa_setup_secret');

        $tfaService = app(TwoFactorAuthService::class);
        $validCode = $tfaService->calculateCode($secret, floor(time() / 30));

        $response = $this->post('/trimly-root/account/2fa/enable', [
            'code' => $validCode,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('new_recovery_codes');

        $root->refresh();
        $this->assertTrue($root->hasTwoFactorEnabled());
        $this->assertNotNull($root->two_factor_confirmed_at);
        $this->assertNotNull($root->two_factor_secret);
        $this->assertNotNull($root->two_factor_recovery_codes);

        $recoveryCodes = json_decode(Crypt::decryptString($root->two_factor_recovery_codes), true);
        $this->assertCount(8, $recoveryCodes);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_2fa_enabled',
        ]);
    }

    // 7. 2FA Login Challenge & Authentication Flow
    public function test_login_intercepts_and_challenges_for_2fa_when_enabled(): void
    {
        $root = $this->createRootUser();
        $tfaService = app(TwoFactorAuthService::class);
        $secret = $tfaService->generateSecretKey();
        $recoveryCodes = $tfaService->generateRecoveryCodes(8);

        $root->update([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
        ]);

        // Attempt login with credentials
        $response = $this->post('/workspace/login', [
            'email' => 'root@trimly.test',
            'password' => 'RootPassword123!',
        ]);

        $response->assertRedirect('/workspace/login/2fa');
        $this->assertGuest();
        $this->assertSame($root->id, session('login.2fa.user_id'));

        // Visit challenge screen
        $challengeScreen = $this->get('/workspace/login/2fa');
        $challengeScreen->assertOk();
        $challengeScreen->assertSee('Two-Factor Challenge');
        $challengeScreen->assertSee('root@trimly.test');
    }

    public function test_2fa_login_fails_with_wrong_code(): void
    {
        $root = $this->createRootUser();
        $tfaService = app(TwoFactorAuthService::class);
        $secret = $tfaService->generateSecretKey();

        $root->update([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->withSession(['login.2fa.user_id' => $root->id]);

        $response = $this->post('/workspace/login/2fa', [
            'code' => '000000',
        ]);

        $response->assertSessionHasErrors(['code']);
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth_2fa_failed',
        ]);
    }

    public function test_2fa_login_succeeds_with_valid_totp_code(): void
    {
        $root = $this->createRootUser();
        $tfaService = app(TwoFactorAuthService::class);
        $secret = $tfaService->generateSecretKey();

        $root->update([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->withSession(['login.2fa.user_id' => $root->id]);

        $validCode = $tfaService->calculateCode($secret, floor(time() / 30));

        $response = $this->post('/workspace/login/2fa', [
            'code' => $validCode,
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($root);
        $this->assertNull(session('login.2fa.user_id'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'auth_2fa_verified',
        ]);
    }

    public function test_2fa_login_succeeds_with_emergency_recovery_code_and_consumes_it(): void
    {
        $root = $this->createRootUser();
        $tfaService = app(TwoFactorAuthService::class);
        $secret = $tfaService->generateSecretKey();
        $recoveryCodes = ['CODE1-11111', 'CODE2-22222', 'CODE3-33333'];

        $root->update([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->withSession(['login.2fa.user_id' => $root->id]);

        $response = $this->post('/workspace/login/2fa', [
            'code' => 'code1-11111', // case-insensitive
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($root);

        // Check recovery code was consumed (removed from database)
        $root->refresh();
        $remainingCodes = json_decode(Crypt::decryptString($root->two_factor_recovery_codes), true);
        $this->assertCount(2, $remainingCodes);
        $this->assertNotContains('CODE1-11111', $remainingCodes);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'auth_2fa_recovery_code_used',
        ]);
    }

    // 8. View & Regenerate Recovery Codes & Disable 2FA
    public function test_view_recovery_codes_requires_password_reauth(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $root->update([
            'two_factor_secret' => Crypt::encryptString('SECRET'),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(['TEST1-11111'])),
            'two_factor_confirmed_at' => now(),
        ]);

        // Wrong password
        $fail = $this->post('/trimly-root/account/2fa/recovery-codes/view', [
            'current_password' => 'WrongPassword',
        ]);
        $fail->assertSessionHasErrors(['current_password']);

        // Correct password
        $success = $this->post('/trimly-root/account/2fa/recovery-codes/view', [
            'current_password' => 'RootPassword123!',
        ]);
        $success->assertRedirect();
        $success->assertSessionHas('viewed_recovery_codes');
    }

    public function test_regenerate_recovery_codes_requires_password_reauth(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $root->update([
            'two_factor_secret' => Crypt::encryptString('SECRET'),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(['OLD1-11111'])),
            'two_factor_confirmed_at' => now(),
        ]);

        $response = $this->post('/trimly-root/account/2fa/recovery-codes', [
            'current_password' => 'RootPassword123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('new_recovery_codes');

        $root->refresh();
        $newCodes = json_decode(Crypt::decryptString($root->two_factor_recovery_codes), true);
        $this->assertCount(8, $newCodes);
        $this->assertNotContains('OLD1-11111', $newCodes);
    }

    public function test_disable_2fa_requires_password_reauth(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $root->update([
            'two_factor_secret' => Crypt::encryptString('SECRET'),
            'two_factor_recovery_codes' => Crypt::encryptString(json_encode(['TEST1-11111'])),
            'two_factor_confirmed_at' => now(),
        ]);

        $response = $this->post('/trimly-root/account/2fa/disable', [
            'current_password' => 'RootPassword123!',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $root->refresh();
        $this->assertFalse($root->hasTwoFactorEnabled());
        $this->assertNull($root->two_factor_secret);
        $this->assertNull($root->two_factor_confirmed_at);
        $this->assertNull($root->two_factor_recovery_codes);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_2fa_disabled',
        ]);
    }

    // 9. Active Sessions Management & Anti-Self-Lockout Safeguards
    public function test_root_can_view_active_sessions(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        DB::table('sessions')->insert([
            'id' => 'session-123-abc',
            'user_id' => $root->id,
            'ip_address' => '192.168.1.100',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
            'payload' => 'payload',
            'last_activity' => time() - 300,
        ]);

        $response = $this->get('/trimly-root/account');
        $response->assertOk();
        $response->assertSee('192.168.1.100');
        $response->assertSee('Google Chrome');
        $response->assertSee('macOS');
    }

    public function test_root_can_revoke_an_individual_session(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        DB::table('sessions')->insert([
            'id' => 'session-to-kill-999',
            'user_id' => $root->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/120.0',
            'payload' => 'payload',
            'last_activity' => time() - 600,
        ]);

        $response = $this->post('/trimly-root/account/sessions/session-to-kill-999/revoke');
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertSame(0, DB::table('sessions')->where('id', 'session-to-kill-999')->count());

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_session_revoked',
        ]);
    }

    public function test_root_cannot_revoke_own_active_current_session_prevents_self_lockout(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $init = $this->get('/trimly-root/account');
        $sessionCookie = $init->getCookie(config('session.cookie'))->getValue();
        $currentSessionId = session()->getId();

        DB::table('sessions')->insert([
            'id' => $currentSessionId,
            'user_id' => $root->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $response = $this->withCookie(config('session.cookie'), $sessionCookie)
            ->post('/trimly-root/account/sessions/' . $currentSessionId . '/revoke');
        $response->assertSessionHasErrors(['session']);

        // Current session is not deleted
        $this->assertSame(1, DB::table('sessions')->where('id', $currentSessionId)->count());
    }

    public function test_log_out_all_other_sessions_requires_password_and_preserves_current_session(): void
    {
        $root = $this->createRootUser();
        $this->actingAs($root);

        $init = $this->get('/trimly-root/account');
        $sessionCookie = $init->getCookie(config('session.cookie'))->getValue();
        $currentSessionId = session()->getId();

        // Current session
        DB::table('sessions')->insert([
            'id' => $currentSessionId,
            'user_id' => $root->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        // Other sessions
        DB::table('sessions')->insert([
            ['id' => 'other-sess-1', 'user_id' => $root->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'Mobile', 'payload' => 'p', 'last_activity' => time() - 100],
            ['id' => 'other-sess-2', 'user_id' => $root->id, 'ip_address' => '2.2.2.2', 'user_agent' => 'Desktop', 'payload' => 'p', 'last_activity' => time() - 200],
        ]);

        // Fails with wrong password
        $fail = $this->withCookie(config('session.cookie'), $sessionCookie)
            ->post('/trimly-root/account/sessions/revoke-others', [
                'current_password' => 'WrongPass',
            ]);
        $fail->assertSessionHasErrors(['current_password']);
        $this->assertSame(3, DB::table('sessions')->where('user_id', $root->id)->count());

        // Succeeds with valid password
        $success = $this->withCookie(config('session.cookie'), $sessionCookie)
            ->post('/trimly-root/account/sessions/revoke-others', [
                'current_password' => 'RootPassword123!',
            ]);
        $success->assertRedirect();
        $success->assertSessionHas('success');

        // Only current session remains
        $remaining = DB::table('sessions')->where('user_id', $root->id)->pluck('id')->all();
        $this->assertSame([$currentSessionId], $remaining);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $root->id,
            'event' => 'root_other_sessions_revoked',
        ]);
    }
}
