<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tenant_id',
        'type',
        'title',
        'message',
        'action_url',
        'read_at',
        'dismissed_at',
        'metadata',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'dismissed_at' => 'datetime',
        'metadata' => 'array',
        'user_id' => 'integer',
        'tenant_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('dismissed_at');
    }

    public function scopeDismissed(Builder $query): Builder
    {
        return $query->whereNotNull('dismissed_at');
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeRead(Builder $query): Builder
    {
        return $query->whereNotNull('read_at');
    }

    public function scopeForRoot(Builder $query): Builder
    {
        return $query->whereNull('tenant_id');
    }

    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeForUser(Builder $query, ?int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId) {
            $q->whereNull('user_id');
            if ($userId) {
                $q->orWhere('user_id', $userId);
            }
        });
    }

    public function markAsRead(): self
    {
        if (! $this->read_at) {
            $this->read_at = Carbon::now();
            $this->save();
        }

        return $this;
    }

    public function markAsUnread(): self
    {
        if ($this->read_at) {
            $this->read_at = null;
            $this->save();
        }

        return $this;
    }

    public function dismiss(): self
    {
        if (! $this->dismissed_at) {
            $this->dismissed_at = Carbon::now();
            $this->save();
        }

        return $this;
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isDismissed(): bool
    {
        return $this->dismissed_at !== null;
    }

    public function typeIcon(): string
    {
        return match ($this->type) {
            'maintenance' => '🛠',
            'security' => '🛡',
            'health' => '♥',
            'client' => '👥',
            default => '🔔',
        };
    }

    public function typeBadgeColor(): string
    {
        return match ($this->type) {
            'maintenance' => '#d97706',
            'security' => '#dc2626',
            'health' => '#e11d48',
            'client' => '#2563eb',
            default => '#4b5563',
        };
    }
}
