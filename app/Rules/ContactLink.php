<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A web address, or a mailto: or tel: link.
 */
class ContactLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valid = is_string($value) && (preg_match('~^(mailto:[^\s@?]+@[^\s@?]+|tel:\+?[\d()-]{3,20})$~i', $value) === 1
            || (preg_match('~^https?://~i', $value) === 1 && filter_var($value, FILTER_VALIDATE_URL) !== false));

        if (! $valid) {
            $fail('Write an address that starts with https://, mailto: or tel:.');
        }
    }
}
