<?php

namespace Tests;

use App\Enums\Rol;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use App\Services\NotaService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function usuario(Rol $rol): User
    {
        return User::factory()->rol($rol)->create();
    }

    /**
     * Escenario base: programa con 3 cursos por ciclo, período anterior cerrado y período activo abierto.
     *
     * @return array{programa: Programa, anterior: Periodo, actual: Periodo}
     */
    protected function escenario(): array
    {
        $programa = Programa::factory()->create();
        foreach ([1, 2] as $ciclo) {
            Curso::factory()->count(3)->create(['programa_id' => $programa->id, 'ciclo' => $ciclo]);
        }

        return [
            'programa' => $programa,
            'anterior' => Periodo::factory()->anterior()->create(['nombre' => '2026-1']),
            'actual' => Periodo::factory()->activo()->create(['nombre' => '2026-2']),
        ];
    }

    /** Estudiante regular de ciclo 2 con una matrícula confirmada y notas del ciclo 1. */
    protected function regular(array $esc, array $notas = [15, 15, 15]): Estudiante
    {
        $est = Estudiante::factory()->create(['programa_id' => $esc['programa']->id, 'ciclo_actual' => 2]);
        $m = $est->matriculas()->create(['periodo_id' => $esc['anterior']->id, 'ciclo' => 1, 'estado' => 'confirmada', 'fecha_matricula' => now()->subMonths(7)]);
        $servicio = app(NotaService::class);
        foreach ($esc['programa']->cursosDelCiclo(1)->values() as $i => $curso) {
            $m->detalles()->create(['curso_id' => $curso->id, 'tipo' => 'regular']);
            $servicio->registrar($est, $curso, $esc['anterior'], $notas[$i] ?? 15);
        }

        return $est->refresh();
    }
}
