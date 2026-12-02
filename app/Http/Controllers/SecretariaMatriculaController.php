<?php

namespace App\Http\Controllers;

use App\Enums\EstadoMatricula;
use App\Enums\Rol;
use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\MotivoRequest;
use App\Models\Matricula;
use App\Models\Periodo;
use App\Services\MatriculaService;
use App\Services\PagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CU-12 / RF-17: Secretaría Académica confirma, observa o anula matrículas. */
class SecretariaMatriculaController extends Controller
{
    public function __construct(private MatriculaService $servicio) {}

    public function index(Request $request): View
    {
        $estado = $request->query('estado', EstadoMatricula::PAGADA->value);
        $periodoId = $request->integer('periodo_id') ?: Periodo::activo()->value('id');

        $matriculas = Matricula::with(['estudiante.programa', 'periodo'])
            ->withCount('detalles')
            ->when($periodoId, fn ($q, $v) => $q->where('periodo_id', $v))
            ->when($estado !== 'todos', fn ($q) => $q->where('estado', $estado))
            ->orderBy('fecha_matricula')->paginate(20)->withQueryString();

        return view('secretaria.matriculas', [
            'matriculas' => $matriculas,
            'estado' => $estado,
            'estados' => EstadoMatricula::options(),
            'periodos' => Periodo::orderByDesc('fecha_inicio')->pluck('nombre', 'id'),
            'periodoId' => $periodoId,
        ]);
    }

    public function confirmar(Matricula $matricula): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->servicio->confirmar($matricula), 'Matrícula confirmada; la ficha PDF ya está disponible.');
    }

    public function observar(MotivoRequest $request, Matricula $matricula): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->servicio->observar($matricula, $request->string('motivo')), 'Matrícula observada.');
    }

    public function anular(MotivoRequest $request, Matricula $matricula): RedirectResponse
    {
        return $this->ejecutar(fn () => $this->servicio->anular($matricula, $request->string('motivo'), $request->user()), 'Matrícula anulada.');
    }

    /** A3: solo el Administrador rehabilita una matrícula anulada. */
    public function reabrir(MotivoRequest $request, Matricula $matricula, PagoService $pagos): RedirectResponse
    {
        abort_unless($request->user()->tieneRol(Rol::ADMIN), 403);

        return $this->ejecutar(fn () => $this->servicio->reabrir($matricula, $request->string('motivo'), $pagos), 'Matrícula reabierta.');
    }

    private function ejecutar(callable $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion();
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $mensaje);
    }
}
