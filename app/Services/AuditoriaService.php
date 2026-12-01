<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** RNF-08: registro de las acciones críticas. */
class AuditoriaService
{
    /**
     * @param  Model|string  $entidad  modelo afectado, o el nombre de la entidad si no hay un registro concreto
     * @param  User|null  $usuario  quién actúa; por defecto el usuario autenticado
     */
    public function registrar(string $accion, Model|string $entidad, ?string $detalle = null, ?User $usuario = null): Auditoria
    {
        return Auditoria::create([
            'user_id' => $usuario?->id ?? auth()->id(),
            'accion' => $accion,
            'entidad' => is_string($entidad) ? $entidad : class_basename($entidad),
            'entidad_id' => is_string($entidad) ? null : $entidad->getKey(),
            'detalle' => $detalle,
        ]);
    }
}
