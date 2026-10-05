<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecycleBinTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $manager;
    private User $staff;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::factory()->create();
        $this->branch = Branch::factory()->create([
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ]);

        $this->manager = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->staff = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    public function test_guest_cannot_access_recycle_bin(): void
    {
        $response = $this->get('/recycle-bin');
        $response->assertRedirect('/workspace/login');
    }

    public function test_staff_cannot_access_recycle_bin(): void
    {
        $response = $this->actingAs($this->staff)->get('/recycle-bin');
        $response->assertStatus(403);
    }

    public function test_manager_can_access_recycle_bin(): void
    {
        $response = $this->actingAs($this->manager)->get('/recycle-bin');
        $response->assertOk();
        $response->assertViewIs('recycle-bin.index');
        $response->assertViewHas('counts');
        $response->assertViewHas('items');
    }

    public function test_trashed_items_appear_in_central_recycle_bin(): void
    {
        // Create active items
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'John Doe Trashed',
        ]);
        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Haircut Trashed',
        ]);
        $appointment = Appointment::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'staff_id' => $this->staff->id,
        ]);
        $branch2 = Branch::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Old Branch Trashed',
        ]);
        $staff2 = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Former Staff Trashed',
            'role' => 'staff',
        ]);

        // Soft delete all items
        $customer->delete();
        $service->delete();
        $appointment->delete();
        $branch2->delete();
        $staff2->delete();

        $response = $this->actingAs($this->manager)->get('/recycle-bin');
        $response->assertOk();

        // Check counts
        $counts = $response->viewData('counts');
        $this->assertEquals(5, $counts['all']);
        $this->assertEquals(1, $counts['customers']);
        $this->assertEquals(1, $counts['services']);
        $this->assertEquals(1, $counts['appointments']);
        $this->assertEquals(1, $counts['branches']);
        $this->assertEquals(1, $counts['staff']);

        // Check content rendered
        $response->assertSee('John Doe Trashed');
        $response->assertSee('Haircut Trashed');
        $response->assertSee('Old Branch Trashed');
        $response->assertSee('Former Staff Trashed');
    }

    public function test_manager_can_filter_recycle_bin_by_tabs(): void
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Customer Alpha',
        ]);
        $customer->delete();

        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Service Beta',
        ]);
        $service->delete();

        // Customer tab
        $response = $this->actingAs($this->manager)->get('/recycle-bin?tab=customers');
        $response->assertOk();
        $response->assertSee('Customer Alpha');
        $response->assertDontSee('Service Beta');

        // Service tab
        $response = $this->actingAs($this->manager)->get('/recycle-bin?tab=services');
        $response->assertOk();
        $response->assertSee('Service Beta');
        $response->assertDontSee('Customer Alpha');
    }

    public function test_recycle_bin_is_tenant_isolated(): void
    {
        $otherTenant = Tenant::factory()->create();
        $otherBranch = Branch::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherCustomer = Customer::factory()->create([
            'tenant_id' => $otherTenant->id,
            'branch_id' => $otherBranch->id,
            'name' => 'Foreign Tenant Customer',
        ]);
        $otherCustomer->delete();

        $response = $this->actingAs($this->manager)->get('/recycle-bin');
        $response->assertOk();
        $response->assertDontSee('Foreign Tenant Customer');
        $counts = $response->viewData('counts');
        $this->assertEquals(0, $counts['all']);
    }

    public function test_manager_can_restore_customer_from_recycle_bin(): void
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
        ]);
        $customer->delete();
        $this->assertSoftDeleted($customer);

        $response = $this->actingAs($this->manager)
            ->post("/recycle-bin/customers/{$customer->id}/restore");

        $response->assertRedirect();
        $this->assertNotSoftDeleted($customer);
    }

    public function test_manager_can_restore_service_from_recycle_bin(): void
    {
        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
        ]);
        $service->delete();
        $this->assertSoftDeleted($service);

        $response = $this->actingAs($this->manager)
            ->post("/recycle-bin/services/{$service->id}/restore");

        $response->assertRedirect();
        $this->assertNotSoftDeleted($service);
    }

    public function test_manager_can_restore_branch_from_recycle_bin(): void
    {
        $branch = Branch::factory()->create([
            'tenant_id' => $this->tenant->id,
        ]);
        $branch->delete();
        $this->assertSoftDeleted($branch);

        $response = $this->actingAs($this->manager)
            ->post("/recycle-bin/branches/{$branch->id}/restore");

        $response->assertRedirect();
        $this->assertNotSoftDeleted($branch);
    }

    public function test_manager_can_restore_staff_from_recycle_bin(): void
    {
        $staffMember = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'role' => 'staff',
        ]);
        $staffMember->delete();
        $this->assertSoftDeleted($staffMember);

        $response = $this->actingAs($this->manager)
            ->post("/recycle-bin/staff/{$staffMember->id}/restore");

        $response->assertRedirect();
        $this->assertNotSoftDeleted($staffMember);
    }

    public function test_manager_can_restore_appointment_from_recycle_bin(): void
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
        ]);
        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
        ]);
        $appointment = Appointment::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'staff_id' => $this->staff->id,
        ]);
        $appointment->delete();
        $this->assertSoftDeleted($appointment);

        $response = $this->actingAs($this->manager)
            ->post("/recycle-bin/appointments/{$appointment->id}/restore");

        $response->assertRedirect();
        $this->assertNotSoftDeleted($appointment);
    }

    public function test_manager_can_permanently_delete_item_from_recycle_bin(): void
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
        ]);
        $customer->delete();
        $customerId = $customer->id;

        $response = $this->actingAs($this->manager)
            ->delete("/recycle-bin/customers/{$customerId}/force");

        $response->assertRedirect();
        $this->assertDatabaseMissing('customers', ['id' => $customerId]);
    }

    public function test_manager_can_empty_recycle_bin(): void
    {
        $customer = Customer::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
        ]);
        $customer->delete();

        $service = Service::factory()->create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
        ]);
        $service->delete();

        $response = $this->actingAs($this->manager)
            ->delete('/recycle-bin/empty', ['tab' => 'all']);

        $response->assertRedirect();
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_empty_recycle_bin_preserves_other_tenant_trashed_records(): void
    {
        $otherTenant = Tenant::factory()->create();
        $otherBranch = Branch::factory()->create(['tenant_id' => $otherTenant->id]);
        $otherCustomer = Customer::factory()->create([
            'tenant_id' => $otherTenant->id,
            'branch_id' => $otherBranch->id,
        ]);
        $otherCustomer->delete();

        $this->actingAs($this->manager)
            ->post('/recycle-bin/empty', ['tab' => 'all']);

        // Other tenant's trashed customer must still exist (soft-deleted)
        $this->assertDatabaseHas('customers', [
            'id' => $otherCustomer->id,
            'tenant_id' => $otherTenant->id,
        ]);
        $this->assertSoftDeleted($otherCustomer);
    }
}
