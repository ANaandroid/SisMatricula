<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPago;
use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\MotivoRequest;
use App\Models\Pago;
use App\Services\PagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** CU-11 / RF-12: Tesorería confirma o rechaza los pagos. */
class TesoreriaPagoController extends Controller
{
    public function __construct(private PagoService $servicio) {}

    public function index(Request $request): View
    {
        $estado = $request->query('estado', EstadoPago::PENDIENTE->value);
        $pagos = Pago::with(['estudiante.programa', 'periodo', 'matricula'])
            ->when($estado !== 'todos', fn ($q) => $q->where('estado', $estado))
            ->orderBy('fecha_pago')->paginate(20)->withQueryString();

        return view('tesoreria.pagos', ['pagos' => $pagos, 'estado' => $estado, 'estados' => EstadoPago::options()]);
    }

    public function confirmar(Pago $pago): RedirectResponse
    {
        $this->authorize('procesar', $pago);
        try {
            $this->servicio->confirmar($pago);
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pago confirmado.');
    }

    /** M2: deshacer un rechazo equivocado. */
    public function reabrir(MotivoRequest $request, Pago $pago): RedirectResponse
    {
        $this->authorize('procesar', $pago);
        try {
            $this->servicio->reabrir($pago, $request->string('motivo'));
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'El pago volvió a «pendiente»: ya puede revisarlo de nuevo.');
    }

    public function rechazar(MotivoRequest $request, Pago $pago): RedirectResponse
    {
        $this->authorize('procesar', $pago);
        try {
            $this->servicio->rechazar($pago, $request->string('motivo'));
        } catch (ReglaNegocioException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pago rechazado y estudiante notificado.');
    }
}
