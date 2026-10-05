<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Customer;
use App\Models\Service;
use App\Models\StaffAvailability;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSelfServiceAndLookupTest extends TestCase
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
            'name' => 'Apex Barbers',
            'slug' => 'apex-barbers',
            'status' => 'active',
            'is_active' => true,
        ]);

        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'online_booking'], ['enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'website'], ['enabled' => true]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Uptown Branch',
            'slug' => 'uptown',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Executive Cut',
            'duration_minutes' => 30,
            'price_cents' => 3500,
            'status' => 'active',
        ]);

        $this->staff = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Leo Stylist',
            'email' => 'leo@apex.com',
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
            'name' => 'David Client',
            'email' => 'david@client.com',
            'phone' => '+1 555-4444',
            'status' => 'active',
        ]);

        $this->appointment = Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $this->customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => Carbon::today()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '10:30',
            'price_cents' => 3500,
            'status' => 'confirmed',
        ]);
    }

    public function test_guest_can_view_lookup_page(): void
    {
        $response = $this->get('/booking/apex-barbers/lookup');

        $response->assertOk();
        $response->assertViewIs('booking.lookup');
        $response->assertSee('Find Your Booking');
    }

    public function test_guest_lookup_with_correct_reference_and_phone_redirects_to_management(): void
    {
        $response = $this->post('/booking/apex-barbers/lookup', [
            'booking_reference' => $this->appointment->booking_reference,
            'phone' => '+1 555-4444',
        ]);

        $response->assertRedirect(route('booking.manage', [
            'tenant' => 'apex-barbers',
            'reference' => $this->appointment->booking_reference,
            'token' => $this->appointment->token,
        ]));
    }

    public function test_guest_lookup_with_reference_only_redirects_to_management(): void
    {
        $response = $this->post('/booking/apex-barbers/lookup', [
            'booking_reference' => $this->appointment->booking_reference,
        ]);

        $response->assertRedirect(route('booking.manage', [
            'tenant' => 'apex-barbers',
            'reference' => $this->appointment->booking_reference,
            'token' => $this->appointment->token,
        ]));
    }

    public function test_guest_lookup_with_wrong_phone_or_reference_fails_without_enumeration(): void
    {
        $response = $this->post('/booking/apex-barbers/lookup', [
            'booking_reference' => $this->appointment->booking_reference,
            'phone' => '+1 999-0000', // incorrect phone
        ]);

        $response->assertSessionHasErrors(['booking_reference']);
    }

    public function test_guest_cannot_manage_appointment_without_valid_token(): void
    {
        // Missing token -> 403
        $response = $this->get("/booking/apex-barbers/manage/{$this->appointment->booking_reference}");
        $response->assertForbidden();

        // Invalid token -> 403
        $responseWithBadToken = $this->get("/booking/apex-barbers/manage/{$this->appointment->booking_reference}?token=invalid-token-here");
        $responseWithBadToken->assertForbidden();
    }

    public function test_guest_can_view_management_page_with_valid_token(): void
    {
        $response = $this->get("/booking/apex-barbers/manage/{$this->appointment->booking_reference}?token={$this->appointment->token}");

        $response->assertOk();
        $response->assertViewIs('booking.manage');
        $response->assertSee($this->appointment->booking_reference);
        $response->assertSee('Executive Cut');
        $response->assertSee('Cancel Appointment');
    }

    public function test_guest_can_cancel_their_appointment(): void
    {
        $response = $this->post("/booking/apex-barbers/manage/{$this->appointment->booking_reference}/cancel", [
            'token' => $this->appointment->token,
        ]);

        $this->appointment->refresh();
        $this->assertSame('cancelled', is_string($this->appointment->status) ? $this->appointment->status : $this->appointment->status->value);
        $response->assertRedirect();
    }

    public function test_cannot_cancel_past_or_already_cancelled_appointment(): void
    {
        $this->appointment->update(['status' => 'cancelled']);

        $response = $this->post("/booking/apex-barbers/manage/{$this->appointment->booking_reference}/cancel", [
            'token' => $this->appointment->token,
        ]);

        $response->assertSessionHas('error');
    }

    public function test_guest_can_reschedule_appointment(): void
    {
        $newDate = Carbon::today()->addDays(3)->toDateString();

        $resPage = $this->get("/booking/apex-barbers/manage/{$this->appointment->booking_reference}/reschedule?token={$this->appointment->token}");
        $resPage->assertOk();
        $resPage->assertSee('Reschedule Appointment');

        $resSubmit = $this->post("/booking/apex-barbers/manage/{$this->appointment->booking_reference}/reschedule", [
            'token' => $this->appointment->token,
            'date' => $newDate,
            'start_time' => '14:00',
        ]);

        $this->appointment->refresh();
        $this->assertSame($newDate, is_object($this->appointment->date) ? $this->appointment->date->toDateString() : (string) $this->appointment->date);
        $this->assertStringStartsWith('14:00', (string) $this->appointment->start_time);
        $this->assertSame('14:30', substr((string) $this->appointment->end_time, 0, 5));
    }

    public function test_guest_cannot_reschedule_to_conflicting_slot(): void
    {
        $targetDate = Carbon::today()->addDays(3)->toDateString();

        // Create an existing conflicting appointment for the same staff at 15:00-15:30
        $otherCustomer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Other Client',
            'phone' => '+1 555-8888',
            'status' => 'active',
        ]);

        Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $otherCustomer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => $targetDate,
            'start_time' => '15:00',
            'end_time' => '15:30',
            'status' => 'confirmed',
        ]);

        $response = $this->post("/booking/apex-barbers/manage/{$this->appointment->booking_reference}/reschedule", [
            'token' => $this->appointment->token,
            'date' => $targetDate,
            'start_time' => '15:00',
        ]);

        $response->assertSessionHas('error');
    }

    public function test_guest_cannot_reschedule_outside_branch_hours(): void
    {
        $targetDate = Carbon::today()->addDays(3)->toDateString();

        $response = $this->post("/booking/apex-barbers/manage/{$this->appointment->booking_reference}/reschedule", [
            'token' => $this->appointment->token,
            'date' => $targetDate,
            'start_time' => '06:00', // Branch opens at 09:00
        ]);

        $response->assertSessionHas('error');
    }

    public function test_guest_cannot_reschedule_when_staff_is_not_working(): void
    {
        $targetDay = Carbon::today()->addDays(4);
        $targetDate = $targetDay->toDateString();
        $dayOfWeek = strtolower($targetDay->format('l'));

        StaffAvailability::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->staff->id,
            'day_of_week' => $dayOfWeek,
            'is_working' => false,
        ]);

        $response = $this->post("/booking/apex-barbers/manage/{$this->appointment->booking_reference}/reschedule", [
            'token' => $this->appointment->token,
            'date' => $targetDate,
            'start_time' => '11:00',
        ]);

        $response->assertSessionHas('error');
    }
}
