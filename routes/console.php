<?php

use App\Enums\EstadoPeriodo;
use App\Models\Pago;
use App\Services\AuditoriaService;
use App\Services\RespaldoService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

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

// A5 (Ley 29733): borra las imágenes de vouchers de períodos cerrados hace más de N años (los montos y estados se conservan).
// El pago conserva la ruta: el enlace «voucher» responde 404 una vez borrado el archivo.
Artisan::command('privacidad:purgar-vouchers {--simular : Solo muestra cuántos se borrarían}', function (AuditoriaService $auditoria) {
    $anios = config('matriculas.conservar_vouchers_anios');
    $pagos = Pago::query()
        ->whereHas('periodo', fn ($q) => $q->where('estado', EstadoPeriodo::CERRADO->value)->where('fecha_fin', '<', now()->subYears($anios)))
        ->get(['id', 'comprobante']);
    $rutas = $pagos->pluck('comprobante')->unique()->filter(fn ($r) => Storage::disk('local')->exists($r))->values();
    if ($this->option('simular')) {
        $this->info($rutas->count().' voucher(s) de '.$pagos->count().' pago(s) superan '.$anios.' años.');

        return;
    }
    $rutas->each(fn ($r) => Storage::disk('local')->delete($r));
    if ($rutas->isNotEmpty()) {
        $auditoria->registrar('purgar_vouchers', 'Pago', $rutas->count().' voucher(s) de más de '.$anios.' años');
    }
    $this->info('Borrados '.$rutas->count().' voucher(s).');
})->purpose('Elimina los vouchers que superan el plazo de conservación');
