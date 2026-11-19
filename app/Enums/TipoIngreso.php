<?php

namespace App\Enums;

enum TipoIngreso: string
{
    use EnumValues;

    case EXAMEN = 'examen';
    case EXONERACION_DISCAPACIDAD = 'exoneracion_discapacidad';
    case EXONERACION_PUESTO = 'exoneracion_puesto';
    case EXONERACION_MILITAR = 'exoneracion_militar';

    public function label(): string
    {
        return match ($this) {
            self::EXAMEN => 'Examen de admisión',
            self::EXONERACION_DISCAPACIDAD => 'Exoneración por discapacidad',
            self::EXONERACION_PUESTO => 'Exoneración por 1.er o 2.º puesto',
            self::EXONERACION_MILITAR => 'Exoneración por servicio militar',
        };
    }
}
