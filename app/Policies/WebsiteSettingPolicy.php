<?php

namespace App\Policies;

use App\Models\WebsiteSetting;
use App\Models\User;

class WebsiteSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'root' || ($user->tenant_id !== null && in_array($user->role, ['manager'], true));
    }

    public function update(User $user): bool
    {
        return $user->role === 'root' || ($user->tenant_id !== null && in_array($user->role, ['manager'], true));
    }
}
