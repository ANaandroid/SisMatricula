<?php

namespace App\Http\Controllers;

use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Models\Estudiante;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\Periodo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-16: indicadores diferenciados por rol. */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $periodo = Periodo::activo()->first();
        $datos = ['periodo' => $periodo];

        if ($user->tieneRol(Rol::ESTUDIANTE)) {
            $estudiante = $user->estudiante;
            $datos['estudiante'] = $estudiante;
            $datos['matricula'] = $periodo && $estudiante ? $estudiante->matriculas()->where('periodo_id', $periodo->id)->first() : null;
            $datos['desaprobados'] = $estudiante?->cursosDesaprobados()->count() ?? 0;
        } else {
            $enPeriodo = fn ($q) => $periodo ? $q->where('periodo_id', $periodo->id) : $q;
            // Una sola consulta agrupada para los tres indicadores de matrículas.
            $porEstado = $enPeriodo(Matricula::query())->toBase()
                ->selectRaw('estado, COUNT(*) as total')->groupBy('estado')->pluck('total', 'estado');
            $datos['totales'] = [
                'estudiantes' => Estudiante::count(),
                'matriculas' => (int) $porEstado->sum(),
                'confirmadas' => (int) ($porEstado[EstadoMatricula::CONFIRMADA->value] ?? 0),
                'por_confirmar' => (int) ($porEstado[EstadoMatricula::PAGADA->value] ?? 0),
                'pagos_pendientes' => Pago::where('estado', EstadoPago::PENDIENTE->value)->count(),
                'ingresos' => (float) $enPeriodo(Pago::query())->where('estado', EstadoPago::CONFIRMADO->value)->sum('monto'),
            ];
        }

        return view('dashboard', $datos);
    }
}
