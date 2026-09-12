<?php

namespace App\Services;

class RegistrationService
{
    /**
     * Determine whether public registration is currently permitted on the platform.
     */
    public static function isRegistrationAllowed(): bool
    {
        $value = root_setting('general_allow_registration', true);

        if ($value === null) {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
