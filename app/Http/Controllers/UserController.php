<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** RF-02: gestión de usuarios y roles (Administrador). */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));
        $usuarios = User::query()
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$buscar}%")->orWhere('email', 'like', "%{$buscar}%")))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('usuarios.index', compact('usuarios', 'buscar'));
    }

    public function create(): View
    {
        return view('usuarios.form', ['usuario' => new User(['estado' => true]), 'roles' => Rol::options()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->validated() + ['estado' => $request->boolean('estado')]);

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.form', ['usuario' => $usuario, 'roles' => Rol::options()]);
    }

    public function update(UserRequest $request, User $usuario): RedirectResponse
    {
        $datos = $request->validated();
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        $usuario->update($datos + ['estado' => $request->boolean('estado')]);

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->is($request->user())) {
            return back()->with('error', 'No puede desactivar su propia cuenta.');
        }
        $usuario->update(['estado' => false]);

        return back()->with('success', 'Usuario desactivado.');
    }
}
