<?php

namespace App\Services;

use App\Models\Estudiante;
use App\Models\FichaNota;
use App\Models\Periodo;

/** RF-08 / RB-04: ficha de notas del período anterior, generada automáticamente. */
class FichaNotasService
{
    public function generar(Estudiante $estudiante, Periodo $periodoAnterior): FichaNota
    {
        return FichaNota::firstOrCreate(
            ['estudiante_id' => $estudiante->id, 'periodo_id' => $periodoAnterior->id],
            ['generada_en' => now()],
        );
    }
}
