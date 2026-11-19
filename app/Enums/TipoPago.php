<?php

namespace App\Enums;

enum TipoPago: string
{
    use EnumValues;

    case FICHA_NOTAS = 'ficha_notas';
    case MATRICULA = 'matricula';
    case REPITENCIA = 'repitencia';

    public function label(): string
    {
        return match ($this) {
            self::FICHA_NOTAS => 'Ficha de notas',
            self::MATRICULA => 'Derecho de matrícula',
            self::REPITENCIA => 'Cursos de repitencia',
        };
    }
}
