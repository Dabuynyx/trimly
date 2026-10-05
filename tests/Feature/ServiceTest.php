<?php

namespace Tests\Feature;

use App\Enums\ServiceStatus;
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

class ServiceTest extends TestCase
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

    public function test_authenticated_user_can_view_services(): void
    {
        $this->signIn();

        $response = $this->get('/services');

        $response->assertOk();
        $response->assertViewIs('services.index');
    }

    public function test_unauthenticated_user_cannot_view_services(): void
    {
        $response = $this->get('/services');

        $response->assertRedirect('/workspace/login');
    }

    public function test_manager_can_create_service(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->post('/services', [
            'name' => 'Haircut',
            'description' => 'Classic haircut',
            'duration_minutes' => 30,
            'price_cents' => 2500,
            'status' => 'active',
            'branch_id' => '',
        ]);

        $response->assertRedirect('/services');
        $this->followRedirects($response)->assertSee('Haircut');

        $this->assertDatabaseHas('services', [
            'name' => 'Haircut',
            'tenant_id' => $user->tenant_id,
            'price_cents' => 2500,
        ]);
    }

    public function test_service_validation_requires_name_and_duration(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->post('/services', [
            'name' => '',
            'duration_minutes' => 0,
            'price_cents' => -100,
        ]);

        $response->assertSessionHasErrors(['name', 'duration_minutes', 'price_cents']);
    }

    public function test_services_are_scoped_to_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $otherTenant = Tenant::factory()->create();
        Service::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Secret Other Tenant Service',
        ]);

        $this->signIn($owner);

        $response = $this->get('/services');
        $response->assertDontSee('Secret Other Tenant Service');
    }

    public function test_cannot_view_or_edit_service_from_another_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $otherTenant = Tenant::factory()->create();
        $otherService = Service::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Other Tenant Service',
        ]);

        $this->signIn($owner);

        $this->get("/services/{$otherService->id}/edit")->assertForbidden();
        $this->put("/services/{$otherService->id}", [
            'name' => 'Malicious Edit',
            'duration_minutes' => 30,
            'price_cents' => 1000,
        ])->assertForbidden();
    }

    public function test_manager_can_update_service(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $service = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Old Service Name',
            'duration_minutes' => 45,
            'price_cents' => 3000,
            'status' => ServiceStatus::Active->value,
        ]);

        $this->signIn($user);

        $response = $this->put("/services/{$service->id}", [
            'name' => 'New Service Name',
            'description' => 'Updated Description',
            'duration_minutes' => 60,
            'price_cents' => 5000,
            'status' => 'inactive',
        ]);

        $response->assertRedirect('/services');
        $service->refresh();
        $this->assertSame('New Service Name', $service->name);
        $this->assertSame(60, $service->duration_minutes);
        $this->assertSame(5000, $service->price_cents);
        $this->assertSame('inactive', $service->getStatusValue());
    }

    public function test_manager_can_toggle_service_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $service = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'status' => ServiceStatus::Active->value,
        ]);

        $this->signIn($user);

        $response = $this->from('/services')->patch("/services/{$service->id}/toggle");
        $response->assertRedirect('/services');

        $service->refresh();
        $this->assertSame('inactive', $service->getStatusValue());

        // Toggle back
        $response2 = $this->from('/services')->patch("/services/{$service->id}/toggle");
        $response2->assertRedirect('/services');

        $service->refresh();
        $this->assertSame('active', $service->getStatusValue());
    }

    public function test_manager_can_archive_and_restore_service(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $service = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Service To Delete',
            'status' => ServiceStatus::Active->value,
        ]);

        $this->signIn($user);

        // Delete / archive service
        $response = $this->delete("/services/{$service->id}");
        $response->assertRedirect('/services');

        $this->assertSoftDeleted('services', ['id' => $service->id]);

        // Restore service
        $restoreResponse = $this->post("/services/{$service->id}/restore");
        $restoreResponse->assertRedirect();

        $service->refresh();
        $this->assertNull($service->deleted_at);
    }

    public function test_staff_cannot_create_or_delete_services(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::query()->where('tenant_id', $user->tenant_id)->firstOrFail();

        $staffUser = User::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'role' => 'staff',
            'is_active' => true,
        ]);

        $service = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
        ]);

        $this->signIn($staffUser);

        $this->get('/services/create')->assertForbidden();
        $this->post('/services', [
            'name' => 'Staff Service',
            'duration_minutes' => 30,
            'price_cents' => 2000,
        ])->assertForbidden();

        $this->delete("/services/{$service->id}")->assertForbidden();
    }

    public function test_service_filtering_by_status_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $activeService = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Deluxe Shave Exclusive',
            'status' => ServiceStatus::Active->value,
        ]);

        $inactiveService = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Old Facial Treatment',
            'status' => ServiceStatus::Inactive->value,
        ]);

        // Filter active
        $responseActive = $this->get('/services?status=active');
        $responseActive->assertSee('Deluxe Shave Exclusive');
        $responseActive->assertDontSee('Old Facial Treatment');

        // Filter inactive
        $responseInactive = $this->get('/services?status=inactive');
        $responseInactive->assertSee('Old Facial Treatment');
        $responseInactive->assertDontSee('Deluxe Shave Exclusive');

        // Search by name
        $responseSearch = $this->get('/services?search=Exclusive');
        $responseSearch->assertSee('Deluxe Shave Exclusive');
    }

    public function test_inactive_service_does_not_appear_on_public_booking(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $tenant = $user->tenant;

        $activeService = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Public Active Cut',
            'status' => ServiceStatus::Active->value,
        ]);

        $inactiveService = Service::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Public Inactive Cut',
            'status' => ServiceStatus::Inactive->value,
        ]);

        $response = $this->get("/booking/{$tenant->slug}");
        $response->assertOk();
        $response->assertSee('Public Active Cut');
        $response->assertDontSee('Public Inactive Cut');
    }

    public function test_archived_service_remains_associated_with_existing_appointments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::query()->where('tenant_id', $user->tenant_id)->firstOrFail();
        $customer = Customer::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
        ]);
        $service = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'name' => 'Archived Appt Service',
        ]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'staff_id' => $user->id,
        ]);

        // Archive service
        $service->delete();

        $this->signIn($user);

        // Appointment edit view should load and display archived service
        $this->get("/appointments/{$appointment->id}/edit")->assertOk()->assertSee('Archived Appt Service');

        // Relationship resolves through withTrashed
        $appointment->refresh();
        $this->assertNotNull($appointment->service);
        $this->assertSame('Archived Appt Service', $appointment->service->name);
    }

    public function test_manager_can_force_delete_service(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $service = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'To Be Force Deleted Service',
        ]);

        $this->delete("/services/{$service->id}");
        $this->assertSoftDeleted('services', ['id' => $service->id]);

        $forceResp = $this->delete("/services/{$service->id}/force");
        $forceResp->assertRedirect();
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }
}
