<?php

namespace App\Services;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoMatricula;
use App\Enums\EstadoPeriodo;
use App\Exceptions\ReglaNegocioException;
use App\Models\Curso;
use App\Models\Matricula;
use App\Models\Periodo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PeriodoService
{
    public function __construct(private AuditoriaService $auditoria) {}

    /** RB-14: solo un período puede estar activo a la vez. */
    public function activar(Periodo $periodo): void
    {
        if ($periodo->estado === EstadoPeriodo::CERRADO) {
            throw new ReglaNegocioException('El período '.$periodo->nombre.' está cerrado: ya se aplicó el avance de ciclo (RB-19) y no se vuelve a abrir.');
        }
        DB::transaction(function () use ($periodo) {
            Periodo::where('id', '!=', $periodo->id)
                ->where('estado', EstadoPeriodo::ACTIVO->value)
                ->update(['estado' => EstadoPeriodo::INACTIVO->value]);

            $periodo->update(['estado' => EstadoPeriodo::ACTIVO]);
            $this->auditoria->registrar('activar_periodo', $periodo, $periodo->nombre);
        });
    }

    /**
     * RB-19: qué pasará al cerrar el período. Cada estudiante activo con matrícula CONFIRMADA
     * pasa al ciclo siguiente; si ya cursó el último ciclo de su programa, egresa.
     * Solo cuentan los que siguen en el ciclo de esa matrícula (no se promueve dos veces).
     *
     * @return array{promover: Collection<int, Matricula>, egresar: Collection<int, Matricula>}
     */
    public function vistaPreviaCierre(Periodo $periodo): array
    {
        $matriculas = $periodo->matriculas()
            ->with('estudiante.programa')
            ->where('estado', EstadoMatricula::CONFIRMADA->value)
            ->whereHas('estudiante', fn ($q) => $q->where('estado', EstadoEstudiante::ACTIVO->value)
                ->whereColumn('estudiantes.ciclo_actual', 'matriculas.ciclo'))
            ->get()
            ->sortBy(fn (Matricula $m) => $m->estudiante->apellidos)
            ->values();

        [$egresar, $promover] = $matriculas->partition(
            fn (Matricula $m) => $m->ciclo >= ($m->estudiante->programa->duracion_ciclos ?: 6)
        );

        return ['promover' => $promover->values(), 'egresar' => $egresar->values()];
    }

    /**
     * RF-30: cursos del período con estudiantes matriculados (matrícula confirmada) que aún no tienen nota,
     * p. ej. porque el docente no envió el acta desde el Sistema Académico. Solo es un aviso antes de cerrar.
     *
     * @return Collection<int, array{curso: Curso, total: int, faltan: int}>
     */
    public function cursosSinNotas(Periodo $periodo): Collection
    {
        $filas = DB::table('matricula_detalles as d')
            ->join('matriculas as m', 'm.id', '=', 'd.matricula_id')
            ->leftJoin('notas as n', fn ($j) => $j->on('n.estudiante_id', '=', 'm.estudiante_id')
                ->on('n.curso_id', '=', 'd.curso_id')->where('n.periodo_id', '=', $periodo->id))
            ->where('m.periodo_id', $periodo->id)
            ->where('m.estado', EstadoMatricula::CONFIRMADA->value)
            ->where('d.pendiente_pago', false)
            ->groupBy('d.curso_id')
            ->havingRaw('SUM(CASE WHEN n.id IS NULL THEN 1 ELSE 0 END) > 0')
            ->selectRaw('d.curso_id, COUNT(*) as total, SUM(CASE WHEN n.id IS NULL THEN 1 ELSE 0 END) as faltan')
            ->get();

        $cursos = Curso::with('programa')->findMany($filas->pluck('curso_id'))->keyBy('id');

        return $filas->map(fn ($f) => ['curso' => $cursos[$f->curso_id], 'total' => (int) $f->total, 'faltan' => (int) $f->faltan])
            ->sortBy([fn ($a) => $a['curso']->programa->nombre, fn ($a) => $a['curso']->ciclo, fn ($a) => $a['curso']->nombre])
            ->values();
    }

    /**
     * RB-19: cierra el período y aplica el avance de ciclo y el egreso en una sola transacción.
     *
     * @return array{promovidos: int, egresados: int}
     */
    public function cerrar(Periodo $periodo): array
    {
        return DB::transaction(function () use ($periodo) {
            // UPDATE condicional: si dos personas cierran a la vez, solo una aplica el avance de ciclo.
            $cerrado = Periodo::whereKey($periodo->id)
                ->where('estado', '!=', EstadoPeriodo::CERRADO->value)
                ->update(['estado' => EstadoPeriodo::CERRADO->value, 'updated_at' => now()]);
            if ($cerrado === 0) {
                throw new ReglaNegocioException('El período '.$periodo->nombre.' ya está cerrado.');
            }
            $periodo->refresh();

            $cambios = $this->vistaPreviaCierre($periodo);
            foreach ($cambios['promover'] as $m) {
                $m->estudiante->update(['ciclo_actual' => $m->ciclo + 1]);
                $this->auditoria->registrar('promover_ciclo', $m->estudiante, 'Ciclo '.$m->ciclo.' → '.($m->ciclo + 1).' al cerrar '.$periodo->nombre);
            }
            foreach ($cambios['egresar'] as $m) {
                $m->estudiante->update(['estado' => EstadoEstudiante::EGRESADO]);
                $this->auditoria->registrar('egresar', $m->estudiante, 'Completó el ciclo '.$m->ciclo.' en '.$periodo->nombre);
            }

            $resumen = ['promovidos' => $cambios['promover']->count(), 'egresados' => $cambios['egresar']->count()];
            $this->auditoria->registrar('cerrar_periodo', $periodo, $periodo->nombre.': '.$resumen['promovidos'].' pasan de ciclo, '.$resumen['egresados'].' egresan');

            return $resumen;
        });
    }
}
