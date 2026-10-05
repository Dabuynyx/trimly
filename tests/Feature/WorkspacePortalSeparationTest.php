<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\TenantDomainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspacePortalSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Tenant $otherTenant;
    protected Branch $branch;
    protected Service $service;
    protected User $manager;
    protected User $staff;
    protected User $customerUser;
    protected User $rootAdmin;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        TenantDomainService::reset();

        $this->tenant = Tenant::create([
            'name' => 'Royal Cuts',
            'slug' => 'royal-cuts',
            'domain' => 'royalcuts.com',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->otherTenant = Tenant::create([
            'name' => 'Other Barbershop',
            'slug' => 'other-barbershop',
            'domain' => 'otherbarbershop.com',
            'status' => 'active',
            'is_active' => true,
        ]);

        foreach (['online_booking', 'website', 'appointments', 'staff', 'customers', 'services', 'branches', 'reports'] as $feat) {
            TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => $feat], ['enabled' => true]);
            TenantFeature::updateOrCreate(['tenant_id' => $this->otherTenant->id, 'feature' => $feat], ['enabled' => true]);
        }

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Branch',
            'slug' => 'main',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Classic Cut',
            'duration_minutes' => 30,
            'price_cents' => 2500,
            'status' => 'active',
        ]);

        $this->manager = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Manager User',
            'email' => 'manager@royalcuts.com',
            'password' => bcrypt('ManagerPass123!'),
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->staff = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Staff User',
            'email' => 'staff@royalcuts.com',
            'password' => bcrypt('StaffPass123!'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->customerUser = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => bcrypt('CustomerPass123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->customerUser->id,
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'status' => 'active',
        ]);

        $this->rootAdmin = User::create([
            'name' => 'Root Admin',
            'email' => 'root@trimly.test',
            'password' => bcrypt('RootPass123!'),
            'role' => 'root',
            'is_active' => true,
        ]);
    }

    // ==========================================
    // 1. WORKSPACE AUTHENTICATION & ACCESS
    // ==========================================

    public function test_workspace_login_page_renders_successfully(): void
    {
        $response = $this->get('/workspace/login');
        $response->assertOk();
        $response->assertSee('/workspace/login');
    }

    public function test_manager_logs_in_via_workspace_login_and_reaches_workspace_dashboard(): void
    {
        $response = $this->post('/workspace/login', [
            'email' => 'manager@royalcuts.com',
            'password' => 'ManagerPass123!',
        ]);

        $response->assertRedirect(route('workspace.dashboard'));
        $this->assertAuthenticatedAs($this->manager);
    }

    public function test_staff_logs_in_via_workspace_login_and_reaches_workspace_dashboard(): void
    {
        $response = $this->post('/workspace/login', [
            'email' => 'staff@royalcuts.com',
            'password' => 'StaffPass123!',
        ]);

        $response->assertRedirect(route('workspace.dashboard'));
        $this->assertAuthenticatedAs($this->staff);
    }

    public function test_customer_credentials_are_rejected_from_workspace_login(): void
    {
        $response = $this->post('/workspace/login', [
            'email' => 'customer@example.com',
            'password' => 'CustomerPass123!',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('customer.login', $this->tenant->slug));
        $response->assertSessionHas('error');
    }

    public function test_customer_user_cannot_access_workspace_routes(): void
    {
        $this->actingAs($this->customerUser);

        $endpoints = [
            '/workspace/dashboard',
            '/workspace/appointments',
            '/workspace/customers',
            '/workspace/services',
            '/workspace/staff',
            '/workspace/branches',
            '/workspace/reports',
            '/workspace/settings',
            '/workspace/audit',
        ];

        foreach ($endpoints as $endpoint) {
            $response = $this->get($endpoint);
            $this->assertEquals(403, $response->getStatusCode(), "Customer was not blocked from {$endpoint}");
        }
    }

    public function test_authenticated_customer_visiting_workspace_login_is_redirected_to_customer_dashboard(): void
    {
        $this->actingAs($this->customerUser);

        $response = $this->get('/workspace/login');
        $response->assertRedirect(route('customer.dashboard', $this->tenant->slug));

        $legacyResponse = $this->get('/login');
        $legacyResponse->assertNotFound();
    }

    public function test_workspace_logout_redirects_to_workspace_login(): void
    {
        $this->actingAs($this->manager);

        $response = $this->post('/workspace/logout');
        $response->assertRedirect(route('workspace.login'));
        $this->assertGuest();
    }

    // ==========================================
    // 2. CUSTOMER PORTAL AUTHENTICATION & ACCESS
    // ==========================================

    public function test_customer_portal_login_page_renders_successfully(): void
    {
        $response = $this->get("/portal/{$this->tenant->slug}/login");
        $response->assertOk();
    }

    public function test_customer_logs_in_via_portal_and_reaches_customer_dashboard(): void
    {
        $response = $this->post("/portal/{$this->tenant->slug}/login", [
            'email' => 'customer@example.com',
            'password' => 'CustomerPass123!',
        ]);

        $response->assertRedirect(route('customer.dashboard', $this->tenant->slug));
        $this->assertAuthenticatedAs($this->customerUser);
    }

    public function test_manager_credentials_are_rejected_from_customer_portal_login(): void
    {
        $response = $this->post("/portal/{$this->tenant->slug}/login", [
            'email' => 'manager@royalcuts.com',
            'password' => 'ManagerPass123!',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_customer_portal_pages_are_accessible_to_authenticated_customer(): void
    {
        $this->actingAs($this->customerUser);

        $this->get("/portal/{$this->tenant->slug}/dashboard")->assertOk();
        $this->get("/portal/{$this->tenant->slug}/profile")->assertOk();
    }

    public function test_customer_dashboard_does_not_leak_workspace_or_root_navigation(): void
    {
        $this->actingAs($this->customerUser);

        $response = $this->get("/portal/{$this->tenant->slug}/dashboard");
        $response->assertOk();

        $response->assertDontSee('/workspace/login');
        $response->assertDontSee('/workspace/dashboard');
        $response->assertDontSee('/trimly-root');
        $response->assertDontSee('Platform Root');
    }

    public function test_workspace_dashboard_does_not_leak_customer_portal_navigation(): void
    {
        $this->actingAs($this->manager);

        $response = $this->get('/workspace/dashboard');
        $response->assertOk();

        $response->assertDontSee('/portal/' . $this->tenant->slug . '/dashboard');
        $response->assertSee('/workspace/appointments');
        $response->assertSee('/workspace/staff');
        $response->assertSee('/workspace/services');
    }

    // ==========================================
    // 3. CUSTOMER DOMAIN FAIL-CLOSED BOUNDARIES
    // ==========================================

    public function test_customer_domain_access_to_workspace_or_root_routes_returns_404(): void
    {
        $endpoints = [
            '/workspace/login',
            '/workspace/dashboard',
            '/workspace/appointments',
            '/workspace/staff',
            '/trimly-root',
            '/trimly-root/clients',
            '/trimly-root/features',
            '/dashboard',
            '/staff',
            '/services',
        ];

        foreach ($endpoints as $endpoint) {
            $response = $this->get("http://royalcuts.com{$endpoint}");
            $this->assertEquals(404, $response->getStatusCode(), "Customer domain did not fail-closed with 404 for {$endpoint}");
        }
    }

    public function test_customer_domain_resolves_public_website_and_portal(): void
    {
        $response = $this->get('http://royalcuts.com/');
        $response->assertOk();

        $loginResponse = $this->get('http://royalcuts.com/login');
        $loginResponse->assertNotFound();

        $portalResponse = $this->get('http://royalcuts.com/portal');
        $portalResponse->assertRedirect('http://royalcuts.com/portal/royal-cuts/login');

        $bookingResponse = $this->get('http://royalcuts.com/booking');
        $bookingResponse->assertRedirect('http://royalcuts.com/booking/royal-cuts');
    }

    public function test_customer_domain_cross_tenant_access_returns_404(): void
    {
        $this->get("http://royalcuts.com/portal/{$this->otherTenant->slug}/login")
            ->assertNotFound();

        $this->get("http://royalcuts.com/booking/{$this->otherTenant->slug}")
            ->assertNotFound();

        $this->get("http://royalcuts.com/{$this->otherTenant->slug}")
            ->assertNotFound();
    }

    // ==========================================
    // 4. PLATFORM HOST ROUTING
    // ==========================================

    public function test_login_returns_404_and_workspace_login_is_accessible(): void
    {
        $response = $this->withHeaders(['Host' => '127.0.0.1:8000'])->get('/login');
        $response->assertNotFound();

        $workspaceLogin = $this->withHeaders(['Host' => '127.0.0.1:8000'])->get('/workspace/login');
        $workspaceLogin->assertOk();

        $this->actingAs($this->manager);
        $dashResponse = $this->withHeaders(['Host' => '127.0.0.1:8000'])->get('/dashboard');
        $dashResponse->assertOk();
    }

    // ==========================================
    // 5. INTENDED URL CROSS-PORTAL PROTECTION
    // ==========================================

    public function test_customer_login_ignores_stale_workspace_intended_url(): void
    {
        session(['url.intended' => 'http://127.0.0.1:8000/workspace/dashboard']);

        $response = $this->post("/portal/{$this->tenant->slug}/login", [
            'email' => 'customer@example.com',
            'password' => 'CustomerPass123!',
        ]);

        $response->assertRedirect(route('customer.dashboard', $this->tenant->slug));
    }

    public function test_workspace_login_ignores_stale_customer_portal_intended_url(): void
    {
        session(['url.intended' => "http://127.0.0.1:8000/portal/{$this->tenant->slug}/profile"]);

        $response = $this->post('/workspace/login', [
            'email' => 'manager@royalcuts.com',
            'password' => 'ManagerPass123!',
        ]);

        $response->assertRedirect(route('workspace.dashboard'));
    }

    // ==========================================
    // 6. TENANT NOTIFICATION URL SANITIZATION
    // ==========================================

    public function test_tenant_domain_service_generates_platform_scoped_workspace_urls(): void
    {
        $request = \Illuminate\Http\Request::create('http://royalcuts.com/booking/royal-cuts', 'GET');
        $request->headers->set('Host', 'royalcuts.com');

        $workspaceUrl = TenantDomainService::workspaceUrl('/workspace/appointments', $request);

        $this->assertStringNotContainsString('royalcuts.com', $workspaceUrl);
        $this->assertStringContainsString('/workspace/appointments', $workspaceUrl);
    }
}
