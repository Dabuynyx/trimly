<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantDomainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WorkspaceLoginCanonicalRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $manager;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create([
            'name' => 'Barber King',
            'slug' => 'barber-king',
            'domain' => 'barberking.com',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->manager = User::factory()->create([
            'email' => 'manager@barberking.com',
            'password' => Hash::make('Secret123!'),
            'role' => 'manager',
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ]);

        $this->customer = User::factory()->create([
            'email' => 'client@example.com',
            'password' => Hash::make('ClientPass123!'),
            'role' => 'customer',
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ]);

        TenantDomainService::reset();
    }

    protected function tearDown(): void
    {
        TenantDomainService::reset();
        parent::tearDown();
    }

    public function test_generic_login_named_route_does_not_exist(): void
    {
        $this->assertFalse(Route::has('login'), "Route name 'login' must not exist.");
        $this->assertFalse(Route::has('login.submit'), "Route name 'login.submit' must not exist.");
        $this->assertTrue(Route::has('workspace.login'), "Route name 'workspace.login' must exist.");
        $this->assertTrue(Route::has('workspace.login.submit'), "Route name 'workspace.login.submit' must exist.");
    }

    public function test_get_login_returns_404(): void
    {
        $response = $this->get('/login');
        $response->assertNotFound();
    }

    public function test_post_login_returns_404(): void
    {
        $response = $this->post('/login', [
            'email' => 'manager@barberking.com',
            'password' => 'Secret123!',
        ]);
        $response->assertNotFound();
    }

    public function test_customer_domain_login_returns_404(): void
    {
        $response = $this->get('http://barberking.com/login');
        $response->assertNotFound();

        $postResponse = $this->post('http://barberking.com/login', [
            'email' => 'manager@barberking.com',
            'password' => 'Secret123!',
        ]);
        $postResponse->assertNotFound();
    }

    public function test_platform_root_redirects_to_workspace_login(): void
    {
        $response = $this->get('http://localhost:8000/');
        $response->assertRedirect('http://localhost:8000/workspace/login');

        $ipResponse = $this->get('http://127.0.0.1:8000/');
        $ipResponse->assertRedirect('http://127.0.0.1:8000/workspace/login');
    }

    public function test_workspace_login_renders_successfully(): void
    {
        $response = $this->get('http://127.0.0.1:8000/workspace/login');
        $response->assertOk();
        $response->assertViewIs('auth.login');
        $response->assertSee(route('workspace.login.submit'));
    }

    public function test_workspace_login_authenticates_manager_and_redirects_to_workspace_dashboard(): void
    {
        $response = $this->post('http://127.0.0.1:8000/workspace/login', [
            'email' => 'manager@barberking.com',
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('workspace.dashboard'));
        $this->assertAuthenticatedAs($this->manager);
    }

    public function test_guest_redirects_to_workspace_login(): void
    {
        $response = $this->get('http://127.0.0.1:8000/workspace/appointments');
        $response->assertRedirect('http://127.0.0.1:8000/workspace/login');
    }

    public function test_customer_portal_login_remains_active(): void
    {
        $response = $this->get('http://127.0.0.1:8000/portal/barber-king/login');
        $response->assertOk();
        $response->assertViewIs('portal.login');
    }
}
