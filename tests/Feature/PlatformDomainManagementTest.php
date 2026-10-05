<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformDomainManagementTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_root_can_view_domains_index(): void
    {
        $this->signInAsRoot();

        $tenant = Tenant::create([
            'name' => 'Barber Kings',
            'slug' => 'barber-kings',
            'domain' => 'barberkings.com',
            'status' => 'active',
            'is_active' => true,
        ]);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'Barber Kings Premium',
        ]);

        $response = $this->get('/trimly-root/domains');

        $response->assertOk();
        $response->assertViewIs('platform.domains.index');
        $response->assertSee('Barber Kings');
        $response->assertSee('Barber Kings Premium');
        $response->assertSee('barberkings.com');
        $response->assertSee('/shop/barber-kings');
    }

    public function test_root_can_search_and_filter_domains(): void
    {
        $this->signInAsRoot();

        Tenant::create([
            'name' => 'Custom Shop',
            'slug' => 'custom-shop',
            'domain' => 'customshop.com',
            'status' => 'active',
            'is_active' => true,
        ]);

        Tenant::create([
            'name' => 'Subdomain Only Shop',
            'slug' => 'subdomain-only',
            'domain' => null,
            'status' => 'active',
            'is_active' => true,
        ]);

        $filterResponse = $this->get('/trimly-root/domains?filter=custom');
        $filterResponse->assertOk();
        $filterResponse->assertSee('Custom Shop');
        $filterResponse->assertDontSee('Subdomain Only Shop');

        $searchResponse = $this->get('/trimly-root/domains?search=subdomain-only');
        $searchResponse->assertOk();
        $searchResponse->assertSee('Subdomain Only Shop');
        $searchResponse->assertDontSee('Custom Shop');
    }

    public function test_root_can_view_and_update_tenant_domain_and_brand_name(): void
    {
        $this->signInAsRoot();

        $tenant = Tenant::create([
            'name' => 'Old Barber',
            'slug' => 'old-barber',
            'domain' => null,
            'status' => 'active',
            'is_active' => true,
        ]);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'Old Barber Brand',
        ]);

        $editResponse = $this->get("/trimly-root/domains/{$tenant->id}/edit");
        $editResponse->assertOk();
        $editResponse->assertSee('Old Barber Brand');

        $updateResponse = $this->put("/trimly-root/domains/{$tenant->id}", [
            'brand_name' => 'New Royal Brand',
            'slug' => 'new-royal-slug',
            'domain' => 'newroyal.com',
        ]);

        $updateResponse->assertRedirect('/trimly-root/domains');
        $updateResponse->assertSessionHas('success');

        $tenant->refresh();
        $this->assertSame('new-royal-slug', $tenant->slug);
        $this->assertSame('newroyal.com', $tenant->domain);
        $this->assertSame('New Royal Brand', $tenant->settings['brand_name']);

        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'New Royal Brand',
        ]);
    }

    public function test_non_root_user_cannot_access_domains_section(): void
    {
        $tenant = Tenant::create([
            'name' => 'Demo Shop',
            'slug' => 'demo-shop',
            'status' => 'active',
            'is_active' => true,
        ]);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->actingAs($manager);

        $response = $this->get('/trimly-root/domains');
        $response->assertForbidden();
    }

    public function test_root_can_suspend_and_activate_tenant(): void
    {
        $this->signInAsRoot();

        $tenant = Tenant::create([
            'name' => 'Active Barber',
            'slug' => 'active-barber',
            'status' => 'active',
            'is_active' => true,
        ]);

        $suspendResponse = $this->post("/trimly-root/domains/{$tenant->id}/suspend");
        $suspendResponse->assertRedirect();
        $this->assertSame('suspended', $tenant->fresh()->status);
        $this->assertFalse($tenant->fresh()->is_active);

        $activateResponse = $this->post("/trimly-root/domains/{$tenant->id}/activate");
        $activateResponse->assertRedirect();
        $this->assertSame('active', $tenant->fresh()->status);
        $this->assertTrue($tenant->fresh()->is_active);
    }

    public function test_root_can_archive_restore_and_delete_tenant(): void
    {
        $this->signInAsRoot();

        $tenant = Tenant::create([
            'name' => 'To Archive Barber',
            'slug' => 'to-archive-barber',
            'status' => 'active',
            'is_active' => true,
        ]);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'To Archive Brand',
        ]);

        // Archive
        $archiveResponse = $this->post("/trimly-root/domains/{$tenant->id}/archive");
        $archiveResponse->assertRedirect('/trimly-root/domains?tab=archived');

        $this->assertSoftDeleted('tenants', ['id' => $tenant->id]);

        // Trashed tenant appears in archived tab
        $archivedTabResponse = $this->get('/trimly-root/domains?tab=archived');
        $archivedTabResponse->assertOk();
        $archivedTabResponse->assertSee('To Archive Barber');

        // Restore
        $restoreResponse = $this->post("/trimly-root/domains/{$tenant->id}/restore");
        $restoreResponse->assertRedirect('/trimly-root/domains');

        $tenant->refresh();
        $this->assertNull($tenant->deleted_at);
        $this->assertSame('active', $tenant->status);

        // Permanently Delete (Force Destroy)
        $deleteResponse = $this->delete("/trimly-root/domains/{$tenant->id}/force");
        $deleteResponse->assertRedirect('/trimly-root/domains');

        $this->assertDatabaseMissing('tenants', ['id' => $tenant->id]);
    }
}
