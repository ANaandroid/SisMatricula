<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaPassword;
use Illuminate\View\View;

/** RF-26: cambio de contraseña (usuario autenticado) y recuperación por correo. */
class PasswordController extends Controller
{
    public static function regla(): ReglaPassword
    {
        return ReglaPassword::min(8)->letters()->numbers();
    }

    // ---- Mi cuenta ----

    public function perfil(Request $request): View
    {
        return view('perfil', ['usuario' => $request->user()]);
    }

    public function cambiar(Request $request): RedirectResponse
    {
        $request->validate([
            'password_actual' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:password_actual', self::regla()],
        ], [
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.different' => 'La nueva contraseña debe ser distinta de la actual.',
        ], ['password_actual' => 'contraseña actual', 'password' => 'nueva contraseña']);

        $request->user()->update(['password' => $request->input('password')]);
        $this->auditar($request->user(), 'cambiar_password');

        return back()->with('success', 'Su contraseña fue actualizada.');
    }

    // ---- ¿Olvidó su contraseña? ----

    public function solicitar(): View
    {
        return view('auth.passwords.email');
    }

    public function enviarEnlace(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $usuario = User::where('email', $request->input('email'))->where('estado', true)->first();
        if ($usuario) {
            Password::broker()->sendResetLink(['email' => $usuario->email]);
        }

        // Mismo mensaje exista o no la cuenta: no revela qué correos están registrados.
        return back()->with('status', 'Si el correo está registrado, le enviamos un enlace para restablecer su contraseña. Revise también la carpeta de spam.');
    }

    public function formulario(Request $request, string $token): View
    {
        if (! $request->session()->hasOldInput('email')) {
            $request->session()->flashInput(['email' => (string) $request->query('email')]);
        }

        return view('auth.passwords.reset', ['token' => $token]);
    }

    public function restablecer(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', self::regla()],
        ], [], ['password' => 'nueva contraseña']);

        $estado = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $usuario, string $password) {
                $usuario->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($usuario));
                $this->auditar($usuario, 'restablecer_password');
            }
        );

        return $estado === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Su contraseña fue restablecida. Ya puede iniciar sesión.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'El enlace no es válido o ya venció. Solicite uno nuevo.']);
    }

    private function auditar(User $usuario, string $accion): void
    {
        Auditoria::create(['user_id' => $usuario->id, 'accion' => $accion, 'entidad' => 'User', 'entidad_id' => $usuario->id]);
    }
}
