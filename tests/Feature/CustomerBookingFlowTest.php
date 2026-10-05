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

class CustomerBookingFlowTest extends TestCase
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
            'name' => 'Crown Barbershop',
            'slug' => 'crown-barbers',
            'domain' => 'crownbarbers.com',
            'status' => 'active',
            'is_active' => true,
        ]);

        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'online_booking', 'enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'website', 'enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'services', 'enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'branches', 'enabled' => true]);
        TenantFeature::updateOrCreate(['tenant_id' => $this->tenant->id, 'feature' => 'staff', 'enabled' => true]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Street Branch',
            'slug' => 'main-street',
            'address' => '789 Grand Ave',
            'phone' => '+1 555-4321',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Classic Haircut',
            'description' => 'Precision cut and style',
            'duration_minutes' => 30,
            'price_cents' => 2500,
            'status' => 'active',
        ]);

        $this->staff = User::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Marcus Barber',
            'email' => 'marcus@crownbarbers.com',
            'password' => bcrypt('password123'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        // Configure weekly business hours for Monday-Sunday 09:00 - 18:00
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
    }

    public function test_customer_can_view_booking_services_page(): void
    {
        $response = $this->get('/booking/crown-barbers');

        $response->assertOk();
        $response->assertViewIs('booking.index');
        $response->assertSee('Classic Haircut');
        $response->assertSee('$25.00');
        $response->assertSee('30 min');
    }

    public function test_customer_cannot_select_inactive_or_cross_tenant_service(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Other Shop',
            'slug' => 'other-shop',
            'status' => 'active',
            'is_active' => true,
        ]);
        $otherService = Service::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Forbidden Cut',
            'duration_minutes' => 30,
            'price_cents' => 4000,
            'status' => 'active',
        ]);

        // Attempt cross-tenant service injection
        $response = $this->post('/booking/crown-barbers/service', [
            'service_id' => $otherService->id,
        ]);

        $response->assertNotFound();
    }

    public function test_customer_can_progress_through_service_staff_and_datetime(): void
    {
        // 1. Select service
        $resService = $this->post('/booking/crown-barbers/service', [
            'service_id' => $this->service->id,
            'branch_id' => $this->branch->id,
        ]);
        $resService->assertRedirect(route('booking.select-staff', 'crown-barbers'));

        // 2. Select staff & branch
        $resStaff = $this->post('/booking/crown-barbers/staff', [
            'branch_id' => $this->branch->id,
            'staff_id' => $this->staff->id,
        ]);
        $resStaff->assertRedirect(route('booking.datetime', 'crown-barbers'));

        // 3. View datetime slots for tomorrow
        $tomorrow = Carbon::today()->addDay()->toDateString();
        $resSlots = $this->get('/booking/crown-barbers/datetime?date=' . $tomorrow);
        $resSlots->assertOk();
        $resSlots->assertSee('09:00');

        // 4. Select slot
        $resStoreDate = $this->post('/booking/crown-barbers/datetime', [
            'date' => $tomorrow,
            'start_time' => '10:00',
            'end_time' => '10:30',
        ]);
        $resStoreDate->assertRedirect(route('booking.details', 'crown-barbers'));

        // 5. Submit customer details
        $resBooking = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'John Guest',
            'customer_phone' => '+1 555-9876',
            'customer_email' => 'john@guest.com',
            'notes' => 'Please keep it neat',
        ]);

        $this->assertDatabaseHas('customers', [
            'tenant_id' => $this->tenant->id,
            'phone' => '+1 555-9876',
            'name' => 'John Guest',
            'email' => 'john@guest.com',
        ]);

        $appointment = Appointment::where('tenant_id', $this->tenant->id)->first();
        $this->assertNotNull($appointment);
        $this->assertStringStartsWith('10:00', (string) $appointment->start_time);
        $this->assertSame($this->staff->id, $appointment->staff_id);
        $this->assertNotEmpty($appointment->booking_reference);
        $this->assertNotEmpty($appointment->token);

        $resBooking->assertRedirect(route('booking.confirmation', [
            'tenant' => 'crown-barbers',
            'appointment' => $appointment->booking_reference,
            'token' => $appointment->token,
        ]));
    }

    public function test_booking_respects_staff_availability_and_excludes_day_off(): void
    {
        $targetDate = Carbon::today()->addDay();
        $dayOfWeek = strtolower($targetDate->format('l'));

        // Mark staff member as not working on that day
        StaffAvailability::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->staff->id,
            'branch_id' => $this->branch->id,
            'day_of_week' => $dayOfWeek,
            'is_working' => false,
        ]);

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
        ]);

        $response = $this->get('/booking/crown-barbers/datetime?date=' . $targetDate->toDateString());

        $response->assertOk();
        $response->assertSee('No Available Times');
    }

    public function test_booking_prevents_double_booking_and_overlapping_appointments(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();

        // Create an existing booking at 14:00 - 14:30
        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Existing Customer',
            'phone' => '+1 555-1111',
            'status' => 'active',
        ]);

        Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => $tomorrow,
            'start_time' => '14:00',
            'end_time' => '14:30',
            'status' => 'confirmed',
        ]);

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
        ]);

        $resSlots = $this->get('/booking/crown-barbers/datetime?date=' . $tomorrow);
        $resSlots->assertOk();
        // Slot starting at 14:00 must NOT be in available slots
        $resSlots->assertDontSee('value="14:00"', false);
    }

    public function test_any_available_staff_allocates_free_staff_member(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => null, // "Any Available Staff"
            'booking.date' => $tomorrow,
            'booking.start_time' => '11:00',
            'booking.end_time' => '11:30',
        ]);

        $response = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'Any Staff Booker',
            'customer_phone' => '+1 555-7777',
        ]);

        $appointment = Appointment::where('date', $tomorrow)->where('start_time', 'like', '11:00%')->first();
        $this->assertNotNull($appointment);
        $this->assertSame($this->staff->id, $appointment->staff_id);
    }

    public function test_booking_with_account_creation_creates_customer_user_and_logs_in(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $tomorrow,
            'booking.start_time' => '15:00',
            'booking.end_time' => '15:30',
        ]);

        $response = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'Alice NewClient',
            'customer_phone' => '+1 555-3333',
            'customer_email' => 'alice@client.com',
            'create_account' => 1,
            'password' => 'SecurePass123!',
        ]);

        $this->assertAuthenticated();
        $user = auth()->user();
        $this->assertSame('customer', $user->role);
        $this->assertSame('alice@client.com', $user->email);
        $this->assertSame($this->tenant->id, $user->tenant_id);

        $customer = Customer::where('user_id', $user->id)->first();
        $this->assertNotNull($customer);
        $this->assertSame('+1 555-3333', $customer->phone);
    }

    public function test_download_calendar_requires_valid_token_and_returns_valid_ics_file(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();
        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Calendar Tester',
            'phone' => '+1 555-9090',
            'status' => 'active',
        ]);

        $apt = Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => $tomorrow,
            'start_time' => '16:00',
            'end_time' => '16:30',
            'status' => 'confirmed',
        ]);

        // Unauthenticated access without token is rejected
        $this->get("/booking/crown-barbers/calendar/{$apt->booking_reference}")->assertForbidden();

        // Access with valid token succeeds
        $response = $this->get("/booking/crown-barbers/calendar/{$apt->booking_reference}?token={$apt->token}");
        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $this->assertStringContainsString('BEGIN:VCALENDAR', $response->getContent());
        $this->assertStringContainsString($apt->booking_reference, $response->getContent());
    }

    public function test_cannot_book_when_branch_is_closed(): void
    {
        $tomorrow = Carbon::today()->addDay();
        $tomorrowDate = $tomorrow->toDateString();
        $dayOfWeek = strtolower($tomorrow->format('l'));

        // Mark branch closed on that day
        BusinessHour::where('tenant_id', $this->tenant->id)
            ->where('branch_id', $this->branch->id)
            ->where('day_of_week', $dayOfWeek)
            ->update(['is_closed' => true]);

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $tomorrowDate,
            'booking.start_time' => '10:00',
            'booking.end_time' => '10:30',
        ]);

        $response = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'Closed Day Booker',
            'customer_phone' => '+1 555-0001',
        ]);

        $response->assertSessionHasErrors(['start_time']);
    }

    public function test_cannot_book_when_staff_is_not_working(): void
    {
        $tomorrow = Carbon::today()->addDay();
        $tomorrowDate = $tomorrow->toDateString();
        $dayOfWeek = strtolower($tomorrow->format('l'));

        // Set staff availability to not working
        StaffAvailability::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->staff->id,
            'day_of_week' => $dayOfWeek,
            'is_working' => false,
        ]);

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $tomorrowDate,
            'booking.start_time' => '10:00',
            'booking.end_time' => '10:30',
        ]);

        $response = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'Off Duty Booker',
            'customer_phone' => '+1 555-0002',
        ]);

        $response->assertSessionHasErrors(['start_time']);
    }

    public function test_concurrent_or_conflicting_booking_returns_clean_error(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();

        // Pre-create conflicting appointment for this staff at 10:00-10:30
        $customer1 = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'First Customer',
            'phone' => '+1 555-1111',
            'status' => 'active',
        ]);

        Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer1->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => $tomorrow,
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'confirmed',
        ]);

        // Second customer attempts to book overlapping slot (10:00-10:30)
        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $tomorrow,
            'booking.start_time' => '10:00',
            'booking.end_time' => '10:30',
        ]);

        $response = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'Second Customer',
            'customer_phone' => '+1 555-2222',
        ]);

        $response->assertRedirect(route('booking.datetime', 'crown-barbers'));
        $response->assertSessionHasErrors(['start_time']);
    }

    public function test_custom_domain_host_header_resolves_tenant_website_and_booking(): void
    {
        // Visiting root with custom domain Host header serves tenant website
        $response = $this->get('http://crownbarbers.com/');
        $response->assertOk();
        $response->assertViewIs('website.show');
        $response->assertSee('Crown Barbershop');

        // Visiting /booking with custom domain Host header redirects to tenant booking
        $bookingResponse = $this->get('http://crownbarbers.com/booking');
        $bookingResponse->assertRedirect(route('booking.index', 'crown-barbers'));

        // Visiting /portal with custom domain Host header redirects to customer portal login
        $portalResponse = $this->get('http://crownbarbers.com/portal');
        $portalResponse->assertRedirect(route('customer.login', 'crown-barbers'));
    }

    public function test_booking_succeeds_without_phone_number(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $tomorrow,
            'booking.start_time' => '13:00',
            'booking.end_time' => '13:30',
        ]);

        $response = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'No Phone Customer',
            'customer_email' => 'nophone@example.com',
        ]);

        $response->assertSessionHasNoErrors();
        $customer = Customer::where('name', 'No Phone Customer')->first();
        $this->assertNotNull($customer);
        $this->assertNull($customer->phone);
        $this->assertSame('nophone@example.com', $customer->email);

        $appointment = Appointment::where('customer_id', $customer->id)->first();
        $this->assertNotNull($appointment);
        $response->assertRedirect(route('booking.confirmation', [
            'tenant' => 'crown-barbers',
            'appointment' => $appointment->booking_reference,
            'token' => $appointment->token,
        ]));
    }

    public function test_booking_ignores_password_field_when_create_account_is_unchecked(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $tomorrow,
            'booking.start_time' => '14:00',
            'booking.end_time' => '14:30',
        ]);

        // Browser autofilled short password like "abc" without checking the box
        $response = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'Autofill Customer',
            'customer_email' => 'autofill@example.com',
            'password' => 'abc', // < 8 characters
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertFalse(auth()->check());
        $customer = Customer::where('name', 'Autofill Customer')->first();
        $this->assertNotNull($customer);
        $this->assertNull($customer->user_id);
    }

    public function test_booking_requires_email_and_valid_password_when_create_account_is_checked(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $tomorrow,
            'booking.start_time' => '14:00',
            'booking.end_time' => '14:30',
        ]);

        $response = $this->post('/booking/crown-barbers/details', [
            'customer_name' => 'Account Creator',
            'create_account' => 1,
            'password' => 'short',
        ]);

        $response->assertSessionHasErrors(['customer_email', 'password']);
    }

    public function test_booking_index_handles_direct_service_booking_shortcut(): void
    {
        $response = $this->get('/booking/crown-barbers?service_id=' . $this->service->id . '&direct=1');

        $response->assertRedirect(route('booking.select-staff', $this->tenant->slug));
        $this->assertEquals($this->service->id, session('booking.service_id'));
    }

    public function test_booking_index_renders_service_search_bar_and_category_chips(): void
    {
        // Add another service to trigger search and category filters (> 2 services)
        Service::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Beard Sculpt & Shave',
            'duration_minutes' => 30,
            'price_cents' => 3000,
            'status' => 'active',
        ]);
        Service::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Deluxe Hair & Beard Combo',
            'duration_minutes' => 60,
            'price_cents' => 6500,
            'status' => 'active',
        ]);

        $response = $this->get('/booking/crown-barbers');

        $response->assertOk();
        $response->assertSee('service-search-input');
        $response->assertSee('category-chips');
        $response->assertSee('Haircuts &amp; Styling', false);
        $response->assertSee('Beard &amp; Shave', false);
    }

    public function test_datetime_step_renders_visual_date_strip_and_grouped_time_slots(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();
        $dayOfWeek = strtolower(Carbon::today()->addDay()->format('l'));

        BusinessHour::updateOrCreate(
            [
                'tenant_id' => $this->tenant->id,
                'branch_id' => $this->branch->id,
                'day_of_week' => $dayOfWeek,
            ],
            [
                'is_closed' => false,
                'open_time' => '09:00:00',
                'close_time' => '19:00:00',
            ]
        );

        StaffAvailability::updateOrCreate(
            [
                'tenant_id' => $this->tenant->id,
                'user_id' => $this->staff->id,
                'branch_id' => $this->branch->id,
                'day_of_week' => $dayOfWeek,
            ],
            [
                'is_working' => true,
                'start_time' => '09:00:00',
                'end_time' => '19:00:00',
            ]
        );

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
        ]);

        $response = $this->get('/booking/crown-barbers/datetime?date=' . $tomorrow);

        $response->assertOk();
        $response->assertSee('date-strip-wrapper');
        $response->assertSee('date-pill');
        $response->assertSee('time-period-tabs');
        $response->assertSee('period-group');
    }

    public function test_details_step_prefills_notes_with_authenticated_customer_style_notes(): void
    {
        $tomorrow = Carbon::today()->addDay()->toDateString();

        $customerUser = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Loyal Customer',
            'email' => 'loyal@example.com',
            'password' => bcrypt('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        Customer::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $customerUser->id,
            'name' => 'Loyal Customer',
            'email' => 'loyal@example.com',
            'phone' => '+1 555-9988',
            'notes' => '#1 on sides, scissor work on top with matte clay.',
        ]);

        $this->actingAs($customerUser);

        $this->withSession([
            'booking.service_id' => $this->service->id,
            'booking.branch_id' => $this->branch->id,
            'booking.staff_id' => $this->staff->id,
            'booking.date' => $tomorrow,
            'booking.start_time' => '10:00',
            'booking.end_time' => '10:30',
        ]);

        $response = $this->get('/booking/crown-barbers/details');

        $response->assertOk();
        $response->assertSee('#1 on sides, scissor work on top with matte clay.');
    }
}
