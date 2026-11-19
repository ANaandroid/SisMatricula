<?php

namespace App\Services;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;

/** RNF-08: registro de las acciones críticas. */
class AuditoriaService
{
    public function registrar(string $accion, Model $entidad, ?string $detalle = null): Auditoria
    {
        return Auditoria::create([
            'user_id' => auth()->id(),
            'accion' => $accion,
            'entidad' => class_basename($entidad),
            'entidad_id' => $entidad->getKey(),
            'detalle' => $detalle,
        ]);
    }
}
