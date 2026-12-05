<?php

use App\Http\Controllers\Api\V1\ActaController;
use App\Http\Controllers\Api\V1\CatalogoController;
use App\Http\Controllers\Api\V1\MatriculadosController;
use Illuminate\Support\Facades\Route;

/*
 | API v1 para el Sistema Académico (RF-29, RF-30). Documentación: docs/API.md.
 | Autenticación: token Sanctum de un ClienteApi («php artisan integracion:token»), solo desde API_IPS_PERMITIDAS.
 */
Route::prefix('v1')->middleware(['api_ip', 'auth:sanctum', 'cliente_api', 'throttle:120,1'])->group(function () {
    Route::middleware('abilities:catalogos:leer')->group(function () {
        Route::get('/programas', [CatalogoController::class, 'programas']);
        Route::get('/cursos', [CatalogoController::class, 'cursos']);
        Route::get('/periodos', [CatalogoController::class, 'periodos']);
        Route::get('/periodos/{periodo}/matriculados', MatriculadosController::class);
    });

    Route::post('/actas', [ActaController::class, 'store'])->middleware(['abilities:actas:enviar', 'throttle:30,1']);
});
