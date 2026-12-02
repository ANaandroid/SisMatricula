<?php

namespace App\Enums;

/** Quién registró la última versión de una nota. */
enum OrigenNota: string
{
    use EnumValues;

    case MANUAL = 'manual';        // Secretaría o Administrador, desde la ficha del estudiante
    case ACADEMICO = 'academico';  // acta enviada por el Sistema Académico (RF-30)

    public function label(): string
    {
        return match ($this) {
            self::MANUAL => 'Registro manual',
            self::ACADEMICO => 'Acta del Sistema Académico',
        };
    }
}
