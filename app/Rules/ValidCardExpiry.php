<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidCardExpiry implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('~^(0[1-9]|1[0-2])\s*/\s*(\d{2})$~', trim($value), $matches)) {
            $fail('La fecha de vencimiento debe tener el formato MM/AA.');

            return;
        }

        $month = (int) $matches[1];
        $year = 2000 + (int) $matches[2];

        $expiresAt = now()->setDate($year, $month, 1)->endOfMonth()->endOfDay();

        if ($expiresAt->isPast()) {
            $fail('La tarjeta está vencida.');
        }
    }
}
