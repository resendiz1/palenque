<?php

namespace App\Enums;

enum BetSide: string
{
    case Rojo = 'rojo';
    case Verde = 'verde';

    public function label(): string
    {
        return match ($this) {
            self::Rojo => 'Rojo',
            self::Verde => 'Verde',
        };
    }

    public function opposite(): self
    {
        return $this === self::Rojo ? self::Verde : self::Rojo;
    }
}
