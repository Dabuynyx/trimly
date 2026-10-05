<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Casts;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use Illuminate\Support\Str;

#[Fillable(['booking_reference', 'token', 'tenant_id', 'branch_id', 'customer_id', 'staff_id', 'service_id', 'date', 'start_time', 'end_time', 'status', 'price_cents', 'notes', 'created_by'])]
#[Casts([
    'date' => 'date:Y-m-d',
    'start_time' => 'datetime:H:i',
    'end_time' => 'datetime:H:i',
    'status' => \App\Enums\AppointmentStatus::class,
])]
class Appointment extends Model
{
    use HasFactory, SoftDeletes;

    protected $casts = [
        'date' => 'date:Y-m-d',
        'status' => \App\Enums\AppointmentStatus::class,
    ];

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

    public function getStartDateTime(?string $timezone = null): Carbon
    {
        $tz = $timezone;
        if (! $tz && $this->tenant) {
            $tz = $this->tenant->getSetting('timezone');
        }
        if (! $tz || ! in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            $tz = config('app.timezone', 'UTC');
        }

        $dateStr = is_object($this->date) ? $this->date->format('Y-m-d') : (string) $this->date;
        $timeStr = is_object($this->start_time) ? $this->start_time->format('H:i') : substr((string) $this->start_time, 0, 5);
        return Carbon::parse($dateStr . ' ' . $timeStr, $tz);
    }

    public function isPast(): bool
    {
        $tz = $this->tenant ? $this->tenant->getSetting('timezone') : null;
        if (! $tz || ! in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
            $tz = config('app.timezone', 'UTC');
        }

        return $this->getStartDateTime($tz)->isBefore(Carbon::now($tz));
    }

    public function isCancellable(?string &$reason = null): bool
    {
        $statusVal = is_string($this->status) ? $this->status : $this->status->value;
        if (! in_array($statusVal, ['pending', 'confirmed', 'rescheduled'], true)) {
            $reason = 'Only pending, confirmed, or rescheduled appointments can be cancelled.';
            return false;
        }

        if ($this->isPast()) {
            $reason = 'This appointment cannot be cancelled because it is in the past or has already concluded.';
            return false;
        }

        $tenant = $this->tenant;
        if ($tenant) {
            $allowCancel = $tenant->getSetting('booking_allow_cancellation', '1');
            if ($allowCancel === '0' || $allowCancel === false) {
                $reason = 'Online cancellations are disabled by this barbershop. Please contact the shop directly.';
                return false;
            }

            $tz = $tenant->getSetting('timezone');
            if (! $tz || ! in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
                $tz = config('app.timezone', 'UTC');
            }

            $minHours = (int) $tenant->getSetting('booking_min_cancellation_hours', '2');
            if ($minHours > 0) {
                $cutoff = Carbon::now($tz)->addHours($minHours);
                if ($this->getStartDateTime($tz)->isBefore($cutoff)) {
                    $reason = "Cancellations must be made at least {$minHours} hours in advance.";
                    return false;
                }
            }
        }

        return true;
    }

    public function isReschedulable(?string &$reason = null): bool
    {
        $statusVal = is_string($this->status) ? $this->status : $this->status->value;
        if (! in_array($statusVal, ['pending', 'confirmed', 'rescheduled'], true)) {
            $reason = 'Only pending, confirmed, or rescheduled appointments can be rescheduled.';
            return false;
        }

        if ($this->isPast()) {
            $reason = 'This appointment cannot be rescheduled because it is in the past or has already concluded.';
            return false;
        }

        $tenant = $this->tenant;
        if ($tenant) {
            $allowReschedule = $tenant->getSetting('booking_allow_rescheduling', '1');
            if ($allowReschedule === '0' || $allowReschedule === false) {
                $reason = 'Online rescheduling is disabled by this barbershop. Please contact the shop directly.';
                return false;
            }

            $tz = $tenant->getSetting('timezone');
            if (! $tz || ! in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
                $tz = config('app.timezone', 'UTC');
            }

            $minHours = (int) $tenant->getSetting('booking_min_rescheduling_hours', '2');
            if ($minHours > 0) {
                $cutoff = Carbon::now($tz)->addHours($minHours);
                if ($this->getStartDateTime($tz)->isBefore($cutoff)) {
                    $reason = "Rescheduling must be requested at least {$minHours} hours in advance.";
                    return false;
                }
            }
        }

        return true;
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
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
