<?php

namespace App\Http\Controllers;

use App\Services\FichaMatriculaService;
use Illuminate\View\View;

/** RF-23: verificación pública de la autenticidad de una ficha de matrícula (QR del PDF). */
class VerificacionController extends Controller
{
    public function __invoke(string $codigo): View
    {
        $matricula = FichaMatriculaService::porCodigo($codigo);
        $matricula?->load(['estudiante.programa', 'periodo']);

        return view('verificar', ['matricula' => $matricula, 'codigo' => strtoupper($codigo)]);
    }
}
