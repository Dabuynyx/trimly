<?php

namespace App\Models;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Tenant;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'tenant_id', 'branch_id', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'tenant_id' => 'integer',
        'branch_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    public function hasFeature(string $feature): bool
    {
        if (! $this->tenant_id) {
            return false;
        }

        return TenantFeature::query()
            ->where('tenant_id', $this->tenant_id)
            ->where('feature', $feature)
            ->where('enabled', true)
            ->exists();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'root' => 'Trimly Root',
            'manager' => tenant_setting('manager_label', 'Manager'),
            'staff' => 'Staff',
            default => ucfirst($this->role),
        };
    }
}
