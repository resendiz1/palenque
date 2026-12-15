<?php

namespace App\Enums;

enum StreamResult: string
{
    case Rojo = 'rojo';
    case Verde = 'verde';
    case Empate = 'empate';
    case Caida = 'caida';

    public function label(): string
    {
        return match ($this) {
            self::Rojo => 'Rojo',
            self::Verde => 'Verde',
            self::Empate => 'Tablas',
            self::Caida => 'Caída',
        };
    }

    public function isDraw(): bool
    {
        return $this === self::Empate;
    }

    public function isVoid(): bool
    {
        return $this === self::Caida;
    }
}
