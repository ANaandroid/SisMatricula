<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Curso;
use App\Models\Periodo;
use App\Models\Programa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** RF-29: catálogos que el Sistema Académico importa (Matrícula es el dueño de estos datos). */
class CatalogoController extends Controller
{
    public function programas(): JsonResponse
    {
        return response()->json(['data' => Programa::orderBy('nombre')->get()->map(fn (Programa $p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'duracion_ciclos' => $p->duracion_ciclos,
            'activo' => (bool) $p->estado,
        ])]);
    }

    public function cursos(Request $request): JsonResponse
    {
        $request->validate(['programa_id' => ['nullable', 'integer'], 'ciclo' => ['nullable', 'integer', 'between:1,12']]);

        $cursos = Curso::query()
            ->when($request->integer('programa_id'), fn ($q, $v) => $q->where('programa_id', $v))
            ->when($request->integer('ciclo'), fn ($q, $v) => $q->where('ciclo', $v))
            ->orderBy('programa_id')->orderBy('ciclo')->orderBy('nombre')
            ->get();

        return response()->json(['data' => $cursos->map(fn (Curso $c) => [
            'id' => $c->id,
            'programa_id' => $c->programa_id,
            'nombre' => $c->nombre,
            'ciclo' => $c->ciclo,
            'creditos' => $c->creditos,
            'horas' => $c->horas,
            'activo' => (bool) $c->estado,
        ])]);
    }

    public function periodos(): JsonResponse
    {
        return response()->json(['data' => Periodo::orderByDesc('fecha_inicio')->get()->map(fn (Periodo $p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'fecha_inicio' => $p->fecha_inicio->toDateString(),
            'fecha_fin' => $p->fecha_fin->toDateString(),
            'estado' => $p->estado->value,
        ])]);
    }
}
