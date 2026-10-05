<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPortalSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Service $service;
    protected User $manager;
    protected User $customerUser;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'The Crown Barbershop',
            'slug' => 'crown-barbershop',
            'status' => 'active',
            'is_active' => true,
        ]);

        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'online_booking'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'website'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'appointments'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'staff'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'customers'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'services'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'branches'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'reports'], ['enabled' => true]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Mayfair Branch',
            'slug' => 'mayfair',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Signature Haircut',
            'duration_minutes' => 45,
            'price_cents' => 3500,
            'status' => 'active',
        ]);

        $this->manager = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Arthur Manager',
            'email' => 'arthur@crownbarbershop.com',
            'password' => bcrypt('password123'),
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->customerUser = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Oliver Customer',
            'email' => 'oliver@example.com',
            'password' => bcrypt('ClientPass123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->customerUser->id,
            'branch_id' => $this->branch->id,
            'name' => 'Oliver Customer',
            'email' => 'oliver@example.com',
            'phone' => '+1 555-4321',
            'status' => 'active',
        ]);
    }

    public function test_customer_portal_renders_with_dedicated_customer_layout_and_header(): void
    {
        $this->actingAs($this->customerUser);

        $response = $this->get(route('customer.dashboard', $this->tenant->slug));

        $response->assertOk();
        $response->assertViewIs('portal.dashboard');

        // Verify Customer Portal dedicated branding and header
        $response->assertSee('Customer Portal');
        $response->assertSee('customer-portal-header');
        $response->assertSee('customer-brand');
        $response->assertSee('customer-nav');
        $response->assertSee('Oliver Customer');
        $response->assertSee('Appointments');
        $response->assertSee('Profile');
        $response->assertSee('+ Book Appointment');
        $response->assertSee('Sign Out');
    }

    public function test_customer_portal_never_shows_manager_sidebar_or_management_links(): void
    {
        $this->actingAs($this->customerUser);

        $response = $this->get(route('customer.dashboard', $this->tenant->slug));

        $response->assertOk();

        // Customer portal must NEVER render manager workplace navigation or sidebar
        $response->assertDontSee('<aside class="sidebar">', false);
        $response->assertDontSee('WORKSPACE');
        $response->assertDontSee('workspace-role');
        $response->assertDontSee('sidebar-logo');
        $response->assertDontSee('topbar-actions');

        // Customer portal must NEVER contain management links
        $response->assertDontSee('Audit Log');
        $response->assertDontSee(route('dashboard'));
        $response->assertDontSee(route('staff.index'));
        $response->assertDontSee(route('services.index'));
        $response->assertDontSee(route('branches.index'));
        $response->assertDontSee(route('reports.index'));
        $response->assertDontSee(route('settings.index'));
    }

    public function test_work_manager_portal_keeps_existing_sidebar_and_management_navigation(): void
    {
        $this->actingAs($this->manager);

        $this->get(route('dashboard'))->assertOk();

        $response = $this->get(route('workspace.dashboard'));

        $response->assertOk();

        // Work/Manager Portal keeps its existing sidebar and navigation
        $response->assertSee('sidebar');
        $response->assertSee('Trimly');
        $response->assertSee('WORKSPACE');
        $response->assertSee('Arthur Manager');
        $response->assertSee('Overview');
        $response->assertSee('Appointments');
        $response->assertSee('Customers');
        $response->assertSee('Services');
        $response->assertSee('Staff');
        $response->assertSee('Branches');
        $response->assertSee('Reports');
        $response->assertSee('Audit Log');
        $response->assertSee('Settings');
    }

    public function test_guest_customer_portal_shows_customer_navigation_and_no_manager_links(): void
    {
        $response = $this->get(route('customer.login', $this->tenant->slug));

        $response->assertOk();

        // Dedicated customer guest navigation
        $response->assertSee('customer-portal-header');
        $response->assertSee('Website');
        $response->assertSee('Find Booking');
        $response->assertSee('Book Now');
        $response->assertSee('Sign In');
        $response->assertSee('Register');

        // Must never see manager elements
        $response->assertDontSee('<aside class="sidebar">', false);
        $response->assertDontSee('WORKSPACE');
        $response->assertDontSee('Audit Log');
        $response->assertDontSee(route('dashboard'));
        $response->assertDontSee(route('staff.index'));
    }

    public function test_customer_user_is_strictly_forbidden_from_manager_routes(): void
    {
        $this->actingAs($this->customerUser);

        $this->get('/dashboard')->assertForbidden();
        $this->get('/workspace/dashboard')->assertForbidden();
        $this->get('/workspace/staff')->assertForbidden();
        $this->get('/staff')->assertForbidden();
        $this->get('/services')->assertForbidden();
        $this->get('/customers')->assertForbidden();
        $this->get('/branches')->assertForbidden();
        $this->get('/reports')->assertForbidden();
        $this->get('/settings')->assertForbidden();
    }

    public function test_authenticated_customer_visiting_workplace_login_is_redirected_to_customer_dashboard(): void
    {
        $this->actingAs($this->customerUser);

        // When logged in as a customer, visiting workspace login redirects to customer dashboard
        $responseWorkspace = $this->get(route('workspace.login'));
        $responseWorkspace->assertRedirect(route('customer.dashboard', $this->tenant->slug));
    }

    public function test_customer_logging_in_to_portal_is_never_redirected_to_trimly_root(): void
    {
        // Simulate a stale intended URL pointing to trimly-root
        session(['url.intended' => 'http://127.0.0.1:8000/trimly-root']);

        $response = $this->post(route('customer.login.submit', $this->tenant->slug), [
            'email' => 'oliver@example.com',
            'password' => 'ClientPass123!',
        ]);

        // Must redirect to customer dashboard, NEVER to /trimly-root
        $response->assertRedirect(route('customer.dashboard', $this->tenant->slug));
        $this->assertAuthenticatedAs($this->customerUser);
    }

    public function test_customer_logging_in_to_portal_preserves_valid_customer_portal_intended_url(): void
    {
        $intendedCustomerUrl = url("/portal/{$this->tenant->slug}/profile");
        session(['url.intended' => $intendedCustomerUrl]);

        $response = $this->post(route('customer.login.submit', $this->tenant->slug), [
            'email' => 'oliver@example.com',
            'password' => 'ClientPass123!',
        ]);

        $response->assertRedirect($intendedCustomerUrl);
    }

    public function test_work_manager_user_logging_in_is_never_redirected_to_trimly_root(): void
    {
        // Stale intended URL pointing to trimly-root
        session(['url.intended' => 'http://127.0.0.1:8000/trimly-root']);

        // Workspace login redirects to workspace.dashboard
        $workspaceResponse = $this->post(route('workspace.login.submit'), [
            'email' => 'arthur@crownbarbershop.com',
            'password' => 'password123',
        ]);
        $workspaceResponse->assertRedirect(route('workspace.dashboard'));
        $this->assertAuthenticatedAs($this->manager);
    }

    public function test_root_user_logging_in_stays_in_trimly_root(): void
    {
        $rootUser = User::create([
            'name' => 'Platform Root',
            'email' => 'superadmin@trimly.com',
            'password' => bcrypt('RootPass123!'),
            'role' => 'root',
            'is_active' => true,
        ]);

        $response = $this->post(route('workspace.login.submit'), [
            'email' => 'superadmin@trimly.com',
            'password' => 'RootPass123!',
        ]);

        $response->assertRedirect(route('platform.dashboard'));
        $this->assertAuthenticatedAs($rootUser);
    }

    public function test_customer_credentials_on_workplace_login_are_rejected_and_redirected_to_customer_portal(): void
    {
        $response = $this->from(route('workspace.login'))->post(route('workspace.login.submit'), [
            'email' => 'oliver@example.com',
            'password' => 'ClientPass123!',
        ]);

        // Customer credentials submitted to workplace login must be strictly rejected,
        // must never authenticate into workplace, and must redirect to the customer portal login with an error
        $response->assertRedirect(route('customer.login', $this->tenant->slug));
        $response->assertSessionHas('error', "Customer accounts must sign in through their shop's Customer Portal.");
        $this->assertGuest();

        $follow = $this->get(route('customer.login', $this->tenant->slug));
        $follow->assertSee("Customer accounts must sign in through their shop&#039;s Customer Portal.", false);
    }
}
