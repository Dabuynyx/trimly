<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'branch_id', 'name', 'description', 'duration_minutes', 'price_cents', 'status'])]
class Service extends Model
{
    use HasFactory, SoftDeletes;

    protected $casts = [
        'duration_minutes' => 'integer',
        'price_cents' => 'integer',
        'status' => \App\Enums\ServiceStatus::class,
    ];

    public function getStatusValue(): string
    {
        return is_object($this->status) ? $this->status->value : (string) ($this->status ?? 'active');
    }

    public function getStatusLabel(): string
    {
        return is_object($this->status) && method_exists($this->status, 'label')
            ? $this->status->label()
            : ucfirst($this->getStatusValue());
    }

    public function isActive(): bool
    {
        return $this->getStatusValue() === 'active';
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
