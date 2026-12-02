<?php

namespace App\Http\Controllers;

use App\Http\Requests\CursoRequest;
use App\Models\Curso;
use App\Models\Programa;
use App\Services\AuditoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-06: cursos por programa y ciclo (plan de estudios). */
class CursoController extends Controller
{
    public function index(Request $request): View
    {
        $cursos = Curso::with('programa')
            ->when($request->integer('programa_id'), fn ($q, $v) => $q->where('programa_id', $v))
            ->when($request->integer('ciclo'), fn ($q, $v) => $q->where('ciclo', $v))
            ->orderBy('programa_id')->orderBy('ciclo')->orderBy('nombre')
            ->paginate(15)->withQueryString();

        return view('cursos.index', ['cursos' => $cursos, 'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id')]);
    }

    public function create(): View
    {
        return view('cursos.form', ['curso' => new Curso(['estado' => true]), 'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id')]);
    }

    public function store(CursoRequest $request): RedirectResponse
    {
        $curso = Curso::create($request->validated() + ['estado' => $request->boolean('estado')]);
        app(AuditoriaService::class)->registrar('crear_curso', $curso, $curso->nombre);

        return redirect()->route('cursos.index')->with('success', 'Curso registrado.');
    }

    public function edit(Curso $curso): View
    {
        return view('cursos.form', ['curso' => $curso, 'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id')]);
    }

    public function update(CursoRequest $request, Curso $curso): RedirectResponse
    {
        $curso->update($request->validated() + ['estado' => $request->boolean('estado')]);
        app(AuditoriaService::class)->registrarCambios('actualizar_curso', $curso);

        return redirect()->route('cursos.index')->with('success', 'Curso actualizado.');
    }

    public function destroy(Curso $curso): RedirectResponse
    {
        if ($curso->detalles()->exists() || $curso->notas()->exists()) {
            return back()->with('error', 'El curso tiene matrículas o notas; desactívelo en lugar de eliminarlo.');
        }
        app(AuditoriaService::class)->registrar('eliminar_curso', $curso, $curso->nombre);
        $curso->delete();

        return back()->with('success', 'Curso eliminado.');
    }
}
