<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantMedia;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteBuilderAndCustomizationTest extends TestCase
{
    use RefreshDatabase;

    protected function createTenantManager(): array
    {
        $tenant = Tenant::create([
            'name' => 'The Royal Barber',
            'slug' => 'royal-barber',
            'status' => 'active',
            'is_active' => true,
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Lounge',
            'slug' => 'main-lounge',
            'is_active' => true,
        ]);

        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'role' => 'manager',
            'is_active' => true,
        ]);

        return [$tenant, $manager];
    }

    public function test_manager_can_view_website_builder_with_tabs_and_controls(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $response = $this->get('/workspace/settings/website');

        $response->assertOk();
        $response->assertSee('Website Design &amp; Builder', false);
        $response->assertSee('Templates &amp; Styles', false);
        $response->assertSee('Branding &amp; Logo', false);
        $response->assertSee('Hero &amp; Banner', false);
        $response->assertSee('Photo Gallery', false);
        $response->assertSee('Section Layout', false);
    }

    public function test_manager_can_upload_website_image_with_proper_storage(): void
    {
        Storage::fake('public');

        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $file = UploadedFile::fake()->image('shop-logo.png', 400, 400);

        $response = $this->post('/workspace/settings/website/media', [
            'image' => $file,
            'collection' => 'logo',
            'caption' => 'Official Shop Logo',
        ]);

        $response->assertRedirect('/workspace/settings/website');
        $this->assertDatabaseHas('tenant_media', [
            'tenant_id' => $tenant->id,
            'collection' => 'logo',
            'file_name' => 'shop-logo.png',
            'caption' => 'Official Shop Logo',
        ]);

        // Automatically set logo_url in website_settings
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'logo_url',
        ]);
    }

    public function test_tenant_media_upload_rejects_invalid_file_types(): void
    {
        Storage::fake('public');

        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $file = UploadedFile::fake()->create('malicious.php', 100, 'text/php');

        $response = $this->post('/workspace/settings/website/media', [
            'image' => $file,
            'collection' => 'gallery',
        ]);

        $response->assertSessionHasErrors(['image']);
        $this->assertDatabaseCount('tenant_media', 0);
    }

    public function test_tenant_cannot_delete_another_tenants_media(): void
    {
        Storage::fake('public');

        [$tenant1, $manager1] = $this->createTenantManager();

        $tenant2 = Tenant::create([
            'name' => 'Other Shop',
            'slug' => 'other-shop',
            'status' => 'active',
            'is_active' => true,
        ]);

        $media2 = TenantMedia::create([
            'tenant_id' => $tenant2->id,
            'collection' => 'gallery',
            'file_path' => 'tenants/other/image.jpg',
            'file_name' => 'image.jpg',
        ]);

        // Attempt deletion by tenant 1 manager
        $this->actingAs($manager1);
        $response = $this->delete("/workspace/settings/website/media/{$media2->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('tenant_media', ['id' => $media2->id]);
    }

    public function test_manager_can_delete_own_uploaded_media(): void
    {
        Storage::fake('public');

        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        Storage::disk('public')->put('tenants/1/test.jpg', 'content');

        $media = TenantMedia::create([
            'tenant_id' => $tenant->id,
            'collection' => 'gallery',
            'file_path' => 'tenants/1/test.jpg',
            'file_name' => 'test.jpg',
        ]);

        $response = $this->delete("/workspace/settings/website/media/{$media->id}");

        $response->assertRedirect('/workspace/settings/website');
        $this->assertDatabaseMissing('tenant_media', ['id' => $media->id]);
    }

    public function test_staff_cannot_access_or_update_website_customization(): void
    {
        [$tenant, $manager] = $this->createTenantManager();

        $staff = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->actingAs($staff);

        $response = $this->get('/workspace/settings/website');
        $response->assertForbidden();

        $postResponse = $this->post('/workspace/settings/website', [
            'brand_name' => 'Hacked Name',
        ]);
        $postResponse->assertForbidden();
    }

    public function test_customization_settings_persist_and_render_on_public_website(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        // Save customized template, font, colors, layout, and toggles
        $response = $this->post('/workspace/settings/website', [
            'theme_template' => 'luxury',
            'font_family' => 'playfair',
            'button_style' => 'pill',
            'hero_layout' => 'split',
            'hero_title' => 'The Gold Standard of Grooming',
            'hero_subtitle' => 'Uncompromising precision for gentlemen.',
            'primary_color' => '#d97706',
            'secondary_color' => '#b45309',
            'accent_color' => '#fef3c7',
            'show_services_section' => '1',
            'show_gallery_section' => '1',
            'show_reviews' => '1',
        ]);

        $response->assertRedirect('/workspace/settings/website');

        // Verify public website renders customized settings
        $publicResponse = $this->get('/shop/royal-barber');
        $publicResponse->assertOk();
        $publicResponse->assertSee('The Gold Standard of Grooming');
        $publicResponse->assertSee('Uncompromising precision for gentlemen.');
        $publicResponse->assertSee('#d97706'); // primary color applied
        $publicResponse->assertSee('Playfair Display'); // luxury font
        $publicResponse->assertSee('9999px'); // pill button radius
    }

    public function test_public_website_renders_uploaded_gallery_photos(): void
    {
        [$tenant, $manager] = $this->createTenantManager();

        TenantMedia::create([
            'tenant_id' => $tenant->id,
            'collection' => 'gallery',
            'file_path' => "tenants/{$tenant->id}/media/cut1.jpg",
            'file_name' => 'cut1.jpg',
            'caption' => 'Classic Razor Fade',
        ]);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'show_gallery_section',
            'value' => '1',
        ]);

        $response = $this->get('/shop/royal-barber');
        $response->assertOk();
        $response->assertSee('Photo Gallery');
        $response->assertSee('Classic Razor Fade');
        $response->assertSee('cut1.jpg');
    }

    public function test_manager_can_list_media_with_active_placements(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $media = TenantMedia::create([
            'tenant_id' => $tenant->id,
            'collection' => 'gallery',
            'file_path' => "tenants/{$tenant->id}/media/hero.jpg",
            'file_name' => 'hero.jpg',
            'caption' => 'Hero Banner Photo',
            'size_bytes' => 1024 * 500, // ~500 KB
        ]);

        // Place image in hero and banner
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'hero_image_url',
            'value' => $media->url,
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'banner_image_url',
            'value' => $media->url,
        ]);

        $response = $this->getJson('/workspace/settings/website/media');

        $response->assertOk();
        $response->assertJsonStructure([
            'media' => [
                '*' => ['id', 'url', 'filename', 'collection', 'category', 'human_size', 'active_placements']
            ]
        ]);

        $item = collect($response->json('media'))->firstWhere('id', $media->id);
        $this->assertNotNull($item);
        $this->assertContains('Hero', $item['active_placements']);
        $this->assertContains('Banner', $item['active_placements']);
    }

    public function test_image_can_be_reused_in_multiple_sections_without_conflicts(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $media = TenantMedia::create([
            'tenant_id' => $tenant->id,
            'collection' => 'gallery',
            'file_path' => "tenants/{$tenant->id}/media/brand.jpg",
            'file_name' => 'brand.jpg',
        ]);

        // Reuse in Logo, Hero, Banner, and About story
        $response = $this->postJson('/workspace/settings/website', [
            'logo_url' => $media->url,
            'hero_image_url' => $media->url,
            'banner_image_url' => $media->url,
            'about_image_url' => $media->url,
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('website_settings', ['tenant_id' => $tenant->id, 'key' => 'logo_url', 'value' => $media->url]);
        $this->assertDatabaseHas('website_settings', ['tenant_id' => $tenant->id, 'key' => 'hero_image_url', 'value' => $media->url]);
        $this->assertDatabaseHas('website_settings', ['tenant_id' => $tenant->id, 'key' => 'banner_image_url', 'value' => $media->url]);
        $this->assertDatabaseHas('website_settings', ['tenant_id' => $tenant->id, 'key' => 'about_image_url', 'value' => $media->url]);
    }

    public function test_removing_image_from_one_section_does_not_delete_media_or_affect_other_sections(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $media = TenantMedia::create([
            'tenant_id' => $tenant->id,
            'collection' => 'gallery',
            'file_path' => "tenants/{$tenant->id}/media/brand.jpg",
            'file_name' => 'brand.jpg',
        ]);

        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'hero_image_url', 'value' => $media->url]);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'logo_url', 'value' => $media->url]);

        // Remove from hero only
        $response = $this->postJson('/workspace/settings/website', [
            'hero_image_url' => '',
            'logo_url' => $media->url,
        ]);

        $response->assertOk();

        // Hero is cleared, but logo remains and media asset is NOT deleted
        $this->assertDatabaseHas('website_settings', ['tenant_id' => $tenant->id, 'key' => 'hero_image_url', 'value' => null]);
        $this->assertDatabaseHas('website_settings', ['tenant_id' => $tenant->id, 'key' => 'logo_url', 'value' => $media->url]);
        $this->assertDatabaseHas('tenant_media', ['id' => $media->id]);
    }

    public function test_deleting_media_in_use_is_prevented_unless_forced(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $media = TenantMedia::create([
            'tenant_id' => $tenant->id,
            'collection' => 'gallery',
            'file_path' => "tenants/{$tenant->id}/media/in-use.jpg",
            'file_name' => 'in-use.jpg',
        ]);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'hero_image_url',
            'value' => $media->url,
        ]);

        // Standard delete attempt should fail with warning
        $response = $this->deleteJson("/workspace/settings/website/media/{$media->id}");
        $response->assertStatus(422);
        $response->assertJsonFragment(['in_use' => true]);
        $this->assertDatabaseHas('tenant_media', ['id' => $media->id]);

        // Forced delete succeeds
        $forcedResponse = $this->deleteJson("/workspace/settings/website/media/{$media->id}?force=1");
        $forcedResponse->assertOk();
        $this->assertDatabaseMissing('tenant_media', ['id' => $media->id]);
    }

    public function test_about_image_and_gallery_display_options_render_on_public_website(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'about_image_url',
            'value' => 'https://images.unsplash.com/photo-barber-story.jpg',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'about_text',
            'value' => 'Master barbering since 1995 with heritage tools.',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'show_about_section',
            'value' => '1',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'hero_overlay_opacity',
            'value' => '65',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'gallery_layout',
            'value' => 'grid-4',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'gallery_aspect_ratio',
            'value' => '16-9',
        ]);

        $response = $this->get('/shop/royal-barber');
        $response->assertOk();
        $response->assertSee('Master barbering since 1995 with heritage tools.');
        $response->assertSee('https://images.unsplash.com/photo-barber-story.jpg');
        $response->assertSee('rgba(0, 0, 0, 0.65)', false);
        $response->assertSee('210px', false);
        $response->assertSee('aspect-ratio: 16/9', false);
    }

    public function test_section_order_reorders_rendered_sections_and_navigation_links(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        // Put contact and about ahead of services and reviews
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'sections_order',
            'value' => 'contact,about,services,reviews,gallery,team',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'show_contact_section',
            'value' => '1',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'show_about_section',
            'value' => '1',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'about_text',
            'value' => 'Unique custom about story rendered first.',
        ]);

        $response = $this->get('/shop/royal-barber');
        $response->assertOk();
        $content = $response->getContent();

        // Contact should appear before services in the HTML
        $contactPos = strpos($content, 'id="contact"');
        $aboutPos = strpos($content, 'id="about"');
        
        $this->assertNotFalse($contactPos);
        $this->assertNotFalse($aboutPos);
        $this->assertLessThan($aboutPos, $contactPos, 'Contact section should render before About section based on sections_order.');
    }

    public function test_theme_template_dark_luxury_applies_obsidian_colors_and_playfair_typography(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'theme_template',
            'value' => 'luxury',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'font_family',
            'value' => 'playfair',
        ]);

        $response = $this->get('/shop/royal-barber');
        $response->assertOk();
        $response->assertSee('--bg: #090a0f', false);
        $response->assertSee('--surface: #11131c', false);
        $response->assertSee('Playfair Display', false);
    }

    public function test_announcement_bar_and_promo_callout_block_render_when_enabled(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'show_announcement_bar', 'value' => '1']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'announcement_badge', 'value' => 'Summer Special']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'announcement_text', 'value' => 'Complimentary cold beverage with every haircut']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'announcement_link', 'value' => 'https://example.com/summer']);

        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'show_promo_block', 'value' => '1']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'promo_badge', 'value' => 'VIP Member']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'promo_title', 'value' => 'Exclusive Grooming Package']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'promo_subtitle', 'value' => 'Includes hot towel shave and scalp massage']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'promo_cta_text', 'value' => 'Book VIP Now']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'sections_order', 'value' => 'promo,services,about,contact']);

        $response = $this->get('/shop/royal-barber');
        $response->assertOk();
        $response->assertSee('Summer Special');
        $response->assertSee('Complimentary cold beverage with every haircut');
        $response->assertSee('https://example.com/summer');
        $response->assertSee('VIP Member');
        $response->assertSee('Exclusive Grooming Package');
        $response->assertSee('Includes hot towel shave and scalp massage');
        $response->assertSee('Book VIP Now');
    }

    public function test_layout_customizations_affect_css_and_markup(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'card_style', 'value' => 'bordered']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'section_spacing', 'value' => 'spacious']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'hero_height', 'value' => 'tall']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'hero_text_align', 'value' => 'left']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'about_layout', 'value' => 'image-left']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'services_layout', 'value' => 'list']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'show_about_section', 'value' => '1']);
        WebsiteSetting::create(['tenant_id' => $tenant->id, 'key' => 'about_image_url', 'value' => 'https://example.com/left-story.jpg']);

        $response = $this->get('/shop/royal-barber');
        $response->assertOk();
        $response->assertSee('--card-border: 2px solid var(--border)', false);
        $response->assertSee('--section-padding: 120px 0', false);
        $response->assertSee('--hero-padding: 130px 0 90px', false);
        $response->assertSee('--hero-text-align: left', false);
        $response->assertSee('about-split-grid reversed', false);
    }

    public function test_manager_can_update_media_metadata(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        $media = TenantMedia::create([
            'tenant_id' => $tenant->id,
            'collection' => 'gallery',
            'file_path' => 'tenants/' . $tenant->id . '/media/cut.jpg',
            'file_name' => 'cut.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 10240,
            'caption' => 'Initial caption',
            'alt_text' => 'Initial alt',
            'sort_order' => 1,
        ]);

        $response = $this->putJson("/workspace/settings/website/media/{$media->id}", [
            'caption' => 'Updated classic fade caption',
            'alt_text' => 'Updated fade hairstyle alt text',
            'sort_order' => 5,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'media' => [
                'id' => $media->id,
                'caption' => 'Updated classic fade caption',
                'alt_text' => 'Updated fade hairstyle alt text',
                'sort_order' => 5,
            ],
        ]);

        $this->assertDatabaseHas('tenant_media', [
            'id' => $media->id,
            'caption' => 'Updated classic fade caption',
            'alt_text' => 'Updated fade hairstyle alt text',
            'sort_order' => 5,
        ]);
    }

    public function test_manager_sees_brand_name_field_as_locked_and_cannot_modify_it(): void
    {
        [$tenant, $manager] = $this->createTenantManager();
        $this->actingAs($manager);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'Untouchable Brand',
        ]);

        $response = $this->get('/workspace/settings/website');
        $response->assertOk();
        $response->assertSee('Locked (Root Only)');
        $response->assertSee('readonly', false);
        $response->assertSee('disabled', false);

        // Try submitting an update with an altered brand_name
        $updateResponse = $this->post('/workspace/settings/website', [
            'brand_name' => 'Hacked New Brand Name',
            'tagline' => 'Fresh Tagline Still Works',
            'description' => 'Updated Description Works Fine',
        ]);

        $updateResponse->assertRedirect();

        // The brand_name in database must remain 'Untouchable Brand'
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'Untouchable Brand',
        ]);

        // Tagline should be updated successfully
        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'tagline',
            'value' => 'Fresh Tagline Still Works',
        ]);
    }

    public function test_root_user_can_update_brand_name_via_website_setting(): void
    {
        [$tenant, $manager] = $this->createTenantManager();

        $root = User::factory()->create([
            'role' => 'root',
            'is_active' => true,
            'tenant_id' => $tenant->id, // Acting on this tenant
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureTenantUser::class);
        $this->actingAs($root);

        $response = $this->post('/workspace/settings/website', [
            'brand_name' => 'Root Approved Brand Name',
            'tagline' => 'Super Premium Tagline',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('website_settings', [
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'Root Approved Brand Name',
        ]);
    }
}

