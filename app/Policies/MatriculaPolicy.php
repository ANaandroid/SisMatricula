<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Matricula;
use App\Models\User;

class MatriculaPolicy
{
    /** El estudiante solo ve sus matrículas; el personal ve todas. */
    public function view(User $user, Matricula $matricula): bool
    {
        if ($user->tieneRol(Rol::ADMIN, Rol::SECRETARIA, Rol::TESORERIA)) {
            return true;
        }

        return $user->estudiante?->id === $matricula->estudiante_id;
    }

    /** RB-16: solo el estudiante dueño modifica su matrícula o retira su pago. */
    public function modificar(User $user, Matricula $matricula): bool
    {
        return $user->estudiante?->id === $matricula->estudiante_id;
    }

    public function gestionar(User $user, Matricula $matricula): bool
    {
        return $user->tieneRol(Rol::ADMIN, Rol::SECRETARIA);
    }
}
