<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Services\AsistenteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-25: chat del asistente virtual (solo estudiantes). El historial vive en la sesión. */
class AsistenteController extends Controller
{
    public function index(Request $request): View
    {
        return view('asistente.index', ['historial' => $request->session()->get('asistente', [])]);
    }

    public function preguntar(Request $request, AsistenteService $asistente): JsonResponse
    {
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
