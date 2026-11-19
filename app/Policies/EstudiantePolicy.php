<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Estudiante;
use App\Models\User;

class EstudiantePolicy
{
    public function view(User $user, Estudiante $estudiante): bool
    {
        return $user->tieneRol(Rol::ADMIN, Rol::SECRETARIA, Rol::TESORERIA)
            || $user->estudiante?->id === $estudiante->id;
    }

    public function update(User $user, Estudiante $estudiante): bool
    {
        return $user->tieneRol(Rol::ADMIN, Rol::SECRETARIA);
    }
}
