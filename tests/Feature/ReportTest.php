<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportTest extends TestCase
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

    public function test_reports_page_loads_for_authenticated_manager(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/reports');

        $response->assertOk();
        $response->assertViewIs('reports.index');
        $response->assertSee('Reports');
        $response->assertSee('Appointments');
        $response->assertSee('Revenue');
        $response->assertSee('Services');
        $response->assertSee('Staff');
        $response->assertSee('Customers');
        $response->assertSee('All Branches');
        $response->assertSee('All Staff');
        $response->assertSee('All Services');
        $response->assertSee('All Statuses');
    }

    public function test_reports_date_filter_updates_metrics(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantId = $user->tenant_id;
        $branch = Branch::query()->where('tenant_id', $tenantId)->firstOrFail();
        $staff = $user;
        $service = Service::factory()->create(['tenant_id' => $tenantId, 'price_cents' => 3000]);
        $customer = Customer::factory()->create(['tenant_id' => $tenantId]);

        // Appointment in target date range
        $aptTarget = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => '2026-05-10',
            'status' => AppointmentStatus::Completed,
            'price_cents' => 3000,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $aptTarget->id,
            'amount_cents' => 3000,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => '2026-05-10 14:00:00',
        ]);

        // Appointment outside target date range
        $aptOutside = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => '2026-06-15',
            'status' => AppointmentStatus::Completed,
            'price_cents' => 5000,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $aptOutside->id,
            'amount_cents' => 5000,
            'method' => 'card',
            'status' => 'paid',
            'paid_at' => '2026-06-15 11:00:00',
        ]);

        $this->signIn($user);

        $response = $this->get('/reports?date_from=2026-05-01&date_to=2026-05-31');

        $response->assertOk();
        $response->assertViewHas('appointmentCount', 1);
        $response->assertViewHas('revenue', 3000);
        $response->assertSee('$30.00');
    }

    public function test_reports_branch_filter_scopes_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantId = $user->tenant_id;

        $branch1 = Branch::query()->where('tenant_id', $tenantId)->firstOrFail();
        $branch2 = Branch::create([
            'tenant_id' => $tenantId,
            'name' => 'Secondary Branch',
            'slug' => 'secondary-branch',
            'is_active' => true,
        ]);

        $service = Service::factory()->create(['tenant_id' => $tenantId, 'price_cents' => 4000]);
        $customer = Customer::factory()->create(['tenant_id' => $tenantId]);

        // Appointment on branch 1
        $apt1 = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch1->id,
            'staff_id' => $user->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Completed,
            'price_cents' => 4000,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $apt1->id,
            'amount_cents' => 4000,
            'method' => 'card',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // Appointment on branch 2
        $apt2 = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch2->id,
            'staff_id' => $user->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Completed,
            'price_cents' => 2500,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $apt2->id,
            'amount_cents' => 2500,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->signIn($user);

        // Filter by Branch 2
        $response = $this->get('/reports?branch_id=' . $branch2->id);

        $response->assertOk();
        $response->assertViewHas('appointmentCount', 1);
        $response->assertViewHas('revenue', 2500);
        $response->assertSee('$25.00');
        $response->assertSee('Secondary Branch');
    }

    public function test_reports_staff_filter_scopes_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantId = $user->tenant_id;
        $branch = Branch::query()->where('tenant_id', $tenantId)->firstOrFail();

        $staff1 = $user;
        $staff2 = User::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'role' => 'staff',
            'name' => 'John Barber',
            'is_active' => true,
        ]);

        $service = Service::factory()->create(['tenant_id' => $tenantId]);
        $customer = Customer::factory()->create(['tenant_id' => $tenantId]);

        Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $staff1->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Confirmed,
            'price_cents' => 2000,
        ]);

        $aptStaff2 = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $staff2->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Completed,
            'price_cents' => 3500,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $aptStaff2->id,
            'amount_cents' => 3500,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->signIn($user);

        // Filter by Staff 2
        $response = $this->get('/reports?staff_id=' . $staff2->id);

        $response->assertOk();
        $response->assertViewHas('appointmentCount', 1);
        $response->assertViewHas('revenue', 3500);
        $response->assertSee('John Barber');
    }

    public function test_reports_service_filter_scopes_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantId = $user->tenant_id;
        $branch = Branch::query()->where('tenant_id', $tenantId)->firstOrFail();

        $serviceA = Service::factory()->create(['tenant_id' => $tenantId, 'name' => 'Royal Beard Trim']);
        $serviceB = Service::factory()->create(['tenant_id' => $tenantId, 'name' => 'Classic Haircut']);
        $customer = Customer::factory()->create(['tenant_id' => $tenantId]);

        Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $user->id,
            'service_id' => $serviceA->id,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Confirmed,
            'price_cents' => 2000,
        ]);

        $aptB = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $user->id,
            'service_id' => $serviceB->id,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Completed,
            'price_cents' => 4500,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $aptB->id,
            'amount_cents' => 4500,
            'method' => 'card',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->signIn($user);

        // Filter by Service B
        $response = $this->get('/reports?service_id=' . $serviceB->id);

        $response->assertOk();
        $response->assertViewHas('appointmentCount', 1);
        $response->assertViewHas('revenue', 4500);
        $response->assertSee('Classic Haircut');
    }

    public function test_reports_status_filter_scopes_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantId = $user->tenant_id;
        $branch = Branch::query()->where('tenant_id', $tenantId)->firstOrFail();
        $service = Service::factory()->create(['tenant_id' => $tenantId]);
        $customer = Customer::factory()->create(['tenant_id' => $tenantId]);

        Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $user->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Cancelled,
            'price_cents' => 2000,
        ]);

        $aptCompleted = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $user->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Completed,
            'price_cents' => 5000,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $aptCompleted->id,
            'amount_cents' => 5000,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->signIn($user);

        // Filter by status: completed
        $response = $this->get('/reports?status=completed');

        $response->assertOk();
        $response->assertViewHas('appointmentCount', 1);
        $response->assertViewHas('revenue', 5000);

        // Filter by status: cancelled
        $responseCancelled = $this->get('/reports?status=cancelled');
        $responseCancelled->assertOk();
        $responseCancelled->assertViewHas('appointmentCount', 1);
        $responseCancelled->assertViewHas('revenue', 0);
    }

    public function test_tenant_isolation_is_maintained(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantId = $user->tenant_id;

        // Other tenant
        $otherTenant = Tenant::create(['name' => 'Other Shop', 'slug' => 'other-shop']);
        $otherBranch = Branch::create(['tenant_id' => $otherTenant->id, 'name' => 'Other Branch', 'slug' => 'other-b', 'is_active' => true]);
        $otherService = Service::factory()->create(['tenant_id' => $otherTenant->id, 'name' => 'Foreign Service']);
        $otherCustomer = Customer::factory()->create(['tenant_id' => $otherTenant->id, 'name' => 'Foreign Customer']);
        $otherStaff = User::factory()->create(['tenant_id' => $otherTenant->id, 'name' => 'Foreign Staff', 'role' => 'staff']);

        $otherApt = Appointment::factory()->create([
            'tenant_id' => $otherTenant->id,
            'branch_id' => $otherBranch->id,
            'staff_id' => $otherStaff->id,
            'service_id' => $otherService->id,
            'customer_id' => $otherCustomer->id,
            'date' => now()->toDateString(),
            'status' => AppointmentStatus::Completed,
            'price_cents' => 9999,
        ]);

        Payment::create([
            'tenant_id' => $otherTenant->id,
            'appointment_id' => $otherApt->id,
            'amount_cents' => 9999,
            'method' => 'cash',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->signIn($user);

        $response = $this->get('/reports');

        $response->assertOk();
        $response->assertDontSee('Foreign Service');
        $response->assertDontSee('Foreign Customer');
        $response->assertDontSee('Foreign Staff');
        $response->assertDontSee('Other Branch');
    }

    public function test_reports_displays_trends_and_revenue_timeline(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantId = $user->tenant_id;
        $branch = Branch::query()->where('tenant_id', $tenantId)->firstOrFail();
        $service = Service::factory()->create(['tenant_id' => $tenantId, 'price_cents' => 5000]);
        $customer = Customer::factory()->create(['tenant_id' => $tenantId]);

        // Current period appointment & payment
        $aptCurrent = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $user->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => '2026-07-15',
            'status' => AppointmentStatus::Completed,
            'price_cents' => 5000,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $aptCurrent->id,
            'amount_cents' => 5000,
            'method' => 'card',
            'status' => 'paid',
            'paid_at' => '2026-07-15 10:00:00',
        ]);

        // Pending payment (should not count as paid revenue)
        $aptPending = Appointment::factory()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branch->id,
            'staff_id' => $user->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'date' => '2026-07-16',
            'status' => AppointmentStatus::Confirmed,
            'price_cents' => 3000,
        ]);

        Payment::create([
            'tenant_id' => $tenantId,
            'appointment_id' => $aptPending->id,
            'amount_cents' => 3000,
            'method' => 'card',
            'status' => 'pending',
            'created_at' => '2026-07-16 12:00:00',
        ]);

        $this->signIn($user);

        $response = $this->get('/reports?date_from=2026-07-01&date_to=2026-07-31');

        $response->assertOk();
        $response->assertViewHas('appointmentCount', 2);
        $response->assertViewHas('revenue', 5000);
        $response->assertViewHas('pendingPaymentAmount', 3000);
        $response->assertViewHas('revenueTimeline');
        $response->assertSee('Revenue Trend and Financial Breakdown');
        $response->assertSee('Appointment Status Distribution');
    }
}
