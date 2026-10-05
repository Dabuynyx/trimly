<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantStatusEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function seedDemoTenant(): Tenant
    {
        $this->seed(DatabaseSeeder::class);

        return Tenant::where('slug', 'trimly-demo')->first();
    }

    protected function signInAsDemoManager(): User
    {
        $tenant = $this->seedDemoTenant();

        $user = User::where('email', 'demo@trimly.test')->first();

        $this->actingAs($user);

        return $user;
    }

    protected function signInAsRoot(): User
    {
        $admin = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => null,
        ]);

        $this->actingAs($admin);

        return $admin;
    }

    public function test_active_tenant_user_can_access_dashboard(): void
    {
        $this->signInAsDemoManager();

        $this->get('/dashboard')->assertOk();
    }

    public function test_inactive_tenant_user_cannot_access_dashboard(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'inactive']);

        $this->signInAsDemoManager();

        $this->get('/dashboard')->assertStatus(403);
    }

    public function test_suspended_tenant_user_cannot_access_dashboard(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'suspended']);

        $this->signInAsDemoManager();

        $this->get('/dashboard')->assertStatus(403);
    }

    public function test_inactive_tenant_user_cannot_bypass_through_direct_url(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'inactive']);

        $this->signInAsDemoManager();

        $this->get('/branches')->assertStatus(403);
    }

    public function test_inactive_tenant_user_cannot_access_staff(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'inactive']);

        $this->signInAsDemoManager();

        $this->get('/staff')->assertStatus(403);
    }

    public function test_inactive_tenant_user_cannot_access_services(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'inactive']);

        $this->signInAsDemoManager();

        $this->get('/services')->assertStatus(403);
    }

    public function test_suspended_tenant_user_cannot_bypass_through_direct_url(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'suspended']);

        $this->signInAsDemoManager();

        $this->get('/appointments')->assertStatus(403);
    }

    public function test_suspended_tenant_user_cannot_access_customers(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'suspended']);

        $this->signInAsDemoManager();

        $this->get('/customers')->assertStatus(403);
    }

    public function test_authenticated_tenant_user_blocked_after_tenant_deactivated(): void
    {
        $tenant = $this->seedDemoTenant();
        $this->signInAsDemoManager();

        $this->get('/dashboard')->assertOk();

        $tenant->update(['status' => 'inactive']);

        $response = $this->get('/dashboard');
        $response->assertStatus(403);
    }

    public function test_authenticated_tenant_user_blocked_after_tenant_suspended(): void
    {
        $tenant = $this->seedDemoTenant();
        $this->signInAsDemoManager();

        $this->get('/dashboard')->assertOk();

        $tenant->update(['status' => 'suspended']);

        $this->get('/dashboard')->assertStatus(403);
    }

    public function test_reactivating_tenant_restores_access(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'inactive']);

        $this->signInAsDemoManager();

        $this->get('/dashboard')->assertStatus(403);

        $tenant->update(['status' => 'active']);

        $this->signInAsDemoManager();

        $this->get('/dashboard')->assertOk();
    }

    public function test_root_access_continues_regardless_of_tenant_status(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'suspended']);

        $this->signInAsRoot();

        $this->get('/trimly-root')->assertOk();
        $this->get('/trimly-root/clients')->assertOk();
        $this->get("/trimly-root/clients/{$tenant->id}/edit")->assertOk();
    }

    public function test_root_cannot_be_blocked_by_tenant_status_middleware(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'inactive']);

        $root = $this->signInAsRoot();

        $this->get('/dashboard')->assertRedirect('/trimly-root');
        $this->get('/trimly-root')->assertOk();
    }

    public function test_inactive_tenant_user_cannot_login(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'inactive']);

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'TrimlyDemo!2026',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_suspended_tenant_user_cannot_login(): void
    {
        $tenant = $this->seedDemoTenant();
        $tenant->update(['status' => 'suspended']);

        $response = $this->post('/workspace/login', [
            'email' => 'demo@trimly.test',
            'password' => 'TrimlyDemo!2026',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }
}
