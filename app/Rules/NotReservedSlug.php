<?php

namespace App\Rules;

use App\Services\ReservedSlugService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotReservedSlug implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && ReservedSlugService::isReserved($value)) {
            $fail('The selected :attribute is reserved for system use.');
        }
    }
}
