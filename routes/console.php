<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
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
