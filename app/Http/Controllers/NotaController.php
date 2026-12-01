<?php

namespace App\Http\Controllers;

use App\Enums\EstadoEstudiante;
use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\NotaRequest;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Periodo;
use App\Services\NotaService;
use Illuminate\Http\RedirectResponse;

/** RF-20: registro de notas por curso y período. */
class NotaController extends Controller
{
    public function store(NotaRequest $request, Estudiante $estudiante, NotaService $servicio): RedirectResponse
    {
        try {
            $nota = $servicio->registrar(
                $estudiante,
                Curso::findOrFail($request->integer('curso_id')),
                Periodo::findOrFail($request->integer('periodo_id')),
                (float) $request->input('nota'),
            );
        } catch (ReglaNegocioException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $mensaje = 'Nota registrada: '.$nota->estado->label().'.';
        if ($estudiante->refresh()->estado === EstadoEstudiante::RETIRADO) {
            $mensaje .= ' El estudiante quedó RETIRADO por tener 5 cursos desaprobados pendientes (RB-11).';
        }

        return back()->with('success', $mensaje);
    }
}
