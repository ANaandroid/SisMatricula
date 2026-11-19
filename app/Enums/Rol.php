<?php

namespace App\Enums;

enum Rol: string
{
    use EnumValues;

    case ADMIN = 'admin';
    case SECRETARIA = 'secretaria';
    case TESORERIA = 'tesoreria';
    case ESTUDIANTE = 'estudiante';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Administrador',
            self::SECRETARIA => 'Secretaría Académica',
            self::TESORERIA => 'Tesorería',
            self::ESTUDIANTE => 'Estudiante',
        };
    }
}
