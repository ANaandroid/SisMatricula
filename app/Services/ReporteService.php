<?php

namespace App\Services;

use App\Enums\EstadoPago;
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

    /** @return Collection<string, int> estado => total */
    public function resumenPorEstado(array $filtros): Collection
    {
        return $this->matriculas($filtros)->get()->groupBy(fn ($m) => $m->estado->label())->map->count();
    }

    /** Ingresos confirmados agrupados por tipo de pago y por programa. */
    public function ingresos(?int $periodoId): array
    {
        $pagos = Pago::query()
            ->with('estudiante.programa')
            ->where('estado', EstadoPago::CONFIRMADO->value)
            ->when($periodoId, fn ($q, $v) => $q->where('periodo_id', $v))
            ->get();

        return [
            'porTipo' => $pagos->groupBy(fn ($p) => $p->tipo->label())->map(fn ($g) => (float) $g->sum('monto')),
            'porPrograma' => $pagos->groupBy(fn ($p) => $p->estudiante->programa->nombre)->map(fn ($g) => (float) $g->sum('monto')),
            'total' => (float) $pagos->sum('monto'),
            'cantidad' => $pagos->count(),
        ];
    }
}
