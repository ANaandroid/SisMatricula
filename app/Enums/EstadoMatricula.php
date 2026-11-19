<?php

namespace App\Enums;

enum EstadoMatricula: string
{
    use EnumValues;

    case PENDIENTE = 'pendiente';
    case PAGADA = 'pagada';
    case CONFIRMADA = 'confirmada';
    case OBSERVADA = 'observada';
    case ANULADA = 'anulada';

    public function label(): string
    {
        return match ($this) {
            self::PENDIENTE => 'Pendiente de pago',
            self::PAGADA => 'Pagada',
            self::CONFIRMADA => 'Confirmada',
            self::OBSERVADA => 'Observada',
            self::ANULADA => 'Anulada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PENDIENTE => 'warning',
            self::PAGADA => 'info',
            self::CONFIRMADA => 'success',
            self::OBSERVADA => 'danger',
            self::ANULADA => 'secondary',
        };
    }
}
