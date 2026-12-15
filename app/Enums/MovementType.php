<?php

namespace App\Enums;

enum MovementType: string
{
    case Deposito = 'deposito';
    case Retiro = 'retiro';
    case Apuesta = 'apuesta';
    case Premio = 'premio';
    case Reembolso = 'reembolso';
    case Ajuste = 'ajuste';

    public function label(): string
    {
        return match ($this) {
            self::Deposito => 'Depósito',
            self::Retiro => 'Retiro',
            self::Apuesta => 'Participación',
            self::Premio => 'Premio',
            self::Reembolso => 'Reembolso',
            self::Ajuste => 'Ajuste',
        };
    }

    public function isCredit(): bool
    {
        return in_array($this, [self::Deposito, self::Premio, self::Reembolso], true);
    }
}
