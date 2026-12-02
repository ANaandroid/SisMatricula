<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActaRequest;
use App\Models\ClienteApi;
use App\Services\ActaService;
use Illuminate\Http\JsonResponse;

/** RF-30: recepción de actas de notas del Sistema Académico. */
class ActaController extends Controller
{
    public function store(ActaRequest $request, ActaService $actas): JsonResponse
    {
        /** @var ClienteApi $cliente */
        $cliente = $request->user();
        ['acta' => $acta, 'repetida' => $repetida] = $actas->recibir($cliente, $request->validated());

        return response()->json([
            'message' => $repetida ? 'El acta ya había sido recibida; no se registró nada de nuevo.' : 'Acta registrada.',
            'data' => [
                'codigo' => $acta->codigo,
                'recibida_en' => $acta->created_at->toIso8601String(),
                'repetida' => $repetida,
                'notas' => $acta->resultado,
            ],
        ], $repetida ? 200 : 201);
    }
}
