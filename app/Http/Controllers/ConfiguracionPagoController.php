<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfiguracionPagoRequest;
use App\Models\Configuracion;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** RF-22: el Administrador define dónde paga el estudiante (Yape/Plin, cuenta bancaria, QR). */
class ConfiguracionPagoController extends Controller
{
    public function edit(): View
    {
        return view('configuracion.pagos', ['datos' => Configuracion::datosPago(), 'montos' => Configuracion::montos()]);
    }

    public function update(ConfiguracionPagoRequest $request, AuditoriaService $auditoria): RedirectResponse
    {
        $datos = $request->validated();

        foreach (['yape_numero', 'yape_titular', 'banco_nombre', 'banco_cuenta', 'banco_cci', 'banco_titular', 'pago_instrucciones'] as $clave) {
            Configuracion::guardar($clave, $datos[$clave] ?? null);
        }

        // RB-12 / B2: las tarifas nuevas se aplican a las matrículas que se registren desde ahora.
        $montosAntes = Configuracion::montos();
        foreach (array_keys(Configuracion::MONTOS) as $clave) {
            if (array_key_exists($clave, $datos)) {
                Configuracion::guardar($clave, number_format((float) $datos[$clave], 2, '.', ''));
            }
        }
        $montosDespues = Configuracion::montos();
        if ($montosAntes !== $montosDespues) {
            $auditoria->registrar('actualizar_montos', 'Configuracion', collect($montosDespues)
                ->map(fn ($v, $k) => $k.': '.number_format($montosAntes[$k], 2).' → '.number_format($v, 2))
                ->filter(fn ($t, $k) => $montosAntes[$k] !== $montosDespues[$k])->implode('; '));
        }

        $anterior = Configuracion::valor('pago_qr');
        if ($request->hasFile('pago_qr') || $request->boolean('quitar_qr')) {
            if ($anterior) {
                Storage::disk('local')->delete($anterior);
            }
            Configuracion::guardar('pago_qr', $request->hasFile('pago_qr') ? $request->file('pago_qr')->store('configuracion', 'local') : null);
        }

        $auditoria->registrar('actualizar_datos_pago', 'Configuracion', 'Yape/Plin: '.($datos['yape_numero'] ?? '—'));

        return back()->with('success', 'Datos de pago actualizados.');
    }

    /** Imagen del QR (almacenamiento privado; visible para usuarios autenticados). */
    public function qr(): StreamedResponse
    {
        $ruta = Configuracion::valor('pago_qr');
        abort_unless($ruta && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response($ruta);
    }
}
