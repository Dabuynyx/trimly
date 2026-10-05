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
        $this->get('/staff')->assertRedirect('/workspace/login');
        $this->get('/staff/create')->assertRedirect('/workspace/login');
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

    public function test_manager_can_restore_and_force_delete_staff(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $staff = User::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Archive Me Staff',
        ]);

        $this->signIn($user);

        // Archive
        $this->delete("/staff/{$staff->id}")->assertRedirect('/staff');
        $this->assertSoftDeleted('users', ['id' => $staff->id]);

        // Check archived tab
        $archivedPage = $this->get('/staff?tab=archived');
        $archivedPage->assertOk();
        $archivedPage->assertSee('Archive Me Staff');

        // Restore
        $restoreResp = $this->post("/staff/{$staff->id}/restore");
        $restoreResp->assertRedirect();
        $staff->refresh();
        $this->assertNull($staff->deleted_at);

        // Archive again and permanently delete
        $this->delete("/staff/{$staff->id}");
        $forceResp = $this->delete("/staff/{$staff->id}/force");
        $forceResp->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }

    public function test_staff_filtering_by_role_and_search(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        User::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Sara SpecialSearch',
            'role' => 'staff',
        ]);
        User::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Mike ManagerSearch',
            'role' => 'manager',
        ]);

        // Search by name
        $searchResp = $this->get('/staff?search=SpecialSearch');
        $searchResp->assertSee('Sara SpecialSearch');
        $searchResp->assertDontSee('Mike ManagerSearch');

        // Filter by role
        $roleResp = $this->get('/staff?role=manager');
        $roleResp->assertSee('Mike ManagerSearch');
        $roleResp->assertDontSee('Sara SpecialSearch');
    }

    public function test_manager_can_create_staff_with_avatar_upload(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $file = \Illuminate\Http\UploadedFile::fake()->image('staff_photo.png', 300, 300);

        $response = $this->post('/staff', [
            'name' => 'John Barber',
            'email' => 'john.barber@trimly.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'staff',
            'avatar' => $file,
        ]);

        $response->assertRedirect('/staff');
        $staff = User::where('email', 'john.barber@trimly.test')->firstOrFail();
        $this->assertNotNull($staff->avatar_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($staff->avatar_path);

        $indexResp = $this->get('/staff');
        $indexResp->assertSee($staff->avatar_url);
    }

    public function test_manager_can_update_staff_with_cropped_avatar_and_remove(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->signIn($user);

        $staff = User::factory()->create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Jane Stylist',
            'email' => 'jane.stylist@trimly.test',
            'role' => 'staff',
            'is_active' => true,
        ]);

        // Base64 1x1 png image
        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $updateResp = $this->put("/staff/{$staff->id}", [
            'name' => 'Jane Stylist Updated',
            'email' => 'jane.stylist@trimly.test',
            'role' => 'staff',
            'is_active' => 1,
            'avatar_cropped' => $base64Png,
        ]);

        $updateResp->assertRedirect('/staff');
        $staff->refresh();
        $this->assertNotNull($staff->avatar_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($staff->avatar_path);

        // Remove avatar
        $removeResp = $this->put("/staff/{$staff->id}", [
            'name' => 'Jane Stylist Updated',
            'email' => 'jane.stylist@trimly.test',
            'role' => 'staff',
            'is_active' => 1,
            'remove_avatar' => 1,
        ]);

        $removeResp->assertRedirect('/staff');
        $staff->refresh();
        $this->assertNull($staff->avatar_path);
        $this->assertEquals('JU', $staff->initials);
    }
}
