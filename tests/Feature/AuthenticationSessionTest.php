<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_user_logout_redirects_to_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();

        $response = $this->actingAs($owner)->post('/workspace/logout');

        $response->assertRedirect('/workspace/login');
        $this->assertGuest();
    }

    // =========================================================================
    // TEST 2: Root logout redirects to /login
    // =========================================================================
    public function test_root_logout_redirects_to_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'root@trimly.com')->firstOrFail();
        $this->actingAs($admin);

        $response = $this->post('/workspace/logout');

        $response->assertRedirect('/workspace/login');
        $this->assertGuest();
    }

    // =========================================================================
    // TEST 3: After logout, user is truly unauthenticated
    // =========================================================================
    public function test_user_is_guest_after_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->post('/workspace/logout');

        $this->assertGuest();
    }

    // =========================================================================
    // TEST 4: After logout, GET /login returns login page (not redirected to /dashboard)
    // =========================================================================
    public function test_login_page_shows_after_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->post('/workspace/logout');

        $response = $this->get('/workspace/login');

        $response->assertOk();
        $response->assertViewIs('auth.login');
    }

    // =========================================================================
    // TEST 5: After logout, GET /dashboard redirects to /login
    // =========================================================================
    public function test_dashboard_redirects_to_login_after_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->post('/workspace/logout');

        $this->get('/dashboard')->assertRedirect('/workspace/login');
        $this->get('/trimly-root')->assertRedirect('/workspace/login');
    }

    // =========================================================================
    // TEST 6: Authenticated tenant user visiting /login redirects to tenant dashboard
    // =========================================================================
    public function test_authenticated_tenant_user_redirected_from_login_to_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->get('/workspace/login')->assertRedirect('/workspace/dashboard');
    }

    // =========================================================================
    // TEST 7: Authenticated Root visiting /login redirects to /trimly-root
    // =========================================================================
    public function test_authenticated_root_redirected_from_login_to_trimly_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'root@trimly.com')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/workspace/login')->assertRedirect('/trimly-root');
    }

    // =========================================================================
    // TEST 8: Authenticated Root visiting /dashboard redirects to /trimly-root
    // =========================================================================
    public function test_authenticated_root_redirected_from_dashboard_to_trimly_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'root@trimly.com')->firstOrFail();
        $this->actingAs($admin);

        $this->get('/dashboard')->assertRedirect('/trimly-root');
    }

    // =========================================================================
    // TEST 9: Tenant users cannot access /trimly-root
    // =========================================================================
    public function test_tenant_user_cannot_access_trimly_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->get('/trimly-root')->assertStatus(403);
    }

    // =========================================================================
    // TEST 10: Unauthenticated user cannot access /trimly-root
    // =========================================================================
    public function test_unauthenticated_user_cannot_access_trimly_admin(): void
    {
        $this->get('/trimly-root')->assertRedirect('/workspace/login');
    }

    // =========================================================================
    // TEST 11: Unauthenticated user cannot access /dashboard
    // =========================================================================
    public function test_unauthenticated_user_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/workspace/login');
    }

    // =========================================================================
    // TEST 12: Root logout then direct access to all areas blocked
    // =========================================================================
    public function test_root_fully_logged_out_after_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'root@trimly.com')->firstOrFail();
        $this->actingAs($admin);

        $this->post('/workspace/logout');

        $this->get('/workspace/login')->assertOk();
        $this->get('/dashboard')->assertRedirect('/workspace/login');
        $this->get('/trimly-root')->assertRedirect('/workspace/login');
        $this->get('/appointments')->assertRedirect('/workspace/login');
        $this->get('/customers')->assertRedirect('/workspace/login');
    }

    // =========================================================================
    // TEST 13: Tenant Manager logout then direct access to all areas blocked
    // =========================================================================
    public function test_tenant_manager_fully_logged_out_after_logout(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()->where('email', 'demo@trimly.test')->firstOrFail();
        $this->actingAs($owner);

        $this->post('/workspace/logout');

        $this->get('/workspace/login')->assertOk();
        $this->get('/dashboard')->assertRedirect('/workspace/login');
        $this->get('/trimly-root')->assertRedirect('/workspace/login');
        $this->get('/appointments')->assertRedirect('/workspace/login');
    }
}
