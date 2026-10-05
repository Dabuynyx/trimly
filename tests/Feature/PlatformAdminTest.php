<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function signIn(?User $user = null): User
    {
        $user ??= User::factory()->create([
            'password' => Hash::make('password'),
            'is_active' => true,
            'role' => 'root',
            'tenant_id' => null,
        ]);

        $this->actingAs($user);

        return $user;
    }

    public function test_root_can_access_dashboard(): void
    {
        $this->signIn();

        $response = $this->get('/trimly-root');

        $response->assertOk();
        $response->assertViewIs('platform.dashboard');
    }

    public function test_normal_manager_cannot_access_platform_root(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->get('/trimly-root')->assertStatus(403);
        $this->get('/trimly-root/clients')->assertStatus(403);
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $this->get('/trimly-root')->assertRedirect('/workspace/login');
        $this->get('/trimly-root/clients')->assertRedirect('/workspace/login');
    }
}
