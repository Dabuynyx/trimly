<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Casts;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'branch_id', 'user_id', 'name', 'email', 'phone', 'notes', 'status'])]
#[Casts(['status' => \App\Enums\CustomerStatus::class])]
class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $casts = [
        'status' => \App\Enums\CustomerStatus::class,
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

    public function isArchived(): bool
    {
        return $this->getStatusValue() === 'archived';
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
