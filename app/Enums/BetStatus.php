<?php

namespace App\Enums;

enum BetStatus: string
{
    case Pendiente = 'pendiente';
    case Emparejada = 'emparejada';
    case Ganada = 'ganada';
    case Perdida = 'perdida';
    case Reembolsada = 'reembolsada';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Emparejada => 'Emparejada',
            self::Ganada => 'Ganada',
            self::Perdida => 'Perdida',
            self::Reembolsada => 'Reembolsada',
            self::Cancelada => 'Cancelada',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Pendiente || $this === self::Emparejada;
    }
}
