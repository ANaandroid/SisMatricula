<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\StoreMatriculaRequest;
use App\Models\FichaNota;
use App\Models\Matricula;
use App\Services\MatriculaService;
use App\Services\PagoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** CU-07: matrícula virtual del estudiante (RF-08, RF-09, RF-10, RF-13, RF-18, RF-19). */
class MatriculaController extends Controller
{
    public function __construct(private MatriculaService $servicio)
    {
    }

    public function index(Request $request): View
    {
        $matriculas = $request->user()->estudiante->matriculas()->with('periodo')->latest('fecha_matricula')->get();

        return view('matriculas.index', compact('matriculas'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $estudiante = $request->user()->estudiante;
        try {
            $datos = $this->servicio->prepararMatricula($estudiante);
        } catch (ReglaNegocioException $e) {
            return redirect()->route('dashboard')->with('error', $e->getMessage());
        }

        if ($datos['existente']) {
            return redirect()->route('matriculas.show', $datos['existente'])->with('info', 'Ya tiene una matrícula en el período '.$datos['periodo']->nombre.'.');
        }

        return view('matriculas.create', $datos + [
            'estudiante' => $estudiante,
            'montos' => config('matriculas.montos'),
        ]);
    }

    public function store(StoreMatriculaRequest $request): RedirectResponse
    {
        try {
            $matricula = $this->servicio->registrar($request->user()->estudiante, $request->input('cursos_repitencia', []));
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pagos.create', $matricula)->with('success', 'Matrícula registrada. Registre su pago para continuar.');
    }

    public function show(Matricula $matricula, PagoService $pagos): View
    {
        $this->authorize('view', $matricula);
        $matricula->load(['periodo', 'estudiante.programa', 'detalles.curso', 'pagos']);

        return view('matriculas.show', [
            'matricula' => $matricula,
            'montos' => $this->servicio->montosRequeridos($matricula),
            'pendientes' => $pagos->conceptosPendientes($matricula),
        ]);
    }

    public function ficha(Matricula $matricula): Response|RedirectResponse
    {
        $this->authorize('view', $matricula);
        try {
            $pdf = $this->servicio->generarFichaPdf($matricula);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $pdf->download('ficha-matricula-'.$matricula->periodo->nombre.'-'.$matricula->estudiante->dni.'.pdf');
    }

    public function fichaNotas(Request $request, FichaNota $ficha): Response
    {
        abort_unless($request->user()->estudiante?->id === $ficha->estudiante_id || ! $request->user()->tieneRol('estudiante'), 403);
        $ficha->load(['estudiante.programa', 'periodo']);

        return Pdf::loadView('pdf.ficha_notas', ['ficha' => $ficha])->stream('ficha-notas-'.$ficha->periodo->nombre.'.pdf');
    }

    public function subsanar(Matricula $matricula, PagoService $pagos): RedirectResponse
    {
        $this->authorize('view', $matricula);
        try {
            $this->servicio->subsanar($matricula, $pagos);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'La matrícula volvió a revisión.');
    }
}
