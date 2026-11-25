<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPeriodo;
use App\Http\Requests\PeriodoRequest;
use App\Models\Periodo;
use App\Services\PeriodoService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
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
        return view('periodos.form', ['periodo' => new Periodo()]);
    }

    public function store(PeriodoRequest $request): RedirectResponse
    {
        Periodo::create($request->validated() + ['estado' => EstadoPeriodo::INACTIVO]);

        return redirect()->route('periodos.index')->with('success', 'Período registrado.');
    }

    public function edit(Periodo $periodo): View
    {
        return view('periodos.form', compact('periodo'));
    }

    public function update(PeriodoRequest $request, Periodo $periodo): RedirectResponse
    {
        $periodo->update($request->validated());

        return redirect()->route('periodos.index')->with('success', 'Período actualizado.');
    }

    public function destroy(Periodo $periodo): RedirectResponse
    {
        if ($periodo->estado === \App\Enums\EstadoPeriodo::ACTIVO) {
            return back()->with('error', 'No se puede eliminar el período activo. Ciérrelo o active otro primero.');
        }
        if ($periodo->matriculas()->exists()) {
            return back()->with('error', 'No se puede eliminar el período '.$periodo->nombre.': tiene matrículas registradas.');
        }
        try {
            $periodo->delete();
        } catch (QueryException) {
            return back()->with('error', 'No se puede eliminar un período con matrículas, pagos o notas.');
        }

        return back()->with('success', 'Período eliminado.');
    }

    public function activar(Periodo $periodo, PeriodoService $servicio): RedirectResponse
    {
        $servicio->activar($periodo);

        return back()->with('success', "Período {$periodo->nombre} activado; los demás quedaron inactivos.");
    }

    public function cerrar(Periodo $periodo): RedirectResponse
    {
        $periodo->update(['estado' => EstadoPeriodo::CERRADO]);

        return back()->with('success', "Período {$periodo->nombre} cerrado.");
    }
}
