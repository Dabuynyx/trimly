<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\RootSetting;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Services\MaintenanceModeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerInterfaceMaintenanceLockTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Service $service;
    protected User $manager;
    protected User $staff;
    protected User $customerUser;
    protected Customer $customer;
    protected User $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        RootSetting::query()->updateOrCreate(
            ['key' => 'general_maintenance_mode'],
            ['value' => false]
        );
        RootSetting::query()->updateOrCreate(
            ['key' => 'maintenance_scope_workspaces'],
            ['value' => null]
        );
        RootSetting::query()->updateOrCreate(
            ['key' => 'maintenance_scope_public_booking'],
            ['value' => null]
        );

        $this->tenant = Tenant::where('slug', 'trimly-demo')->first();
        $this->tenant->update([
            'domain' => 'custom-barbershop.test',
            'is_active' => true,
            'status' => 'active',
        ]);

        $this->branch = Branch::where('tenant_id', $this->tenant->id)->first();

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Signature Haircut',
            'duration_minutes' => 30,
            'price_cents' => 3500,
            'status' => 'active',
        ]);

        $this->manager = User::where('email', 'demo@trimly.test')->first();

        $this->staff = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Demo Barber',
            'email' => 'barber@trimly.test',
            'password' => bcrypt('Secret!2026'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->customerUser = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Alex Customer',
            'email' => 'alex.customer@example.com',
            'password' => bcrypt('Customer!2026'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->customerUser->id,
            'branch_id' => $this->branch->id,
            'name' => 'Alex Customer',
            'email' => 'alex.customer@example.com',
            'phone' => '555-0199',
            'status' => 'active',
        ]);

        $this->root = User::query()->updateOrCreate(
            ['email' => 'maint-root@trimly.test'],
            [
                'name' => 'Maintenance Root Admin',
                'password' => bcrypt('Root!Pass2026'),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );

        foreach (['website', 'online_booking', 'customers', 'services', 'staff', 'appointments', 'branches'] as $feature) {
            TenantFeature::firstOrCreate(
                ['tenant_id' => $this->tenant->id, 'feature' => $feature],
                ['enabled' => true]
            );
        }
    }

    protected function enableMaintenance(): void
    {
        app(MaintenanceModeService::class)->enable(
            reason: 'Emergency Platform Security Upgrade',
            user: $this->root
        );
    }

    protected function disableMaintenance(): void
    {
        app(MaintenanceModeService::class)->disable($this->root);
    }

    /**
     * Requirement 1: Root users can still access the root dashboard during maintenance.
     */
    public function test_root_users_can_still_access_root_dashboard_during_maintenance(): void
    {
        $this->enableMaintenance();

        $this->actingAs($this->root);

        $this->get('/trimly-root')->assertOk();
        $this->get('/trimly-root/maintenance')->assertOk();
        $this->get('/trimly-root/clients')->assertOk();

        // Root can also access /workspace/login and is redirected to root console
        $this->get('/workspace/login')->assertRedirect('/trimly-root');

        // Root can inspect customer pages without being blocked
        $this->get('/booking/' . $this->tenant->slug)->assertOk();
        $this->get('/shop/' . $this->tenant->slug)->assertOk();
        $this->get('/portal/' . $this->tenant->slug . '/login')->assertOk();
    }

    /**
     * Requirement 2: Tenant managers and staff are blocked.
     */
    public function test_tenant_managers_and_staff_are_blocked_during_maintenance(): void
    {
        $this->enableMaintenance();

        // Tenant manager blocked from workspace
        $this->actingAs($this->manager);
        $this->get('/dashboard')->assertStatus(503);
        $this->get('/branches')->assertStatus(503);
        $this->get('/staff')->assertStatus(503);
        $this->get('/customers')->assertStatus(503);
        $this->get('/services')->assertStatus(503);
        $this->get('/appointments')->assertStatus(503);
        $this->get('/settings')->assertStatus(503);

        // Manager forbidden from root console
        $this->get('/trimly-root')->assertForbidden();

        // Staff blocked from workspace
        $this->actingAs($this->staff);
        $this->get('/dashboard')->assertStatus(503);
        $this->get('/appointments')->assertStatus(503);
        $this->get('/trimly-root')->assertForbidden();
    }

    /**
     * Requirement 3: Public tenant websites are blocked.
     */
    public function test_public_tenant_websites_are_blocked_during_maintenance(): void
    {
        $this->enableMaintenance();

        auth()->logout();
        $this->flushSession();

        // Public shop route /shop/{tenant}
        $shopResponse = $this->get('/shop/' . $this->tenant->slug);
        $shopResponse->assertStatus(503);
        $shopResponse->assertSee('Under Maintenance');

        // Public tenant root route /{tenant}
        $tenantHomeResponse = $this->get('/' . $this->tenant->slug);
        $tenantHomeResponse->assertStatus(503);
        $tenantHomeResponse->assertSee('Under Maintenance');

        // Custom domain root route /
        $customDomainResponse = $this->get('http://custom-barbershop.test/');
        $customDomainResponse->assertStatus(503);
        $customDomainResponse->assertSee('Under Maintenance');

        // Main domain root route / redirects to /workspace/login (which is open for root auth)
        $mainDomainResponse = $this->get('http://trimly.test/');
        $mainDomainResponse->assertRedirect('/workspace/login');
    }

    /**
     * Requirement 4: Booking, lookup, cancellation, and rescheduling routes are blocked.
     */
    public function test_booking_lookup_cancellation_and_rescheduling_routes_are_blocked(): void
    {
        $this->enableMaintenance();

        auth()->logout();
        $this->flushSession();

        $slug = $this->tenant->slug;

        // Booking index
        $this->get('/booking/' . $slug)->assertStatus(503);

        // Booking steps
        $this->get('/booking/' . $slug . '/staff')->assertStatus(503);
        $this->get('/booking/' . $slug . '/datetime')->assertStatus(503);
        $this->get('/booking/' . $slug . '/details')->assertStatus(503);

        // Lookup routes
        $this->get('/booking/' . $slug . '/lookup')->assertStatus(503);
        $this->post('/booking/' . $slug . '/lookup', [
            'booking_reference' => 'ABC123XYZ4',
            'phone' => '555-0199',
        ])->assertStatus(503);

        // Guest manage, reschedule, and cancellation routes
        $this->get('/booking/' . $slug . '/manage/ABC123XYZ4')->assertStatus(503);
        $this->post('/booking/' . $slug . '/manage/ABC123XYZ4/cancel', [
            'reason' => 'Need to cancel',
        ])->assertStatus(503);
        $this->get('/booking/' . $slug . '/manage/ABC123XYZ4/reschedule')->assertStatus(503);
        $this->post('/booking/' . $slug . '/manage/ABC123XYZ4/reschedule', [
            'date' => '2026-09-20',
            'start_time' => '10:00',
        ])->assertStatus(503);

        // Waitlist and calendar routes
        $this->post('/booking/' . $slug . '/waitlist', [
            'service_id' => $this->service->id,
            'customer_name' => 'Alex Customer',
            'customer_email' => 'alex@example.com',
            'customer_phone' => '555-0199',
            'preferred_date' => '2026-09-20',
        ])->assertStatus(503);

        $this->get('/booking/' . $slug . '/calendar/ABC123XYZ4')->assertStatus(503);
    }

    /**
     * Requirement 5: Customer registration, login, password reset, dashboard, and profile routes are blocked.
     */
    public function test_customer_registration_login_password_reset_dashboard_and_profile_are_blocked(): void
    {
        $this->enableMaintenance();

        $slug = $this->tenant->slug;

        // Unauthenticated customer portal routes
        $this->get('/portal/' . $slug . '/login')->assertStatus(503);
        $this->post('/portal/' . $slug . '/login', [
            'email' => 'alex.customer@example.com',
            'password' => 'Customer!2026',
        ])->assertStatus(503);

        $this->get('/portal/' . $slug . '/register')->assertStatus(503);
        $this->post('/portal/' . $slug . '/register', [
            'name' => 'New Customer',
            'email' => 'new.customer@example.com',
            'phone' => '555-9988',
            'password' => 'NewCustomer!2026',
            'password_confirmation' => 'NewCustomer!2026',
        ])->assertStatus(503);

        $this->get('/portal/' . $slug . '/forgot-password')->assertStatus(503);
        $this->post('/portal/' . $slug . '/forgot-password', [
            'email' => 'alex.customer@example.com',
        ])->assertStatus(503);

        $this->get('/portal/' . $slug . '/reset-password')->assertStatus(503);
        $this->post('/portal/' . $slug . '/reset-password', [
            'token' => 'sample-token',
            'email' => 'alex.customer@example.com',
            'password' => 'NewSecret!2026',
            'password_confirmation' => 'NewSecret!2026',
        ])->assertStatus(503);

        // Authenticated customer routes
        $this->actingAs($this->customerUser);

        $this->get('/portal/' . $slug)->assertStatus(503);
        $this->get('/portal/' . $slug . '/dashboard')->assertStatus(503);
        $this->get('/portal/' . $slug . '/appointments/ABC123XYZ4')->assertStatus(503);
        $this->post('/portal/' . $slug . '/appointments/ABC123XYZ4/cancel')->assertStatus(503);
        $this->get('/portal/' . $slug . '/appointments/ABC123XYZ4/reschedule')->assertStatus(503);
        $this->post('/portal/' . $slug . '/appointments/ABC123XYZ4/reschedule')->assertStatus(503);
        $this->post('/portal/' . $slug . '/waitlist/1/cancel')->assertStatus(503);
        $this->get('/portal/' . $slug . '/profile')->assertStatus(503);
        $this->put('/portal/' . $slug . '/profile', [
            'name' => 'Alex Updated',
            'phone' => '555-0100',
        ])->assertStatus(503);
        $this->get('/portal/' . $slug . '/profile/export')->assertStatus(503);
        $this->post('/portal/' . $slug . '/profile/delete', [
            'confirm_password' => 'Customer!2026',
        ])->assertStatus(503);
    }

    /**
     * Requirement 6: POST, JSON, and direct endpoint requests cannot bypass the lock.
     */
    public function test_post_json_and_direct_endpoint_requests_cannot_bypass_lock(): void
    {
        $this->enableMaintenance();

        $slug = $this->tenant->slug;

        // Direct booking POST
        $postService = $this->post('/booking/' . $slug . '/service', [
            'service_id' => $this->service->id,
        ]);
        $postService->assertStatus(503);

        // Direct booking staff POST
        $postStaff = $this->post('/booking/' . $slug . '/staff', [
            'staff_id' => $this->staff->id,
        ]);
        $postStaff->assertStatus(503);

        // Direct booking datetime POST
        $postDatetime = $this->post('/booking/' . $slug . '/datetime', [
            'date' => '2026-09-20',
            'start_time' => '10:00',
        ]);
        $postDatetime->assertStatus(503);

        // JSON requests
        $jsonBooking = $this->postJson('/booking/' . $slug . '/service', [
            'service_id' => $this->service->id,
        ]);
        $jsonBooking->assertStatus(503);
        $jsonBooking->assertJsonStructure(['message']);

        $jsonLogin = $this->postJson('/portal/' . $slug . '/login', [
            'email' => 'alex.customer@example.com',
            'password' => 'Customer!2026',
        ]);
        $jsonLogin->assertStatus(503);
        $jsonLogin->assertJsonStructure(['message']);
    }

    /**
     * Requirement 7: The maintenance response is consistent across browser and non-browser requests.
     */
    public function test_maintenance_response_is_consistent_across_browser_and_non_browser_requests(): void
    {
        $this->enableMaintenance();

        $slug = $this->tenant->slug;

        // Browser HTML request receives 503 and renders customer-specific maintenance blade
        $htmlResponse = $this->get('/booking/' . $slug);
        $htmlResponse->assertStatus(503);
        $htmlResponse->assertViewIs('maintenance');
        $htmlResponse->assertSee('Under Maintenance');
        $htmlResponse->assertSee('Online booking and customer services are temporarily unavailable');
        $htmlResponse->assertSee('Please check back shortly.');
        $htmlResponse->assertDontSee('Return to Login');
        $htmlResponse->assertDontSee(route('workspace.login'));

        // Non-browser / JSON request receives 503 JSON with structured message
        $jsonResponse = $this->getJson('/booking/' . $slug);
        $jsonResponse->assertStatus(503);
        $jsonResponse->assertJson([
            'message' => 'Online booking and customer services are temporarily unavailable due to scheduled maintenance. Please try again later.',
        ]);

        // Customer portal JSON request
        $jsonPortalResponse = $this->getJson('/portal/' . $slug . '/login');
        $jsonPortalResponse->assertStatus(503);
        $jsonPortalResponse->assertJson([
            'message' => 'Online booking and customer services are temporarily unavailable due to scheduled maintenance. Please try again later.',
        ]);
    }

    /**
     * Requirement 8: Maintenance mode disabled restores normal access.
     */
    public function test_maintenance_mode_disabled_restores_normal_access(): void
    {
        $this->enableMaintenance();

        $slug = $this->tenant->slug;

        // Verify locked during maintenance
        $this->get('/' . $slug)->assertStatus(503);
        $this->get('/booking/' . $slug)->assertStatus(503);
        $this->get('/portal/' . $slug . '/login')->assertStatus(503);

        // Disable maintenance mode
        $this->disableMaintenance();

        // Verify restored
        $this->get('/' . $slug)->assertOk();
        $this->get('/shop/' . $slug)->assertOk();
        $this->get('/booking/' . $slug)->assertOk();
        $this->get('/portal/' . $slug . '/login')->assertOk();

        // Workspace restored for tenant manager
        $this->actingAs($this->manager);
        $this->get('/dashboard')->assertOk();
        $this->get('/branches')->assertOk();
        $this->get('/staff')->assertOk();
        $this->get('/appointments')->assertOk();
    }

    /**
     * Requirement: Customer-facing maintenance responses do not show "Return to Login"
     * and do not expose internal staff/tenant routes across public tenant website,
     * booking, lookup, registration, login, and portal routes.
     */
    public function test_customer_facing_maintenance_responses_never_show_return_to_login_or_internal_links(): void
    {
        $this->enableMaintenance();

        $slug = $this->tenant->slug;

        auth()->logout();
        $this->flushSession();

        $customerUrls = [
            '/' . $slug,
            '/shop/' . $slug,
            'http://custom-barbershop.test/',
            '/booking/' . $slug,
            '/booking/' . $slug . '/services',
            '/booking/' . $slug . '/staff',
            '/booking/' . $slug . '/datetime',
            '/booking/' . $slug . '/details',
            '/booking/' . $slug . '/lookup',
            '/booking/' . $slug . '/manage/TRM-ABC12345',
            '/portal/' . $slug,
            '/portal/' . $slug . '/login',
            '/portal/' . $slug . '/register',
            '/portal/' . $slug . '/forgot-password',
            '/portal/' . $slug . '/reset-password',
        ];

        foreach ($customerUrls as $url) {
            $res = $this->get($url);
            $res->assertStatus(503);
            $res->assertViewIs('maintenance');
            $res->assertDontSee('Return to Login');
            $res->assertDontSee(route('workspace.login'));
            $res->assertDontSee('/dashboard');
            $res->assertDontSee('/trimly-root');
            $res->assertSee('Please check back shortly.');
            $res->assertSee('Service Under Maintenance');
        }

        // Authenticated customer visiting portal routes
        $this->actingAs($this->customerUser);
        $authPortalUrls = [
            '/portal/' . $slug,
            '/portal/' . $slug . '/dashboard',
            '/portal/' . $slug . '/profile',
        ];

        foreach ($authPortalUrls as $url) {
            $res = $this->get($url);
            $res->assertStatus(503);
            $res->assertViewIs('maintenance');
            $res->assertDontSee('Return to Login');
            $res->assertDontSee(route('workspace.login'));
            $res->assertDontSee('/dashboard');
            $res->assertSee('Please check back shortly.');
        }
    }

    /**
     * Requirement: Workspace/tenant maintenance responses still show "Return to Login".
     */
    public function test_tenant_workspace_maintenance_response_still_shows_return_to_login(): void
    {
        $this->enableMaintenance();

        $this->actingAs($this->manager);

        $res = $this->get('/dashboard');
        $res->assertStatus(503);
        $res->assertViewIs('maintenance');
        $res->assertSee('Return to Login');
        $res->assertSee(route('workspace.login'));
        $res->assertSee('Tenant workspaces are temporarily unavailable.');
    }
}
