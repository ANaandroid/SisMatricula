<?php

namespace App\Services;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoNota;
use App\Enums\OrigenNota;
use App\Exceptions\ReglaNegocioException;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Nota;
use App\Models\Periodo;
use Illuminate\Support\Facades\DB;

class NotaService
{
    public function __construct(private AuditoriaService $auditoria) {}

    /** RB-13: aprobado si la nota es mayor o igual a 13. */
    public static function estadoPara(float $nota): EstadoNota
    {
        return $nota >= config('matriculas.nota_minima_aprobatoria') ? EstadoNota::APROBADO : EstadoNota::DESAPROBADO;
    }

    /**
     * RF-20: registra (o corrige) la nota y recalcula la condición del estudiante (RB-11).
     * Con $actaCodigo la nota llega en un acta del Sistema Académico (RF-30); sin él es un registro manual.
     */
    public function registrar(Estudiante $estudiante, Curso $curso, Periodo $periodo, float $valor, ?string $actaCodigo = null): Nota
    {
        if ($curso->programa_id !== $estudiante->programa_id) {
            throw new ReglaNegocioException('El curso no pertenece al programa de estudios del estudiante.');
        }

        return DB::transaction(function () use ($estudiante, $curso, $periodo, $valor, $actaCodigo) {
            $nota = Nota::firstOrNew(['estudiante_id' => $estudiante->id, 'curso_id' => $curso->id, 'periodo_id' => $periodo->id]);
            $anterior = $nota->exists ? (string) $nota->nota : null;
            $nota->fill([
                'nota' => $valor,
                'estado' => self::estadoPara($valor),
                'origen' => $actaCodigo === null ? OrigenNota::MANUAL : OrigenNota::ACADEMICO,
                'acta_codigo' => $actaCodigo,
            ])->save();

            // A4: toda nota registrada o corregida queda en la auditoría (puede retirar al estudiante por RB-11).
            if ($anterior === null || (float) $anterior !== (float) $valor) {
                $this->auditoria->registrar($anterior === null ? 'registrar_nota' : 'corregir_nota', $nota,
                    $curso->nombre.' · '.$periodo->nombre.' · '.($anterior === null ? '' : $anterior.' → ').$valor
                    .($actaCodigo === null ? '' : ' · acta '.$actaCodigo));
            }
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
