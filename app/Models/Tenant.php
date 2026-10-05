<?php

namespace App\Models;

use App\Services\FeatureCatalog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'settings',
        'is_active',
        'status',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    public function setStatusAttribute(string $value): void
    {
        $this->attributes['status'] = $value;
        $this->attributes['is_active'] = $value === 'active';
    }

    protected static function booted(): void
    {
        static::created(function (self $tenant) {
            foreach (FeatureCatalog::keys() as $feature) {
                TenantFeature::firstOrCreate([
                    'tenant_id' => $tenant->id,
                    'feature' => $feature,
                ], [
                    'enabled' => FeatureCatalog::isDefaultEnabled($feature),
                ]);
            }
        });
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function customers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function appointments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function services(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function websiteSettings()
    {
        return $this->hasMany(WebsiteSetting::class);
    }

    public function reviews(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function media(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(TenantMedia::class);
    }

    public function websiteSettingsMap(): \Illuminate\Support\Collection
    {
        if ($this->relationLoaded('websiteSettings')) {
            return $this->websiteSettings->pluck('value', 'key');
        }

        return WebsiteSetting::query()->where('tenant_id', $this->id)->pluck('value', 'key');
    }

    public function getWebsiteSetting(string $key, mixed $default = null): mixed
    {
        return $this->websiteSettingsMap()->get($key, $default);
    }

    public function settings()
    {
        return $this->hasMany(Setting::class);
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        $setting = Setting::query()->where('tenant_id', $this->id)->where('key', $key)->first();
        if ($setting !== null && $setting->value !== null && $setting->value !== '') {
            return $setting->value;
        }

        if (is_array($this->settings) && array_key_exists($key, $this->settings)) {
            return $this->settings[$key];
        }

        return $default;
    }

    public function hasFeature(string $feature): bool
    {
        return TenantFeature::query()
            ->where('tenant_id', $this->id)
            ->where('feature', $feature)
            ->where('enabled', true)
            ->exists();
    }
}
