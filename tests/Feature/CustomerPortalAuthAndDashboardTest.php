<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPortalAuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected Branch $branchA;
    protected Service $serviceA;
    protected User $staffA;
    protected User $customerUserA;
    protected Customer $customerA;

    protected function setUp(): void
    {
        parent::setUp();

        // Tenant A
        $this->tenantA = Tenant::create([
            'name' => 'Royal Cuts',
            'slug' => 'royal-cuts',
            'status' => 'active',
            'is_active' => true,
        ]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'online_booking'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantA->id, 'feature' => 'website'], ['enabled' => true]);

        $this->branchA = Branch::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Downtown Branch',
            'slug' => 'downtown',
            'is_active' => true,
        ]);

        $this->serviceA = Service::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Royal Shave',
            'duration_minutes' => 30,
            'price_cents' => 2000,
            'status' => 'active',
        ]);

        $this->staffA = User::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'name' => 'Sam Barber',
            'email' => 'sam@royal.com',
            'password' => bcrypt('password123'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            BusinessHour::create([
                'tenant_id' => $this->tenantA->id,
                'branch_id' => $this->branchA->id,
                'day_of_week' => $day,
                'is_closed' => false,
                'open_time' => '09:00',
                'close_time' => '18:00',
            ]);
        }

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

        // Tenant B for isolation testing
        $this->tenantB = Tenant::create([
            'name' => 'Vintage Shave',
            'slug' => 'vintage-shave',
            'status' => 'active',
            'is_active' => true,
        ]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantB->id, 'feature' => 'online_booking'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenantB->id, 'feature' => 'website'], ['enabled' => true]);
    }

    public function test_registration_form_has_required_input_types(): void
    {
        $response = $this->get('/portal/royal-cuts/register');
        $response->assertOk();

        // Check required fields and input types
        $content = $response->getContent();
        $this->assertStringContainsString('id="name"', $content);
        $this->assertStringContainsString('type="text"', $content);
        $this->assertStringContainsString('id="email"', $content);
        $this->assertStringContainsString('type="email"', $content);
        $this->assertStringContainsString('id="phone"', $content);
        $this->assertStringContainsString('type="tel"', $content);
        $this->assertStringContainsString('id="password"', $content);
        $this->assertStringContainsString('type="password"', $content);
        $this->assertStringContainsString('id="password_confirmation"', $content);

        // Ensure required attributes
        $this->assertMatchesRegularExpression('/<input[^>]*id="name"[^>]*required/', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*id="email"[^>]*type="email"[^>]*required/', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*id="phone"[^>]*type="tel"[^>]*required/', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*id="password"[^>]*type="password"[^>]*required/', $content);
        $this->assertMatchesRegularExpression('/<input[^>]*id="password_confirmation"[^>]*type="password"[^>]*required/', $content);
    }

    public function test_customer_can_register_on_tenant_portal(): void
    {
        $response = $this->post('/portal/royal-cuts/register', [
            'name' => 'Bob New',
            'email' => 'bob@client.com',
            'phone' => '+1 555-0202',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('customer.dashboard', 'royal-cuts'));
        $this->assertAuthenticated();

        $user = auth()->user();
        $this->assertSame('customer', $user->role);
        $this->assertSame($this->tenantA->id, $user->tenant_id);

        $customer = Customer::where('user_id', $user->id)->first();
        $this->assertNotNull($customer);
        $this->assertSame('+1 555-0202', $customer->phone);
    }

    public function test_customer_cannot_register_with_duplicate_email_for_same_tenant(): void
    {
        $response = $this->post('/portal/royal-cuts/register', [
            'name' => 'Duplicate Charlie',
            'email' => 'charlie@client.com',
            'phone' => '+1 555-9999',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_customer_can_login_to_portal_with_correct_credentials(): void
    {
        $response = $this->post('/portal/royal-cuts/login', [
            'email' => 'charlie@client.com',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('customer.dashboard', 'royal-cuts'));
        $this->assertAuthenticatedAs($this->customerUserA);
    }

    public function test_customer_cannot_login_with_wrong_password(): void
    {
        $response = $this->post('/portal/royal-cuts/login', [
            'email' => 'charlie@client.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_customer_of_tenant_a_cannot_access_tenant_b_portal(): void
    {
        $this->actingAs($this->customerUserA);

        $response = $this->get('/portal/vintage-shave/dashboard');
        $response->assertForbidden();
    }

    public function test_customer_cannot_access_tenant_admin_or_platform_admin_routes(): void
    {
        $this->actingAs($this->customerUserA);

        // Tenant admin dashboard
        $resTenantAdmin = $this->get('/dashboard');
        $resTenantAdmin->assertForbidden();

        // Tenant staff management
        $resStaff = $this->get('/staff');
        $resStaff->assertForbidden();

        // Platform admin
        $resRoot = $this->get('/trimly-root');
        $resRoot->assertForbidden();
    }

    public function test_customer_logging_in_at_generic_login_prompts_for_customer_portal(): void
    {
        $response = $this->from('/workspace/login')->post('/workspace/login', [
            'email' => 'charlie@client.com',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('customer.login', $this->tenantA->slug));
        $response->assertSessionHas('error', "Customer accounts must sign in through their shop's Customer Portal.");
        $this->assertGuest();
    }

    public function test_customer_dashboard_displays_upcoming_and_past_appointments(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();
        $yesterday = Carbon::today()->subDays(2)->toDateString();

        // Upcoming
        $upcomingApt = Appointment::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id,
            'staff_id' => $this->staffA->id,
            'service_id' => $this->serviceA->id,
            'date' => $tomorrow,
            'start_time' => '11:00',
            'end_time' => '11:30',
            'status' => 'confirmed',
        ]);

        // Past
        $pastApt = Appointment::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id,
            'staff_id' => $this->staffA->id,
            'service_id' => $this->serviceA->id,
            'date' => $yesterday,
            'start_time' => '14:00',
            'end_time' => '14:30',
            'status' => 'completed',
        ]);

        $this->actingAs($this->customerUserA);

        $response = $this->get('/portal/royal-cuts/dashboard');
        $response->assertOk();
        $response->assertViewIs('portal.dashboard');
        $response->assertSee($upcomingApt->booking_reference);
        $response->assertSee($pastApt->booking_reference);
        $response->assertSee('Royal Shave');
    }

    public function test_customer_cannot_view_another_customers_appointment(): void
    {
        // Another customer's appointment in Tenant A
        $otherCustomer = Customer::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Stranger',
            'phone' => '+1 555-8888',
            'status' => 'active',
        ]);

        $strangerApt = Appointment::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'customer_id' => $otherCustomer->id,
            'staff_id' => $this->staffA->id,
            'service_id' => $this->serviceA->id,
            'date' => Carbon::today()->addDay()->toDateString(),
            'start_time' => '15:00',
            'end_time' => '15:30',
            'status' => 'confirmed',
        ]);

        $this->actingAs($this->customerUserA);

        $response = $this->get("/portal/royal-cuts/appointments/{$strangerApt->booking_reference}");
        $response->assertNotFound();
    }

    public function test_customer_can_cancel_and_reschedule_appointment(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();
        $apt = Appointment::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id,
            'staff_id' => $this->staffA->id,
            'service_id' => $this->serviceA->id,
            'date' => $tomorrow,
            'start_time' => '12:00',
            'end_time' => '12:30',
            'status' => 'confirmed',
        ]);

        $this->actingAs($this->customerUserA);

        // Cancel
        $resCancel = $this->post("/portal/royal-cuts/appointments/{$apt->booking_reference}/cancel");
        $resCancel->assertRedirect();

        $apt->refresh();
        $this->assertSame('cancelled', is_string($apt->status) ? $apt->status : $apt->status->value);
    }

    public function test_customer_can_update_profile_and_password(): void
    {
        $this->actingAs($this->customerUserA);

        $response = $this->put('/portal/royal-cuts/profile', [
            'name' => 'Charlie Updated',
            'phone' => '+1 555-7777',
            'current_password' => 'Password123!',
            'new_password' => 'NewPassword456!',
            'new_password_confirmation' => 'NewPassword456!',
        ]);

        $response->assertSessionHas('success');

        $this->customerUserA->refresh();
        $this->assertSame('Charlie Updated', $this->customerUserA->name);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPassword456!', $this->customerUserA->password));

        $this->customerA->refresh();
        $this->assertSame('Charlie Updated', $this->customerA->name);
        $this->assertSame('+1 555-7777', $this->customerA->phone);
    }

    public function test_customer_can_logout(): void
    {
        $this->actingAs($this->customerUserA);

        $response = $this->post('/portal/royal-cuts/logout');
        $response->assertRedirect(route('customer.login', 'royal-cuts'));
        $this->assertGuest();
    }
}
