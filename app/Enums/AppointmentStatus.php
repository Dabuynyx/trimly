<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rescheduled = 'rescheduled';
    case CheckedIn = 'checked_in';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Rescheduled => 'Rescheduled',
            self::CheckedIn => 'Checked In',
            self::Completed => 'Done',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No-Show',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Confirmed => 'active',
            self::CheckedIn => 'active',
            self::Completed => 'active',
            self::Pending => 'suspended',
            self::Rescheduled => 'suspended',
            self::Cancelled => 'inactive',
            self::NoShow => 'inactive',
        };
    }
}
