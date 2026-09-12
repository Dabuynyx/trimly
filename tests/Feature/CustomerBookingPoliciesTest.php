<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerBookingPoliciesTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Service $service;
    protected User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Barber Kings',
            'slug' => 'barber-kings',
            'is_active' => true,
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Downtown Branch',
            'slug' => 'downtown-branch',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Classic Fade',
            'duration_minutes' => 30,
            'price_cents' => 3000,
            'status' => 'active',
        ]);

        $this->staff = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'John Barber',
            'email' => 'john@barberkings.test',
            'password' => bcrypt('secret123'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        // Create business hours for every day
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            BusinessHour::create([
                'tenant_id' => $this->tenant->id,
                'branch_id' => $this->branch->id,
                'day_of_week' => $day,
                'open_time' => '09:00',
                'close_time' => '18:00',
                'is_closed' => false,
            ]);
        }
    }

    public function test_same_day_booking_policy_blocks_today_when_disabled(): void
    {
        Setting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'booking_allow_same_day',
            'value' => '0',
        ]);

        $today = Carbon::today()->toDateString();

        $response = $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $today,
            'booking.start_time' => '12:00',
            'booking.end_time' => '12:30',
        ])->post(route('booking.store-details', $this->tenant->slug), [
            'customer_name' => 'Test Customer',
            'customer_phone' => '1234567890',
            'customer_email' => 'test@example.com',
        ]);

        $response->assertRedirect(route('booking.datetime', $this->tenant->slug));
        $response->assertSessionHasErrors('start_time');
    }

    public function test_booking_horizon_blocks_dates_beyond_max_future_days(): void
    {
        Setting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'booking_max_future_days',
            'value' => '7',
        ]);

        $futureDate = Carbon::today()->addDays(10)->toDateString();

        $response = $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $futureDate,
            'booking.start_time' => '12:00',
            'booking.end_time' => '12:30',
        ])->post(route('booking.store-details', $this->tenant->slug), [
            'customer_name' => 'Test Customer',
            'customer_phone' => '1234567890',
            'customer_email' => 'test@example.com',
        ]);

        $response->assertRedirect(route('booking.datetime', $this->tenant->slug));
        $response->assertSessionHasErrors('start_time');
    }

    public function test_max_upcoming_bookings_limit_blocks_excess_bookings(): void
    {
        Setting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'booking_max_upcoming_per_customer',
            'value' => '2',
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Busy Customer',
            'phone' => '5551234567',
            'email' => 'busy@example.com',
            'status' => 'active',
        ]);

        // Create 2 existing upcoming appointments
        Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'confirmed',
            'price_cents' => 3000,
        ]);

        Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => Carbon::tomorrow()->addDay()->toDateString(),
            'start_time' => '11:00',
            'end_time' => '11:30',
            'status' => 'confirmed',
            'price_cents' => 3000,
        ]);

        $response = $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => Carbon::tomorrow()->addDays(2)->toDateString(),
            'booking.start_time' => '14:00',
            'booking.end_time' => '14:30',
        ])->post(route('booking.store-details', $this->tenant->slug), [
            'customer_name' => 'Busy Customer',
            'customer_phone' => '5551234567',
            'customer_email' => 'busy@example.com',
        ]);

        $response->assertRedirect(route('booking.details', $this->tenant->slug));
        $response->assertSessionHasErrors('customer_phone');
    }

    public function test_cancellation_policy_disallow_cancellation(): void
    {
        Setting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'booking_allow_cancellation',
            'value' => '0',
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Jane Customer',
            'phone' => '5559876543',
            'status' => 'active',
        ]);

        $appointment = Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '14:00',
            'end_time' => '14:30',
            'status' => 'confirmed',
            'price_cents' => 3000,
        ]);

        $this->assertFalse($appointment->isCancellable($reason));
        $this->assertStringContainsString('disabled', $reason);
    }

    public function test_cancellation_notice_window_enforcement(): void
    {
        Setting::create([
            'tenant_id' => $this->tenant->id,
            'key' => 'booking_min_cancellation_hours',
            'value' => '4',
        ]);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Jane Customer',
            'phone' => '5559876543',
            'status' => 'active',
        ]);

        // Appointment 2 hours from now
        $aptTime = Carbon::now()->addHours(2);
        $appointment = Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => $aptTime->toDateString(),
            'start_time' => $aptTime->format('H:i'),
            'end_time' => $aptTime->copy()->addMinutes(30)->format('H:i'),
            'status' => 'confirmed',
            'price_cents' => 3000,
        ]);

        $this->assertFalse($appointment->isCancellable($reason));
        $this->assertStringContainsString('4 hours', $reason);
    }
}
