<?php

namespace App\Enums;

enum StreamStatus: string
{
    case Programada = 'programada';
    case EnVivo = 'en_vivo';
    case Finalizada = 'finalizada';

    public function label(): string
    {
        return match ($this) {
            self::Programada => 'Programada',
            self::EnVivo => 'En vivo',
            self::Finalizada => 'Finalizada',
        };
    }

    public function isLive(): bool
    {
        return $this === self::EnVivo;
    }
}
