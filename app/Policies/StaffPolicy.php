<?php

namespace App\Policies;

use App\Models\User;

class StaffPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->tenant_id !== null;
    }

    public function view(User $user, User $staff): bool
    {
        return (int) $user->tenant_id === (int) $staff->tenant_id;
    }

    public function create(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager'], true);
    }

    public function update(User $user, User $staff): bool
    {
        return (int) $user->tenant_id === (int) $staff->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function delete(User $user, User $staff): bool
    {
        return (int) $user->tenant_id === (int) $staff->tenant_id && in_array($user->role, ['manager'], true);
    }

    public function restore(User $user, User $staff): bool
    {
        return (int) $user->tenant_id === (int) $staff->tenant_id && in_array($user->role, ['manager'], true);
    }
}
