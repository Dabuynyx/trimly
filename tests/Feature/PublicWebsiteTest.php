<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function createActiveTenant(array $overrides = []): Tenant
    {
        $tenant = Tenant::create(array_merge([
            'name' => 'Elite Cuts Studio',
            'slug' => 'elite-cuts',
            'domain' => 'elitecuts.com',
            'status' => 'active',
            'is_active' => true,
        ], $overrides));

        Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Downtown Branch',
            'slug' => 'downtown-branch',
            'address' => '123 Main St, Amman',
            'phone' => '+962 6 555 1234',
            'is_active' => true,
        ]);

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'brand_name',
            'value' => 'Elite Cuts Studio',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'hero_title',
            'value' => 'Master Barbers in Town',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'hero_subtitle',
            'value' => 'Where precision meets craft.',
        ]);
        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'about_text',
            'value' => 'We are passionate about high-end grooming.',
        ]);

        Service::create([
            'tenant_id' => $tenant->id,
            'name' => 'Signature Haircut',
            'duration_minutes' => 45,
            'price_cents' => 3000,
            'status' => 'active',
        ]);

        BusinessHour::create([
            'tenant_id' => $tenant->id,
            'day_of_week' => 1,
            'open_time' => '09:00:00',
            'close_time' => '19:00:00',
            'is_closed' => false,
        ]);

        return $tenant;
    }

    public function test_customer_can_view_tenant_public_website_by_slug(): void
    {
        $tenant = $this->createActiveTenant();

        $response = $this->get('/elite-cuts');

        $response->assertOk();
        $response->assertViewIs('website.show');
        $response->assertSee('Elite Cuts Studio');
        $response->assertSee('Master Barbers in Town');
        $response->assertSee('Where precision meets craft.');
        $response->assertSee('Signature Haircut');
        $response->assertSee('$30.00');
        $response->assertSee('Downtown Branch');
        $response->assertSee('123 Main St, Amman');
        $response->assertSee(route('booking.index', $tenant->slug));
    }

    public function test_customer_can_view_tenant_public_website_via_shop_prefix(): void
    {
        $tenant = $this->createActiveTenant();

        $response = $this->get('/shop/elite-cuts');

        $response->assertOk();
        $response->assertSee('Elite Cuts Studio');
    }

    public function test_customer_can_view_tenant_website_via_custom_domain(): void
    {
        $tenant = $this->createActiveTenant();

        $response = $this->get('/shop/elitecuts.com');

        $response->assertOk();
        $response->assertSee('Elite Cuts Studio');
    }

    public function test_inactive_tenant_website_returns_404(): void
    {
        $this->createActiveTenant([
            'slug' => 'suspended-cuts',
            'status' => 'suspended',
            'is_active' => false,
        ]);

        $this->get('/suspended-cuts')->assertNotFound();
        $this->get('/shop/suspended-cuts')->assertNotFound();
    }

    public function test_website_disabled_redirects_to_booking_if_booking_enabled(): void
    {
        $tenant = $this->createActiveTenant();

        // Disable website feature
        TenantFeature::updateOrCreate(
            ['tenant_id' => $tenant->id, 'feature' => 'website'],
            ['enabled' => false]
        );

        $response = $this->get('/elite-cuts');
        $response->assertRedirect(route('booking.index', $tenant->slug));
    }

    public function test_shop_and_booking_lookup_share_consistent_header_footer_and_branding(): void
    {
        $tenant = $this->createActiveTenant([
            'name' => 'Demo Barber',
            'slug' => 'demo-barber',
        ]);

        WebsiteSetting::updateOrCreate(
            ['tenant_id' => $tenant->id, 'key' => 'brand_name'],
            ['value' => 'Demo Barber Brand']
        );
        WebsiteSetting::updateOrCreate(
            ['tenant_id' => $tenant->id, 'key' => 'primary_color'],
            ['value' => '#12ab34']
        );

        $shopResponse = $this->get('/shop/demo-barber');
        $shopResponse->assertOk();
        $shopResponse->assertSee('site-header');
        $shopResponse->assertSee('site-footer');
        $shopResponse->assertSee('Demo Barber Brand');
        $shopResponse->assertSee('#12ab34');
        $shopResponse->assertSee(route('booking.lookup', 'demo-barber'));
        $shopResponse->assertSee('Book Now');

        $lookupResponse = $this->get('/booking/demo-barber/lookup');
        $lookupResponse->assertOk();
        $lookupResponse->assertSee('site-header');
        $lookupResponse->assertSee('site-footer');
        $lookupResponse->assertSee('Demo Barber Brand');
        $lookupResponse->assertSee('#12ab34');
        $lookupResponse->assertSee('Find Your Booking');
        $lookupResponse->assertSee(route('booking.lookup', 'demo-barber'));
        $lookupResponse->assertSee('Book Now');
    }

    public function test_public_website_displays_empty_state_when_no_real_reviews(): void
    {
        $tenant = $this->createActiveTenant();

        $response = $this->get('/elite-cuts');

        $response->assertOk();
        $response->assertSee('Customer Reviews');
        $response->assertSee('No reviews yet');
        $response->assertSee('Be the very first to share your grooming experience');
        $response->assertSee('Leave a Review');
        $response->assertDontSee('Marcus Vance');
    }

    public function test_customer_can_submit_real_review_and_it_displays_on_website(): void
    {
        $tenant = $this->createActiveTenant();

        $response = $this->post("/shop/{$tenant->slug}/reviews", [
            'author_name' => 'Michael Smith',
            'author_email' => 'michael@example.com',
            'rating' => 5,
            'service_name' => 'Signature Haircut',
            'comment' => 'Incredible fade and beard trimming! Truly expert barbers.',
        ]);

        $response->assertRedirect(route('tenant.website', $tenant->slug) . '#reviews');
        $response->assertSessionHas('review_success');

        $this->assertDatabaseHas('reviews', [
            'tenant_id' => $tenant->id,
            'author_name' => 'Michael Smith',
            'rating' => 5,
            'comment' => 'Incredible fade and beard trimming! Truly expert barbers.',
            'status' => 'approved',
        ]);

        $review = \App\Models\Review::where('author_name', 'Michael Smith')->first();
        $this->assertNotNull($review->edit_token);
        $this->assertEquals(64, strlen($review->edit_token));

        $pageResponse = $this->get('/elite-cuts');
        $pageResponse->assertOk();
        $pageResponse->assertSee('Michael Smith');
        $pageResponse->assertSee('Incredible fade and beard trimming! Truly expert barbers.');
        $pageResponse->assertSee('5.0');
        $pageResponse->assertSee('(1 review)');
        $pageResponse->assertSee('btn-review-edit');
        $pageResponse->assertSee('btn-review-delete');
    }

    public function test_customer_can_submit_review_without_comment(): void
    {
        $tenant = $this->createActiveTenant();

        // Rendered 5 seconds ago
        $renderedAtToken = encrypt(time() - 5);

        $response = $this->post("/shop/{$tenant->slug}/reviews", [
            '_form_rendered_at' => $renderedAtToken,
            'author_name' => 'Quiet Customer',
            'rating' => 5,
            'service_name' => 'Buzz Cut',
            'comment' => '', // optional/empty
        ]);

        $response->assertRedirect(route('tenant.website', $tenant->slug) . '#reviews');
        $this->assertDatabaseHas('reviews', [
            'tenant_id' => $tenant->id,
            'author_name' => 'Quiet Customer',
            'rating' => 5,
            'comment' => '',
        ]);
    }

    public function test_honeypot_field_silently_discards_bot_submissions(): void
    {
        $tenant = $this->createActiveTenant();

        $response = $this->post("/shop/{$tenant->slug}/reviews", [
            'author_name' => 'Spam Bot 3000',
            'website_url' => 'https://spam-link.xyz', // Bot fills in hidden honeypot
            'rating' => 5,
            'comment' => 'Check out our cheap watches and loans!',
        ]);

        // Redirects with success to not tip off the bot
        $response->assertRedirect(route('tenant.website', $tenant->slug) . '#reviews');

        // Review was silently discarded and NOT stored
        $this->assertDatabaseMissing('reviews', [
            'author_name' => 'Spam Bot 3000',
        ]);
    }

    public function test_time_based_bot_protection_rejects_submissions_under_3_seconds(): void
    {
        $tenant = $this->createActiveTenant();

        // Form rendered just 1 second ago (submitted under 3s threshold)
        $renderedAtToken = encrypt(time() - 1);

        $response = $this->post("/shop/{$tenant->slug}/reviews", [
            '_form_rendered_at' => $renderedAtToken,
            'author_name' => 'Fast Robot',
            'rating' => 5,
            'comment' => 'I submitted in 50 milliseconds',
        ]);

        $response->assertSessionHasErrors('comment');
        $this->assertDatabaseMissing('reviews', [
            'author_name' => 'Fast Robot',
        ]);
    }

    public function test_time_based_bot_protection_allows_submissions_after_3_seconds(): void
    {
        $tenant = $this->createActiveTenant();

        // Form rendered 4 seconds ago
        $renderedAtToken = encrypt(time() - 4);

        $response = $this->post("/shop/{$tenant->slug}/reviews", [
            '_form_rendered_at' => $renderedAtToken,
            'author_name' => 'Human Submitter',
            'rating' => 5,
            'comment' => 'Took my time writing this thoughtful review.',
        ]);

        $response->assertRedirect(route('tenant.website', $tenant->slug) . '#reviews');
        $this->assertDatabaseHas('reviews', [
            'author_name' => 'Human Submitter',
        ]);
    }

    public function test_anonymous_user_can_edit_review_with_valid_edit_token(): void
    {
        $tenant = $this->createActiveTenant();

        $token = bin2hex(random_bytes(32));
        $review = \App\Models\Review::create([
            'tenant_id' => $tenant->id,
            'author_name' => 'Original Author',
            'rating' => 4,
            'comment' => 'Original comment before edit.',
            'status' => 'approved',
            'is_verified' => true,
            'edit_token' => $token,
        ]);

        // Attempt edit with incorrect token should be rejected (403)
        $badResponse = $this->putJson("/shop/{$tenant->slug}/reviews/{$review->id}", [
            'edit_token' => 'invalid-token',
            'author_name' => 'Hacker',
            'rating' => 1,
            'comment' => 'Malicious update',
        ]);
        $badResponse->assertForbidden();

        // Attempt edit with correct token should succeed
        $response = $this->putJson("/shop/{$tenant->slug}/reviews/{$review->id}", [
            'edit_token' => $token,
            'author_name' => 'Original Author Updated',
            'rating' => 5,
            'service_name' => 'Beard Sculpt',
            'comment' => 'Updated comment: absolutely magnificent work!',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'author_name' => 'Original Author Updated',
            'rating' => 5,
            'comment' => 'Updated comment: absolutely magnificent work!',
        ]);
    }

    public function test_anonymous_user_can_delete_review_with_valid_edit_token(): void
    {
        $tenant = $this->createActiveTenant();

        $token = bin2hex(random_bytes(32));
        $review = \App\Models\Review::create([
            'tenant_id' => $tenant->id,
            'author_name' => 'To Be Deleted',
            'rating' => 3,
            'comment' => 'Will be removed soon.',
            'status' => 'approved',
            'is_verified' => true,
            'edit_token' => $token,
        ]);

        // Invalid token rejection
        $badResponse = $this->deleteJson("/shop/{$tenant->slug}/reviews/{$review->id}", [
            'edit_token' => 'wrong-token',
        ]);
        $badResponse->assertForbidden();
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);

        // Valid token deletion
        $response = $this->deleteJson("/shop/{$tenant->slug}/reviews/{$review->id}", [
            'edit_token' => $token,
        ]);
        $response->assertOk();
        $response->assertJson(['success' => true]);

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_reviews_section_can_be_disabled_via_settings(): void
    {
        $tenant = $this->createActiveTenant();

        WebsiteSetting::create([
            'tenant_id' => $tenant->id,
            'key' => 'show_reviews',
            'value' => '0',
        ]);

        $response = $this->get('/elite-cuts');

        $response->assertOk();
        $response->assertDontSee('Customer Reviews');
        $response->assertDontSee('Leave a Review');
    }

    public function test_public_website_displays_book_now_buttons_on_services(): void
    {
        $tenant = $this->createActiveTenant();
        $service = Service::where('tenant_id', $tenant->id)->first();

        $response = $this->get('/elite-cuts');

        $response->assertOk();
        $response->assertSee('Book Now &rarr;', false);
        $response->assertSee(route('booking.index', [$tenant->slug, 'service_id' => $service->id, 'direct' => 1]));
    }

    public function test_public_website_displays_live_business_status(): void
    {
        $tenant = $this->createActiveTenant();
        BusinessHour::where('tenant_id', $tenant->id)->delete();
        $dayOfWeek = strtolower(now()->format('l'));

        BusinessHour::create([
            'tenant_id' => $tenant->id,
            'day_of_week' => $dayOfWeek,
            'is_closed' => false,
            'open_time' => '00:00:00',
            'close_time' => '23:59:00',
        ]);

        $response = $this->get('/elite-cuts');

        $response->assertOk();
        $response->assertSee('Open Now');
    }
}

