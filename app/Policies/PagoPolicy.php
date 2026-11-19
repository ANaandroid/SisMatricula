<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Pago;
use App\Models\User;

class PagoPolicy
{
    /** Voucher: solo el estudiante dueño, Tesorería y el Administrador. */
    public function view(User $user, Pago $pago): bool
    {
        if ($user->tieneRol(Rol::ADMIN, Rol::TESORERIA)) {
            return true;
        }

        return $user->estudiante?->id === $pago->estudiante_id;
    }

    public function procesar(User $user, Pago $pago): bool
    {
        return $user->tieneRol(Rol::TESORERIA, Rol::ADMIN);
    }
}
