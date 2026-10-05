<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    protected function signIn(?User $user = null): User
    {
        $user ??= User::factory()->create([
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->actingAs($user);

        return $user;
    }

    public function test_authenticated_user_can_view_appointments(): void
    {
        $this->signIn();

        $response = $this->get('/appointments');

        $response->assertOk();
        $response->assertViewIs('appointments.index');
    }

    public function test_manager_can_create_appointment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = \App\Models\Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $response = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response->assertRedirect('/appointments');
        $this->followRedirects($response)->assertSee('Appointment created successfully.');

        $this->assertDatabaseHas('appointments', [
            'tenant_id' => $user->tenant_id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
        ]);
    }

    public function test_double_booking_prevention(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = \App\Models\Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'confirmed',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:30',
            'end_time' => '11:30',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response->assertSessionHasErrors('start_time');
    }

    public function test_past_date_rejection(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = \App\Models\Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $response = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->subDay()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response->assertSessionHasErrors('date');
    }

    public function test_appointment_availability_validation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = \App\Models\Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);

        $this->signIn($user);

        $response = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '11:00',
            'end_time' => '10:00',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);

        $response->assertSessionHasErrors('end_time');
    }

    public function test_manager_and_staff_can_view_edit_page(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id, 'role' => 'staff']);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'confirmed',
        ]);

        // Manager can view
        $this->signIn($manager);
        $response = $this->get("/appointments/{$appointment->id}/edit");
        $response->assertOk();
        $response->assertViewIs('appointments.edit');
        $response->assertSee($customer->name);

        // Staff can view
        $this->signIn($staff);
        $responseStaff = $this->get("/appointments/{$appointment->id}/edit");
        $responseStaff->assertOk();

        // Unauthenticated redirected
        auth()->logout();
        $this->get("/appointments/{$appointment->id}/edit")->assertRedirect('/workspace/login');
    }

    public function test_authorized_user_can_edit_appointment_and_audit_is_recorded(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $staff1 = User::factory()->create(['tenant_id' => $manager->tenant_id, 'role' => 'staff']);
        $staff2 = User::factory()->create(['tenant_id' => $manager->tenant_id, 'role' => 'staff']);
        $service1 = Service::factory()->create(['tenant_id' => $manager->tenant_id, 'duration_minutes' => 30]);
        $service2 = Service::factory()->create(['tenant_id' => $manager->tenant_id, 'duration_minutes' => 45]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff1->id,
            'service_id' => $service1->id,
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'pending',
            'notes' => 'Original notes',
        ]);

        $this->signIn($manager);

        $newDate = now()->addDays(4)->toDateString();
        $response = $this->put("/appointments/{$appointment->id}", [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff2->id,
            'service_id' => $service2->id,
            'date' => $newDate,
            'start_time' => '14:00',
            'end_time' => '14:45',
            'status' => 'confirmed',
            'price_cents' => 3500,
            'notes' => 'Updated notes by manager',
        ]);

        $response->assertRedirect('/appointments');
        $this->followRedirects($response)->assertSee('Appointment updated successfully.');

        $appointment->refresh();
        $this->assertSame($staff2->id, $appointment->staff_id);
        $this->assertSame($newDate, is_object($appointment->date) ? $appointment->date->format('Y-m-d') : substr((string) $appointment->date, 0, 10));
        $this->assertSame('14:00', is_object($appointment->start_time) ? $appointment->start_time->format('H:i') : substr((string) $appointment->start_time, 0, 5));
        $this->assertSame('14:45', is_object($appointment->end_time) ? $appointment->end_time->format('H:i') : substr((string) $appointment->end_time, 0, 5));
        $this->assertSame('confirmed', is_object($appointment->status) ? $appointment->status->value : (string) $appointment->status);
        $this->assertSame('Updated notes by manager', $appointment->notes);

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $manager->tenant_id,
            'user_id' => $manager->id,
            'event' => 'appointment_updated',
            'auditable_type' => Appointment::class,
            'auditable_id' => $appointment->id,
        ]);
    }

    public function test_manager_can_update_appointment_with_decimal_price(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id, 'role' => 'staff']);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'price_cents' => 2500,
        ]);

        $this->signIn($manager);

        // Edit view displays decimal 25.00
        $editResponse = $this->get("/appointments/{$appointment->id}/edit");
        $editResponse->assertOk();
        $editResponse->assertSee('value="25.00"', false);

        // Update with decimal price e.g. 29.50
        $response = $this->put("/appointments/{$appointment->id}", [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => is_object($appointment->date) ? $appointment->date->format('Y-m-d') : substr((string) $appointment->date, 0, 10),
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'confirmed',
            'price' => '29.50',
            'notes' => 'Updated price to 29.50',
        ]);

        $response->assertRedirect('/appointments');
        $appointment->refresh();
        $this->assertSame(2950, $appointment->price_cents);
    }

    public function test_quick_status_transition_and_payment_revenue_recording(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id, 'role' => 'staff']);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id, 'price_cents' => 3000]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'price_cents' => 3000,
        ]);

        $this->signIn($manager);

        // 1. Confirm (Accept)
        $resp = $this->patch("/appointments/{$appointment->id}/status", [
            'status' => 'confirmed',
        ]);
        $resp->assertRedirect();
        $appointment->refresh();
        $this->assertSame('confirmed', is_object($appointment->status) ? $appointment->status->value : $appointment->status);

        // 2. Rescheduled (Delay)
        $resp = $this->patch("/appointments/{$appointment->id}/status", [
            'status' => 'rescheduled',
        ]);
        $resp->assertRedirect();
        $appointment->refresh();
        $this->assertSame('rescheduled', is_object($appointment->status) ? $appointment->status->value : $appointment->status);

        // 3. Checked In (Arrived)
        $resp = $this->patch("/appointments/{$appointment->id}/status", [
            'status' => 'checked_in',
        ]);
        $resp->assertRedirect();
        $appointment->refresh();
        $this->assertSame('checked_in', is_object($appointment->status) ? $appointment->status->value : $appointment->status);

        // 4. Mark Paid and record revenue
        $resp = $this->patch("/appointments/{$appointment->id}/status", [
            'status' => 'completed',
            'record_payment' => '1',
            'payment_method' => 'cash',
        ]);
        $resp->assertRedirect();
        $appointment->refresh();
        $this->assertSame('completed', is_object($appointment->status) ? $appointment->status->value : $appointment->status);
        $this->assertNotNull($appointment->payment);
        $this->assertSame(3000, $appointment->payment->amount_cents);
        $this->assertSame('paid', is_object($appointment->payment->status) ? $appointment->payment->status->value : $appointment->payment->status);

        // Dashboard revenue reflects payment
        $dashResp = $this->get('/dashboard');
        $dashResp->assertOk();
        $dashResp->assertSee('$30.00');
    }

    public function test_editing_preserves_tenant_and_branch_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $managerA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branchA = Branch::where('tenant_id', $managerA->tenant_id)->first();
        $customerA = Customer::factory()->create(['tenant_id' => $managerA->tenant_id]);
        $staffA = User::factory()->create(['tenant_id' => $managerA->tenant_id]);
        $serviceA = Service::factory()->create(['tenant_id' => $managerA->tenant_id]);

        $tenantB = Tenant::factory()->create();
        $branchB = Branch::factory()->create(['tenant_id' => $tenantB->id]);
        $customerB = Customer::factory()->create(['tenant_id' => $tenantB->id]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $managerA->tenant_id,
            'branch_id' => $branchA->id,
            'customer_id' => $customerA->id,
            'staff_id' => $staffA->id,
            'service_id' => $serviceA->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
        ]);

        $this->signIn($managerA);

        // Try to update with Tenant B's branch
        $response = $this->put("/appointments/{$appointment->id}", [
            'branch_id' => $branchB->id,
            'customer_id' => $customerA->id,
            'staff_id' => $staffA->id,
            'service_id' => $serviceA->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
        ]);
        $response->assertSessionHasErrors('branch_id');

        // Try to update with Tenant B's customer
        $response = $this->put("/appointments/{$appointment->id}", [
            'branch_id' => $branchA->id,
            'customer_id' => $customerB->id,
            'staff_id' => $staffA->id,
            'service_id' => $serviceA->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
        ]);
        $response->assertSessionHasErrors('customer_id');
    }

    public function test_authorized_user_can_archive_appointment_and_it_disappears_from_active_list(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id, 'name' => 'ArchiveTarget Customer']);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
        ]);

        $this->signIn($manager);

        // Active appointments list shows customer
        $activeResponse = $this->get('/appointments');
        $activeResponse->assertOk();
        $activeResponse->assertSee('ArchiveTarget Customer');

        // Archive appointment
        $archiveResponse = $this->delete("/appointments/{$appointment->id}");
        $archiveResponse->assertRedirect('/appointments');
        $this->followRedirects($archiveResponse)->assertSee('Appointment archived successfully.');

        $this->assertTrue($appointment->fresh()->trashed());

        // Now active list does NOT show the archived appointment
        $activeResponseAfter = $this->get('/appointments');
        $activeResponseAfter->assertDontSee('ArchiveTarget Customer');

        // Archived tab DOES show the appointment
        $archivedResponse = $this->get('/appointments?tab=archived');
        $archivedResponse->assertOk();
        $archivedResponse->assertSee('ArchiveTarget Customer');
        $archivedResponse->assertSee('Restore');

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $manager->tenant_id,
            'user_id' => $manager->id,
            'event' => 'appointment_archived',
            'auditable_type' => Appointment::class,
            'auditable_id' => $appointment->id,
        ]);
    }

    public function test_unauthorized_user_cannot_archive_or_restore(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id, 'role' => 'staff']);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
        ]);

        // Staff cannot archive
        $this->signIn($staff);
        $this->delete("/appointments/{$appointment->id}")->assertForbidden();

        // Soft delete appointment directly to test restore
        $appointment->delete();

        // Staff cannot restore
        $this->post("/appointments/{$appointment->id}/restore")->assertForbidden();
    }

    public function test_archived_appointment_does_not_appear_in_dashboard_schedule(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id, 'name' => 'TodaySpecial Client']);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $today = now()->setTimezone($manager->tenant->settings['timezone'] ?? 'UTC')->toDateString();

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $today,
            'start_time' => '14:00',
            'end_time' => '15:00',
            'status' => 'confirmed',
        ]);

        $this->signIn($manager);

        // Appears on dashboard
        $response = $this->get('/dashboard');
        $response->assertOk();
        $response->assertSee('TodaySpecial Client');

        // Archive it
        $this->delete("/appointments/{$appointment->id}");

        // Now excluded from dashboard
        $responseAfter = $this->get('/dashboard');
        $responseAfter->assertOk();
        $responseAfter->assertDontSee('TodaySpecial Client');
    }

    public function test_archived_appointment_does_not_create_booking_conflict(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer1 = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $customer2 = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $targetDate = now()->addDays(5)->toDateString();

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer1->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $targetDate,
            'start_time' => '14:00',
            'end_time' => '15:00',
            'status' => 'confirmed',
        ]);

        $this->signIn($manager);

        // Attempting to double book while active fails
        $conflictResponse = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer2->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $targetDate,
            'start_time' => '14:00',
            'end_time' => '15:00',
            'status' => 'pending',
            'price_cents' => 2500,
            'notes' => '',
        ]);
        $conflictResponse->assertSessionHasErrors('start_time');

        // Archive original appointment
        $appointment->delete();

        // Now new booking at the exact same slot succeeds without application or database conflict
        $successResponse = $this->post('/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $customer2->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $targetDate,
            'start_time' => '14:00',
            'end_time' => '15:00',
            'status' => 'confirmed',
            'price_cents' => 2500,
            'notes' => '',
        ]);
        $successResponse->assertRedirect('/appointments');
        $this->assertDatabaseHas('appointments', [
            'tenant_id' => $manager->tenant_id,
            'customer_id' => $customer2->id,
            'start_time' => '14:00',
            'deleted_at' => null,
        ]);
    }

    public function test_authorized_user_can_restore_appointment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id, 'name' => 'Restorable Customer']);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
        ]);
        $appointment->delete();

        $this->assertTrue($appointment->fresh()->trashed());

        $this->signIn($manager);

        $response = $this->post("/appointments/{$appointment->id}/restore");
        $response->assertRedirect('/appointments');
        $this->followRedirects($response)->assertSee('Appointment restored successfully.');

        $this->assertFalse($appointment->fresh()->trashed());

        // Active appointments list shows it again
        $activeList = $this->get('/appointments');
        $activeList->assertSee('Restorable Customer');

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $manager->tenant_id,
            'user_id' => $manager->id,
            'event' => 'appointment_restored',
            'auditable_type' => Appointment::class,
            'auditable_id' => $appointment->id,
        ]);
    }

    public function test_restoration_validates_related_records_and_scheduling_conflicts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'confirmed',
        ]);
        $appointment->delete();

        $this->signIn($manager);

        // 1. Inactive/Archived Customer blocks restore
        $customer->update(['status' => 'archived']);
        $respCustomer = $this->post("/appointments/{$appointment->id}/restore");
        $respCustomer->assertRedirect('/appointments?tab=archived');
        $this->followRedirects($respCustomer)->assertSee('The customer no longer exists or is inactive');
        $this->assertTrue($appointment->fresh()->trashed());
        $customer->update(['status' => 'active']);

        // 2. Inactive Staff blocks restore
        $staff->update(['is_active' => false]);
        $respStaff = $this->post("/appointments/{$appointment->id}/restore");
        $respStaff->assertRedirect('/appointments?tab=archived');
        $this->followRedirects($respStaff)->assertSee('The assigned staff member is no longer active');
        $this->assertTrue($appointment->fresh()->trashed());
        $staff->update(['is_active' => true]);

        // 3. Scheduling conflict blocks restore
        $conflictingAppointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '10:30',
            'end_time' => '11:30',
            'status' => 'confirmed',
        ]);

        $respConflict = $this->post("/appointments/{$appointment->id}/restore");
        $respConflict->assertRedirect('/appointments?tab=archived');
        $this->followRedirects($respConflict)->assertSee('A scheduling conflict exists with another active appointment');
        $this->assertTrue($appointment->fresh()->trashed());
    }

    public function test_tenant_a_cannot_access_edit_archive_or_restore_tenant_b_appointments(): void
    {
        $this->seed(DatabaseSeeder::class);

        $managerA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $tenantB = Tenant::factory()->create();
        $branchB = Branch::factory()->create(['tenant_id' => $tenantB->id]);
        $customerB = Customer::factory()->create(['tenant_id' => $tenantB->id]);
        $staffB = User::factory()->create(['tenant_id' => $tenantB->id]);
        $serviceB = Service::factory()->create(['tenant_id' => $tenantB->id]);

        $appointmentB = Appointment::factory()->create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'customer_id' => $customerB->id,
            'staff_id' => $staffB->id,
            'service_id' => $serviceB->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
        ]);

        $this->signIn($managerA);

        // Cannot view edit page
        $this->get("/appointments/{$appointmentB->id}/edit")->assertForbidden();

        // Cannot update
        $this->put("/appointments/{$appointmentB->id}", [
            'branch_id' => $branchB->id,
            'customer_id' => $customerB->id,
            'staff_id' => $staffB->id,
            'service_id' => $serviceB->id,
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'confirmed',
        ])->assertForbidden();

        // Cannot archive
        $this->delete("/appointments/{$appointmentB->id}")->assertForbidden();

        // Cannot restore
        $appointmentB->delete();
        $this->post("/appointments/{$appointmentB->id}/restore")->assertForbidden();
    }

    public function test_customer_facing_and_dashboard_synchronization_and_availability(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenant = $manager->tenant;
        $branch = Branch::where('tenant_id', $tenant->id)->first();
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff']);
        $service = Service::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Signature Style', 'duration_minutes' => 30]);

        $customerUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'customer',
        ]);
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $customerUser->id,
            'name' => 'John Customer',
        ]);

        $targetDate = now()->addDays(5)->toDateString();

        $appointment = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $targetDate,
            'start_time' => '10:00',
            'end_time' => '10:30',
            'status' => 'confirmed',
            'booking_reference' => 'TRM-SYNC01',
        ]);

        // 1. Customer portal shows appointment
        $this->actingAs($customerUser);
        $portalShow = $this->get("/portal/{$tenant->slug}/appointments/TRM-SYNC01");
        $portalShow->assertOk();
        $portalShow->assertSee('Signature Style');
        $portalShow->assertSee('10:00');

        // 2. Manager edits appointment in dashboard
        $this->signIn($manager);
        $updateResp = $this->put("/appointments/{$appointment->id}", [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $targetDate,
            'start_time' => '11:00',
            'end_time' => '11:30',
            'status' => 'confirmed',
            'price_cents' => 4000,
            'notes' => 'Time shifted to 11:00 by manager',
        ]);
        $updateResp->assertRedirect('/appointments');

        // 3. Customer portal immediately reflects the dashboard update
        $this->actingAs($customerUser);
        $portalShowAfter = $this->get("/portal/{$tenant->slug}/appointments/TRM-SYNC01");
        $portalShowAfter->assertOk();
        $portalShowAfter->assertSee('11:00');

        // 4. Archiving appointment removes it from active portal view
        $this->signIn($manager);
        $this->delete("/appointments/{$appointment->id}");

        $this->actingAs($customerUser);
        $portalArchived = $this->get("/portal/{$tenant->slug}/appointments/TRM-SYNC01");
        $portalArchived->assertNotFound();

        // 5. Restoring appointment restores it to active portal view
        $this->signIn($manager);
        $this->post("/appointments/{$appointment->id}/restore");

        $this->actingAs($customerUser);
        $portalRestored = $this->get("/portal/{$tenant->slug}/appointments/TRM-SYNC01");
        $portalRestored->assertOk();
        $portalRestored->assertSee('11:00');

        // 6. Customer cancels appointment from portal
        $cancelResp = $this->post("/portal/{$tenant->slug}/appointments/TRM-SYNC01/cancel");
        $cancelResp->assertRedirect();

        // 7. Dashboard shows cancelled status
        $this->signIn($manager);
        $dashList = $this->get('/appointments');
        $dashList->assertOk();
        $dashList->assertSee('Cancelled');
    }

    public function test_manager_can_force_delete_appointment(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $staff = User::factory()->create(['tenant_id' => $manager->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->addDays(5)->toDateString(),
            'start_time' => '14:00',
            'end_time' => '15:00',
        ]);

        $this->signIn($manager);

        // Archive
        $this->delete("/appointments/{$appointment->id}");
        $this->assertSoftDeleted('appointments', ['id' => $appointment->id]);

        // Force delete
        $forceResp = $this->delete("/appointments/{$appointment->id}/force?tab=archived");
        $forceResp->assertRedirect('/appointments?tab=archived');
        $this->assertDatabaseMissing('appointments', ['id' => $appointment->id]);
    }

    public function test_appointment_search_and_filter(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer1 = Customer::factory()->create(['tenant_id' => $manager->tenant_id, 'name' => 'Zeus FilterTest']);
        $customer2 = Customer::factory()->create(['tenant_id' => $manager->tenant_id, 'name' => 'Apollo Other']);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id]);

        Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer1->id,
            'staff_id' => $manager->id,
            'service_id' => $service->id,
            'date' => '2026-10-01',
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer2->id,
            'staff_id' => $manager->id,
            'service_id' => $service->id,
            'date' => '2026-10-02',
            'start_time' => '11:00',
            'end_time' => '12:00',
        ]);

        $this->signIn($manager);

        $searchResp = $this->get('/appointments?search=Zeus');
        $searchResp->assertOk();
        $searchResp->assertSee('Zeus FilterTest');
        $searchResp->assertDontSee('Apollo Other');

        $dateResp = $this->get('/appointments?date=2026-10-02');
        $dateResp->assertOk();
        $dateResp->assertSee('Apollo Other');
        $dateResp->assertDontSee('Zeus FilterTest');
    }

    public function test_appointment_auto_archives_when_marked_done_and_paid(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $manager->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $manager->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $manager->tenant_id, 'price_cents' => 3000]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $manager->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $manager->id,
            'service_id' => $service->id,
            'status' => 'confirmed',
            'price_cents' => 3000,
        ]);

        $this->signIn($manager);

        // 1. Updating status to completed without payment should NOT auto-archive
        $resp1 = $this->patch("/appointments/{$appointment->id}/status", [
            'status' => 'completed',
        ]);
        $resp1->assertRedirect();
        $appointment->refresh();
        $this->assertNull($appointment->deleted_at);
        $this->assertSame('completed', is_object($appointment->status) ? $appointment->status->value : $appointment->status);

        // 2. Marking as paid while status is completed SHOULD auto-archive
        $resp2 = $this->patch("/appointments/{$appointment->id}/status", [
            'status' => 'completed',
            'record_payment' => '1',
            'payment_method' => 'cash',
        ]);
        $resp2->assertRedirect();
        $this->assertSoftDeleted('appointments', ['id' => $appointment->id]);

        // Verify it appears in the Archived tab
        $archivedResp = $this->get('/appointments?tab=archived');
        $archivedResp->assertOk();
        $archivedResp->assertSee($customer->name);
    }
}
