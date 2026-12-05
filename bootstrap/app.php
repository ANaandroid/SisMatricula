<?php

use App\Exceptions\ActaRechazadaException;
use App\Exceptions\ReglaNegocioException;
use App\Http\Middleware\ClienteApiActivo;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\IpPermitidaApi;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'activo' => EnsureUserIsActive::class,
            'abilities' => CheckAbilities::class,
            'cliente_api' => ClienteApiActivo::class,
            'api_ip' => IpPermitidaApi::class,
        ]);
        // Fase 7.3: la lista de IP va antes que la autenticación. Laravel ordena «Authenticate» por prioridad y,
        // sin esto, una IP ajena recibía 401 (y podía probar tokens) en lugar de 403.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, IpPermitidaApi::class);
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->api(append: [SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // La API siempre responde JSON, también en errores (401, 403, 404, 422, 429).
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(function (ReglaNegocioException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null; // en la web lo manejan los controladores
            }

            return response()->json(array_filter([
                'message' => $e->getMessage(),
                'errores' => $e instanceof ActaRechazadaException ? $e->errores : null,
            ]), $e instanceof ActaRechazadaException ? $e->estado : 422);
        });
    })->create();
