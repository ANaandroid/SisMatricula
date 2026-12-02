<?php

namespace App\Services;

use App\Mail\AvisoEstudiante;
use App\Models\Estudiante;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * RF-24: envía avisos por correo al estudiante.
 * Si el servidor de correo falla, la operación (confirmar, rechazar…) NO se revierte:
 * el error queda en el log y el estudiante sigue viendo el estado en el sistema.
 */
class NotificacionService
{
    /** @param list<string> $lineas */
    public function avisar(?Estudiante $estudiante, string $asunto, array $lineas, ?string $url = null, ?string $boton = null, ?string $nota = null): bool
    {
        $correo = $estudiante?->user?->email;
        if (! $correo || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            self::enviar($correo, new AvisoEstudiante($asunto, $estudiante->nombres, $lineas, $url, $boton, $nota));

            return true;
        } catch (Throwable $e) {
            Log::error('No se pudo enviar el correo al estudiante', ['estudiante' => $estudiante->id, 'asunto' => $asunto, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * B1: con CORREO_EN_COLA=true el correo se guarda en la cola y lo envía el cron de queue:work, así
     * confirmar un pago no espera al servidor SMTP. Sin cola (valor por defecto) se envía en el momento.
     */
    public static function enviar(string $correo, Mailable $mensaje): void
    {
        $pendiente = Mail::to($correo);
        config('matriculas.correo_en_cola') ? $pendiente->queue($mensaje) : $pendiente->send($mensaje);
    }

    /**
     * A4: aviso de seguridad cuando el personal cambia el correo o la contraseña del estudiante.
     * Si cambió el correo, el aviso también va a la dirección anterior (así el dueño se entera).
     *
     * @param  list<string>  $cambios
     */
    public function avisarCambioDeCuenta(Estudiante $estudiante, array $cambios, ?string $correoAnterior = null): void
    {
        $lineas = ['Secretaría Académica actualizó los datos de acceso de su cuenta: '.implode(' y ', $cambios).'.'];
        $nota = 'Si usted no lo solicitó, acérquese de inmediato a Secretaría Académica.';
        $this->avisar($estudiante, 'Cambio en su cuenta', $lineas, route('login'), 'Ingresar al sistema', $nota);

        if ($correoAnterior && filter_var($correoAnterior, FILTER_VALIDATE_EMAIL)) {
            try {
                self::enviar($correoAnterior, new AvisoEstudiante('Cambio en su cuenta', $estudiante->nombres, $lineas, null, null, $nota));
            } catch (Throwable $e) {
                Log::error('No se pudo avisar al correo anterior', ['estudiante' => $estudiante->id, 'error' => $e->getMessage()]);
            }
        }
    }
}
