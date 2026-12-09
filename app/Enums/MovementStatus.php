<?php

namespace App\Enums;

enum MovementStatus: string
{
    case Pendiente = 'pendiente';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';
    case Retenido = 'retenido';
    case Acreditado = 'acreditado';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Aprobado => 'Aprobado',
            self::Rechazado => 'Rechazado',
            self::Retenido => 'Retenido',
            self::Acreditado => 'Acreditado',
        };
    }
}
