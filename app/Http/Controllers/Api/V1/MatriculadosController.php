<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstadoMatricula;
use App\Http\Controllers\Controller;
use App\Models\MatriculaDetalle;
use App\Models\Periodo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * RF-29: estudiantes matriculados por curso en un período. Solo matrículas confirmadas y cursos activos
 * (no los de repitencia aún por pagar). Ley 29733: solo los datos que necesita el docente (sin correo ni teléfono).
 */
class MatriculadosController extends Controller
{
    private const POR_PAGINA = 500;

    public function __invoke(Request $request, Periodo $periodo): JsonResponse
    {
        $request->validate(['curso_id' => ['nullable', 'integer']]);

        $pagina = MatriculaDetalle::query()
            ->select('matricula_detalles.*')
            ->join('matriculas', 'matriculas.id', '=', 'matricula_detalles.matricula_id')
            ->where('matriculas.periodo_id', $periodo->id)
            ->where('matriculas.estado', EstadoMatricula::CONFIRMADA->value)
            ->where('matricula_detalles.pendiente_pago', false)
            ->when($request->integer('curso_id'), fn ($q, $v) => $q->where('matricula_detalles.curso_id', $v))
            ->with('matricula.estudiante')
            ->orderBy('matricula_detalles.id')
            ->paginate(self::POR_PAGINA);

        return response()->json([
            'data' => $pagina->getCollection()->map(function (MatriculaDetalle $d) {
                $e = $d->matricula->estudiante;

                return [
                    'curso_id' => $d->curso_id,
                    'tipo' => $d->tipo->value,
                    'ciclo_matricula' => $d->matricula->ciclo,
                    'estudiante' => [
                        'id' => $e->id,
                        'dni' => $e->dni,
                        'nombres' => $e->nombres,
                        'apellidos' => $e->apellidos,
                        'programa_id' => $e->programa_id,
                        'ciclo_actual' => $e->ciclo_actual,
                        'estado' => $e->estado->value,
                    ],
                ];
            }),
            'meta' => [
                'periodo' => $periodo->nombre,
                'pagina' => $pagina->currentPage(),
                'ultima_pagina' => $pagina->lastPage(),
                'total' => $pagina->total(),
            ],
        ]);
    }
}
