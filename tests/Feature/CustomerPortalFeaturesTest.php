<?php

namespace Tests\Feature;

use App\Models\Appointment;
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
}
