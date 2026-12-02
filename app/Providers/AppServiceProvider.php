<?php

namespace App\Providers;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // M3: límites por IP holgados (laboratorios detrás de una sola IP); el bloqueo fino es por cuenta (AuthController).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('recuperar', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perHour(3)->by('recuperar:'.Str::lower((string) $request->input('email'))),
        ]);

        // RF-26: una sola política de contraseñas para altas, cambios y recuperación.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // En las pruebas automáticas falla cualquier consulta N+1 o atributo inexistente.
        Model::shouldBeStrict($this->app->runningUnitTests());

        // IDs numéricos en las URLs: /matriculas/abc responde 404 y no 405.
        foreach (['matricula', 'pago', 'estudiante', 'periodo', 'ficha', 'programa', 'curso', 'usuario', 'user'] as $parametro) {
            Route::pattern($parametro, '[0-9]+');
        }

        if ($this->app->environment('production')) {
            URL::forceScheme('https'); // RNF-06
        }

        // Gates usados por el menú lateral (cada rol ve solo sus opciones, RF-02 / RF-16).
        Gate::define('menu-estudiante', fn (User $u) => $u->tieneRol(Rol::ESTUDIANTE));
        Gate::define('menu-tesoreria', fn (User $u) => $u->tieneRol(Rol::TESORERIA, Rol::ADMIN));
        Gate::define('menu-secretaria', fn (User $u) => $u->tieneRol(Rol::SECRETARIA, Rol::ADMIN));
        Gate::define('menu-admin', fn (User $u) => $u->tieneRol(Rol::ADMIN));

        // Opciones de AdminLTE aplicadas desde el proveedor (según la guía del curso).
        config([
            'adminlte.title' => 'Matrículas IESTP-ESPINAR',
            'adminlte.logo' => '<b>IESTP</b> Espinar',
            'adminlte.logo_img_alt' => 'IESTP-ESPINAR',
            // Identidad institucional: escudo, favicon, colores y scripts propios (public/css|js/iestp.*).
            'adminlte.logo_img' => 'img/logo-iestp.png',
            'adminlte.logo_img_class' => 'brand-image',
            'adminlte.auth_logo.enabled' => true,
            'adminlte.auth_logo.img.path' => 'img/logo-iestp.png',
            'adminlte.auth_logo.img.alt' => 'Escudo del IESTP Espinar',
            'adminlte.auth_logo.img.width' => 56,
            'adminlte.auth_logo.img.height' => 64,
            'adminlte.preloader.img.path' => 'img/logo-iestp.png',
            'adminlte.preloader.img.alt' => 'IESTP Espinar',
            'adminlte.use_ico_only' => true,
            'adminlte.classes_sidebar' => 'sidebar-iestp shadow',
            'adminlte.plugins.iestp' => [
                'active' => true,
                'files' => [
                    ['type' => 'css', 'asset' => true, 'location' => 'css/iestp.css?v=1.4'],
                    ['type' => 'js', 'asset' => true, 'location' => 'js/iestp.js?v=1.4'],
                ],
            ],
            'adminlte.dashboard_url' => 'dashboard',
            'adminlte.login_url' => 'login',
            'adminlte.logout_url' => 'logout',
            'adminlte.logout_method' => 'POST',
            'adminlte.register_url' => null,
            'adminlte.password_reset_url' => 'password/reset', // RF-26
            'adminlte.assets.cdn_fallback' => false, // M7: assets locales; la CSP bloquearía un CDN
            // Modo oscuro: inicia en claro; el selector de la barra superior (Claro/Oscuro/Automático)
            // guarda la elección en el navegador (localStorage), sin tocar la base de datos.
            'adminlte.color_mode.default' => 'light',
            'adminlte.color_mode.remember' => true,
            'adminlte.menu' => [
                ['type' => 'darkmode-widget', 'topnav_right' => true],
                ['text' => 'Inicio', 'route' => 'dashboard', 'icon' => 'bi bi-speedometer2'],

                ['header' => 'ESTUDIANTE', 'can' => 'menu-estudiante'],
                ['text' => 'Mi matrícula', 'route' => 'matriculas.create', 'icon' => 'bi bi-journal-check', 'can' => 'menu-estudiante'],
                ['text' => 'Historial de matrículas', 'route' => 'matriculas.index', 'icon' => 'bi bi-clock-history', 'can' => 'menu-estudiante'],
                ['text' => 'Mis pagos', 'route' => 'pagos.index', 'icon' => 'bi bi-receipt', 'can' => 'menu-estudiante'],
                ['text' => 'Asistente virtual', 'route' => 'asistente', 'icon' => 'bi bi-chat-dots', 'can' => 'menu-estudiante'],

                ['header' => 'SECRETARÍA ACADÉMICA', 'can' => 'menu-secretaria'],
                ['text' => 'Matrículas por confirmar', 'route' => 'secretaria.matriculas', 'icon' => 'bi bi-check2-square', 'can' => 'menu-secretaria'],
                ['text' => 'Estudiantes y notas', 'route' => 'estudiantes.index', 'icon' => 'bi bi-people', 'can' => 'menu-secretaria'],
                ['text' => 'Reporte de matrículas', 'route' => 'reportes.matriculas', 'icon' => 'bi bi-file-earmark-bar-graph', 'can' => 'menu-secretaria'],

                ['header' => 'TESORERÍA', 'can' => 'menu-tesoreria'],
                ['text' => 'Pagos por verificar', 'route' => 'tesoreria.pagos', 'icon' => 'bi bi-cash-coin', 'can' => 'menu-tesoreria'],
                ['text' => 'Reporte de ingresos', 'route' => 'reportes.ingresos', 'icon' => 'bi bi-graph-up', 'can' => 'menu-tesoreria'],

                ['header' => 'ADMINISTRACIÓN', 'can' => 'menu-admin'],
                ['text' => 'Períodos académicos', 'route' => 'periodos.index', 'icon' => 'bi bi-calendar3', 'can' => 'menu-admin'],
                ['text' => 'Programas de estudio', 'route' => 'programas.index', 'icon' => 'bi bi-mortarboard', 'can' => 'menu-admin'],
                ['text' => 'Cursos (plan de estudios)', 'route' => 'cursos.index', 'icon' => 'bi bi-book', 'can' => 'menu-admin'],
                ['text' => 'Usuarios y roles', 'route' => 'usuarios.index', 'icon' => 'bi bi-person-gear', 'can' => 'menu-admin'],
                ['text' => 'Datos de pago', 'route' => 'configuracion.pagos', 'icon' => 'bi bi-qr-code', 'can' => 'menu-admin'],
                ['text' => 'Auditoría', 'route' => 'auditoria.index', 'icon' => 'bi bi-shield-check', 'can' => 'menu-admin'],

                ['header' => 'MI CUENTA'],
                ['text' => 'Cambiar contraseña', 'route' => 'perfil', 'icon' => 'bi bi-key'],
            ],
        ]);
    }
}
