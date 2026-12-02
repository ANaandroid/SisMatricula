<?php

namespace App\Http\Controllers;

use App\Enums\TipoDetalle;
use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\StorePagoRequest;
use App\Models\Configuracion;
use App\Models\Matricula;
use App\Models\Pago;
use App\Services\PagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CU-10 / RF-11: el estudiante registra su pago con voucher. */
class PagoController extends Controller
{
    public function __construct(private PagoService $servicio) {}

    public function index(Request $request): View
    {
        $pagos = $request->user()->estudiante->pagos()->with('periodo')->latest('fecha_pago')->get();

        return view('pagos.index', compact('pagos'));
    }

    public function create(Matricula $matricula): View
    {
        $this->authorize('modificar', $matricula);
        $matricula->load(['periodo', 'pagos']);

        return view('pagos.create', [
            'matricula' => $matricula,
            'conceptos' => $this->servicio->porPagar($matricula),
            'ampliacion' => $this->servicio->enAmpliacion($matricula),
            'costoRepitencia' => Configuracion::montos()['repitencia_por_credito'],
            'repitencias' => $matricula->detalles()->where('tipo', TipoDetalle::REPITENCIA->value)->count(),
        ]);
    }

    public function store(StorePagoRequest $request): RedirectResponse
    {
        $matricula = Matricula::findOrFail($request->integer('matricula_id'));
        $this->authorize('modificar', $matricula);
        try {
            $this->servicio->registrar($matricula, $request->string('n_operacion'), $request->file('comprobante'));
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('matriculas.show', $matricula)->with('success', 'Pago registrado. Tesorería verificará su comprobante.');
    }

    /** Descarga del voucher desde el almacenamiento privado (PagoPolicy). */
    public function comprobante(Pago $pago): StreamedResponse
    {
        $this->authorize('view', $pago);
        abort_unless(Storage::disk('local')->exists($pago->comprobante), 404);

        // B5: se muestra en el navegador (Tesorería lo revisa sin descargarlo). Solo hay JPG, PNG o PDF validados
        // al subirlos, y la cabecera nosniff impide que se interprete como otro tipo.
        return Storage::disk('local')->response($pago->comprobante, 'voucher-'.$pago->id.'.'.pathinfo($pago->comprobante, PATHINFO_EXTENSION));
    }
}
