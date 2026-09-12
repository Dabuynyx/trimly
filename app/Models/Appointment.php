<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Casts;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use Illuminate\Support\Str;

#[Fillable(['booking_reference', 'token', 'tenant_id', 'branch_id', 'customer_id', 'staff_id', 'service_id', 'date', 'start_time', 'end_time', 'status', 'price_cents', 'notes', 'created_by'])]
#[Casts([
    'date' => 'date',
    'start_time' => 'datetime:H:i',
    'end_time' => 'datetime:H:i',
    'status' => \App\Enums\AppointmentStatus::class,
])]
class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment) {
            if (empty($appointment->booking_reference)) {
                $appointment->booking_reference = self::generateUniqueReference();
            }
            if (empty($appointment->token)) {
                $appointment->token = Str::random(40);
            }
        });
    }

    public static function generateUniqueReference(): string
    {
        do {
            $ref = 'TRM-' . strtoupper(Str::random(8));
        } while (self::withTrashed()->where('booking_reference', $ref)->exists());

        return $ref;
    }

    public function isPast(): bool
    {
        $dateStr = is_object($this->date) ? $this->date->format('Y-m-d') : (string) $this->date;
        $timeStr = is_object($this->start_time) ? $this->start_time->format('H:i') : substr((string) $this->start_time, 0, 5);
        $appointmentDateTime = Carbon::parse($dateStr . ' ' . $timeStr);
        return $appointmentDateTime->isPast();
    }

    public function isCancellable(): bool
    {
        $statusVal = is_string($this->status) ? $this->status : $this->status->value;
        if (! in_array($statusVal, ['pending', 'confirmed'], true)) {
            return false;
        }

        return ! $this->isPast();
    }

    public function isReschedulable(): bool
    {
        $statusVal = is_string($this->status) ? $this->status : $this->status->value;
        if (! in_array($statusVal, ['pending', 'confirmed'], true)) {
            return false;
        }

        return ! $this->isPast();
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
