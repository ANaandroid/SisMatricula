<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\RespaldoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Deja el sistema listo para usarse con datos reales: respalda, borra los datos de demostración y de
 * prueba (todo salvo programas, cursos y datos de pago) y crea el Administrador real, que recibe por
 * correo un enlace para definir su propia contraseña (nadie más la conoce, tampoco el log del cron).
 */
class PasarAProduccion extends Command
{
    protected $signature = 'sistema:produccion
        {--correo= : Correo del Administrador real}
        {--nombre=Administrador del sistema : Nombre del Administrador real}
        {--confirmar : Obligatorio: confirma que se borrarán los datos}';

    protected $description = 'Borra los datos demo y de prueba (conserva catálogos) y crea el Administrador real';

    /** Tablas que se vacían, en orden seguro para las llaves foráneas. */
    private const TABLAS = [
        'auditoria', 'actas_recibidas', 'pagos', 'matricula_detalles', 'matriculas', 'fichas_notas', 'notas',
        'estudiantes', 'periodos', 'sessions', 'password_reset_tokens', 'users',
    ];

    public function handle(RespaldoService $respaldos, AuditoriaService $auditoria): int
    {
        $correo = Str::lower(trim((string) $this->option('correo')));
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indique un correo válido con --correo=...');

            return self::FAILURE;
        }
        if (! $this->option('confirmar')) {
            $this->error('Esta acción BORRA estudiantes, matrículas, pagos, notas, períodos y usuarios. Repita con --confirmar.');

            return self::FAILURE;
        }
        if (config('matriculas.demo_permitida')) {
            $this->warn('Aviso: DEMO_PERMITIDA=true en el .env. Cámbielo a false para que no se vuelvan a cargar cuentas demo.');
        }

        // 1) Respaldo previo: si falla, no se borra nada.
        try {
            $bd = $respaldos->respaldarBaseDeDatos();
            $zip = $respaldos->respaldarArchivos();
            $this->info('Respaldo previo: '.basename($bd).($zip ? ' y '.basename($zip) : ''));
        } catch (Throwable $e) {
            $this->error('No se pudo respaldar; no se borró nada: '.$e->getMessage());

            return self::FAILURE;
        }

        // 2) Limpieza y Administrador real, todo o nada.
        $conteo = [];
        $admin = DB::transaction(function () use (&$conteo, $correo) {
            foreach (self::TABLAS as $tabla) {
                $conteo[$tabla] = DB::table($tabla)->delete();
            }

            return User::create([
                'name' => (string) $this->option('nombre'),
                'email' => $correo,
                'password' => Str::password(40), // aleatoria: se reemplaza con el enlace del correo
                'role' => Rol::ADMIN,
                'estado' => true,
            ]);
        });

        // 3) Vouchers de demostración y de prueba (el QR de pago se conserva).
        Storage::disk('local')->deleteDirectory('vouchers');

        $auditoria->registrar('pasar_a_produccion', $admin, 'Respaldo previo '.basename($bd).'. Se vaciaron: '
            .collect($conteo)->filter()->map(fn ($n, $t) => "$t ($n)")->implode(', '), $admin);

        foreach (array_filter($conteo) as $tabla => $n) {
            $this->line("  - {$tabla}: {$n} fila(s) borrada(s)");
        }

        // 4) El Administrador define su contraseña con el enlace (vence en 60 min; luego puede usar «¿Olvidaste tu contraseña?»).
        $estado = Password::broker()->sendResetLink(['email' => $admin->email]);
        $this->info('Administrador creado: '.$admin->email.'. '.($estado === Password::RESET_LINK_SENT
            ? 'Se le envió el enlace para crear su contraseña.'
            : 'No se pudo enviar el enlace: use «¿Olvidaste tu contraseña?» en el login.'));
        $this->info('Siguiente paso: el Administrador crea el período académico y los usuarios de Secretaría y Tesorería.');

        return self::SUCCESS;
    }
}
