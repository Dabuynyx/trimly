<?php

namespace App\Models;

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
            $features = [
                'branches',
                'customers',
                'services',
                'staff',
                'appointments',
                'online_booking',
                'payments',
                'reports',
                'website',
                'notifications',
            ];

            foreach ($features as $feature) {
                TenantFeature::firstOrCreate([
                    'tenant_id' => $tenant->id,
                    'feature' => $feature,
                ], [
                    'enabled' => true,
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
}
