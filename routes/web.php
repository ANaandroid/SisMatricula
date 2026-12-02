<?php

use App\Http\Controllers\AsistenteController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConfiguracionPagoController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EstudianteController;
use App\Http\Controllers\MatriculaController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PeriodoController;
use App\Http\Controllers\ProgramaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\SecretariaMatriculaController;
use App\Http\Controllers\TesoreriaPagoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificacionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Públicas
Route::view('/privacidad', 'privacidad')->name('privacidad'); // A5: aviso de privacidad (Ley 29733)
Route::get('/verificar/{codigo}', VerificacionController::class)->middleware('throttle:30,1')->where('codigo', '[0-9A-Za-z\-]{8,30}')->name('verificar');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');

    // RF-26: recuperación de contraseña (rutas que usa la plantilla de AdminLTE)
    Route::get('/password/reset', [PasswordController::class, 'solicitar'])->name('password.request');
    Route::post('/password/email', [PasswordController::class, 'enviarEnlace'])->middleware('throttle:recuperar')->name('password.email');
    Route::get('/password/reset/{token}', [PasswordController::class, 'formulario'])->name('password.reset');
    Route::post('/password/reset', [PasswordController::class, 'restablecer'])->middleware('throttle:20,1')->name('password.update');
});

Route::middleware(['auth', 'activo'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/perfil', [PasswordController::class, 'perfil'])->name('perfil');
    Route::put('/perfil/password', [PasswordController::class, 'cambiar'])->middleware('throttle:5,1')->name('perfil.password');

    // Comprobantes y fichas (autorizados por Policy)
    Route::get('/pagos/{pago}/comprobante', [PagoController::class, 'comprobante'])->name('pagos.comprobante');
    Route::get('/matriculas/{matricula}', [MatriculaController::class, 'show'])->whereNumber('matricula')->name('matriculas.show');
    Route::get('/fichas-notas/{ficha}', [MatriculaController::class, 'fichaNotas'])->name('fichas.notas');
    Route::get('/pagos/qr', [ConfiguracionPagoController::class, 'qr'])->name('pagos.qr');

    // Estudiante
    Route::middleware('role:estudiante')->group(function () {
        Route::get('/matriculas', [MatriculaController::class, 'index'])->name('matriculas.index');
        Route::get('/matriculas/create', [MatriculaController::class, 'create'])->name('matriculas.create');
        Route::post('/matriculas', [MatriculaController::class, 'store'])->name('matriculas.store');
        Route::post('/matriculas/revisar', [MatriculaController::class, 'revisar'])->name('matriculas.revisar');
        Route::get('/matriculas/{matricula}/editar', [MatriculaController::class, 'edit'])->name('matriculas.edit');
        Route::put('/matriculas/{matricula}', [MatriculaController::class, 'update'])->name('matriculas.update');
        Route::delete('/matriculas/{matricula}/pagos', [MatriculaController::class, 'retirarPago'])->name('matriculas.retirar-pago');
        Route::get('/matriculas/{matricula}/repitencia', [MatriculaController::class, 'repitencia'])->name('matriculas.repitencia');
        Route::post('/matriculas/{matricula}/repitencia', [MatriculaController::class, 'agregarRepitencia'])->name('matriculas.repitencia.agregar');
        Route::delete('/matriculas/{matricula}/repitencia', [MatriculaController::class, 'cancelarRepitencia'])->name('matriculas.repitencia.cancelar');
        Route::get('/matriculas/{matricula}/ficha', [MatriculaController::class, 'ficha'])->name('matriculas.ficha');
        Route::patch('/matriculas/{matricula}/subsanar', [MatriculaController::class, 'subsanar'])->name('matriculas.subsanar');
        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::get('/pagos/create/{matricula}', [PagoController::class, 'create'])->name('pagos.create');
        Route::post('/pagos', [PagoController::class, 'store'])->name('pagos.store');
        Route::get('/asistente', [AsistenteController::class, 'index'])->name('asistente');
        Route::post('/asistente', [AsistenteController::class, 'preguntar'])->middleware('throttle:10,1')->name('asistente.preguntar');
        Route::delete('/asistente', [AsistenteController::class, 'reiniciar'])->name('asistente.reiniciar');
        Route::post('/asistente/consentimiento', [AsistenteController::class, 'consentir'])->name('asistente.consentir');
        Route::delete('/asistente/consentimiento', [AsistenteController::class, 'revocar'])->name('asistente.revocar');
    });

    // Tesorería
    Route::middleware('role:tesoreria,admin')->group(function () {
        Route::get('/tesoreria/pagos', [TesoreriaPagoController::class, 'index'])->name('tesoreria.pagos');
        Route::patch('/pagos/{pago}/confirmar', [TesoreriaPagoController::class, 'confirmar'])->name('pagos.confirmar');
        Route::patch('/pagos/{pago}/rechazar', [TesoreriaPagoController::class, 'rechazar'])->name('pagos.rechazar');
        Route::patch('/pagos/{pago}/reabrir', [TesoreriaPagoController::class, 'reabrir'])->name('pagos.reabrir');
        Route::get('/reportes/ingresos', [ReporteController::class, 'ingresos'])->name('reportes.ingresos');
    });

    // Secretaría Académica
    Route::middleware('role:secretaria,admin')->group(function () {
        Route::get('/secretaria/matriculas', [SecretariaMatriculaController::class, 'index'])->name('secretaria.matriculas');
        Route::patch('/matriculas/{matricula}/confirmar', [SecretariaMatriculaController::class, 'confirmar'])->name('secretaria.matriculas.confirmar');
        Route::patch('/matriculas/{matricula}/observar', [SecretariaMatriculaController::class, 'observar'])->name('secretaria.matriculas.observar');
        Route::patch('/matriculas/{matricula}/anular', [SecretariaMatriculaController::class, 'anular'])->name('secretaria.matriculas.anular');
        Route::patch('/matriculas/{matricula}/reabrir', [SecretariaMatriculaController::class, 'reabrir'])->name('secretaria.matriculas.reabrir');
        Route::resource('estudiantes', EstudianteController::class);
        Route::post('/estudiantes/{estudiante}/notas', [NotaController::class, 'store'])->name('notas.store');
        Route::get('/reportes/matriculas', [ReporteController::class, 'matriculas'])->name('reportes.matriculas');
        Route::get('/reportes/matriculas/excel', [ReporteController::class, 'exportarMatriculas'])->middleware('throttle:10,1')->name('reportes.matriculas.excel');
    });

    // Administrador
    Route::middleware('role:admin')->group(function () {
        Route::resource('usuarios', UserController::class)->except('show')->parameters(['usuarios' => 'usuario']);
        Route::resource('periodos', PeriodoController::class)->except('show');
        Route::patch('/periodos/{periodo}/activar', [PeriodoController::class, 'activar'])->name('periodos.activar');
        Route::get('/periodos/{periodo}/cerrar', [PeriodoController::class, 'confirmarCierre'])->name('periodos.cerrar.confirmar');
        Route::patch('/periodos/{periodo}/cerrar', [PeriodoController::class, 'cerrar'])->name('periodos.cerrar');
        Route::resource('programas', ProgramaController::class)->except('show');
        Route::resource('cursos', CursoController::class)->except('show');
        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
        Route::get('/configuracion/pagos', [ConfiguracionPagoController::class, 'edit'])->name('configuracion.pagos');
        Route::put('/configuracion/pagos', [ConfiguracionPagoController::class, 'update'])->name('configuracion.pagos.update');
    });
});
