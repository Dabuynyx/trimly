<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffTest extends TestCase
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

    public function test_authenticated_user_can_view_staff(): void
    {
        $this->signIn();

        $response = $this->get('/staff');

        $response->assertOk();
        $response->assertViewIs('staff.index');
    }

    public function test_guest_cannot_access_staff(): void
    {
        $this->get('/staff')->assertRedirect('/login');
        $this->get('/staff/create')->assertRedirect('/login');
    }

    public function test_manager_can_create_staff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $response = $this->get('/staff/create');
        $response->assertOk();
        $response->assertViewIs('staff.create');

        $response = $this->post('/staff', [
            'name' => 'Test Staff',
            'email' => 'staff@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'staff',
            'branch_id' => '',
        ]);

        $response->assertRedirect('/staff');
        $this->followRedirects($response)->assertSee('Test Staff');

        $this->assertDatabaseHas('users', [
            'name' => 'Test Staff',
            'email' => 'staff@example.com',
            'tenant_id' => $user->tenant_id,
            'role' => 'staff',
        ]);
    }

    public function test_manager_can_edit_staff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $staff = User::factory()->create([
            'tenant_id' => $user->tenant_id,
            'password' => Hash::make('password'),
        ]);

        $this->signIn($user);

        $response = $this->get("/staff/{$staff->id}/edit");
        $response->assertOk();
        $response->assertViewIs('staff.edit');

        $response = $this->put("/staff/{$staff->id}", [
            'name' => 'Updated Staff',
            'email' => $staff->email,
            'role' => 'manager',
            'branch_id' => '',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/staff');
        $this->followRedirects($response)->assertSee('Updated Staff');

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Updated Staff',
            'role' => 'manager',
        ]);
    }

    public function test_manager_can_delete_staff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $staff = User::factory()->create([
            'tenant_id' => $user->tenant_id,
        ]);

        $this->signIn($user);

        $response = $this->delete("/staff/{$staff->id}");
        $response->assertRedirect('/staff');
        $this->followRedirects($response)->assertSee('Team member removed successfully.');

        $this->assertSoftDeleted('users', [
            'id' => $staff->id,
        ]);
    }

    public function test_another_tenant_cannot_access_another_tenants_staff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $staff = User::factory()->create([
            'tenant_id' => $owner->tenant_id,
        ]);

        $otherTenant = Tenant::factory()->create();
        $otherUser = User::factory()->create([
            'tenant_id' => $otherTenant->id,
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->signIn($otherUser);

        $this->get("/staff/{$staff->id}/edit")->assertForbidden();
        $this->put("/staff/{$staff->id}", [
            'name' => 'Hacked',
            'email' => $staff->email,
            'role' => 'manager',
            'is_active' => '1',
        ])->assertForbidden();
        $this->delete("/staff/{$staff->id}")->assertForbidden();
    }
}
