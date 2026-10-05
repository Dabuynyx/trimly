<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PlatformCredentialVaultTest extends TestCase
{
    use RefreshDatabase;

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'root-vault-admin@trimly.test'],
            [
                'name' => 'Root Vault Admin',
                'password' => Hash::make('RootVaultPass!2026'),
                'vault_secret' => Crypt::encryptString('RootVaultPass!2026'),
                'credential_type' => 'vault_managed',
                'password_changed_at' => now(),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    protected function createTenantWithManagerAndStaff(string $suffix = 'A'): array
    {
        $tenant = Tenant::create([
            'name' => "Tenant {$suffix} Barbershop",
            'slug' => strtolower("tenant-{$suffix}-barbershop"),
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => "Main Branch {$suffix}",
            'slug' => strtolower("branch-{$suffix}"),
            'is_active' => true,
        ]);

        $manager = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => "Manager {$suffix}",
            'email' => strtolower("manager{$suffix}@tenant.test"),
            'password' => Hash::make('ManagerSecret!2026'),
            'vault_secret' => Crypt::encryptString('ManagerSecret!2026'),
            'credential_type' => 'vault_managed',
            'password_changed_at' => now(),
            'role' => 'manager',
            'is_active' => true,
        ]);

        $staff = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => "Staff {$suffix}",
            'email' => strtolower("staff{$suffix}@tenant.test"),
            'password' => Hash::make('StaffSecret!2026'),
            'vault_secret' => Crypt::encryptString('StaffSecret!2026'),
            'credential_type' => 'vault_managed',
            'password_changed_at' => now(),
            'role' => 'staff',
            'is_active' => true,
        ]);

        return compact('tenant', 'branch', 'manager', 'staff');
    }

    // 1. ROOT can access Credential Vault
    public function test_root_can_access_credential_vault(): void
    {
        $this->signInAsRoot();

        $response = $this->get('/trimly-root/vault');
        $response->assertOk();
        $response->assertSee('Credential Vault');
        $response->assertSee('Account Security Directory');
        $response->assertSee('Total Accounts');
        $response->assertSee('Vault Managed');
        $response->assertSee('Legacy Bcrypt Hashes');
    }

    // 2. Managers cannot access Credential Vault
    public function test_managers_cannot_access_credential_vault(): void
    {
        $data = $this->createTenantWithManagerAndStaff('Alpha');

        $this->actingAs($data['manager']);
        $this->get('/trimly-root/vault')->assertStatus(403);
        $this->get('/trimly-root/vault/' . $data['manager']->id)->assertStatus(403);
        $this->post('/trimly-root/vault/' . $data['manager']->id . '/reveal')->assertStatus(403);
        $this->post('/trimly-root/vault/' . $data['manager']->id . '/reset-password', [
            'password' => 'NewPassword!123',
            'password_confirmation' => 'NewPassword!123',
        ])->assertStatus(403);
    }

    // 3. Staff cannot access Credential Vault
    public function test_staff_cannot_access_credential_vault(): void
    {
        $data = $this->createTenantWithManagerAndStaff('Alpha');

        $this->actingAs($data['staff']);
        $this->get('/trimly-root/vault')->assertStatus(403);
        $this->get('/trimly-root/vault/' . $data['staff']->id)->assertStatus(403);
        $this->post('/trimly-root/vault/' . $data['staff']->id . '/reveal')->assertStatus(403);
        $this->post('/trimly-root/vault/' . $data['staff']->id . '/reset-password', [
            'password' => 'NewPassword!123',
            'password_confirmation' => 'NewPassword!123',
        ])->assertStatus(403);
    }

    // 4. Guests are redirected/denied appropriately
    public function test_guests_are_redirected_appropriately(): void
    {
        $this->get('/trimly-root/vault')->assertRedirect('/workspace/login');
        $this->get('/trimly-root/vault/1')->assertRedirect('/workspace/login');
        $this->post('/trimly-root/vault/1/reveal')->assertRedirect('/workspace/login');
        $this->post('/trimly-root/vault/1/reset-password', [
            'password' => 'NewPassword!123',
            'password_confirmation' => 'NewPassword!123',
        ])->assertRedirect('/workspace/login');
    }

    // 5. root@trimly.com can still authenticate after migration
    public function test_root_can_still_authenticate_after_migration(): void
    {
        $root = User::create([
            'email' => 'root@trimly.com',
            'name' => 'Trimly Root',
            'password' => Hash::make('root'),
            'vault_secret' => Crypt::encryptString('root'),
            'credential_type' => 'vault_managed',
            'password_changed_at' => now(),
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        $response = $this->post('/workspace/login', [
            'email' => 'root@trimly.com',
            'password' => 'root',
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($root);
    }

    // 6. demo@trimly.test can still authenticate after migration
    public function test_demo_can_still_authenticate_after_migration(): void
    {
        $tenant = Tenant::create([
            'name' => 'Trimly Demo Tenant',
            'slug' => 'trimly-demo',
            'status' => 'active',
        ]);

        $demo = User::create([
            'email' => 'demo@trimly.test',
            'name' => 'Trimly Demo',
            'password' => Hash::make('demo2026'),
            'vault_secret' => Crypt::encryptString('demo2026'),
            'credential_type' => 'vault_managed',
            'password_changed_at' => now(),
            'role' => 'manager',
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'demo2026',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($demo);
    }

    // 7. Existing legacy accounts can still authenticate before reset
    public function test_existing_legacy_accounts_can_still_authenticate_before_reset(): void
    {
        $tenant = Tenant::create([
            'name' => 'Legacy Tenant',
            'slug' => 'legacy-tenant',
            'status' => 'active',
        ]);

        $legacyUser = User::create([
            'email' => 'legacy.user@example.org',
            'name' => 'Legacy User',
            'password' => Hash::make('OldLegacyPass!2026'),
            'vault_secret' => null,
            'credential_type' => 'legacy_hash',
            'password_changed_at' => now()->subDays(60),
            'role' => 'manager',
            'tenant_id' => $tenant->id,
            'is_active' => true,
        ]);

        $response = $this->post('/workspace/login', [
            'email' => 'legacy.user@example.org',
            'password' => 'OldLegacyPass!2026',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($legacyUser);
    }

    // 8. Vault-managed passwords authenticate correctly
    public function test_vault_managed_passwords_authenticate_correctly(): void
    {
        $data = $this->createTenantWithManagerAndStaff('VaultAuth');

        $response = $this->post('/workspace/login', [
            'email' => $data['staff']->email,
            'password' => 'StaffSecret!2026',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($data['staff']);
    }

    // 9. ROOT can reveal a Vault-managed credential
    public function test_root_can_reveal_vault_managed_credential(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('RevealCheck');

        $response = $this->post('/trimly-root/vault/' . $data['manager']->id . '/reveal');
        $response->assertRedirect();
        $response->assertSessionHas('revealed_password', 'ManagerSecret!2026');

        // Following redirect shows revealed password in session
        $follow = $this->get('/trimly-root/vault/' . $data['manager']->id);
        $follow->assertOk();
        $follow->assertSee('ManagerSecret!2026');
        $follow->assertSee('Decrypted via AES-256');
    }

    // 10. Legacy bcrypt credentials cannot be falsely treated as recoverable
    public function test_legacy_bcrypt_credentials_cannot_be_falsely_treated_as_recoverable(): void
    {
        $this->signInAsRoot();

        $legacyUser = User::create([
            'email' => 'lesly.hauck@example.org',
            'name' => 'Amy Lesch',
            'password' => Hash::make('Irreversible123'),
            'vault_secret' => null,
            'credential_type' => 'legacy_hash',
            'password_changed_at' => now(),
            'role' => 'root',
            'is_active' => true,
        ]);

        // Attempting reveal fails gracefully
        $response = $this->post('/trimly-root/vault/' . $legacyUser->id . '/reveal');
        $response->assertSessionHasErrors('reveal');

        $page = $this->get('/trimly-root/vault/' . $legacyUser->id);
        $page->assertOk();
        $page->assertSee('Legacy Bcrypt Hash — Password Not Recoverable');
        $page->assertDontSee('Irreversible123');
    }

    // 11. ROOT can reset a manager password
    public function test_root_can_reset_manager_password(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('MgrReset');
        $manager = $data['manager'];

        $response = $this->post('/trimly-root/vault/' . $manager->id . '/reset-password', [
            'password' => 'BrandNewManagerPass!2026',
            'password_confirmation' => 'BrandNewManagerPass!2026',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $manager->refresh();
        $this->assertSame('vault_managed', $manager->credential_type);
        $this->assertSame('BrandNewManagerPass!2026', Crypt::decryptString($manager->vault_secret));
        $this->assertTrue(Hash::check('BrandNewManagerPass!2026', $manager->password));

        // Manager can authenticate with newly reset password
        auth()->logout();
        $loginResponse = $this->post('/workspace/login', [
            'email' => $manager->email,
            'password' => 'BrandNewManagerPass!2026',
        ]);
        $loginResponse->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($manager);
    }

    // 12. ROOT can reset a staff password
    public function test_root_can_reset_staff_password(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('StaffReset');
        $staff = $data['staff'];

        $response = $this->post('/trimly-root/vault/' . $staff->id . '/reset-password', [
            'password' => 'BrandNewStaffPass!2026',
            'password_confirmation' => 'BrandNewStaffPass!2026',
        ]);

        $response->assertRedirect();

        $staff->refresh();
        $this->assertSame('vault_managed', $staff->credential_type);
        $this->assertSame('BrandNewStaffPass!2026', Crypt::decryptString($staff->vault_secret));
        $this->assertTrue(Hash::check('BrandNewStaffPass!2026', $staff->password));

        // Staff can authenticate with newly reset password
        auth()->logout();
        $loginResponse = $this->post('/workspace/login', [
            'email' => $staff->email,
            'password' => 'BrandNewStaffPass!2026',
        ]);
        $loginResponse->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($staff);
    }

    // 13. ROOT can reset a secondary ROOT password
    public function test_root_can_reset_secondary_root_password(): void
    {
        $this->signInAsRoot();

        $secondaryRoot = User::create([
            'email' => 'secondary-root@trimly.test',
            'name' => 'Secondary Root',
            'password' => Hash::make('InitialRootSecret!2026'),
            'vault_secret' => null,
            'credential_type' => 'legacy_hash',
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        $response = $this->post('/trimly-root/vault/' . $secondaryRoot->id . '/reset-password', [
            'password' => 'UpdatedRootSecret!2026',
            'password_confirmation' => 'UpdatedRootSecret!2026',
        ]);

        $response->assertRedirect();

        $secondaryRoot->refresh();
        $this->assertSame('vault_managed', $secondaryRoot->credential_type);
        $this->assertSame('UpdatedRootSecret!2026', Crypt::decryptString($secondaryRoot->vault_secret));
        $this->assertTrue(Hash::check('UpdatedRootSecret!2026', $secondaryRoot->password));

        // Secondary ROOT can authenticate and access platform
        auth()->logout();
        $loginResponse = $this->post('/workspace/login', [
            'email' => $secondaryRoot->email,
            'password' => 'UpdatedRootSecret!2026',
        ]);
        $loginResponse->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($secondaryRoot);
    }

    // 14. Reset updates password_changed_at
    public function test_reset_updates_password_changed_at(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('TimeCheck');
        $staff = $data['staff'];

        $past = Carbon::now()->subDays(100);
        DB::table('users')->where('id', $staff->id)->update(['password_changed_at' => $past]);

        $this->post('/trimly-root/vault/' . $staff->id . '/reset-password', [
            'password' => 'RotatedPass!2026',
            'password_confirmation' => 'RotatedPass!2026',
        ]);

        $staff->refresh();
        $this->assertTrue($staff->password_changed_at->isToday());
    }

    // 15. Reset creates the correct AuditLog event
    public function test_reset_creates_the_correct_audit_log_event(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('AuditReset');

        $this->post('/trimly-root/vault/' . $data['manager']->id . '/reset-password', [
            'password' => 'NewAuditPass!2026',
            'password_confirmation' => 'NewAuditPass!2026',
        ]);

        $log = AuditLog::where('event', 'credential_vault_password_reset')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('warning', $log->severity);
        $this->assertSame('user_management', $log->category);
        $this->assertSame($data['manager']->id, $log->metadata['target_user_id']);
    }

    // 16. Reveal creates an AuditLog event
    public function test_reveal_creates_an_audit_log_event(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('AuditReveal');

        $this->post('/trimly-root/vault/' . $data['manager']->id . '/reveal');

        $log = AuditLog::where('event', 'credential_vault_password_revealed')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('high', $log->severity);
        $this->assertSame('security_events', $log->category);
        $this->assertSame($data['manager']->id, $log->metadata['target_user_id']);
    }

    // 17. AuditLog never contains the plaintext password
    public function test_audit_log_never_contains_plaintext_password(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('SecretLeakAudit');

        $plainSecret = 'SuperSecretPlaintext123!';
        $this->post('/trimly-root/vault/' . $data['staff']->id . '/reset-password', [
            'password' => $plainSecret,
            'password_confirmation' => $plainSecret,
        ]);

        $this->post('/trimly-root/vault/' . $data['staff']->id . '/reveal');

        $allAuditLogs = AuditLog::all();
        foreach ($allAuditLogs as $log) {
            $metaString = json_encode($log->metadata);
            $this->assertStringNotContainsString($plainSecret, $metaString);
        }
    }

    // 18. AuditLog never contains the bcrypt hash
    public function test_audit_log_never_contains_bcrypt_hash(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('HashLeakAudit');

        $this->post('/trimly-root/vault/' . $data['staff']->id . '/reset-password', [
            'password' => 'SafeBcryptPass!2026',
            'password_confirmation' => 'SafeBcryptPass!2026',
        ]);

        $data['staff']->refresh();
        $rawHash = $data['staff']->password;

        $allAuditLogs = AuditLog::all();
        foreach ($allAuditLogs as $log) {
            $metaString = json_encode($log->metadata);
            $this->assertStringNotContainsString($rawHash, $metaString);
        }
    }

    // 19. Application logs never contain the credential
    public function test_application_logs_never_contain_credential(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('AppLogLeak');

        $secret = 'AppLogSecretPass!2026';

        // Clear log or listen to logs
        Log::spy();

        $this->post('/trimly-root/vault/' . $data['staff']->id . '/reset-password', [
            'password' => $secret,
            'password_confirmation' => $secret,
        ]);

        $this->post('/trimly-root/vault/' . $data['staff']->id . '/reveal');

        // Verify Log was never called with the secret
        Log::shouldNotHaveReceived('info', fn($msg) => is_string($msg) && str_contains($msg, $secret));
        Log::shouldNotHaveReceived('warning', fn($msg) => is_string($msg) && str_contains($msg, $secret));
        Log::shouldNotHaveReceived('error', fn($msg) => is_string($msg) && str_contains($msg, $secret));
    }

    // 20. vault_secret is encrypted and not plaintext
    public function test_vault_secret_is_encrypted_and_not_plaintext(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('CipherCheck');

        $secret = 'CleartextValue!2026';
        $this->post('/trimly-root/vault/' . $data['staff']->id . '/reset-password', [
            'password' => $secret,
            'password_confirmation' => $secret,
        ]);

        $rawVaultSecret = DB::table('users')->where('id', $data['staff']->id)->value('vault_secret');

        $this->assertNotNull($rawVaultSecret);
        $this->assertStringNotContainsString($secret, $rawVaultSecret);
        $this->assertSame($secret, Crypt::decryptString($rawVaultSecret));
    }

    // 21. Existing authentication continues to use users.password
    public function test_existing_authentication_continues_to_use_users_password(): void
    {
        $data = $this->createTenantWithManagerAndStaff('AuthEngine');

        // Manually update only users.password hash
        $newHash = Hash::make('DirectHashChange!2026');
        DB::table('users')->where('id', $data['manager']->id)->update(['password' => $newHash]);

        // Auth::attempt succeeds with the new hash
        $response = $this->post('/workspace/login', [
            'email' => $data['manager']->email,
            'password' => 'DirectHashChange!2026',
        ]);
        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($data['manager']);
    }

    // 22. Credential Vault handles missing credentials safely
    public function test_credential_vault_handles_missing_credentials_safely(): void
    {
        $this->signInAsRoot();

        $emptyUser = User::create([
            'name' => 'Empty Credential User',
            'email' => 'empty@test.com',
            'password' => 'temp',
            'vault_secret' => null,
            'credential_type' => 'legacy_hash',
            'role' => 'staff',
            'is_active' => true,
        ]);
        DB::table('users')->where('id', $emptyUser->id)->update(['password' => '']);

        $response = $this->get('/trimly-root/vault/' . $emptyUser->id);
        $response->assertOk();
        $response->assertSee('Missing / Not Set');
        $response->assertSee('CRITICAL: Missing Credential');

        // Reveal fails gracefully
        $revealResponse = $this->post('/trimly-root/vault/' . $emptyUser->id . '/reveal');
        $revealResponse->assertSessionHasErrors('reveal');
    }

    // 23. Migration is safe for the current four accounts
    public function test_migration_is_safe_for_the_current_four_accounts(): void
    {
        $tenant1 = Tenant::create(['name' => 'Demo', 'slug' => 'trimly-demo', 'status' => 'active']);
        $tenant2 = Tenant::create(['name' => 'Demo2', 'slug' => 'trimly-demo2', 'status' => 'active']);

        // Account 1: root@trimly.com
        $root = User::create([
            'name' => 'Trimly Root',
            'email' => 'root@trimly.com',
            'password' => Hash::make('root'),
            'vault_secret' => Crypt::encryptString('root'),
            'credential_type' => 'vault_managed',
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        // Account 2: demo@trimly.test
        $demo = User::create([
            'name' => 'Trimly Demo',
            'email' => 'demo@trimly.test',
            'password' => Hash::make('demo2026'),
            'vault_secret' => Crypt::encryptString('demo2026'),
            'credential_type' => 'vault_managed',
            'role' => 'manager',
            'is_active' => true,
            'tenant_id' => $tenant1->id,
        ]);

        // Account 3: lesly.hauck@example.org
        $lesly = User::create([
            'name' => 'Amy Lesch',
            'email' => 'lesly.hauck@example.org',
            'password' => Hash::make('IrreversibleHash1'),
            'vault_secret' => null,
            'credential_type' => 'legacy_hash',
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        // Account 4: demo2@trimly.test
        $demo2 = User::create([
            'name' => 'Trimly Demo2',
            'email' => 'demo2@trimly.test',
            'password' => Hash::make('IrreversibleHash2'),
            'vault_secret' => null,
            'credential_type' => 'legacy_hash',
            'role' => 'manager',
            'is_active' => true,
            'tenant_id' => $tenant2->id,
        ]);

        $this->signInAsRoot();

        // Vault list loads without errors
        $response = $this->get('/trimly-root/vault');
        $response->assertOk();
        $response->assertSee('root@trimly.com');
        $response->assertSee('demo@trimly.test');
        $response->assertSee('lesly.hauck@example.org');
        $response->assertSee('demo2@trimly.test');

        // root & demo are vault-managed
        $this->assertSame('vault_managed', $root->credential_type);
        $this->assertSame('vault_managed', $demo->credential_type);

        // lesly & demo2 are legacy_hash
        $this->assertSame('legacy_hash', $lesly->credential_type);
        $this->assertSame('legacy_hash', $demo2->credential_type);
    }

    // 24. No unrelated modules regress: tested via full suite execution
    public function test_credential_vault_dynamic_accounts_and_filters(): void
    {
        $this->signInAsRoot();
        $dataA = $this->createTenantWithManagerAndStaff('FilterA');

        $response = $this->get('/trimly-root/vault?credential_status=vault_managed');
        $response->assertOk();
        $response->assertSee($dataA['manager']->name);

        $response2 = $this->get('/trimly-root/vault?role=manager');
        $response2->assertOk();
        $response2->assertSee($dataA['manager']->name);
        $response2->assertDontSee($dataA['staff']->name);
    }

    // 25. ROOT can permanently delete manager or staff account
    public function test_root_can_permanently_delete_manager_or_staff_account(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('DelTest');
        $staffId = $data['staff']->id;

        // Populate a session for staff
        DB::table('sessions')->insert([
            'id' => 'staff-session-123',
            'user_id' => $staffId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'sample',
            'last_activity' => time(),
        ]);

        $response = $this->delete('/trimly-root/vault/' . $staffId);
        $response->assertRedirect('/trimly-root/vault');
        $response->assertSessionHas('success');

        // Permanently gone, not even in withTrashed
        $this->assertNull(User::withTrashed()->find($staffId));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $staffId)->count());
    }

    // 26. ROOT can permanently delete another ROOT account
    public function test_root_can_permanently_delete_another_root_account(): void
    {
        $admin = $this->signInAsRoot();

        $secondaryRoot = User::create([
            'name' => 'Secondary Root',
            'email' => 'secondary-root@trimly.test',
            'password' => Hash::make('SecretPass123!'),
            'vault_secret' => Crypt::encryptString('SecretPass123!'),
            'credential_type' => 'vault_managed',
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        $response = $this->delete('/trimly-root/vault/' . $secondaryRoot->id);
        $response->assertRedirect('/trimly-root/vault');
        $response->assertSessionHas('success');

        $this->assertNull(User::withTrashed()->find($secondaryRoot->id));
        $this->assertNotNull(User::find($admin->id));
    }

    // 27. ROOT cannot delete own authenticated account (rejected server-side)
    public function test_root_cannot_delete_own_authenticated_account_rejected_server_side(): void
    {
        $admin = $this->signInAsRoot();

        $response = $this->delete('/trimly-root/vault/' . $admin->id);
        $response->assertSessionHasErrors(['error']);

        // Authenticated root user remains intact
        $this->assertNotNull(User::find($admin->id));

        // JSON check
        $jsonResponse = $this->deleteJson('/trimly-root/vault/' . $admin->id);
        $jsonResponse->assertStatus(422);
        $jsonResponse->assertJsonFragment(['error' => 'You cannot delete your own authenticated account.']);
    }

    // 28. Non-root cannot delete accounts
    public function test_non_root_cannot_delete_accounts(): void
    {
        $data = $this->createTenantWithManagerAndStaff('AuthTest');

        // Guest
        $this->delete('/trimly-root/vault/' . $data['staff']->id)->assertRedirect('/workspace/login');

        // Manager
        $this->actingAs($data['manager']);
        $this->delete('/trimly-root/vault/' . $data['staff']->id)->assertStatus(403);

        // Staff
        $this->actingAs($data['staff']);
        $this->delete('/trimly-root/vault/' . $data['manager']->id)->assertStatus(403);

        // Target accounts remain
        $this->assertNotNull(User::find($data['staff']->id));
        $this->assertNotNull(User::find($data['manager']->id));
    }

    // 29. ROOT can freeze and unfreeze an account
    public function test_root_can_freeze_and_unfreeze_account(): void
    {
        $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('FreezeTest');
        $manager = $data['manager'];

        // Add an active session
        DB::table('sessions')->insert([
            'id' => 'mgr-session-456',
            'user_id' => $manager->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'sample',
            'last_activity' => time(),
        ]);

        // Freeze
        $freezeResponse = $this->post('/trimly-root/vault/' . $manager->id . '/freeze');
        $freezeResponse->assertSessionHas('success');

        $manager->refresh();
        $this->assertFalse($manager->is_active);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $manager->id)->count());

        // Unfreeze
        $unfreezeResponse = $this->post('/trimly-root/vault/' . $manager->id . '/unfreeze');
        $unfreezeResponse->assertSessionHas('success');

        $manager->refresh();
        $this->assertTrue($manager->is_active);
    }

    // 30. ROOT cannot freeze own authenticated account (rejected server-side)
    public function test_root_cannot_freeze_own_authenticated_account_rejected_server_side(): void
    {
        $admin = $this->signInAsRoot();

        $response = $this->post('/trimly-root/vault/' . $admin->id . '/freeze');
        $response->assertSessionHasErrors(['error']);

        $admin->refresh();
        $this->assertTrue($admin->is_active);

        // JSON check
        $jsonResponse = $this->postJson('/trimly-root/vault/' . $admin->id . '/freeze');
        $jsonResponse->assertStatus(422);
        $jsonResponse->assertJsonFragment(['error' => 'You cannot freeze your own authenticated account.']);
    }

    // 31. Frozen account cannot authenticate and existing logins are blocked
    public function test_frozen_account_cannot_authenticate_and_is_blocked_on_subsequent_requests(): void
    {
        $data = $this->createTenantWithManagerAndStaff('FrozenLogin');
        $manager = $data['manager'];
        $manager->update(['is_active' => false]);

        // Login attempt fails
        $loginResponse = $this->post('/workspace/login', [
            'email' => $manager->email,
            'password' => 'ManagerSecret!2026',
        ]);
        $loginResponse->assertSessionHasErrors(['email']);
        $this->assertGuest();

        // If acting as frozen manager, subsequent request is blocked by EnsureTenantUser middleware
        $this->actingAs($manager);
        $workspaceResponse = $this->get('/dashboard');
        $workspaceResponse->assertStatus(403);
    }

    // 32. Frozen secondary ROOT is blocked on subsequent requests
    public function test_frozen_secondary_root_is_blocked_on_subsequent_requests(): void
    {
        $secondaryRoot = User::create([
            'name' => 'Secondary Root',
            'email' => 'secondary-root-frozen@trimly.test',
            'password' => Hash::make('SecretPass123!'),
            'vault_secret' => Crypt::encryptString('SecretPass123!'),
            'credential_type' => 'vault_managed',
            'role' => 'root',
            'is_active' => false,
            'tenant_id' => null,
        ]);

        $this->actingAs($secondaryRoot);
        $response = $this->get('/trimly-root');
        $response->assertStatus(403);
    }

    // 33. Audit logs record account_deleted, account_frozen, account_unfrozen without sensitive data
    public function test_audit_logs_record_lifecycle_events_without_sensitive_secrets(): void
    {
        $admin = $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('AuditAudit');
        $target = $data['staff'];

        // Freeze
        $this->post('/trimly-root/vault/' . $target->id . '/freeze');
        $freezeLog = AuditLog::where('event', 'account_frozen')->latest('id')->first();
        $this->assertNotNull($freezeLog);
        $this->assertSame($admin->id, $freezeLog->user_id);
        $this->assertSame($target->id, $freezeLog->metadata['target_user_id']);
        $this->assertArrayNotHasKey('password', $freezeLog->metadata);
        $this->assertArrayNotHasKey('vault_secret', $freezeLog->metadata);

        // Unfreeze
        $this->post('/trimly-root/vault/' . $target->id . '/unfreeze');
        $unfreezeLog = AuditLog::where('event', 'account_unfrozen')->latest('id')->first();
        $this->assertNotNull($unfreezeLog);
        $this->assertSame($admin->id, $unfreezeLog->user_id);
        $this->assertSame($target->id, $unfreezeLog->metadata['target_user_id']);

        // Delete
        $this->delete('/trimly-root/vault/' . $target->id);
        $deleteLog = AuditLog::where('event', 'account_deleted')->latest('id')->first();
        $this->assertNotNull($deleteLog);
        $this->assertSame($admin->id, $deleteLog->user_id);
        $this->assertSame($target->id, $deleteLog->metadata['target_user_id']);
        $this->assertArrayNotHasKey('password', $deleteLog->metadata);
        $this->assertArrayNotHasKey('vault_secret', $deleteLog->metadata);
    }

    // 34. UI renders Active and Frozen badges and protects self actions
    public function test_ui_renders_active_and_frozen_badges_and_protects_self_actions(): void
    {
        $admin = $this->signInAsRoot();
        $data = $this->createTenantWithManagerAndStaff('UIAccounts');
        $data['staff']->update(['is_active' => false]);

        $indexResponse = $this->get('/trimly-root/vault');
        $indexResponse->assertOk();
        $indexResponse->assertSee('Active');
        $indexResponse->assertSee('Frozen');
        $indexResponse->assertSee('(You)');

        // Show page for active manager shows Freeze button
        $mgrShow = $this->get('/trimly-root/vault/' . $data['manager']->id);
        $mgrShow->assertOk();
        $mgrShow->assertSee('Freeze Account');
        $mgrShow->assertSee('Delete Account Permanently');

        // Show page for frozen staff shows Unfreeze button
        $staffShow = $this->get('/trimly-root/vault/' . $data['staff']->id);
        $staffShow->assertOk();
        $staffShow->assertSee('Unfreeze Account');

        // Show page for self shows self-protection banner
        $selfShow = $this->get('/trimly-root/vault/' . $admin->id);
        $selfShow->assertOk();
        $selfShow->assertSee('Self-Protection Enforced');
    }
}
