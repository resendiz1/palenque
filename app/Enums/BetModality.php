<?php

namespace App\Enums;

enum BetModality: string
{
    case Dar = 'dar';
    case Agarra = 'agarra';

    public function label(): string
    {
        return match ($this) {
            self::Dar => 'DAR',
            self::Agarra => 'AGARRAR',
        };
    }

    public function opposite(): self
    {
        return $this === self::Dar ? self::Agarra : self::Dar;
    }

    public static function minPercentage(): int
    {
        return 60;
    }

    public static function maxPercentage(): int
    {
        return 90;
    }
}
