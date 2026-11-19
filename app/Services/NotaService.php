<?php

namespace App\Services;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoNota;
use App\Exceptions\ReglaNegocioException;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Nota;
use App\Models\Periodo;
use Illuminate\Support\Facades\DB;

class NotaService
{
    public function __construct(private AuditoriaService $auditoria)
    {
    }

    /** RB-13: aprobado si la nota es mayor o igual a 13. */
    public static function estadoPara(float $nota): EstadoNota
    {
        return $nota >= config('matriculas.nota_minima_aprobatoria') ? EstadoNota::APROBADO : EstadoNota::DESAPROBADO;
    }

    /** RF-20: registra (o corrige) la nota y recalcula la condición del estudiante (RB-11). */
    public function registrar(Estudiante $estudiante, Curso $curso, Periodo $periodo, float $valor): Nota
    {
        if ($curso->programa_id !== $estudiante->programa_id) {
            throw new ReglaNegocioException('El curso no pertenece al programa de estudios del estudiante.');
        }

        return DB::transaction(function () use ($estudiante, $curso, $periodo, $valor) {
            $nota = Nota::updateOrCreate(
                ['estudiante_id' => $estudiante->id, 'curso_id' => $curso->id, 'periodo_id' => $periodo->id],
                ['nota' => $valor, 'estado' => self::estadoPara($valor)],
            );
            $this->recalcularCondicion($estudiante);

            return $nota;
        });
    }

    /**
     * RB-11: en los tres años solo se pueden reprobar 4 cursos; con 5 desaprobados
     * pendientes de recuperar el estudiante queda retirado. Aprobar un curso
     * desaprobado reduce el conteo.
     */
    public function recalcularCondicion(Estudiante $estudiante): void
    {
        $pendientes = $estudiante->cursosDesaprobados()->count();

        if ($pendientes > config('matriculas.max_desaprobados_pendientes') && $estudiante->estado === EstadoEstudiante::ACTIVO) {
            $estudiante->update(['estado' => EstadoEstudiante::RETIRADO]);
            $this->auditoria->registrar('retirar_estudiante', $estudiante, "{$pendientes} cursos desaprobados pendientes (RB-11)");
        }
    }
}
