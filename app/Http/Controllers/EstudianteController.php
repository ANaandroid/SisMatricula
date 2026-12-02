<?php

namespace App\Http\Controllers;

use App\Enums\EstadoEstudiante;
use App\Enums\Rol;
use App\Enums\TipoIngreso;
use App\Http\Requests\EstudianteRequest;
use App\Models\Estudiante;
use App\Models\Periodo;
use App\Models\Programa;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\NotificacionService;
use App\Services\SesionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** RF-07: estudiantes (Secretaría Académica y Administrador). */
class EstudianteController extends Controller
{
    public function __construct(
        private AuditoriaService $auditoria,
        private SesionService $sesiones,
        private NotificacionService $notificaciones,
    ) {}

    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));
        $estudiantes = Estudiante::with('programa')
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('dni', 'like', "%{$buscar}%")
                ->orWhere('apellidos', 'like', "%{$buscar}%")->orWhere('nombres', 'like', "%{$buscar}%")))
            ->when($request->integer('programa_id'), fn ($q, $v) => $q->where('programa_id', $v))
            ->orderBy('apellidos')->paginate(15)->withQueryString();

        return view('estudiantes.index', ['estudiantes' => $estudiantes, 'buscar' => $buscar, 'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id')]);
    }

    public function create(): View
    {
        return view('estudiantes.form', $this->formData(new Estudiante(['ciclo_actual' => 1, 'anio_ingreso' => date('Y'), 'estado' => EstadoEstudiante::ACTIVO])));
    }

    public function store(EstudianteRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        DB::transaction(function () use ($datos) {
            $user = User::create([
                'name' => $datos['nombres'].' '.$datos['apellidos'],
                'email' => $datos['email'],
                'password' => $datos['password'],
                'role' => Rol::ESTUDIANTE,
                'estado' => true,
            ]);
            $estudiante = $user->estudiante()->create(Arr::except($datos, ['email', 'password']));
            $this->auditoria->registrar('crear_estudiante', $estudiante, 'DNI '.$estudiante->dni.' · ciclo '.$estudiante->ciclo_actual);
        });

        return redirect()->route('estudiantes.index')->with('success', 'Estudiante registrado con su cuenta de acceso.');
    }

    public function show(Estudiante $estudiante): View
    {
        $this->authorize('view', $estudiante);
        $estudiante->load(['programa', 'user', 'matriculas.periodo', 'notas.curso', 'notas.periodo']);

        return view('estudiantes.show', [
            'estudiante' => $estudiante,
            'desaprobados' => $estudiante->cursosDesaprobados(),
            'cursos' => $estudiante->programa->cursos()->orderBy('ciclo')->orderBy('nombre')->get(),
            'periodos' => Periodo::orderByDesc('fecha_inicio')->pluck('nombre', 'id'),
        ]);
    }

    public function edit(Estudiante $estudiante): View
    {
        $estudiante->load('user');

        return view('estudiantes.form', $this->formData($estudiante));
    }

    public function update(EstudianteRequest $request, Estudiante $estudiante): RedirectResponse
    {
        $datos = $request->validated();
        $user = $estudiante->user;
        $correoAnterior = $user->email;
        DB::transaction(function () use ($datos, $estudiante, $user) {
            $estudiante->update(Arr::except($datos, ['email', 'password']));
            $this->auditoria->registrarCambios('actualizar_estudiante', $estudiante);
            $cuenta = ['name' => $datos['nombres'].' '.$datos['apellidos'], 'email' => $datos['email']];
            if (! empty($datos['password'])) {
                $cuenta['password'] = $datos['password'];
            }
            $user->update($cuenta);
            $this->auditoria->registrarCambios('actualizar_cuenta_estudiante', $user);
        });

        // Secretaría cambió el acceso del estudiante: se le avisa (también al correo anterior) y se cierran sus sesiones.
        // Se leen antes de cerrar sesiones: cerrar() guarda el usuario y reinicia wasChanged().
        $cambioCorreo = $user->wasChanged('email');
        $cambioClave = $user->wasChanged('password');
        $cambios = array_values(array_filter([
            $cambioCorreo ? 'su correo de acceso ahora es '.$user->email : null,
            $cambioClave ? 'se le asignó una nueva contraseña' : null,
        ]));
        if ($cambios !== []) {
            if ($cambioClave) {
                $this->sesiones->cerrar($user);
            }
            $this->notificaciones->avisarCambioDeCuenta($estudiante, $cambios, $cambioCorreo ? $correoAnterior : null);
        }

        return redirect()->route('estudiantes.show', $estudiante)->with('success', 'Datos actualizados.');
    }

    public function destroy(Estudiante $estudiante): RedirectResponse
    {
        $estudiante->update(['estado' => EstadoEstudiante::INACTIVO]);
        $estudiante->user->update(['estado' => false]);
        $this->sesiones->cerrar($estudiante->user);
        $this->auditoria->registrar('desactivar_estudiante', $estudiante, 'DNI '.$estudiante->dni);

        return back()->with('success', 'Estudiante marcado como inactivo.');
    }

    private function formData(Estudiante $estudiante): array
    {
        return [
            'estudiante' => $estudiante,
            'programas' => Programa::where('estado', true)->orderBy('nombre')->pluck('nombre', 'id'),
            'tipos' => TipoIngreso::options(),
            'estados' => EstadoEstudiante::options(),
        ];
    }
}
