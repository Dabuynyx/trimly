<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available(): void
    {
        $this->get('/workspace/login')->assertOk();
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $response = $this->post('/workspace/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_root_redirects_to_trimly_admin_after_login(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('password'),
            'is_active' => true,
            'role' => 'root',
            'tenant_id' => null,
        ]);

        $response = $this->post('/workspace/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/trimly-root');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_seeded_demo_manager_can_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->assertNotNull($user->tenant_id);
        $this->assertNotNull($user->branch_id);
        $this->assertSame('manager', $user->role);
        $this->assertTrue((bool) $user->is_active);

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'TrimlyDemo!2026',
        ]);

        $response->assertRedirect('/workspace/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->post('/workspace/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
            'is_active' => false,
        ]);

        $this->post('/workspace/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/workspace/logout')
            ->assertRedirect('/workspace/login');

        $this->assertGuest();
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/workspace/login');
    }

    public function test_topbar_renders_sign_out_button_in_tenant_layout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('topbar-logout-btn');
        $response->assertSee('Sign out');
    }

    public function test_topbar_renders_sign_out_button_in_platform_layout(): void
    {
        $root = User::query()->create([
            'name' => 'Root Admin',
            'email' => 'root-admin@trimly.test',
            'password' => bcrypt('Root!2026'),
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        $response = $this->actingAs($root)->get('/trimly-root');

        $response->assertOk();
        $response->assertSee('topbar-logout-btn');
        $response->assertSee('Sign out');
    }
}
