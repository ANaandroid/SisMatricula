<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProgramaRequest;
use App\Models\Programa;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** RF-05: programas de estudio. */
class ProgramaController extends Controller
{
    public function index(): View
    {
        return view('programas.index', ['programas' => Programa::withCount(['cursos', 'estudiantes'])->orderBy('nombre')->get()]);
    }

    public function create(): View
    {
        return view('programas.form', ['programa' => new Programa(['duracion_ciclos' => 6, 'estado' => true])]);
    }

    public function store(ProgramaRequest $request): RedirectResponse
    {
        $programa = Programa::create($request->validated() + ['estado' => $request->boolean('estado')]);
        app(AuditoriaService::class)->registrar('crear_programa', $programa, $programa->nombre);

        return redirect()->route('programas.index')->with('success', 'Programa registrado.');
    }

    public function edit(Programa $programa): View
    {
        return view('programas.form', compact('programa'));
    }

    public function update(ProgramaRequest $request, Programa $programa): RedirectResponse
    {
        $programa->update($request->validated() + ['estado' => $request->boolean('estado')]);
        app(AuditoriaService::class)->registrarCambios('actualizar_programa', $programa);

        return redirect()->route('programas.index')->with('success', 'Programa actualizado.');
    }

    public function destroy(Programa $programa): RedirectResponse
    {
        if ($programa->estudiantes()->exists() || $programa->cursos()->exists()) {
            return back()->with('error', 'No se elimina un programa con estudiantes o cursos (RF-05). Puede desactivarlo.');
        }
        app(AuditoriaService::class)->registrar('eliminar_programa', $programa, $programa->nombre);
        $programa->delete();

        return back()->with('success', 'Programa eliminado.');
    }
}
