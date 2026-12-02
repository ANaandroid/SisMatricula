<?php

namespace App\Http\Middleware;

use App\Models\ClienteApi;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** RF-29: la API solo la usan sistemas registrados y activos (un cliente desactivado pierde el acceso al instante). */
class ClienteApiActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $cliente = $request->user();
        if (! $cliente instanceof ClienteApi || ! $cliente->estado) {
            return response()->json(['message' => 'Cliente de la API no autorizado.'], 403);
        }

        return $next($request);
    }
}
