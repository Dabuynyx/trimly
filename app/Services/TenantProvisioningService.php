<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantFeature;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TenantProvisioningService
{
    public function provision(array $data): Tenant
    {
        return DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'domain' => $data['domain'] ?? null,
                'settings' => array_merge([
                    'brand_name' => $data['brand_name'] ?? $data['name'],
                    'timezone' => ($data['timezone'] ?? null) ?: 'Asia/Amman',
                ], $data['settings'] ?? []),
                'is_active' => true,
            ]);

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'name' => $data['branch_name'] ?? 'Main Branch',
                'slug' => $data['branch_slug'] ?? 'main-branch',
                'address' => $data['branch_address'] ?? null,
                'phone' => $data['branch_phone'] ?? null,
                'settings' => $data['branch_settings'] ?? [],
                'is_active' => true,
            ]);

            $manager = User::create([
                'name' => $data['manager_name'],
                'email' => $data['manager_email'],
                'password' => Hash::make($data['manager_password']),
                'vault_secret' => Crypt::encryptString($data['manager_password']),
                'credential_type' => 'vault_managed',
                'password_changed_at' => now(),
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'role' => 'manager',
                'is_active' => true,
            ]);

            foreach (FeatureCatalog::keys() as $feature) {
                $enabled = isset($data['enabled_features'])
                    ? (! empty($data['enabled_features'][$feature]))
                    : FeatureCatalog::isDefaultEnabled($feature);

                TenantFeature::updateOrCreate([
                    'tenant_id' => $tenant->id,
                    'feature' => $feature,
                ], [
                    'enabled' => $enabled,
                ]);
            }

            $websiteSettings = [
                'brand_name' => $data['brand_name'] ?? $data['name'],
                'tagline' => '',
                'description' => '',
                'logo_url' => '',
                'favicon_url' => '',
                'primary_color' => $data['primary_color'] ?? '#5b4bff',
                'secondary_color' => $data['secondary_color'] ?? '#4939e8',
                'accent_color' => '#efedff',
                'contact_email' => $data['manager_email'],
                'contact_phone' => $data['branch_phone'] ?? '',
                'address' => $data['branch_address'] ?? '',
                'social_facebook' => '',
                'social_instagram' => '',
                'social_twitter' => '',
                'hero_title' => 'Welcome to ' . ($data['brand_name'] ?? $data['name']),
                'hero_subtitle' => '',
                'about_text' => '',
                'show_booking_button' => '1',
            ];

            foreach ($websiteSettings as $key => $value) {
                WebsiteSetting::firstOrCreate(
                    ['tenant_id' => $tenant->id, 'key' => $key],
                    ['value' => $value]
                );
            }

            return $tenant;
        });
    }
}
