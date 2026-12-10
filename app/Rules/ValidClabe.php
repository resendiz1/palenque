<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidClabe implements ValidationRule
{
    private const WEIGHTS = [3, 7, 1];

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';

        if (strlen($digits) !== 18) {
            $fail('La CLABE debe contener exactamente 18 dígitos.');

            return;
        }

        $sum = 0;

        for ($index = 0; $index < 17; $index++) {
            $product = ((int) $digits[$index] * self::WEIGHTS[$index % 3]) % 10;
            $sum += $product;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        if ($checkDigit !== (int) $digits[17]) {
            $fail('La CLABE no es válida.');
        }
    }
}
