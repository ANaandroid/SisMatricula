<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPeriodo;
use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\PeriodoRequest;
use App\Models\Periodo;
use App\Services\AuditoriaService;
use App\Services\PeriodoService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** RF-03 y RF-04: períodos académicos. */
class PeriodoController extends Controller
{
    public function index(): View
    {
        return view('periodos.index', ['periodos' => Periodo::orderByDesc('fecha_inicio')->paginate(10)]);
    }

    public function create(): View
    {
        return view('periodos.form', ['periodo' => new Periodo]);
    }

    public function store(PeriodoRequest $request): RedirectResponse
    {
        $periodo = Periodo::create($request->validated() + ['estado' => EstadoPeriodo::INACTIVO]);
        app(AuditoriaService::class)->registrar('crear_periodo', $periodo, $periodo->nombre);

        return redirect()->route('periodos.index')->with('success', 'Período registrado.');
    }

    public function edit(Periodo $periodo): View
    {
        return view('periodos.form', compact('periodo'));
    }

    public function update(PeriodoRequest $request, Periodo $periodo): RedirectResponse
    {
        $periodo->update($request->validated());
        app(AuditoriaService::class)->registrarCambios('actualizar_periodo', $periodo);

        return redirect()->route('periodos.index')->with('success', 'Período actualizado.');
    }

    public function destroy(Periodo $periodo): RedirectResponse
    {
        if ($periodo->estado === EstadoPeriodo::ACTIVO) {
            return back()->with('error', 'No se puede eliminar el período activo. Ciérrelo o active otro primero.');
        }
        if ($periodo->matriculas()->exists()) {
            return back()->with('error', 'No se puede eliminar el período '.$periodo->nombre.': tiene matrículas registradas.');
        }
        try {
            DB::transaction(function () use ($periodo) {
                app(AuditoriaService::class)->registrar('eliminar_periodo', $periodo, $periodo->nombre);
                $periodo->delete();
            });
        } catch (QueryException) {
            return back()->with('error', 'No se puede eliminar un período con matrículas, pagos o notas.');
        }

        return back()->with('success', 'Período eliminado.');
    }

    public function activar(Periodo $periodo, PeriodoService $servicio): RedirectResponse
    {
        try {
            $servicio->activar($periodo);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Período {$periodo->nombre} activado; los demás quedaron inactivos.");
    }

    /** RB-19: vista previa de quiénes pasan de ciclo y quiénes egresan antes de cerrar. */
    public function confirmarCierre(Periodo $periodo, PeriodoService $servicio): View|RedirectResponse
    {
        if ($periodo->estado === EstadoPeriodo::CERRADO) {
            return redirect()->route('periodos.index')->with('error', 'El período '.$periodo->nombre.' ya está cerrado.');
        }

        return view('periodos.cerrar', ['periodo' => $periodo, 'sinNotas' => $servicio->cursosSinNotas($periodo)] + $servicio->vistaPreviaCierre($periodo));
    }

    public function cerrar(Periodo $periodo, PeriodoService $servicio): RedirectResponse
    {
        try {
            $resumen = $servicio->cerrar($periodo);
        } catch (ReglaNegocioException $e) {
            return redirect()->route('periodos.index')->with('error', $e->getMessage());
        }

        return redirect()->route('periodos.index')->with('success', "Período {$periodo->nombre} cerrado: {$resumen['promovidos']} estudiante(s) pasaron de ciclo y {$resumen['egresados']} egresaron.");
    }
}
