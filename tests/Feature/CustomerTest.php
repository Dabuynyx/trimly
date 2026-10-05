<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerTest extends TestCase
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

    public function test_authenticated_user_can_view_customers(): void
    {
        $this->signIn();

        $response = $this->get('/customers');

        $response->assertOk();
        $response->assertViewIs('customers.index');
    }

    public function test_unauthenticated_user_cannot_view_customers(): void
    {
        $response = $this->get('/customers');

        $response->assertRedirect('/workspace/login');
    }

    public function test_manager_can_create_customer(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->post('/customers', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '+1 (555) 123-4567',
            'status' => 'active',
            'branch_id' => '',
        ]);

        $response->assertRedirect('/customers');
        $this->followRedirects($response)->assertSee('John Doe');

        $this->assertDatabaseHas('customers', [
            'name' => 'John Doe',
            'tenant_id' => $user->tenant_id,
            'status' => 'active',
        ]);
    }

    public function test_customer_creation_validation_requires_name(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->post('/customers', [
            'name' => '',
            'email' => 'invalid-email',
        ]);

        $response->assertSessionHasErrors(['name', 'email']);
    }

    public function test_customers_are_scoped_to_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $otherTenant = Tenant::factory()->create();
        Customer::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Other Tenant Customer',
        ]);

        $this->signIn($owner);

        $response = $this->get('/customers');
        $response->assertDontSee('Other Tenant Customer');
    }

    public function test_cannot_view_or_edit_customer_from_another_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);
        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $otherTenant = Tenant::factory()->create();
        $otherCustomer = Customer::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Other Tenant Customer',
        ]);

        $this->signIn($owner);

        $this->get("/customers/{$otherCustomer->id}/edit")->assertForbidden();
        $this->put("/customers/{$otherCustomer->id}", [
            'name' => 'Hacked Name',
        ])->assertForbidden();
    }

    public function test_manager_can_update_customer(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $customer = Customer::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Initial Name',
            'status' => CustomerStatus::Active->value,
        ]);

        $this->signIn($user);

        $response = $this->put("/customers/{$customer->id}", [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'status' => 'archived',
        ]);

        $response->assertRedirect('/customers');
        $customer->refresh();
        $this->assertSame('Updated Name', $customer->name);
        $this->assertSame('archived', $customer->getStatusValue());
    }

    public function test_manager_can_archive_and_restore_customer(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $customer = Customer::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Archive Me',
            'status' => CustomerStatus::Active->value,
        ]);

        $this->signIn($user);

        // Delete / archive customer
        $response = $this->delete("/customers/{$customer->id}");
        $response->assertRedirect('/customers');

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
        $customer->refresh();
        $this->assertSame('archived', $customer->getStatusValue());

        // Restore customer
        $restoreResponse = $this->post("/customers/{$customer->id}/restore");
        $restoreResponse->assertRedirect();

        $customer->refresh();
        $this->assertNull($customer->deleted_at);
        $this->assertSame('active', $customer->getStatusValue());
    }

    public function test_staff_cannot_archive_customer(): void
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

        $customer = Customer::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'status' => CustomerStatus::Active->value,
        ]);

        $this->signIn($staffUser);

        $this->delete("/customers/{$customer->id}")->assertForbidden();
    }

    public function test_customer_filtering_by_status_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $activeCustomer = Customer::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Alice UniqueSmith',
            'status' => CustomerStatus::Active->value,
        ]);

        $archivedCustomer = Customer::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Bob ArchiveJones',
            'status' => CustomerStatus::Archived->value,
            'deleted_at' => now(),
        ]);

        // Filter active
        $responseActive = $this->get('/customers?status=active');
        $responseActive->assertSee('Alice UniqueSmith');
        $responseActive->assertDontSee('Bob ArchiveJones');

        // Filter archived
        $responseArchived = $this->get('/customers?status=archived');
        $responseArchived->assertSee('Bob ArchiveJones');
        $responseArchived->assertDontSee('Alice UniqueSmith');

        // Search by name
        $responseSearch = $this->get('/customers?search=UniqueSmith');
        $responseSearch->assertSee('Alice UniqueSmith');
    }

    public function test_archived_customer_remains_associated_with_existing_appointments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::query()->where('tenant_id', $user->tenant_id)->firstOrFail();
        $customer = Customer::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'name' => 'Appt Customer Unique',
            'status' => CustomerStatus::Active->value,
        ]);
        $service = Service::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
        ]);

        $appointment = Appointment::factory()->create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'staff_id' => $user->id,
        ]);

        // Archive customer
        $customer->delete();
        $customer->update(['status' => CustomerStatus::Archived->value]);

        $this->signIn($user);

        // Appointment edit view should still render without error and show the customer name
        $this->get("/appointments/{$appointment->id}/edit")->assertOk()->assertSee('Appt Customer Unique');
    }

    public function test_manager_can_force_delete_customer(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $customer = Customer::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'To Be Force Deleted',
        ]);

        $this->delete("/customers/{$customer->id}");
        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        $forceResp = $this->delete("/customers/{$customer->id}/force");
        $forceResp->assertRedirect();
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_cannot_create_customer_with_duplicate_email_or_phone_in_same_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        Customer::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Existing Customer',
            'email' => 'duplicate@example.com',
            'phone' => '+15551112222',
            'status' => 'active',
        ]);

        // Duplicate email
        $resEmail = $this->post('/customers', [
            'name' => 'New Customer A',
            'email' => 'duplicate@example.com',
            'phone' => '+15559990001',
            'status' => 'active',
        ]);
        $resEmail->assertSessionHasErrors(['email' => 'This email is already registered.']);

        // Duplicate phone
        $resPhone = $this->post('/customers', [
            'name' => 'New Customer B',
            'email' => 'unique-b@example.com',
            'phone' => '+15551112222',
            'status' => 'active',
        ]);
        $resPhone->assertSessionHasErrors(['phone' => 'This phone number is already registered.']);
    }

    public function test_cannot_update_customer_with_duplicate_email_or_phone_in_same_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $customer1 = Customer::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Customer 1',
            'email' => 'c1@example.com',
            'phone' => '+15551110001',
            'status' => 'active',
        ]);

        $customer2 = Customer::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Customer 2',
            'email' => 'c2@example.com',
            'phone' => '+15551110002',
            'status' => 'active',
        ]);

        // Updating customer 2 with customer 1's email
        $resEmail = $this->put("/customers/{$customer2->id}", [
            'name' => 'Customer 2 Updated',
            'email' => 'c1@example.com',
            'phone' => '+15551110002',
            'status' => 'active',
        ]);
        $resEmail->assertSessionHasErrors(['email' => 'This email is already registered.']);

        // Updating customer 2 with customer 1's phone
        $resPhone = $this->put("/customers/{$customer2->id}", [
            'name' => 'Customer 2 Updated',
            'email' => 'c2@example.com',
            'phone' => '+15551110001',
            'status' => 'active',
        ]);
        $resPhone->assertSessionHasErrors(['phone' => 'This phone number is already registered.']);

        // Keeping own details succeeds
        $resSelf = $this->put("/customers/{$customer2->id}", [
            'name' => 'Customer 2 Renamed',
            'email' => 'c2@example.com',
            'phone' => '+15551110002',
            'status' => 'active',
        ]);
        $resSelf->assertRedirect('/customers');
        $this->assertDatabaseHas('customers', [
            'id' => $customer2->id,
            'name' => 'Customer 2 Renamed',
        ]);
    }
}
