<?php

namespace App\Enums;

enum EstadoNota: string
{
    use EnumValues;

    case APROBADO = 'aprobado';
    case DESAPROBADO = 'desaprobado';

    public function label(): string
    {
        return match ($this) {
            self::APROBADO => 'Aprobado',
            self::DESAPROBADO => 'Desaprobado',
        };
    }
}
