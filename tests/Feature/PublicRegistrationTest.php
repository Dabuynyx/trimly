<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear(RateLimiter::availableIn('registration'));
    }

    protected function signInAsRoot(): User
    {
        $root = User::query()->updateOrCreate(
            ['email' => 'root@trimly.test'],
            [
                'name' => 'Trimly Root',
                'password' => Hash::make('RootPassword123!'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        $this->actingAs($root);

        return $root;
    }

    // 1. Availability when toggle is enabled
    public function test_registration_page_is_available_when_toggle_is_enabled(): void
    {
        set_root_setting('general_allow_registration', true);

        $response = $this->get('/register');

        $response->assertOk();
        $response->assertViewIs('auth.register');
        $response->assertSee('Create your workspace');
        $response->assertSee('Your full name');
        $response->assertSee('Business / Workspace name');
        $response->assertSee('Email address');
        $response->assertSee('Password');
        $response->assertSee('Confirm password');
        $response->assertSee(route('workspace.login'));
    }

    // 2. Blocked when toggle is disabled
    public function test_registration_page_is_blocked_when_toggle_is_disabled(): void
    {
        set_root_setting('general_allow_registration', false);

        $response = $this->get('/register');

        $response->assertStatus(403);
        $response->assertViewIs('auth.registration-unavailable');
        $response->assertSee('Registration Unavailable');
        $response->assertSee('Public registration is currently unavailable');
    }

    // 3. Direct POST blocked server-side when toggle is disabled
    public function test_registration_post_is_blocked_server_side_when_toggle_is_disabled(): void
    {
        set_root_setting('general_allow_registration', false);

        $response = $this->post('/register', [
            'name' => 'Barber Owner',
            'business_name' => 'Blade & Fade',
            'email' => 'owner@bladeandfade.test',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseCount('tenants', 0);
        $this->assertDatabaseCount('users', 0);
    }

    // 4. Successful registration creates tenant and initial MANAGER user
    public function test_successful_registration_creates_tenant_and_initial_manager_user(): void
    {
        set_root_setting('general_allow_registration', true);

        $response = $this->post('/register', [
            'name' => 'Marcus Barber',
            'business_name' => 'Marcus Barbershop',
            'email' => 'marcus@barbershop.test',
            'password' => 'BarberPass123!',
            'password_confirmation' => 'BarberPass123!',
        ]);

        $response->assertRedirect(route('dashboard'));

        // Check exactly 1 tenant created
        $this->assertDatabaseCount('tenants', 1);
        $tenant = Tenant::first();
        $this->assertSame('Marcus Barbershop', $tenant->name);
        $this->assertSame('marcus-barbershop', $tenant->slug);
        $this->assertSame('active', $tenant->status);
        $this->assertTrue($tenant->is_active);

        // Check exactly 1 user created
        $this->assertDatabaseCount('users', 1);
        $user = User::first();
        $this->assertSame('Marcus Barber', $user->name);
        $this->assertSame('marcus@barbershop.test', $user->email);
        $this->assertSame('manager', $user->role);
        $this->assertSame($tenant->id, $user->tenant_id);
        $this->assertTrue($user->is_active);

        // Check branch and default website settings
        $this->assertDatabaseHas('branches', [
            'tenant_id' => $tenant->id,
            'name' => 'Marcus Barbershop - Main',
        ]);

        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'Marcus Barbershop',
        ]);

        // Check authenticated user
        $this->assertAuthenticatedAs($user);

        // Check audit log
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'public_registration_completed',
            'tenant_id' => $tenant->id,
            'category' => 'client_management',
        ]);
    }

    // 5. User has correct tenant_id and cannot access another tenant
    public function test_registered_user_cannot_access_another_tenant_data(): void
    {
        set_root_setting('general_allow_registration', true);

        // Register first tenant
        $this->post('/register', [
            'name' => 'Shop One Manager',
            'business_name' => 'Shop One',
            'email' => 'shop1@trimly.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $shop1Manager = User::where('email', 'shop1@trimly.test')->first();
        $shop1Tenant = $shop1Manager->tenant;

        // Create second tenant manually
        $shop2Tenant = Tenant::create([
            'name' => 'Shop Two',
            'slug' => 'shop-two',
            'status' => 'active',
        ]);

        $shop2Branch = Branch::create([
            'tenant_id' => $shop2Tenant->id,
            'name' => 'Shop Two Branch',
            'slug' => 'shop-two-branch',
            'is_active' => true,
        ]);

        // Accessing branch editing for Shop 2 as Shop 1 manager should fail/404
        $response = $this->actingAs($shop1Manager)->get("/branches/{$shop2Branch->id}/edit");
        $this->assertTrue(in_array($response->status(), [403, 404], true));
    }

    // 6. Passwords are hashed and vault_secret is encrypted
    public function test_registered_user_password_is_hashed_and_vault_secret_encrypted(): void
    {
        set_root_setting('general_allow_registration', true);

        $plainPassword = 'SuperSecretPassword2026!';

        $this->post('/register', [
            'name' => 'Secure Manager',
            'business_name' => 'Secure Shop',
            'email' => 'secure@trimly.test',
            'password' => $plainPassword,
            'password_confirmation' => $plainPassword,
        ]);

        $user = User::where('email', 'secure@trimly.test')->first();

        $this->assertNotSame($plainPassword, $user->password);
        $this->assertTrue(Hash::check($plainPassword, $user->password));
        $this->assertSame($plainPassword, Crypt::decryptString($user->vault_secret));
    }

    // 7. Validation failures do not create partial records
    public function test_validation_failures_do_not_create_partial_records(): void
    {
        set_root_setting('general_allow_registration', true);

        // Missing password confirmation
        $response = $this->post('/register', [
            'name' => 'Incomplete User',
            'business_name' => 'Broken Barbershop',
            'email' => 'broken@trimly.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Mismatched123!',
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertDatabaseCount('tenants', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('branches', 0);
    }

    // 8. Duplicate emails are rejected safely
    public function test_duplicate_email_registration_is_rejected(): void
    {
        set_root_setting('general_allow_registration', true);

        // Existing user with pre-existing tenant
        $existingTenant = Tenant::create([
            'name' => 'Existing Tenant',
            'slug' => 'existing-tenant',
            'status' => 'active',
        ]);

        User::create([
            'name' => 'Existing User',
            'email' => 'existing@trimly.test',
            'password' => Hash::make('Password123!'),
            'tenant_id' => $existingTenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $response = $this->post('/register', [
            'name' => 'Copycat User',
            'business_name' => 'Second Shop',
            'email' => 'existing@trimly.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors(['email']);
        // Only the initial existing tenant should exist; no second tenant created
        $this->assertDatabaseCount('tenants', 1);
        $this->assertDatabaseMissing('tenants', ['name' => 'Second Shop']);
    }

    // 9. Unauthorized role/tenant fields cannot be injected (no ROOT creation)
    public function test_unauthorized_role_and_tenant_fields_cannot_be_injected(): void
    {
        set_root_setting('general_allow_registration', true);

        $existingTenant = Tenant::create([
            'name' => 'Existing Company',
            'slug' => 'existing-company',
            'status' => 'active',
        ]);

        $response = $this->post('/register', [
            'name' => 'Malicious User',
            'business_name' => 'Injected Shop',
            'email' => 'attacker@trimly.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'root',
            'tenant_id' => $existingTenant->id,
            'is_admin' => true,
            'status' => 'bypassed',
        ]);

        $response->assertRedirect(route('dashboard'));

        $attacker = User::where('email', 'attacker@trimly.test')->first();
        $this->assertNotNull($attacker);
        $this->assertSame('manager', $attacker->role);
        $this->assertNotSame($existingTenant->id, $attacker->tenant_id);
        $this->assertNotSame('root', $attacker->role);
    }

    // 10. Rate limiting works according to project conventions
    public function test_rate_limiting_protects_registration_endpoint(): void
    {
        set_root_setting('general_allow_registration', true);

        // 10 requests allowed
        for ($i = 1; $i <= 10; $i++) {
            $response = $this->post('/register', [
                'name' => "Rate Attempt {$i}",
            ]);
            $this->assertNotSame(429, $response->status());
        }

        // 11th request throttled
        $response = $this->post('/register', [
            'name' => 'Rate Attempt 11',
        ]);

        $response->assertStatus(429);
    }

    // 11. Login page displays registration link when enabled
    public function test_login_page_displays_registration_link_when_enabled(): void
    {
        set_root_setting('general_allow_registration', true);

        $response = $this->get('/workspace/login');

        $response->assertOk();
        $response->assertSee('New to Trimly?');
        $response->assertSee('Create your workspace');
        $response->assertSee(route('workspace.register'));
    }

    // 12. Login page hides registration link when disabled
    public function test_login_page_hides_registration_link_when_disabled(): void
    {
        set_root_setting('general_allow_registration', false);

        $response = $this->get('/workspace/login');

        $response->assertOk();
        $response->assertDontSee('New to Trimly?');
        $response->assertDontSee(route('workspace.register'));
    }

    // 13. System Settings toggle persists and changes registration behavior
    public function test_system_settings_toggle_persists_and_changes_registration_behavior(): void
    {
        $this->signInAsRoot();

        // 1. Disable via ROOT
        $response = $this->post('/trimly-root/settings/general', [
            'allow_registration' => '0',
        ]);
        $response->assertRedirect();
        $this->assertFalse(\App\Services\RegistrationService::isRegistrationAllowed());

        // Verify guest is blocked
        Auth::logout();
        $this->get('/register')->assertStatus(403);

        // 2. Enable via ROOT
        $this->signInAsRoot();
        $response = $this->post('/trimly-root/settings/general', [
            'allow_registration' => '1',
        ]);
        $response->assertRedirect();
        $this->assertTrue(\App\Services\RegistrationService::isRegistrationAllowed());

        // Verify guest has access
        Auth::logout();
        $this->get('/register')->assertOk();
    }
}
