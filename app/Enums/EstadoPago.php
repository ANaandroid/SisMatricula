<?php

namespace App\Enums;

enum EstadoPago: string
{
    use EnumValues;

    case PENDIENTE = 'pendiente';
    case CONFIRMADO = 'confirmado';
    case RECHAZADO = 'rechazado';

    public function label(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente',
            self::CONFIRMADO => 'Confirmado',
            self::RECHAZADO => 'Rechazado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'warning',
            self::CONFIRMADO => 'success',
            self::RECHAZADO => 'danger',
        };
    }
}
