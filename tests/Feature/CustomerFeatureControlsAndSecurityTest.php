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

class CustomerFeatureControlsAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Service $service;
    protected User $staff;
    protected Customer $customer;
    protected Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Elite Fade Lounge',
            'slug' => 'elite-fade',
            'status' => 'active',
            'is_active' => true,
        ]);

        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'online_booking'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'website'], ['enabled' => true]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Central Hub',
            'slug' => 'central-hub',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Skin Fade',
            'duration_minutes' => 30,
            'price_cents' => 3000,
            'status' => 'active',
        ]);

        $this->staff = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Sammy Barber',
            'email' => 'sammy@elitefade.com',
            'password' => bcrypt('password123'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            BusinessHour::create([
                'tenant_id' => $this->tenant->id,
                'branch_id' => $this->branch->id,
                'day_of_week' => $day,
                'is_closed' => false,
                'open_time' => '09:00',
                'close_time' => '18:00',
            ]);
        }

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Michael Customer',
            'email' => 'michael@customer.com',
            'phone' => '+1 555-2222',
            'status' => 'active',
        ]);

        $this->appointment = Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $this->customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => Carbon::today()->addDays(2)->toDateString(),
            'start_time' => '11:00',
            'end_time' => '11:30',
            'price_cents' => 3000,
            'status' => 'confirmed',
        ]);
    }

    public function test_disabled_online_booking_feature_blocks_customer_booking_routes(): void
    {
        TenantFeature::updateOrCreate(
            ['tenant_id' => $this->tenant->id, 'feature' => 'online_booking'],
            ['enabled' => false]
        );

        $this->get('/booking/elite-fade')->assertNotFound();
        $this->get('/booking/elite-fade/datetime')->assertNotFound();
        $this->get('/booking/elite-fade/details')->assertNotFound();
    }

    public function test_website_hides_booking_button_when_booking_feature_disabled(): void
    {
        TenantFeature::updateOrCreate(
            ['tenant_id' => $this->tenant->id, 'feature' => 'online_booking'],
            ['enabled' => false]
        );

        $response = $this->get('/elite-fade');
        $response->assertOk();
        $response->assertDontSee('Book an Appointment &rarr;', false);
    }

    public function test_reserved_slugs_in_booking_and_portal_routes_return_404(): void
    {
        // Reserved slug like 'login', 'dashboard', 'trimly-root' must not be processed as tenants
        $this->get('/booking/login')->assertNotFound();
        $this->get('/booking/register')->assertNotFound();
        $this->get('/booking/trimly-root')->assertNotFound();
        $this->get('/portal/dashboard/login')->assertNotFound();
    }

    public function test_suspended_or_inactive_tenant_returns_404_on_all_customer_routes(): void
    {
        $this->tenant->update([
            'status' => 'suspended',
            'is_active' => false,
        ]);

        $this->get('/elite-fade')->assertNotFound();
        $this->get('/booking/elite-fade')->assertNotFound();
        $this->get('/portal/elite-fade/login')->assertNotFound();
    }

    public function test_customer_confirmation_page_is_idor_protected(): void
    {
        // Visiting confirmation without token or authenticated ownership must be forbidden
        $response = $this->get("/booking/elite-fade/confirmation/{$this->appointment->booking_reference}");
        $response->assertForbidden();

        // Visiting with valid token succeeds
        $resWithToken = $this->get("/booking/elite-fade/confirmation/{$this->appointment->booking_reference}?token={$this->appointment->token}");
        $resWithToken->assertOk();
        $resWithToken->assertSee($this->appointment->booking_reference);
    }

    public function test_guest_cancel_cannot_be_exploited_with_wrong_token(): void
    {
        $response = $this->post("/booking/elite-fade/manage/{$this->appointment->booking_reference}/cancel", [
            'token' => 'attacker-fake-token',
        ]);

        $response->assertForbidden();
        $this->appointment->refresh();
        $this->assertSame('confirmed', is_string($this->appointment->status) ? $this->appointment->status : $this->appointment->status->value);
    }

    public function test_cross_tenant_branch_injection_is_rejected_on_store_staff(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Foreign Shop',
            'slug' => 'foreign-shop',
            'status' => 'active',
            'is_active' => true,
        ]);
        $foreignBranch = Branch::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Foreign Branch',
            'slug' => 'foreign-branch',
            'is_active' => true,
        ]);

        $this->withSession(['booking.service_id' => $this->service->id]);

        $response = $this->post('/booking/elite-fade/staff', [
            'branch_id' => $foreignBranch->id,
        ]);

        $response->assertNotFound();
    }

    public function test_customer_portal_login_rate_limiting(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/portal/elite-fade/login', [
                'email' => 'michael@customer.com',
                'password' => 'WrongPassword',
            ]);
        }

        // 7th attempt must be throttled with HTTP 429
        $response = $this->post('/portal/elite-fade/login', [
            'email' => 'michael@customer.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertStatus(429);
    }
}
