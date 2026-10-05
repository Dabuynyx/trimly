<?php

namespace Tests\Feature;

use App\Mail\CustomerPasswordResetMail;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WaitlistEntry;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerPortalFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected Service $service;
    protected User $staff;
    protected User $customerUser;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Fade Master',
            'slug' => 'fade-master',
            'is_active' => true,
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Branch',
            'slug' => 'main-branch',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'name' => 'Beard Trim',
            'duration_minutes' => 20,
            'price_cents' => 2000,
            'status' => 'active',
        ]);

        $this->staff = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Barber Alex',
            'email' => 'alex@fademaster.test',
            'password' => bcrypt('secret123'),
            'role' => 'staff',
            'is_active' => true,
        ]);

        $this->customerUser = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Marcus Cole',
            'email' => 'marcus@example.com',
            'password' => bcrypt('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->customerUser->id,
            'branch_id' => $this->branch->id,
            'name' => 'Marcus Cole',
            'email' => 'marcus@example.com',
            'phone' => '555-111-2222',
            'status' => 'active',
        ]);
    }

    public function test_customer_can_join_and_cancel_waitlist(): void
    {
        $preferredDate = Carbon::tomorrow()->toDateString();

        // Join waitlist
        $response = $this->post(route('booking.waitlist.join', $this->tenant->slug), [
            'branch_id' => $this->branch->id,
            'service_id' => $this->service->id,
            'preferred_date' => $preferredDate,
            'customer_name' => 'Marcus Cole',
            'customer_phone' => '555-111-2222',
            'customer_email' => 'marcus@example.com',
            'notes' => 'Looking for an afternoon slot',
        ]);

        $response->assertRedirect();
        $entry = WaitlistEntry::where('tenant_id', $this->tenant->id)->first();
        $this->assertNotNull($entry);
        $this->assertEquals($this->customer->id, $entry->customer_id);
        $this->assertEquals($this->service->id, $entry->service_id);
        $this->assertEquals($preferredDate, $entry->preferred_date->toDateString());
        $this->assertEquals('pending', $entry->status);

        // Cancel waitlist entry from portal
        $this->actingAs($this->customerUser)
            ->post(route('customer.waitlist.cancel', [$this->tenant->slug, $entry->id]))
            ->assertRedirect();

        $this->assertDatabaseHas('waitlist_entries', [
            'id' => $entry->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_customer_forgot_password_flow(): void
    {
        // 1. Request password reset
        $response = $this->post(route('customer.password.email', $this->tenant->slug), [
            'email' => 'marcus@example.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');
        $response->assertSessionMissing('reset_link_debug');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'marcus@example.com',
        ]);

        // Retrieve generated token from table
        $resetRecord = DB::table('password_reset_tokens')->where('email', 'marcus@example.com')->first();
        $this->assertNotNull($resetRecord);

        // Prepare a valid token directly
        $token = 'test-token-1234567890';
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => 'marcus@example.com'],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        // 2. Submit new password
        $resetResponse = $this->post(route('customer.password.update', $this->tenant->slug), [
            'token' => $token,
            'email' => 'marcus@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $resetResponse->assertRedirect(route('customer.login', $this->tenant->slug));
        $this->customerUser->refresh();
        $this->assertTrue(Hash::check('newpassword123', $this->customerUser->password));
    }

    public function test_gdpr_data_export(): void
    {
        Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'customer_id' => $this->customer->id,
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '10:20',
            'status' => 'confirmed',
            'price_cents' => 2000,
        ]);

        $response = $this->actingAs($this->customerUser)
            ->get(route('customer.profile.export', $this->tenant->slug));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json');
        $data = $response->json();

        $this->assertEquals('Marcus Cole', $data['account']['name']);
        $this->assertEquals('marcus@example.com', $data['account']['email']);
        $this->assertCount(1, $data['appointments']);
    }

    public function test_customer_account_deletion_and_anonymization(): void
    {
        $response = $this->actingAs($this->customerUser)
            ->post(route('customer.profile.delete', $this->tenant->slug), [
                'confirm_password' => 'password123',
            ]);

        $response->assertRedirect(route('customer.login', $this->tenant->slug));
        $this->assertGuest();

        $this->customerUser->refresh();
        $this->customer->refresh();

        $this->assertEquals('Deleted User', $this->customerUser->name);
        $this->assertFalse((bool) $this->customerUser->is_active);
        $this->assertEquals('Deleted Customer', $this->customer->name);
        $this->assertNull($this->customer->user_id);
    }

    public function test_customer_can_update_profile_including_email(): void
    {
        $response = $this->actingAs($this->customerUser)
            ->put(route('customer.profile.update', $this->tenant->slug), [
                'name' => 'Marcus NewName',
                'email' => 'marcus.updated@example.com',
                'phone' => '+1 555-9999',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->customerUser->refresh();
        $this->customer->refresh();

        $this->assertEquals('Marcus NewName', $this->customerUser->name);
        $this->assertEquals('marcus.updated@example.com', $this->customerUser->email);
        $this->assertEquals('Marcus NewName', $this->customer->name);
        $this->assertEquals('marcus.updated@example.com', $this->customer->email);
        $this->assertEquals('+1 555-9999', $this->customer->phone);
    }

    public function test_customer_profile_update_validates_email_uniqueness(): void
    {
        // Create another user
        User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Other User',
            'email' => 'other@example.com',
            'password' => Hash::make('password123'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        // Attempting to update to other user's email should fail
        $response = $this->actingAs($this->customerUser)
            ->put(route('customer.profile.update', $this->tenant->slug), [
                'name' => 'Marcus Cole',
                'email' => 'other@example.com',
                'phone' => '+1 555-0199',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['email' => 'This email is already registered.']);

        // Create another customer with distinct phone
        Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Other Customer',
            'phone' => '+1 555-8888',
            'email' => 'othercust@example.com',
            'status' => 'active',
        ]);

        // Attempting to update to existing customer's phone should fail
        $phoneResponse = $this->actingAs($this->customerUser)
            ->put(route('customer.profile.update', $this->tenant->slug), [
                'name' => 'Marcus Cole',
                'email' => 'marcus@example.com',
                'phone' => '+1 555-8888',
            ]);

        $phoneResponse->assertRedirect();
        $phoneResponse->assertSessionHasErrors(['phone' => 'This phone number is already registered.']);

        // Keeping own email and phone should succeed
        $response2 = $this->actingAs($this->customerUser)
            ->put(route('customer.profile.update', $this->tenant->slug), [
                'name' => 'Marcus Cole',
                'email' => 'marcus@example.com',
                'phone' => '+1 555-0199',
            ]);

        $response2->assertRedirect();
        $response2->assertSessionHas('success');
    }

    public function test_reset_tokens_and_urls_never_exposed_in_response_session_or_logs(): void
    {
        $loggedMessages = [];
        Log::listen(function ($message) use (&$loggedMessages) {
            $loggedMessages[] = is_string($message->message) ? $message->message : json_encode($message->message);
        });

        $response = $this->post(route('customer.password.email', $this->tenant->slug), [
            'email' => 'marcus@example.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        // 1. Never in session
        $response->assertSessionMissing('token');
        $response->assertSessionMissing('plain_token');
        $response->assertSessionMissing('reset_link');
        $response->assertSessionMissing('reset_link_debug');

        foreach (session()->all() as $key => $val) {
            $valStr = is_string($val) ? $val : json_encode($val);
            $this->assertStringNotContainsString('password.reset', $valStr);
            $this->assertStringNotContainsString('token=', $valStr);
        }

        // 2. Never in HTTP response body/headers
        $content = $response->getContent();
        $this->assertStringNotContainsString('token=', $content);
        $this->assertStringNotContainsString('reset-password?token=', $content);

        // 3. Never in rendered HTML on the redirected forgot-password page
        $followResponse = $this->get(route('customer.password.request', $this->tenant->slug));
        $this->assertStringNotContainsString('token=', $followResponse->getContent());
        $this->assertStringNotContainsString('reset-password?token=', $followResponse->getContent());

        // 4. Never in log output
        $resetRecord = DB::table('password_reset_tokens')->where('email', 'marcus@example.com')->first();
        $this->assertNotNull($resetRecord);
        foreach ($loggedMessages as $log) {
            $this->assertStringNotContainsString('token=', $log);
            $this->assertStringNotContainsString('reset-password?token=', $log);
            $this->assertStringNotContainsString($resetRecord->token, $log);
        }

        // 5. Never in audit log records
        $audit = AuditLog::where('event', 'customer_password_reset_requested')->latest()->first();
        $this->assertNotNull($audit);
        $auditJson = json_encode($audit->toArray());
        $this->assertStringNotContainsString('token=', $auditJson);
        $this->assertStringNotContainsString('reset-password?token=', $auditJson);
    }

    public function test_local_environment_with_log_driver_logs_safe_message_without_token(): void
    {
        $originalEnv = app()['env'];
        $originalMailer = config('mail.default');

        try {
            app()['env'] = 'local';
            config(['mail.default' => 'log']);

            $loggedMessages = [];
            Log::listen(function ($message) use (&$loggedMessages) {
                $loggedMessages[] = is_string($message->message) ? $message->message : json_encode($message->message);
            });

            $csrf = 'test-csrf-token-12345';
            $response = $this->withSession(['_token' => $csrf])->post(route('customer.password.email', $this->tenant->slug), [
                '_token' => $csrf,
                'email' => 'marcus@example.com',
            ]);

            $response->assertRedirect();
            $response->assertSessionHas('status');

            // Safe message must be logged
            $safeMessages = array_filter($loggedMessages, fn ($m) => str_contains($m, 'Password reset email generated for customer: marcus@example.com'));
            $this->assertNotEmpty($safeMessages, 'Safe log message must be logged in local environment when mail driver is log.');

            // Never log token or reset URL
            foreach ($loggedMessages as $log) {
                $this->assertStringNotContainsString('token=', $log);
                $this->assertStringNotContainsString('reset-password', $log);
            }
        } finally {
            app()['env'] = $originalEnv;
            config(['mail.default' => $originalMailer]);
        }
    }

    public function test_non_local_environment_requires_real_mail_transport_and_preserves_anti_enumeration(): void
    {
        $originalEnv = app()['env'];
        $originalMailer = config('mail.default');

        try {
            app()['env'] = 'production';
            config(['mail.default' => 'log']); // In production, log is not a real transport

            $csrf = 'test-csrf-token-non-local';

            // 1. Existing customer request
            $response = $this->withSession(['_token' => $csrf])->post(route('customer.password.email', $this->tenant->slug), [
                '_token' => $csrf,
                'email' => 'marcus@example.com',
            ]);

            $response->assertRedirect();
            $response->assertSessionHasErrors('email');
            $this->assertStringContainsString('email transport is not configured', session('errors')->first('email'));
            $this->assertNull(session('status'), 'Must not pretend email was sent when transport is unconfigured');

            // 2. Non-existent customer request must produce the identical error message (anti-enumeration)
            $nonExistentResponse = $this->withSession(['_token' => $csrf])->post(route('customer.password.email', $this->tenant->slug), [
                '_token' => $csrf,
                'email' => 'nonexistent@example.com',
            ]);

            $nonExistentResponse->assertRedirect();
            $nonExistentResponse->assertSessionHasErrors('email');
            $this->assertEquals(
                session('errors')->first('email'),
                $nonExistentResponse->getSession()->get('errors')->first('email')
            );
        } finally {
            app()['env'] = $originalEnv;
            config(['mail.default' => $originalMailer]);
        }
    }

    public function test_non_local_environment_with_configured_mail_sends_email_and_preserves_anti_enumeration(): void
    {
        $originalEnv = app()['env'];
        $originalMailer = config('mail.default');

        try {
            app()['env'] = 'production';
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => 'smtp.postmarkapp.com',
            ]);

            Mail::fake();

            $csrf = 'test-csrf-token-non-local-configured';

            // 1. Existing customer: email is sent
            $response = $this->withSession(['_token' => $csrf])->post(route('customer.password.email', $this->tenant->slug), [
                '_token' => $csrf,
                'email' => 'marcus@example.com',
            ]);

            $response->assertRedirect();
            $response->assertSessionHas('status');
            $response->assertSessionMissing('errors');

            Mail::assertSent(CustomerPasswordResetMail::class, function ($mail) {
                return $mail->hasTo('marcus@example.com')
                    && ! empty($mail->resetUrl)
                    && str_contains($mail->resetUrl, 'fade-master');
            });

            // 2. Non-existent customer: no email is sent, but identical status returned (anti-enumeration)
            Mail::fake();

            $nonExistentResponse = $this->withSession(['_token' => $csrf])->post(route('customer.password.email', $this->tenant->slug), [
                '_token' => $csrf,
                'email' => 'nonexistent@example.com',
            ]);

            $nonExistentResponse->assertRedirect();
            $nonExistentResponse->assertSessionHas('status');
            $nonExistentResponse->assertSessionMissing('errors');

            $this->assertEquals(
                session('status'),
                $nonExistentResponse->getSession()->get('status')
            );
            Mail::assertNothingSent();
        } finally {
            app()['env'] = $originalEnv;
            config(['mail.default' => $originalMailer]);
        }
    }

    public function test_password_reset_token_expiration_and_single_use_invalidation(): void
    {
        // 1. Verify token stored in DB is hashed with bcrypt
        $this->post(route('customer.password.email', $this->tenant->slug), [
            'email' => 'marcus@example.com',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', 'marcus@example.com')->first();
        $this->assertNotNull($record);
        $this->assertStringStartsWith('$2y$', $record->token);

        // 2. Verify token expires after 60 minutes
        $validPlainToken = 'my-secret-valid-token-64-characters-long-1234567890';
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => 'marcus@example.com'],
            [
                'token' => Hash::make($validPlainToken),
                'created_at' => Carbon::now()->subMinutes(61), // Expired
            ]
        );

        $expiredResponse = $this->post(route('customer.password.update', $this->tenant->slug), [
            'token' => $validPlainToken,
            'email' => 'marcus@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $expiredResponse->assertRedirect();
        $expiredResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString('expired', session('errors')->first('email'));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'marcus@example.com']);

        // 3. Verify successful reset invalidates token (single-use)
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => 'marcus@example.com'],
            [
                'token' => Hash::make($validPlainToken),
                'created_at' => Carbon::now(),
            ]
        );

        $successResponse = $this->post(route('customer.password.update', $this->tenant->slug), [
            'token' => $validPlainToken,
            'email' => 'marcus@example.com',
            'password' => 'freshpassword456',
            'password_confirmation' => 'freshpassword456',
        ]);

        $successResponse->assertRedirect(route('customer.login', $this->tenant->slug));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'marcus@example.com']);

        // Second attempt with the same token must fail
        $reuseResponse = $this->post(route('customer.password.update', $this->tenant->slug), [
            'token' => $validPlainToken,
            'email' => 'marcus@example.com',
            'password' => 'anotherpassword789',
            'password_confirmation' => 'anotherpassword789',
        ]);

        $reuseResponse->assertRedirect();
        $reuseResponse->assertSessionHasErrors('email');
    }

    public function test_password_reset_request_rate_limiting(): void
    {
        // 5 requests within 1 minute allowed by throttle:5,1
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('customer.password.email', $this->tenant->slug), [
                'email' => 'marcus@example.com',
            ]);
            $response->assertRedirect();
        }

        // 6th request triggers 429 Too Many Requests
        $rateLimitedResponse = $this->post(route('customer.password.email', $this->tenant->slug), [
            'email' => 'marcus@example.com',
        ]);
        $rateLimitedResponse->assertStatus(429);
    }

    public function test_customer_registration_validates_email_and_phone_uniqueness(): void
    {
        $registerUrl = route('customer.register', $this->tenant->slug);

        // Duplicate email
        $dupEmailResponse = $this->from($registerUrl)
            ->post(route('customer.register.submit', $this->tenant->slug), [
                'name' => 'Marcus Clone',
                'email' => 'marcus@example.com',
                'phone' => '+1 555-7700',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);

        $dupEmailResponse->assertRedirect($registerUrl);
        $dupEmailResponse->assertSessionHasErrors(['email' => 'This email is already registered.']);

        // Duplicate phone (already registered to customerUser)
        $dupPhoneResponse = $this->from($registerUrl)
            ->post(route('customer.register.submit', $this->tenant->slug), [
                'name' => 'Marcus Clone Phone',
                'email' => 'marcus.new@example.com',
                'phone' => '555-111-2222',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);

        $dupPhoneResponse->assertRedirect($registerUrl);
        $dupPhoneResponse->assertSessionHasErrors(['phone' => 'This phone number is already registered.']);
    }

    public function test_customer_can_update_personal_style_and_cut_notes_in_profile(): void
    {
        $this->actingAs($this->customerUser);

        $response = $this->put(route('customer.profile.update', $this->tenant->slug), [
            'name' => 'Marcus Aurelius',
            'email' => 'marcus@example.com',
            'phone' => '555-111-2222',
            'notes' => '#2 guard on sides, low skin taper fade, leave length on top.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->customer->refresh();
        $this->assertEquals('#2 guard on sides, low skin taper fade, leave length on top.', $this->customer->notes);

        // Verify it displays on the profile page
        $profileResponse = $this->get(route('customer.profile', $this->tenant->slug));
        $profileResponse->assertOk();
        $profileResponse->assertSee('#2 guard on sides, low skin taper fade, leave length on top.');
    }

    public function test_customer_can_upload_and_remove_profile_avatar(): void
    {
        $this->actingAs($this->customerUser);

        $file = \Illuminate\Http\UploadedFile::fake()->image('customer_avatar.jpg', 250, 250);

        $response = $this->put(route('customer.profile.update', $this->tenant->slug), [
            'name' => 'Marcus Customer',
            'email' => 'marcus@example.com',
            'phone' => '555-111-2222',
            'avatar' => $file,
        ]);

        $response->assertRedirect();
        $this->customerUser->refresh();
        $this->assertNotNull($this->customerUser->avatar_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($this->customerUser->avatar_path);

        $headerResp = $this->get(route('customer.profile', $this->tenant->slug));
        $headerResp->assertSee($this->customerUser->avatar_url);

        // Remove avatar
        $removeResp = $this->put(route('customer.profile.update', $this->tenant->slug), [
            'name' => 'Marcus Customer',
            'email' => 'marcus@example.com',
            'phone' => '555-111-2222',
            'remove_avatar' => 1,
        ]);

        $removeResp->assertRedirect();
        $this->customerUser->refresh();
        $this->assertNull($this->customerUser->avatar_path);
        $this->assertEquals('MC', $this->customerUser->initials);
    }

    public function test_customer_dashboard_displays_urgency_badge_for_today_appointment(): void
    {
        $this->actingAs($this->customerUser);

        $now = Carbon::now();
        $startTime = $now->copy()->addHour()->format('H:i');
        $endTime = $now->copy()->addHours(2)->format('H:i');

        Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'customer_id' => $this->customer->id,
            'date' => Carbon::today()->toDateString(),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'price_cents' => 2000,
            'status' => 'confirmed',
            'booking_reference' => 'TRM-TODAY1',
        ]);

        $response = $this->get(route('customer.dashboard', $this->tenant->slug));

        $response->assertOk();
        $response->assertSee('Today at');
        $response->assertSee('urgency-today');
    }

    public function test_customer_dashboard_rebook_button_links_directly_with_service_branch_and_staff(): void
    {
        $this->actingAs($this->customerUser);

        $pastApt = Appointment::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'service_id' => $this->service->id,
            'staff_id' => $this->staff->id,
            'customer_id' => $this->customer->id,
            'date' => Carbon::yesterday()->toDateString(),
            'start_time' => '11:00',
            'end_time' => '11:20',
            'price_cents' => 2000,
            'status' => 'completed',
            'booking_reference' => 'TRM-PAST01',
        ]);

        $response = $this->get(route('customer.dashboard', $this->tenant->slug));

        $response->assertOk();
        $response->assertSee('Rebook &rarr;', false);
        $expectedUrl = route('booking.index', [
            $this->tenant->slug,
            'service_id' => $pastApt->service_id,
            'branch_id' => $pastApt->branch_id,
            'staff_id' => $pastApt->staff_id,
            'direct' => 1,
        ]);
        $response->assertSee($expectedUrl);
    }
}
