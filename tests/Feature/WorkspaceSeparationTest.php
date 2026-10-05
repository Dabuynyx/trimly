<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorkspaceSeparationTest extends TestCase
{
    use RefreshDatabase;

    // =========================================================================
    // TEST 1: Unauthenticated user cannot access /trimly-root
    // =========================================================================
    public function test_unauthenticated_user_cannot_access_trimly_admin(): void
    {
        $this->get('/trimly-root')->assertRedirect('/workspace/login');
        $this->get('/trimly-root/clients')->assertRedirect('/workspace/login');
        $this->get('/trimly-root/features')->assertRedirect('/workspace/login');
        $this->get('/trimly-root/audit')->assertRedirect('/workspace/login');
    }

    // =========================================================================
    // TEST 2: Unauthenticated user cannot access /dashboard
    // =========================================================================
    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/workspace/login');
        $this->get('/appointments')->assertRedirect('/workspace/login');
        $this->get('/customers')->assertRedirect('/workspace/login');
    }

    // =========================================================================
    // TEST 3: Root login redirects to /trimly-root
    // =========================================================================
    public function test_root_login_redirects_to_trimly_admin(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('password'),
            'is_active' => true,
            'role' => 'root',
            'tenant_id' => null,
        ]);

        $response = $this->post('/workspace/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($admin);
    }

    // =========================================================================
    // TEST 4: Tenant Manager login redirects to /dashboard
    // =========================================================================
    public function test_tenant_manager_login_redirects_to_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'TrimlyDemo!2026',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($owner);
    }

    // =========================================================================
    // TEST 5: Tenant Manager gets forbidden from /trimly-root
    // =========================================================================
    public function test_tenant_manager_cannot_access_trimly_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->get('/trimly-root')->assertStatus(403);
        $this->get('/trimly-root/clients')->assertStatus(403);
        $this->get('/trimly-root/features')->assertStatus(403);
        $this->get('/trimly-root/audit')->assertStatus(403);
    }

    // =========================================================================
    // TEST 6: Root accessing /dashboard redirects to /trimly-root
    // =========================================================================
    public function test_root_cannot_access_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);
        $this->actingAs($admin);

        $this->get('/dashboard')->assertRedirect('/trimly-root');
    }

    // =========================================================================
    // TEST 7: Root accessing /customers redirects to /trimly-root
    // =========================================================================
    public function test_root_cannot_access_customers(): void
    {
        $admin = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);
        $this->actingAs($admin);

        $this->get('/customers')->assertRedirect('/trimly-root');
    }

    // =========================================================================
    // TEST 8: Root accessing /appointments redirects to /trimly-root
    // =========================================================================
    public function test_root_cannot_access_appointments(): void
    {
        $admin = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);
        $this->actingAs($admin);

        $this->get('/appointments')->assertRedirect('/trimly-root');
    }

    // =========================================================================
    // TEST 9: Tenant Manager cannot access another tenant's data
    // =========================================================================
    public function test_tenant_manager_cannot_access_another_tenant_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantB = Tenant::factory()->create(['name' => 'Competitor Salon']);
        $branchB = \App\Models\Branch::factory()->create(['tenant_id' => $tenantB->id, 'name' => 'Competitor Branch']);
        $customerB = \App\Models\Customer::factory()->create(['tenant_id' => $tenantB->id, 'name' => 'Competitor Customer']);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->actingAs($tenantA);

        $this->get('/branches')->assertOk()->assertDontSee('Competitor Branch');
        $this->get('/customers')->assertOk()->assertDontSee('Competitor Customer');
    }

    // =========================================================================
    // TEST 10: Tenant Manager still accesses their own dashboard correctly
    // =========================================================================
    public function test_tenant_manager_can_access_own_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertViewIs('dashboard.index');
        $response->assertSee($owner->tenant->name);
    }

    // =========================================================================
    // TEST 11: Root account has tenant_id = null
    // =========================================================================
    public function test_root_account_has_null_tenant_id(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'root@trimly.com')->firstOrFail();

        $this->assertSame('root', $admin->role);
        $this->assertNull($admin->tenant_id);
    }

    // =========================================================================
    // TEST 12: Tenant Manager account has valid tenant association
    // =========================================================================
    public function test_tenant_manager_account_has_valid_tenant_association(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $this->assertSame('manager', $owner->role);
        $this->assertNotNull($owner->tenant_id);
    }

    // =========================================================================
    // TEST 13: Direct URL access cannot bypass either boundary
    // =========================================================================
    public function test_direct_url_access_cannot_bypass_boundaries(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $admin = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        $this->actingAs($owner);
        $this->get('/trimly-root')->assertStatus(403);
        $this->get('/trimly-root/clients')->assertStatus(403);
        $this->get('/trimly-root/features')->assertStatus(403);

        $this->actingAs($admin);
        $this->get('/dashboard')->assertRedirect('/trimly-root');
        $this->get('/appointments')->assertRedirect('/trimly-root');
        $this->get('/customers')->assertRedirect('/trimly-root');
        $this->get('/branches')->assertRedirect('/trimly-root');
        $this->get('/staff')->assertRedirect('/trimly-root');
        $this->get('/services')->assertRedirect('/trimly-root');
        $this->get('/payments')->assertRedirect('/trimly-root');
        $this->get('/reports')->assertRedirect('/trimly-root');
        $this->get('/settings')->assertRedirect('/trimly-root');
    }

    // =========================================================================
    // TEST 14: Root with tenant_id is rejected from platform routes
    // =========================================================================
    public function test_root_with_tenant_id_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenant = Tenant::first();
        $admin = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => $tenant->id,
        ]);
        $this->actingAs($admin);

        $this->get('/trimly-root')->assertStatus(403);
    }

    // =========================================================================
    // TEST 15: User without tenant_id is rejected from tenant workspace
    // =========================================================================
    public function test_user_without_tenant_is_rejected_from_workspace(): void
    {
        $user = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
            'tenant_id' => null,
        ]);
        $this->actingAs($user);

        $this->get('/dashboard')->assertStatus(403);
        $this->get('/appointments')->assertStatus(403);
        $this->get('/customers')->assertStatus(403);
    }

    // =========================================================================
    // TEST 16: Tenant Manager redirected to dashboard after attempted platform access
    // =========================================================================
    public function test_tenant_manager_login_redirects_to_dashboard_after_platform_attempt(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $this->actingAs($owner);
        $response = $this->get('/trimly-root');
        $response->assertStatus(403);

        $this->post('/workspace/logout')->assertRedirect('/workspace/login');

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'TrimlyDemo!2026',
        ]);

        $response->assertRedirect('/workspace/dashboard');
    }

    // =========================================================================
    // TEST 17: Seeded root login and access
    // =========================================================================
    public function test_seeded_root_can_login_and_access_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'root@trimly.com')->firstOrFail();
        $this->assertSame('root', $admin->role);
        $this->assertNull($admin->tenant_id);

        $response = $this->post('/workspace/login', [
            'email' => 'root@trimly.com',
            'password' => 'root',
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($admin);

        $this->get('/trimly-root')->assertOk();
        $this->get('/trimly-root/clients')->assertOk();
    }

    // =========================================================================
    // TEST 18: Seeded tenant manager login and access
    // =========================================================================
    public function test_seeded_tenant_manager_can_login_and_access_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->assertSame('manager', $owner->role);
        $this->assertNotNull($owner->tenant_id);

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'TrimlyDemo!2026',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($owner);

        $this->get('/dashboard')->assertOk();
        $this->get('/appointments')->assertOk();
        $this->get('/customers')->assertOk();
    }

    protected function enableFeaturesForTenant(int $tenantId): void
    {
        $features = ['branches', 'staff', 'customers', 'services', 'appointments', 'payments'];
        foreach ($features as $feature) {
            \App\Models\TenantFeature::firstOrCreate([
                'tenant_id' => $tenantId,
                'feature' => $feature,
            ], [
                'enabled' => true,
            ]);
        }
    }
}
