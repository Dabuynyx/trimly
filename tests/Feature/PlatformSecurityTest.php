<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_cannot_access_platform_root(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->get('/trimly-root')->assertStatus(403);
        $this->get('/trimly-root/clients')->assertStatus(403);
        $this->get('/trimly-root/features')->assertStatus(403);
        $this->get('/trimly-root/audit')->assertStatus(403);
    }

    public function test_tenant_user_cannot_access_platform_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $response = $this->get('/clients');
        $response->assertStatus(404);
    }

    public function test_platform_routes_require_authentication(): void
    {
        $this->get('/trimly-root')->assertRedirect('/workspace/login');
        $this->get('/trimly-root/clients')->assertRedirect('/workspace/login');
        $this->get('/trimly-root/features')->assertRedirect('/workspace/login');
    }

    public function test_root_cannot_access_client_routes_directly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);
        $this->actingAs($admin);

        $this->get('/dashboard')->assertRedirect('/trimly-root');
        $this->get('/branches')->assertRedirect('/trimly-root');
        $this->get('/staff')->assertRedirect('/trimly-root');
        $this->get('/customers')->assertRedirect('/trimly-root');
        $this->get('/services')->assertRedirect('/trimly-root');
        $this->get('/appointments')->assertRedirect('/trimly-root');
    }

    public function test_seeded_demo_user_can_login_and_access_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'demo@trimly.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'trimly-demo')->firstOrFail();

        $this->assertTrue(Hash::check('TrimlyDemo!2026', $user->password));
        $this->assertSame('manager', $user->role);
        $this->assertNotNull($user->tenant_id);
        $this->assertSame('active', $tenant->status);
        $this->assertTrue($tenant->is_active);

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'TrimlyDemo!2026',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->followRedirects($response)->assertOk();
    }

    public function test_seeded_root_user_can_login_and_access_platform(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'root@trimly.com')->firstOrFail();

        $this->assertTrue(Hash::check('root', $user->password));
        $this->assertSame('root', $user->role);
        $this->assertNull($user->tenant_id);

        $response = $this->post('/workspace/login', [
            'email' => 'root@trimly.com',
            'password' => 'root',
        ]);

        $response->assertRedirect('/trimly-root');
        $this->followRedirects($response)->assertOk();
    }
}
