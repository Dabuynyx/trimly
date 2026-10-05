<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BranchTest extends TestCase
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

    public function test_authenticated_user_can_view_branches(): void
    {
        $this->signIn();

        $response = $this->get('/branches');

        $response->assertOk();
        $response->assertViewIs('branches.index');
        $response->assertViewHas('branches');
    }

    public function test_guest_cannot_access_branches(): void
    {
        $this->get('/branches')->assertRedirect('/workspace/login');
        $this->get('/branches/create')->assertRedirect('/workspace/login');
    }

    public function test_manager_can_create_a_branch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/branches/create');
        $response->assertOk();
        $response->assertViewIs('branches.create');

        $response = $this->post('/branches', [
            'name' => 'Downtown Branch',
            'address' => '456 Main St',
            'phone' => '+1 (555) 123-4567',
        ]);

        $response->assertRedirect('/branches');
        $this->followRedirects($response)->assertSee('Downtown Branch');

        $this->assertDatabaseHas('branches', [
            'name' => 'Downtown Branch',
            'slug' => 'downtown-branch',
            'tenant_id' => $user->tenant_id,
            'address' => '456 Main St',
            'phone' => '+1 (555) 123-4567',
            'is_active' => true,
        ]);
    }

    public function test_manager_can_edit_their_branch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::query()->where('tenant_id', $user->tenant_id)->firstOrFail();

        $this->signIn($user);

        $response = $this->get("/branches/{$branch->id}/edit");
        $response->assertOk();
        $response->assertViewIs('branches.edit');
        $response->assertViewHas('branch', $branch);

        $response = $this->put("/branches/{$branch->id}", [
            'name' => 'Updated Branch Name',
            'address' => '789 New St',
            'phone' => '+1 (555) 999-9999',
        ]);

        $response->assertRedirect('/branches');
        $this->followRedirects($response)->assertSee('Updated Branch Name');

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'name' => 'Updated Branch Name',
            'address' => '789 New St',
            'phone' => '+1 (555) 999-9999',
        ]);
    }

    public function test_manager_can_deactivate_and_activate_their_branch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::query()->where('tenant_id', $user->tenant_id)->firstOrFail();

        $this->signIn($user);

        $response = $this->patch("/branches/{$branch->id}/toggle");
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Branch deactivated.');

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'is_active' => false,
        ]);

        $response = $this->patch("/branches/{$branch->id}/toggle");
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Branch activated.');

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'is_active' => true,
        ]);
    }

    public function test_manager_can_delete_their_branch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::query()->where('tenant_id', $user->tenant_id)->firstOrFail();

        $this->signIn($user);

        $response = $this->delete("/branches/{$branch->id}");
        $response->assertRedirect('/branches');
        $this->followRedirects($response)->assertSee('Branch deleted successfully.');

        $this->assertSoftDeleted('branches', [
            'id' => $branch->id,
        ]);
    }

    public function test_another_tenant_cannot_access_another_tenants_branch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::query()->where('tenant_id', $owner->tenant_id)->firstOrFail();

        $otherTenant = Tenant::factory()->create();
        $otherUser = User::factory()->create([
            'tenant_id' => $otherTenant->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->signIn($otherUser);

        $this->get("/branches/{$branch->id}/edit")->assertForbidden();
        $this->put("/branches/{$branch->id}", [
            'name' => 'Hacked Name',
        ])->assertForbidden();
        $this->delete("/branches/{$branch->id}")->assertForbidden();
        $this->patch("/branches/{$branch->id}/toggle")->assertForbidden();
    }

    public function test_validation_rejects_invalid_branch_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->post('/branches', [
            'name' => '',
            'address' => str_repeat('a', 501),
            'phone' => str_repeat('a', 51),
        ]);

        $response->assertSessionHasErrors(['name', 'address', 'phone']);
    }

    public function test_duplicate_branch_name_generates_unique_slug(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $this->post('/branches', [
            'name' => 'Main Branch',
            'address' => '',
            'phone' => '',
        ]);

        $this->post('/branches', [
            'name' => 'Main Branch',
            'address' => '',
            'phone' => '',
        ]);

        $this->assertDatabaseHas('branches', [
            'tenant_id' => $user->tenant_id,
            'name' => 'Main Branch',
            'slug' => 'main-branch',
        ]);

        $this->assertDatabaseHas('branches', [
            'tenant_id' => $user->tenant_id,
            'name' => 'Main Branch',
            'slug' => 'main-branch-2',
        ]);
    }

    public function test_branches_are_scoped_to_authenticated_tenant(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $branch = Branch::query()->where('tenant_id', $owner->tenant_id)->firstOrFail();

        $this->signIn($owner);

        $response = $this->get('/branches');
        $response->assertOk();
        $response->assertSee($branch->name);

        $otherTenant = Tenant::factory()->create();
        $otherBranch = Branch::factory()->create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Other Tenant Branch',
        ]);

        $response = $this->get('/branches');
        $response->assertDontSee('Other Tenant Branch');
    }
}
