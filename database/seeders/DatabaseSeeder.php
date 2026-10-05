<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\FeatureCatalog;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'trimly-demo'],
            [
                'name' => 'Trimly Demo Tenant',
                'domain' => null,
                'settings' => [
                    'brand_name' => 'Trimly Demo',
                    'timezone' => 'Asia/Amman',
                ],
                'is_active' => true,
            ]
        );

        $branch = Branch::firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'main-branch'],
            [
                'name' => 'Main Branch',
                'address' => '123 Demo Street',
                'phone' => '+1 (555) 010-2026',
                'settings' => [
                    'currency' => 'USD',
                    'timezone' => 'Asia/Amman',
                ],
                'is_active' => true,
            ]
        );

        $oldDemo = User::query()->where('email', 'owner@trimly.test')->first();

        if ($oldDemo) {
            $oldDemo->update([
                'email' => 'demo@trimly.test',
                'name' => 'Trimly Demo',
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'role' => 'manager',
                'is_active' => true,
                'password' => Hash::make('TrimlyDemo!2026'),
                'vault_secret' => Crypt::encryptString('TrimlyDemo!2026'),
                'credential_type' => 'vault_managed',
                'password_changed_at' => now(),
            ]);
        } else {
            $user = User::query()->firstOrNew(['email' => 'demo@trimly.test']);
            $user->fill([
                'name' => 'Trimly Demo',
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'role' => 'manager',
                'is_active' => true,
                'password' => Hash::make('TrimlyDemo!2026'),
                'vault_secret' => Crypt::encryptString('TrimlyDemo!2026'),
                'credential_type' => 'vault_managed',
                'password_changed_at' => now(),
            ]);
            $user->save();
        }

        foreach (FeatureCatalog::keys() as $feature) {
            TenantFeature::firstOrCreate([
                'tenant_id' => $tenant->id,
                'feature' => $feature,
            ], [
                'enabled' => true,
            ]);
        }

        $websiteSettings = [
            'brand_name' => 'Trimly',
            'tagline' => 'Premium barbershop experience',
            'description' => 'A modern barbershop offering premium grooming services.',
            'logo_url' => '',
            'favicon_url' => '',
            'primary_color' => '#5b4bff',
            'secondary_color' => '#4939e8',
            'accent_color' => '#efedff',
            'contact_email' => 'hello@trimly.test',
            'contact_phone' => '+1 (555) 010-2026',
            'address' => '123 Demo Street',
            'social_facebook' => '',
            'social_instagram' => '',
            'social_twitter' => '',
            'hero_title' => 'Welcome to Trimly',
            'hero_subtitle' => 'Premium grooming services tailored for you.',
            'about_text' => 'We are a team of passionate barbers dedicated to providing the best grooming experience in town.',
            'show_booking_button' => '1',
        ];

        foreach ($websiteSettings as $key => $value) {
            WebsiteSetting::firstOrCreate(
                ['tenant_id' => $tenant->id, 'key' => $key],
                ['value' => $value]
            );
        }

        $oldRoot = User::query()->where('email', 'admin@trimly.test')->first();

        if ($oldRoot) {
            $oldRoot->update([
                'email' => 'root@trimly.com',
                'name' => 'Trimly Root',
                'password' => Hash::make('root'),
                'vault_secret' => Crypt::encryptString('root'),
                'credential_type' => 'vault_managed',
                'password_changed_at' => now(),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]);
        }

        User::firstOrCreate(
            ['email' => 'root@trimly.com'],
            [
                'name' => 'Trimly Root',
                'password' => Hash::make('root'),
                'vault_secret' => Crypt::encryptString('root'),
                'credential_type' => 'vault_managed',
                'password_changed_at' => now(),
                'role' => 'root',
                'is_active' => true,
                'tenant_id' => null,
            ]
        );
    }
}
