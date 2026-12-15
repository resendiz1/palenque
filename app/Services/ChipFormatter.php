<?php

namespace App\Services;

class ChipFormatter
{
    public static function format(float|int|string $amount): string
    {
        $value = round((float) $amount, 2);
        $decimals = fmod($value, 1.0) !== 0.0 ? 2 : 0;
        $label = abs($value - 1.0) < 0.005 ? 'ficha' : 'fichas';

        return number_format($value, $decimals).' '.$label;
    }
}
