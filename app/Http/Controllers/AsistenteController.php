<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Services\AsistenteService;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-25: chat del asistente virtual (solo estudiantes). El historial vive en la sesión. */
class AsistenteController extends Controller
{
    public function index(Request $request): View
    {
        return view('asistente.index', [
            'historial' => $request->session()->get('asistente', []),
            'consentido' => $request->user()->asistente_consentido_at !== null,
        ]);
    }

    /** A5 (Ley 29733): consentimiento previo, informado y expreso para enviar datos a Google Gemini. */
    public function consentir(Request $request, AuditoriaService $auditoria): RedirectResponse
    {
        $request->validate(['acepto' => ['accepted']], ['acepto.accepted' => 'Para usar el asistente debe aceptar el tratamiento descrito.']);
        $request->user()->forceFill(['asistente_consentido_at' => now()])->save();
        $auditoria->registrar('consentir_asistente', $request->user());

        return redirect()->route('asistente');
    }

    public function revocar(Request $request, AuditoriaService $auditoria): RedirectResponse
    {
        $request->user()->forceFill(['asistente_consentido_at' => null])->save();
        $request->session()->forget('asistente');
        $auditoria->registrar('revocar_asistente', $request->user());

        return redirect()->route('asistente')->with('success', 'Retiró su consentimiento: el asistente ya no enviará sus datos.');
    }

    public function preguntar(Request $request, AsistenteService $asistente): JsonResponse
    {
        if ($request->user()->asistente_consentido_at === null) {
            return response()->json(['error' => 'Primero acepte las condiciones de uso del asistente.'], 403);
        }
        $datos = $request->validate(['pregunta' => ['required', 'string', 'min:2', 'max:500']]);
        $historial = $request->session()->get('asistente', []);

        try {
            $respuesta = $asistente->responder($request->user()->estudiante, $datos['pregunta'], $historial);
        } catch (ReglaNegocioException $e) {
            return response()->json(['error' => $e->getMessage()], 503);
        }

        $historial[] = ['rol' => 'usuario', 'texto' => $datos['pregunta']];
        $historial[] = ['rol' => 'modelo', 'texto' => $respuesta];
        $request->session()->put('asistente', array_slice($historial, -2 * AsistenteService::MAX_TURNOS));

        return response()->json(['respuesta' => $respuesta]);
    }

    public function reiniciar(Request $request): JsonResponse
    {
        $request->session()->forget('asistente');

        return response()->json(['ok' => true]);
    }
}
