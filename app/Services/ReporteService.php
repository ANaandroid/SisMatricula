<?php

namespace App\Services;

use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Enums\TipoPago;
use App\Models\Matricula;
use App\Models\Pago;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** RF-14 y RF-15: consultas consolidadas. */
class ReporteService
{
    public function matriculas(array $filtros): Builder
    {
        return Matricula::query()
            ->with(['estudiante.programa', 'periodo'])
            ->when($filtros['periodo_id'] ?? null, fn ($q, $v) => $q->where('periodo_id', $v))
            ->when($filtros['ciclo'] ?? null, fn ($q, $v) => $q->where('ciclo', $v))
            ->when($filtros['estado'] ?? null, fn ($q, $v) => $q->where('estado', $v))
            ->when($filtros['programa_id'] ?? null, fn ($q, $v) => $q->whereHas('estudiante', fn ($e) => $e->where('programa_id', $v)))
            ->orderBy('ciclo')
            ->orderBy('id'); // orden estable: necesario para leer por lotes sin repetir ni saltar filas
    }

    /**
     * Cuenta en la base de datos (sin cargar las matrículas en memoria).
     *
     * @return Collection<string, int> etiqueta del estado => total, en el orden del flujo
     */
    public function resumenPorEstado(array $filtros): Collection
    {
        $totales = $this->matriculas($filtros)->reorder()->toBase()
            ->selectRaw('estado, COUNT(*) as total')->groupBy('estado')
            ->pluck('total', 'estado');

        return collect(EstadoMatricula::cases())
            ->filter(fn (EstadoMatricula $e) => isset($totales[$e->value]))
            ->mapWithKeys(fn (EstadoMatricula $e) => [$e->label() => (int) $totales[$e->value]]);
    }

    /** Ingresos confirmados agrupados por tipo de pago y por programa. */
    public function ingresos(?int $periodoId): array
    {
        // Sumas hechas por la base de datos: no se cargan todos los pagos en memoria.
        $confirmados = fn () => Pago::query()->toBase()
            ->where('pagos.estado', EstadoPago::CONFIRMADO->value)
            ->when($periodoId, fn ($q, $v) => $q->where('pagos.periodo_id', $v));

        $porTipo = $confirmados()->selectRaw('tipo, SUM(monto) as total')->groupBy('tipo')->pluck('total', 'tipo');
        $porPrograma = $confirmados()
            ->join('estudiantes', 'estudiantes.id', '=', 'pagos.estudiante_id')
            ->join('programas', 'programas.id', '=', 'estudiantes.programa_id')
            ->selectRaw('programas.nombre as programa, SUM(pagos.monto) as total')
            ->groupBy('programas.nombre')->orderBy('programas.nombre')
            ->pluck('total', 'programa');
        $totales = $confirmados()->selectRaw('COUNT(*) as cantidad, COALESCE(SUM(monto), 0) as total')->first();

        return [
            'porTipo' => collect(TipoPago::cases())
                ->filter(fn (TipoPago $t) => isset($porTipo[$t->value]))
                ->mapWithKeys(fn (TipoPago $t) => [$t->label() => (float) $porTipo[$t->value]]),
            'porPrograma' => $porPrograma->map(fn ($total) => (float) $total),
            'total' => (float) $totales->total,
            'cantidad' => (int) $totales->cantidad,
        ];
    }
}
