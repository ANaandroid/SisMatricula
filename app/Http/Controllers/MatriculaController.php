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

    /** Pantalla de confirmación: muestra el resumen antes de crear la matrícula. */
    public function revisar(StoreMatriculaRequest $request): View|RedirectResponse
    {
        $estudiante = $request->user()->estudiante;
        try {
            $resumen = $this->servicio->resumen($estudiante, $request->input('cursos_repitencia', []));
        } catch (ReglaNegocioException $e) {
            return redirect()->route('matriculas.create')->withInput()->with('error', $e->getMessage());
        }
        if ($resumen['datos']['existente']) {
            return redirect()->route('matriculas.show', $resumen['datos']['existente']);
        }

        return view('matriculas.revisar', $resumen['datos'] + [
            'estudiante' => $estudiante,
            'repitencia' => $resumen['repitencia'],
            'montos' => $resumen['montos'],
            'accion' => route('matriculas.store'),
            'volver' => route('matriculas.create'),
        ]);
    }

    /** RF-21: modificar los cursos de repitencia (RB-16). */
    public function edit(Matricula $matricula): View|RedirectResponse
    {
        $this->authorize('modificar', $matricula);
        if (! $this->servicio->puedeModificar($matricula)) {
            return redirect()->route('matriculas.show', $matricula)->with('error', 'Esta matrícula ya no se puede modificar (RB-16).');
        }
        try {
            $datos = $this->servicio->prepararMatricula($matricula->estudiante);
        } catch (ReglaNegocioException $e) {
            return redirect()->route('matriculas.show', $matricula)->with('error', $e->getMessage());
        }

        return view('matriculas.create', $datos + [
            'estudiante' => $matricula->estudiante,
            'montos' => config('matriculas.montos'),
            'matricula' => $matricula,
            'elegidos' => $matricula->detalles()->where('tipo', 'repitencia')->pluck('curso_id')->all(),
        ]);
    }

    public function update(StoreMatriculaRequest $request, Matricula $matricula): RedirectResponse
    {
        $this->authorize('modificar', $matricula);
        try {
            $this->servicio->modificar($matricula, $request->input('cursos_repitencia', []));
        } catch (ReglaNegocioException $e) {
            return redirect()->route('matriculas.show', $matricula)->with('error', $e->getMessage());
        }

        return redirect()->route('pagos.create', $matricula)->with('success', 'Cursos actualizados. Los montos se recalcularon.');
    }

    /** RF-21: retirar el voucher en verificación (RB-16). */
    public function retirarPago(Matricula $matricula, PagoService $pagos): RedirectResponse
    {
        $this->authorize('modificar', $matricula);
        try {
            $pagos->retirar($matricula);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('matriculas.show', $matricula)->with('success', 'Comprobante quitado. Su depósito no se pierde: vuelva a registrar el voucher con los datos correctos o modifique sus cursos.');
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
            'puedeModificar' => $this->servicio->puedeModificar($matricula),
            'puedeRetirar' => ($matricula->estado->value === 'pendiente'
                && $matricula->pagos->contains(fn ($p) => $p->estado->value === 'pendiente')
                && ! $matricula->pagos->contains(fn ($p) => $p->estado->value === 'confirmado'))
                || ($pagos->enAmpliacion($matricula) && $matricula->pagos->contains(fn ($p) => $p->tipo->value === 'repitencia' && $p->estado->value === 'pendiente')),
            'ampliacion' => $pagos->enAmpliacion($matricula),
            'porPagarAmpliacion' => $pagos->conceptosAmpliacion($matricula),
            'puedeAgregar' => $this->servicio->cursosParaAgregar($matricula)->isNotEmpty(),
        ]);
    }

    /** RF-27: elegir cursos de repitencia para agregar a una matrícula pagada o confirmada (RB-18). */
    public function repitencia(Matricula $matricula): View|RedirectResponse
    {
        $this->authorize('modificar', $matricula);
        $disponibles = $this->servicio->cursosParaAgregar($matricula);
        if ($disponibles->isEmpty()) {
            return redirect()->route('matriculas.show', $matricula)->with('error', 'No hay cursos de repitencia por agregar a esta matrícula, o está fuera de las fechas de matrícula (RB-18).');
        }

        return view('matriculas.repitencia', [
            'matricula' => $matricula->load('periodo'),
            'disponibles' => $disponibles,
            'porCredito' => (float) config('matriculas.montos.repitencia_por_credito'),
        ]);
    }

    public function agregarRepitencia(Request $request, Matricula $matricula): RedirectResponse
    {
        $this->authorize('modificar', $matricula);
        $request->validate(['cursos_repitencia' => ['required', 'array', 'min:1'], 'cursos_repitencia.*' => ['integer']],
            ['cursos_repitencia.required' => 'Elija al menos un curso de repitencia.']);
        try {
            $this->servicio->agregarRepitencia($matricula, $request->input('cursos_repitencia', []));
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }
        if (! $matricula->detallesPorPagar()->exists()) {
            return redirect()->route('matriculas.show', $matricula)->with('success', 'Cursos de repitencia agregados a su matrícula.');
        }

        return redirect()->route('pagos.create', $matricula)->with('success', 'Cursos agregados. Pague solo la repitencia para que se sumen a su matrícula.');
    }

    public function cancelarRepitencia(Matricula $matricula): RedirectResponse
    {
        $this->authorize('modificar', $matricula);
        try {
            $this->servicio->cancelarAmpliacion($matricula);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('matriculas.show', $matricula)->with('success', 'Se quitaron los cursos de repitencia pendientes de pago.');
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
