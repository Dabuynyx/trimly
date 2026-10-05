<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_dashboard_loads_for_authenticated_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertViewIs('dashboard.index');
    }

    public function test_dashboard_shows_tenant_business_name_and_manager_label(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee($user->tenant->name);
        $response->assertSee('Manager');
        $response->assertSee($user->name);
    }

    public function test_dashboard_greeting_uses_authenticated_user_name(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Good to see you, ' . $user->name . '.');
    }

    public function test_dashboard_shows_correct_tenant_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::where('tenant_id', $user->tenant_id)->first();
        $customer = Customer::factory()->create(['tenant_id' => $user->tenant_id]);
        $service = Service::factory()->create(['tenant_id' => $user->tenant_id]);
        $staff = User::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
        ]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->setTimezone($user->tenant->settings['timezone'] ?? 'UTC')->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'confirmed',
        ]);

        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee($customer->name);
        $response->assertSee($service->name);
        $response->assertSee($staff->name);
    }

    public function test_dashboard_respects_feature_toggles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        TenantFeature::where('tenant_id', $user->tenant_id)
            ->where('feature', 'appointments')
            ->update(['enabled' => false]);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee("Today's schedule");
        $response->assertDontSee('Book appointment');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/workspace/login');
    }

    public function test_dashboard_tenant_isolation_business_name(): void
    {
        $this->seed(DatabaseSeeder::class);

        $tenantA = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenantB = Tenant::factory()->create(['name' => 'Classic Cuts']);
        $userB = User::factory()->create([
            'tenant_id' => $tenantB->id,
            'password' => Hash::make('password'),
            'is_active' => true,
            'role' => 'manager',
        ]);

        $this->enableFeaturesForTenant($tenantB->id);

        $this->signIn($tenantA);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee($tenantA->tenant->name);
        $response->assertDontSee('Classic Cuts');
    }

    public function test_dashboard_manager_role_label_is_manager(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Manager');
        $response->assertDontSee('>owner<');
    }

    public function test_dashboard_summary_cards_display_live_db_records_and_revenue(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Barber Brothers']);
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        Branch::factory()->count(3)->create(['tenant_id' => $tenant->id, 'is_active' => true]);
        Branch::factory()->create(['tenant_id' => $tenant->id, 'is_active' => false]);

        User::factory()->count(2)->create(['tenant_id' => $tenant->id, 'role' => 'staff', 'is_active' => true]);
        User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff', 'is_active' => false]);

        Customer::factory()->count(4)->create(['tenant_id' => $tenant->id, 'status' => \App\Enums\CustomerStatus::Active]);
        Customer::factory()->create(['tenant_id' => $tenant->id, 'status' => \App\Enums\CustomerStatus::Archived]);

        $customer = Customer::query()->where('tenant_id', $tenant->id)->first();
        $branch = Branch::query()->where('tenant_id', $tenant->id)->first();
        $staff = User::query()->where('tenant_id', $tenant->id)->where('role', 'staff')->first();
        $service = Service::factory()->create(['tenant_id' => $tenant->id, 'price_cents' => 2500]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'completed',
        ]);

        \App\Models\Payment::factory()->create([
            'tenant_id' => $tenant->id,
            'appointment_id' => $appointment->id,
            'amount_cents' => 5000,
            'paid_at' => now(),
            'status' => 'paid',
        ]);

        $this->signIn($manager);

        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('3');
        $response->assertSee('Active workspace branches');
        $response->assertSee('Active staff');
        $response->assertSee('Total customers');
        $response->assertSee('$50.00');
        $response->assertSee('This month');
    }

    public function test_dashboard_summary_cards_update_when_records_change(): void
    {
        $tenant = Tenant::factory()->create();
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $branch = Branch::factory()->create(['tenant_id' => $tenant->id, 'is_active' => true]);
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff', 'is_active' => true]);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'status' => 'active']);

        $this->signIn($manager);
        $res1 = $this->get('/dashboard');
        $res1->assertOk();
        $res1->assertSee('1');

        $branch->update(['is_active' => false]);
        $staff->update(['is_active' => false]);
        $customer->delete();

        $res2 = $this->get('/dashboard');
        $res2->assertOk();
        $res2->assertSee('0');
    }

    public function test_today_schedule_displays_correct_statuses_and_edit_action(): void
    {
        $tenant = Tenant::factory()->create();
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $branch = Branch::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Downtown Branch']);
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff', 'name' => 'Sarah Barber']);
        $customer1 = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Alice Confirmed']);
        $customer2 = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Bob Pending']);
        $customer3 = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Charlie Cancelled']);
        $service = Service::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Haircut Deluxe']);

        $today = now()->toDateString();

        $apt1 = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer1->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $today,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'status' => 'confirmed',
        ]);

        $apt2 = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer2->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $today,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'status' => 'pending',
        ]);

        $apt3 = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer3->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $today,
            'start_time' => '11:00',
            'end_time' => '12:00',
            'status' => 'cancelled',
        ]);

        $this->signIn($manager);

        $response = $this->get('/dashboard');
        $response->assertOk();

        $response->assertSee('Alice Confirmed');
        $response->assertSee('Bob Pending');
        $response->assertSee('Charlie Cancelled');
        $response->assertSee('Downtown Branch');

        $response->assertSee('status-badge active', false);
        $response->assertSee('status-badge suspended', false);
        $response->assertSee('status-badge inactive', false);

        $response->assertSee(route('appointments.edit', $apt1));
    }

    public function test_today_schedule_excludes_other_days_and_deleted_appointments(): void
    {
        $tenant = Tenant::factory()->create();
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff']);
        $custPast = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Yesterday Customer']);
        $custFuture = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Tomorrow Customer']);
        $custDeleted = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Deleted Customer']);
        $custToday = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Today Valid Customer']);
        $service = Service::factory()->create(['tenant_id' => $tenant->id]);

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $custPast->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $yesterday,
        ]);

        Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $custFuture->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $tomorrow,
        ]);

        $softDeleted = Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $custDeleted->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $today,
        ]);
        $softDeleted->delete();

        Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $custToday->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $today,
        ]);

        $this->signIn($manager);

        $response = $this->get('/dashboard');
        $response->assertOk();

        $response->assertSee('Today Valid Customer');
        $response->assertDontSee('Yesterday Customer');
        $response->assertDontSee('Tomorrow Customer');
        $response->assertDontSee('Deleted Customer');
    }

    public function test_view_all_schedule_links_to_appointments_index(): void
    {
        $tenant = Tenant::factory()->create();
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->signIn($manager);

        $response = $this->get('/dashboard');
        $response->assertOk();
        $response->assertSee(route('appointments.index'));
        $response->assertSee('View all');
    }

    public function test_quick_actions_authorization_manager_vs_staff(): void
    {
        $tenant = Tenant::factory()->create();
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $staff = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->signIn($manager);
        $mgrResponse = $this->get('/dashboard');
        $mgrResponse->assertOk();
        $mgrResponse->assertSee(route('appointments.create'));
        $mgrResponse->assertSee(route('customers.create'));
        $mgrResponse->assertSee(route('staff.create'));
        $mgrResponse->assertSee(route('services.create'));

        $this->signIn($staff);
        $staffResponse = $this->get('/dashboard');
        $staffResponse->assertOk();
        $staffResponse->assertSee(route('appointments.create'));
        $staffResponse->assertSee(route('customers.create'));
        $staffResponse->assertDontSee(route('staff.create'));
        $staffResponse->assertDontSee(route('services.create'));
    }

    public function test_tenant_isolation_on_overview_dashboard(): void
    {
        $tenantA = Tenant::factory()->create(['name' => 'Tenant Alpha']);
        $tenantB = Tenant::factory()->create(['name' => 'Tenant Beta']);
        $this->enableFeaturesForTenant($tenantA->id);
        $this->enableFeaturesForTenant($tenantB->id);

        $userA = User::factory()->create(['tenant_id' => $tenantA->id, 'role' => 'manager', 'is_active' => true]);
        $userB = User::factory()->create(['tenant_id' => $tenantB->id, 'role' => 'manager', 'is_active' => true]);

        Branch::factory()->count(2)->create(['tenant_id' => $tenantA->id, 'name' => 'Branch Alpha', 'is_active' => true]);
        Branch::factory()->count(5)->create(['tenant_id' => $tenantB->id, 'name' => 'Branch Beta', 'is_active' => true]);

        $branchB = Branch::query()->where('tenant_id', $tenantB->id)->first();
        $custB = Customer::factory()->create(['tenant_id' => $tenantB->id, 'name' => 'Secret Customer B']);
        $staffB = User::factory()->create(['tenant_id' => $tenantB->id, 'role' => 'staff', 'name' => 'Staff Beta']);
        $serviceB = Service::factory()->create(['tenant_id' => $tenantB->id, 'name' => 'Secret Service B']);

        Appointment::factory()->create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'customer_id' => $custB->id,
            'staff_id' => $staffB->id,
            'service_id' => $serviceB->id,
            'date' => now()->toDateString(),
            'status' => 'confirmed',
        ]);

        $this->signIn($userA);

        $response = $this->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Tenant Alpha');
        $response->assertDontSee('Tenant Beta');
        $response->assertDontSee('Secret Customer B');
        $response->assertDontSee('Secret Service B');
        $response->assertDontSee('Staff Beta');
        $response->assertSee('<div class="stat-value">2</div>', false);
        $response->assertDontSee('<div class="stat-value">5</div>', false);
    }

    public function test_branch_scoped_staff_only_sees_their_branch_appointments(): void
    {
        $tenant = Tenant::factory()->create();
        $this->enableFeaturesForTenant($tenant->id);

        $branch1 = Branch::factory()->create(['tenant_id' => $tenant->id, 'name' => 'North Branch']);
        $branch2 = Branch::factory()->create(['tenant_id' => $tenant->id, 'name' => 'South Branch']);

        $staffUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'staff',
            'branch_id' => $branch1->id,
            'is_active' => true,
        ]);

        $customer1 = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'North Customer']);
        $customer2 = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'South Customer']);
        $service = Service::factory()->create(['tenant_id' => $tenant->id]);

        Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch1->id,
            'customer_id' => $customer1->id,
            'staff_id' => $staffUser->id,
            'service_id' => $service->id,
            'date' => now()->toDateString(),
        ]);

        Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch2->id,
            'customer_id' => $customer2->id,
            'staff_id' => $staffUser->id,
            'service_id' => $service->id,
            'date' => now()->toDateString(),
        ]);

        $this->signIn($staffUser);

        $response = $this->get('/dashboard');
        $response->assertOk();
        $response->assertSee('North Customer');
        $response->assertDontSee('South Customer');
    }

    public function test_empty_schedule_state(): void
    {
        $tenant = Tenant::factory()->create();
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->signIn($manager);

        $response = $this->get('/dashboard');
        $response->assertOk();
        $response->assertSee('No appointments today');
        $response->assertSee('Your schedule is clear');
    }

    public function test_truthful_revenue_display_when_no_recorded_payments(): void
    {
        $tenant = Tenant::factory()->create();
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);
        $cust = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff']);
        $service = Service::factory()->create(['tenant_id' => $tenant->id, 'price_cents' => 5000]);

        Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $cust->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        $this->signIn($manager);

        $response = $this->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Not recorded');
        $response->assertSee('Pay at shop · No payments recorded');
        $response->assertDontSee('$0.00');
    }

    public function test_tenant_timezone_boundaries_handled_correctly(): void
    {
        $tenant = Tenant::factory()->create([
            'settings' => ['timezone' => 'Asia/Tokyo'],
        ]);
        $this->enableFeaturesForTenant($tenant->id);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $branch = Branch::factory()->create(['tenant_id' => $tenant->id]);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Tokyo Customer']);
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff']);
        $service = Service::factory()->create(['tenant_id' => $tenant->id]);

        $tokyoToday = now('Asia/Tokyo')->toDateString();

        Appointment::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'date' => $tokyoToday,
            'start_time' => '14:00',
            'end_time' => '15:00',
            'status' => 'confirmed',
        ]);

        $this->signIn($manager);

        $response = $this->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Tokyo Customer');
        $response->assertSee(now('Asia/Tokyo')->format('D, M j, Y'));
    }

    protected function enableFeaturesForTenant(int $tenantId): void
    {
        $features = ['branches', 'staff', 'customers', 'services', 'appointments', 'payments'];
        foreach ($features as $feature) {
            TenantFeature::firstOrCreate([
                'tenant_id' => $tenantId,
                'feature' => $feature,
            ], [
                'enabled' => true,
            ]);
        }
    }
}
