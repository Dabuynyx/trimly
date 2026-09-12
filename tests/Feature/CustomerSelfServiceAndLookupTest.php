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
}
