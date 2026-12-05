<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fase 7.3: la API solo atiende a las IP de la lista (API_IPS_PERMITIDAS, acepta rangos CIDR).
 * Usa la IP de la conexión (REMOTE_ADDR), nunca X-Forwarded-For: esa cabecera la escribe el cliente
 * y se puede falsificar. Va antes del token: una IP ajena no llega ni a probar credenciales.
 */
class IpPermitidaApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = (string) $request->server('REMOTE_ADDR');
        $permitidas = config('matriculas.api.ips_permitidas');

        if ($ip === '' || $permitidas === [] || ! IpUtils::checkIp($ip, $permitidas)) {
            // Se le dice su propia IP (no es un secreto para quien llama): así se sabe cuál agregar a la lista.
            return response()->json(['message' => "Acceso a la API no permitido desde esta dirección ({$ip})."], 403);
        }

        return $next($request);
    }
}
