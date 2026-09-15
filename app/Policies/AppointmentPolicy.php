<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tenant_id !== null;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return (int) $user->tenant_id === (int) $appointment->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager', 'staff'], true);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return (int) $user->tenant_id === (int) $appointment->tenant_id && in_array($user->role, ['manager', 'staff'], true);
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return (int) $user->tenant_id === (int) $appointment->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function restore(User $user, Appointment $appointment): bool
    {
        return (int) $user->tenant_id === (int) $appointment->tenant_id && in_array($user->role, ['manager'], true);
    }
}
