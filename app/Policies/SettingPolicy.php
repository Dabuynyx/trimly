<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;

class SettingPolicy
{
    public function update(User $user): bool
    {
        return $user->tenant_id !== null && in_array($user->role, ['manager'], true);
    }

    public function viewAny(User $user): bool
    {
        return $user->tenant_id !== null;
    }
}
