<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\TenantDomainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantDomainRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Service $serviceA;
    protected User $managerA;
    protected User $customerUserA;
    protected Customer $customerA;
    protected User $rootUser;

    protected function setUp(): void
    {
        parent::setUp();
        TenantDomainService::reset();

        // Tenant A with custom domain
        $this->tenantA = Tenant::create([
            'name' => 'Elite Cuts Studio',
            'slug' => 'elite-cuts',
            'domain' => 'elitecuts.com',
            'status' => 'active',
            'is_active' => true,
        ]);

        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'online_booking'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'website'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'branches'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'staff'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'customers'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'services'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'appointments'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'reports'], ['enabled' => true]);

        WebsiteSetting::create([
            'tenant_id' => $this->tenantA->id,
            'key' => 'brand_name',
            'value' => 'Elite Cuts Studio',
        ]);

        $this->branchA = Branch::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Main Branch',
            'slug' => 'main-branch',
            'is_active' => true,
        ]);

        $this->serviceA = Service::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Classic Cut',
            'duration_minutes' => 30,
            'price_cents' => 2500,
            'status' => 'active',
        ]);

        $this->managerA = User::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'name' => 'Arthur Manager',
            'email' => 'manager@elitecuts.com',
            'password' => bcrypt('password123'),
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->customerUserA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Charlie Customer',
            'email' => 'charlie@client.com',
            'password' => bcrypt('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->customerA = Customer::create([
            'tenant_id' => $this->tenantA->id,
            'user_id' => $this->customerUserA->id,
            'branch_id' => $this->branchA->id,
            'name' => 'Charlie Customer',
            'email' => 'charlie@client.com',
            'phone' => '+1 555-0101',
            'status' => 'active',
        ]);

        // Tenant B (different tenant for cross-tenant isolation testing)
        $this->tenantB = Tenant::create([
            'name' => 'Tokyo Cuts',
            'slug' => 'tokyo-cuts',
            'domain' => 'tokyocuts.jp',
            'status' => 'active',
            'is_active' => true,
        ]);

        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantB->id, 'feature' => 'online_booking'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantB->id, 'feature' => 'website'], ['enabled' => true]);

        // Platform Root Admin
        $this->rootUser = User::create([
            'name' => 'Trimly Root Admin',
            'email' => 'root@trimly.com',
            'password' => bcrypt('RootPass123!'),
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);
    }

    protected function tearDown(): void
    {
        TenantDomainService::reset();
        parent::tearDown();
    }

    public function test_localhost_root_redirects_to_login(): void
    {
        $response = $this->get('http://localhost:8000/');
        $response->assertRedirect('http://localhost:8000/workspace/login');
    }

    public function test_127_0_0_1_root_redirects_to_login(): void
    {
        $response = $this->get('http://127.0.0.1:8000/');
        $response->assertRedirect('http://127.0.0.1:8000/workspace/login');
    }

    public function test_customer_domain_resolves_to_tenant_public_website(): void
    {
        $response = $this->get('http://elitecuts.com/');
        $response->assertOk();
        $response->assertViewIs('website.show');
        $response->assertSee('Elite Cuts Studio');
    }

    public function test_customer_domain_with_port_resolves_to_tenant_public_website(): void
    {
        $response = $this->get('http://elitecuts.com:8000/');
        $response->assertOk();
        $response->assertViewIs('website.show');
        $response->assertSee('Elite Cuts Studio');
    }

    public function test_customer_domain_portal_redirects_to_customer_login(): void
    {
        $response = $this->get('http://elitecuts.com/portal');
        $response->assertRedirect('http://elitecuts.com/portal/elite-cuts/login');
    }

    public function test_customer_domain_portal_login_alias_redirects_to_customer_login(): void
    {
        $response = $this->get('http://elitecuts.com/portal/login');
        $response->assertRedirect('http://elitecuts.com/portal/elite-cuts/login');
    }

    public function test_customer_domain_portal_register_alias_redirects_to_customer_register(): void
    {
        $response = $this->get('http://elitecuts.com/portal/register');
        $response->assertRedirect('http://elitecuts.com/portal/elite-cuts/register');
    }

    public function test_customer_domain_portal_dashboard_alias_redirects_to_customer_dashboard(): void
    {
        $response = $this->get('http://elitecuts.com/portal/dashboard');
        $response->assertRedirect('http://elitecuts.com/portal/elite-cuts/dashboard');
    }

    public function test_customer_domain_booking_redirects_to_customer_booking(): void
    {
        $response = $this->get('http://elitecuts.com/booking');
        $response->assertRedirect('http://elitecuts.com/booking/elite-cuts');
    }

    public function test_customer_domain_shop_redirects_to_tenant_website(): void
    {
        $response = $this->get('http://elitecuts.com/shop');
        $response->assertRedirect('http://elitecuts.com/shop/elite-cuts');
    }

    public function test_customer_domain_login_returns_404(): void
    {
        $response = $this->get('http://elitecuts.com/login');
        $response->assertNotFound();
    }

    public function test_customer_domain_post_login_returns_404(): void
    {
        $response = $this->post('http://elitecuts.com/login', [
            'email' => 'manager@elitecuts.com',
            'password' => 'password123',
        ]);
        $response->assertNotFound();
    }

    public function test_customer_domain_register_redirects_to_customer_portal_register(): void
    {
        $response = $this->get('http://elitecuts.com/register');
        $response->assertRedirect('http://elitecuts.com/portal/elite-cuts/register');
    }

    public function test_customer_domain_never_resolves_to_dashboard(): void
    {
        // Unauthenticated
        $this->get('http://elitecuts.com/dashboard')->assertNotFound();

        // As Customer
        $this->actingAs($this->customerUserA)
            ->get('http://elitecuts.com/dashboard')
            ->assertNotFound();

        // As Manager
        $this->actingAs($this->managerA)
            ->get('http://elitecuts.com/dashboard')
            ->assertNotFound();

        // As Root
        $this->actingAs($this->rootUser)
            ->get('http://elitecuts.com/dashboard')
            ->assertNotFound();
    }

    public function test_customer_domain_never_resolves_to_trimly_root(): void
    {
        // Unauthenticated
        $this->get('http://elitecuts.com/trimly-root')->assertNotFound();

        // As Customer
        $this->actingAs($this->customerUserA)
            ->get('http://elitecuts.com/trimly-root')
            ->assertNotFound();

        // As Manager
        $this->actingAs($this->managerA)
            ->get('http://elitecuts.com/trimly-root')
            ->assertNotFound();

        // As Root
        $this->actingAs($this->rootUser)
            ->get('http://elitecuts.com/trimly-root')
            ->assertNotFound();
    }

    public function test_customer_domain_never_resolves_to_management_resource_routes(): void
    {
        $this->get('http://elitecuts.com/staff')->assertNotFound();
        $this->get('http://elitecuts.com/services')->assertNotFound();
        $this->get('http://elitecuts.com/customers')->assertNotFound();
        $this->get('http://elitecuts.com/branches')->assertNotFound();
        $this->get('http://elitecuts.com/reports')->assertNotFound();
        $this->get('http://elitecuts.com/settings')->assertNotFound();
    }

    public function test_customer_domain_blocks_cross_tenant_access(): void
    {
        // On elitecuts.com (Tenant A), accessing tokyo-cuts (Tenant B) must return 404
        $this->get('http://elitecuts.com/portal/tokyo-cuts/login')->assertNotFound();
        $this->get('http://elitecuts.com/booking/tokyo-cuts')->assertNotFound();
        $this->get('http://elitecuts.com/shop/tokyo-cuts')->assertNotFound();
        $this->get('http://elitecuts.com/tokyo-cuts')->assertNotFound();
    }

    public function test_customer_portal_remains_under_portal_tenant_on_local_tenant_url(): void
    {
        // Localhost
        $response = $this->get('http://localhost:8000/portal/elite-cuts/login');
        $response->assertOk();
        $response->assertViewIs('portal.login');
        $response->assertSee('Elite Cuts Studio');

        // 127.0.0.1
        $response2 = $this->get('http://127.0.0.1:8000/portal/elite-cuts/login');
        $response2->assertOk();
        $response2->assertViewIs('portal.login');
        $response2->assertSee('Elite Cuts Studio');

        // Portal without slug on localhost returns 404
        $this->get('http://localhost:8000/portal')->assertNotFound();
        $this->get('http://127.0.0.1:8000/portal')->assertNotFound();
    }

    public function test_customer_authentication_flow_stays_in_customer_portal_context(): void
    {
        // Sign in on customer domain
        $response = $this->post('http://elitecuts.com/portal/elite-cuts/login', [
            'email' => 'charlie@client.com',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('http://elitecuts.com/portal/elite-cuts/dashboard');
        $this->assertAuthenticatedAs($this->customerUserA);

        // Access customer dashboard on customer domain
        $dashResponse = $this->get('http://elitecuts.com/portal/elite-cuts/dashboard');
        $dashResponse->assertOk();
        $dashResponse->assertViewIs('portal.dashboard');
        $dashResponse->assertSee('Customer Portal');
        $dashResponse->assertSee('Charlie Customer');

        // Access profile on customer domain
        $profileResponse = $this->get('http://elitecuts.com/portal/elite-cuts/profile');
        $profileResponse->assertOk();
        $profileResponse->assertViewIs('portal.profile');

        // Logout on customer domain
        $logoutResponse = $this->post('http://elitecuts.com/portal/elite-cuts/logout');
        $logoutResponse->assertRedirect('http://elitecuts.com/portal/elite-cuts/login');
        $this->assertGuest();
    }

    public function test_manager_login_reaches_dashboard_on_platform_hosts(): void
    {
        // Localhost workspace login
        $response = $this->post('http://localhost:8000/workspace/login', [
            'email' => 'manager@elitecuts.com',
            'password' => 'password123',
        ]);
        $response->assertRedirect('http://localhost:8000/workspace/dashboard');

        // 127.0.0.1 workspace login
        auth()->logout();
        $response2 = $this->post('http://127.0.0.1:8000/workspace/login', [
            'email' => 'manager@elitecuts.com',
            'password' => 'password123',
        ]);
        $response2->assertRedirect('http://127.0.0.1:8000/workspace/dashboard');
    }

    public function test_root_login_reaches_trimly_root_on_platform_hosts(): void
    {
        // Localhost
        $response = $this->post('http://localhost:8000/workspace/login', [
            'email' => 'root@trimly.com',
            'password' => 'RootPass123!',
        ]);
        $response->assertRedirect('http://localhost:8000/trimly-root');

        // 127.0.0.1
        auth()->logout();
        $response2 = $this->post('http://127.0.0.1:8000/workspace/login', [
            'email' => 'root@trimly.com',
            'password' => 'RootPass123!',
        ]);
        $response2->assertRedirect('http://127.0.0.1:8000/trimly-root');
    }

    public function test_customers_forbidden_from_administrative_routes_on_platform_host(): void
    {
        $this->actingAs($this->customerUserA);

        $this->get('http://localhost:8000/dashboard')->assertForbidden();
        $this->get('http://localhost:8000/staff')->assertForbidden();
        $this->get('http://localhost:8000/services')->assertForbidden();
        $this->get('http://localhost:8000/customers')->assertForbidden();
        $this->get('http://localhost:8000/branches')->assertForbidden();
        $this->get('http://localhost:8000/reports')->assertForbidden();
        $this->get('http://localhost:8000/settings')->assertForbidden();
        $this->get('http://localhost:8000/trimly-root')->assertForbidden();
    }

    public function test_workplace_users_forbidden_from_customer_portal_on_customer_domain(): void
    {
        $this->actingAs($this->managerA);
        $this->get('http://elitecuts.com/portal/elite-cuts/dashboard')->assertForbidden();

        $this->actingAs($this->rootUser);
        $this->get('http://elitecuts.com/portal/elite-cuts/dashboard')->assertForbidden();
    }

    public function test_t_slug_alias_redirects_to_tenant_home(): void
    {
        $response = $this->get('http://localhost:8000/t/elite-cuts');
        $response->assertRedirect('http://localhost:8000/elite-cuts');
    }

    public function test_unregistered_external_domain_returns_404(): void
    {
        $this->get('http://unregistered-barbershop-domain.com/')->assertNotFound();
        $this->get('http://unregistered-barbershop-domain.com/portal')->assertNotFound();
        $this->get('http://unregistered-barbershop-domain.com/booking')->assertNotFound();
    }
}
