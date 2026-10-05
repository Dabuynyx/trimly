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

use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'avatar_path', 'password', 'vault_secret', 'password_changed_at', 'credential_type', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'last_login_at', 'last_login_ip', 'tenant_id', 'branch_id', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token', 'vault_secret', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $appends = [
        'avatar_url',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'password_changed_at' => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'last_login_at' => 'datetime',
        'tenant_id' => 'integer',
        'branch_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->tenant();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    public function customer(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Customer::class);
    }

    protected ?array $memoizedFeatures = null;

    public function hasFeature(string $feature): bool
    {
        if (! $this->tenant_id) {
            return false;
        }

        if ($this->memoizedFeatures === null) {
            $this->memoizedFeatures = TenantFeature::query()
                ->where('tenant_id', $this->tenant_id)
                ->where('enabled', true)
                ->pluck('feature')
                ->flip()
                ->all();
        }

        return isset($this->memoizedFeatures[$feature]);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'root' => 'Trimly Root',
            'manager' => tenant_setting('manager_label', 'Manager'),
            'staff' => 'Staff',
            'customer' => 'Customer',
            default => ucfirst($this->role),
        };
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! empty($this->avatar_path)) {
            return Storage::disk('public')->url($this->avatar_path);
        }

        return null;
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim($this->name ?? ''));
        if (empty($words) || empty($words[0])) {
            return '?';
        }
        if (count($words) === 1) {
            return strtoupper(mb_substr($words[0], 0, 1));
        }
        return strtoupper(mb_substr($words[0], 0, 1) . mb_substr(end($words), 0, 1));
    }

    public function hasTwoFactorEnabled(): bool
    {
        return ! empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }
}
