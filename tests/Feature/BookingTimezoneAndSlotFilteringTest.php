<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BookingAvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTimezoneAndSlotFilteringTest extends TestCase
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
            'name' => 'Demo Barber',
            'slug' => 'demo-barber',
            'is_active' => true,
            'settings' => [
                'timezone' => 'UTC',
            ],
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Branch',
            'slug' => 'main-branch',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Haircut',
            'duration_minutes' => 30,
            'price_cents' => 2500,
            'status' => 'active',
        ]);

        $this->staff = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Sam Barber',
            'email' => 'sam@barber.test',
            'password' => bcrypt('password123'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        // Create business hours 09:00 to 19:00 for every day
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            BusinessHour::create([
                'tenant_id' => $this->tenant->id,
                'branch_id' => $this->branch->id,
                'day_of_week' => $day,
                'open_time' => '09:00',
                'close_time' => '19:00',
                'is_closed' => false,
            ]);
        }
    }

    public function test_slots_in_past_today_are_excluded_respecting_timezone(): void
    {
        // Set simulated current time in Asia/Amman (UTC+3) to 15:10
        Carbon::setTestNow(Carbon::parse('2026-09-17 15:10:00', 'Asia/Amman'));

        $service = app(BookingAvailabilityService::class);
        $slots = $service->getAvailableSlots(
            $this->tenant,
            $this->branch,
            $this->service,
            $this->staff->id,
            '2026-09-17',
            'Asia/Amman'
        );

        $startTimes = array_column($slots, 'start');

        // Times before 15:10 must not be present
        $this->assertNotContains('09:00', $startTimes);
        $this->assertNotContains('13:00', $startTimes);
        $this->assertNotContains('14:30', $startTimes);
        $this->assertNotContains('15:00', $startTimes);

        // Future times today (after 15:10) must be present
        $this->assertContains('15:30', $startTimes);
        $this->assertContains('16:00', $startTimes);
        $this->assertContains('18:30', $startTimes);

        Carbon::setTestNow();
    }

    public function test_future_dates_include_all_valid_operating_slots(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-17 15:10:00', 'Asia/Amman'));

        $service = app(BookingAvailabilityService::class);
        $slots = $service->getAvailableSlots(
            $this->tenant,
            $this->branch,
            $this->service,
            $this->staff->id,
            '2026-09-18', // Tomorrow
            'Asia/Amman'
        );

        $startTimes = array_column($slots, 'start');

        // All operating times should be present on future date
        $this->assertContains('09:00', $startTimes);
        $this->assertContains('10:00', $startTimes);
        $this->assertContains('13:00', $startTimes);
        $this->assertContains('15:00', $startTimes);
        $this->assertContains('18:30', $startTimes);

        Carbon::setTestNow();
    }

    public function test_select_datetime_endpoint_respects_tz_param(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-17 15:10:00', 'Asia/Amman'));

        $response = $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
        ])->get(route('booking.datetime', [
            'tenant' => $this->tenant->slug,
            'date' => '2026-09-17',
            'tz' => 'Asia/Amman',
        ]));

        $response->assertOk();
        $response->assertSee('15:30');
        $response->assertDontSee('value="14:00"', false);
        $response->assertDontSee('value="15:00"', false);

        Carbon::setTestNow();
    }

    public function test_store_datetime_rejects_past_time_for_today_in_client_timezone(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-17 15:10:00', 'Asia/Amman'));

        $response = $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
        ])->post(route('booking.store-datetime', $this->tenant->slug), [
            'date' => '2026-09-17',
            'start_time' => '14:00',
            'end_time' => '14:30',
            'timezone' => 'Asia/Amman',
        ]);

        $response->assertSessionHasErrors('start_time');

        Carbon::setTestNow();
    }

    public function test_store_datetime_accepts_valid_future_time_for_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-17 15:10:00', 'Asia/Amman'));

        $response = $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
        ])->post(route('booking.store-datetime', $this->tenant->slug), [
            'date' => '2026-09-17',
            'start_time' => '16:00',
            'end_time' => '16:30',
            'timezone' => 'Asia/Amman',
        ]);

        $response->assertRedirect(route('booking.details', $this->tenant->slug));
        $this->assertSame('16:00', session('booking.start_time'));

        Carbon::setTestNow();
    }
}
