<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\FichaNota;
use App\Models\User;

class FichaNotaPolicy
{
    /** RB-04: la ficha de notas la ve su estudiante y el personal del instituto. */
    public function view(User $user, FichaNota $ficha): bool
    {
        return $user->tieneRol(Rol::ADMIN, Rol::SECRETARIA, Rol::TESORERIA)
            || $user->estudiante?->id === $ficha->estudiante_id;
    }
}
