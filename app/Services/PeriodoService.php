<?php

namespace App\Services;

use App\Enums\EstadoPeriodo;
use App\Models\Periodo;
use Illuminate\Support\Facades\DB;

class PeriodoService
{
    public function __construct(private AuditoriaService $auditoria)
    {
    }

    /** RB-14: solo un período puede estar activo a la vez. */
    public function activar(Periodo $periodo): void
    {
        DB::transaction(function () use ($periodo) {
            Periodo::where('id', '!=', $periodo->id)
                ->where('estado', EstadoPeriodo::ACTIVO->value)
                ->update(['estado' => EstadoPeriodo::INACTIVO->value]);

            $periodo->update(['estado' => EstadoPeriodo::ACTIVO]);
            $this->auditoria->registrar('activar_periodo', $periodo, $periodo->nombre);
        });
    }
}
