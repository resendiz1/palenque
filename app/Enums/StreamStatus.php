<?php

namespace App\Enums;

enum StreamStatus: string
{
    case Programada = 'programada';
    case ApuestasAbiertas = 'apuestas_abiertas';
    case ConfirmandoGanador = 'confirmando_ganador';
    case Finalizada = 'finalizada';

    public function label(): string
    {
        return match ($this) {
            self::Programada => 'Programada',
            self::ApuestasAbiertas => 'Participaciones abiertas',
            self::ConfirmandoGanador => 'Confirmando ganador',
            self::Finalizada => 'Finalizada',
        };
    }

    public function isLive(): bool
    {
        return in_array($this, [self::ApuestasAbiertas, self::ConfirmandoGanador], true);
    }
}
