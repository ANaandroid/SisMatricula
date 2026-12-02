<?php

use App\Services\RespaldoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RF-24: comprueba la configuración SMTP del .env (en el hosting se ejecuta con un cron de un solo uso).
Artisan::command('correo:prueba {destino}', function (string $destino) {
    try {
        Mail::raw(
            'Correo de prueba del Sistema de Matrículas IESTP-ESPINAR. Si lo recibió, la configuración SMTP es correcta.',
            fn ($m) => $m->to($destino)->subject('IESTP-ESPINAR · Correo de prueba')
        );
        $this->info('ENVIADO a '.$destino.' usando '.config('mail.default').' ('.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port').')');
    } catch (Throwable $e) {
        $this->error('ERROR: '.$e->getMessage());

        return 1;
    }
})->purpose('Envía un correo de prueba para verificar el SMTP');

// Respaldo diario: base de datos (.sql.gz) + vouchers/QR (.zip), rotación y copia por correo.
Artisan::command('respaldo:crear {--sin-archivos : Solo la base de datos} {--sin-correo : No enviar la copia por correo}', function (RespaldoService $respaldos) {
    try {
        $bd = $respaldos->respaldarBaseDeDatos();
        $this->info('BD: '.basename($bd).' ('.number_format(filesize($bd) / 1024, 1).' KB)');

        if (! $this->option('sin-archivos')) {
            $zip = $respaldos->respaldarArchivos();
            $this->info($zip ? 'Archivos: '.basename($zip).' ('.number_format(filesize($zip) / 1024, 1).' KB)' : 'Archivos: no hay vouchers ni QR que respaldar.');
        }

        $destino = config('matriculas.respaldos.correo');
        if ($destino && ! $this->option('sin-correo')) {
            $enviado = $respaldos->enviarPorCorreo($bd, $destino, config('matriculas.respaldos.correo_max_mb'));
            $this->info($enviado ? 'Copia de la BD enviada a '.$destino : 'La BD supera el tamaño máximo: no se envió por correo.');
        }

        $this->info('Rotación: '.$respaldos->rotar(config('matriculas.respaldos.conservar')).' respaldo(s) antiguo(s) borrado(s).');
    } catch (Throwable $e) {
        Log::error('Falló el respaldo automático', ['error' => $e->getMessage()]);
        $this->error('ERROR: '.$e->getMessage());

        return 1;
    }
})->purpose('Respalda la base de datos y los archivos privados');
