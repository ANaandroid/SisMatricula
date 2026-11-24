<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Configuracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** RF-22: el Administrador define dónde paga el estudiante (Yape/Plin, cuenta bancaria, QR). */
class ConfiguracionPagoController extends Controller
{
    public function edit(): View
    {
        return view('configuracion.pagos', ['datos' => Configuracion::datosPago()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'yape_numero' => ['nullable', 'regex:/^9\d{8}$/'],
            'yape_titular' => ['nullable', 'string', 'max:100'],
            'banco_nombre' => ['nullable', 'string', 'max:60'],
            'banco_cuenta' => ['nullable', 'string', 'max:30'],
            'banco_cci' => ['nullable', 'digits:20'],
            'banco_titular' => ['nullable', 'string', 'max:100'],
            'pago_instrucciones' => ['nullable', 'string', 'max:500'],
            'pago_qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'quitar_qr' => ['nullable', 'boolean'],
        ], [
            'yape_numero.regex' => 'El número de Yape/Plin debe tener 9 dígitos y empezar con 9.',
        ], [
            'yape_numero' => 'número de Yape/Plin', 'banco_cci' => 'CCI', 'pago_qr' => 'imagen del QR',
        ]);

        foreach (['yape_numero', 'yape_titular', 'banco_nombre', 'banco_cuenta', 'banco_cci', 'banco_titular', 'pago_instrucciones'] as $clave) {
            Configuracion::guardar($clave, $datos[$clave] ?? null);
        }

        $anterior = Configuracion::valor('pago_qr');
        if ($request->hasFile('pago_qr') || $request->boolean('quitar_qr')) {
            if ($anterior) {
                Storage::disk('local')->delete($anterior);
            }
            Configuracion::guardar('pago_qr', $request->hasFile('pago_qr') ? $request->file('pago_qr')->store('configuracion', 'local') : null);
        }

        Auditoria::create(['user_id' => $request->user()->id, 'accion' => 'actualizar_datos_pago', 'entidad' => 'Configuracion', 'detalle' => 'Yape/Plin: '.($datos['yape_numero'] ?? '—')]);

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
