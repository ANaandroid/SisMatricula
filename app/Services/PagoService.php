<?php

namespace App\Services;

use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Enums\TipoPago;
use App\Exceptions\ReglaNegocioException;
use App\Models\Matricula;
use App\Models\Pago;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PagoService
{
    public function __construct(
        private MatriculaService $matriculas,
        private AuditoriaService $auditoria,
        private NotificacionService $notificaciones,
    ) {
    }

    /**
     * Conceptos que aún no tienen un pago pendiente o confirmado.
     *
     * @return array<string, float>
     */
    public function conceptosPendientes(Matricula $matricula): array
    {
        $cubiertos = $matricula->pagos()
            ->whereIn('estado', [EstadoPago::PENDIENTE->value, EstadoPago::CONFIRMADO->value])
            ->pluck('tipo')
            ->map(fn (TipoPago $t) => $t->value)
            ->all();

        return array_diff_key($this->matriculas->montosRequeridos($matricula), array_flip($cubiertos));
    }

    /** RF-11: el estudiante registra el voucher; se crea un pago «pendiente» por concepto. */
    public function registrar(Matricula $matricula, string $nOperacion, UploadedFile $archivo): array
    {
        if ($matricula->estado !== EstadoMatricula::PENDIENTE) {
            throw new ReglaNegocioException('Solo se registran pagos de matrículas pendientes.');
        }
        $conceptos = $this->conceptosPendientes($matricula);
        if ($conceptos === []) {
            throw new ReglaNegocioException('No hay conceptos por pagar: sus pagos ya están en verificación o confirmados.');
        }

        // RB-17: un mismo N.° de operación no se usa en dos vouchers (fraude con capturas repetidas).
        $nOperacion = self::normalizarOperacion($nOperacion);
        if ($nOperacion === '') {
            throw new ReglaNegocioException('Ingrese el N.° de operación del voucher.');
        }
        $duplicado = Pago::where('n_operacion', $nOperacion)
            ->whereIn('estado', [EstadoPago::PENDIENTE->value, EstadoPago::CONFIRMADO->value])
            ->exists();
        if ($duplicado) {
            Log::warning('N.° de operación duplicado', ['matricula' => $matricula->id, 'operacion' => $nOperacion]);
            throw new ReglaNegocioException('El N.° de operación '.$nOperacion.' ya fue registrado en otro pago. Verifique su voucher o acérquese a Tesorería (RB-17).');
        }

        $ruta = $archivo->store('vouchers/'.$matricula->estudiante_id, 'local');

        $pagos = DB::transaction(function () use ($matricula, $conceptos, $nOperacion, $ruta) {
            $creados = [];
            foreach ($conceptos as $tipo => $monto) {
                $creados[] = $pago = Pago::create([
                    'estudiante_id' => $matricula->estudiante_id,
                    'periodo_id' => $matricula->periodo_id,
                    'matricula_id' => $matricula->id,
                    'tipo' => $tipo,
                    'monto' => $monto,
                    'fecha_pago' => now(),
                    'n_operacion' => $nOperacion,
                    'comprobante' => $ruta,
                    'estado' => EstadoPago::PENDIENTE,
                ]);
                $this->auditoria->registrar('registrar_pago', $pago, TipoPago::from($tipo)->label().' S/ '.number_format($monto, 2));
            }

            return $creados;
        });

        Log::info('Pago registrado para verificación de Tesorería', ['matricula' => $matricula->id, 'operacion' => $nOperacion]);

        return $pagos;
    }

    /** Quita espacios y guiones y pasa a mayúsculas: «00 123-456» y «00123456» son la misma operación. */
    public static function normalizarOperacion(string $nOperacion): string
    {
        return strtoupper(preg_replace('/[\s\-]+/', '', $nOperacion));
    }

    /** RB-16 / RF-21: el estudiante retira su voucher mientras Tesorería no haya confirmado ningún pago. */
    public function retirar(Matricula $matricula): int
    {
        if ($matricula->estado !== EstadoMatricula::PENDIENTE) {
            throw new ReglaNegocioException('Solo se retira el pago de una matrícula pendiente (RB-16).');
        }
        if ($matricula->pagos()->where('estado', EstadoPago::CONFIRMADO->value)->exists()) {
            throw new ReglaNegocioException('Tesorería ya confirmó un pago de esta matrícula: ya no puede retirarlo (RB-16).');
        }
        $pendientes = $matricula->pagos()->where('estado', EstadoPago::PENDIENTE->value)->get();
        if ($pendientes->isEmpty()) {
            throw new ReglaNegocioException('No tiene pagos en verificación para retirar.');
        }

        DB::transaction(function () use ($pendientes) {
            foreach ($pendientes as $pago) {
                $this->auditoria->registrar('retirar_pago', $pago, $pago->tipo->label().' S/ '.number_format((float) $pago->monto, 2).' · Op. '.$pago->n_operacion);
                $pago->delete();
            }
        });

        // El voucher se borra solo si ningún otro pago lo usa (p. ej. uno rechazado).
        foreach ($pendientes->pluck('comprobante')->unique() as $ruta) {
            if ($ruta && ! Pago::where('comprobante', $ruta)->exists()) {
                Storage::disk('local')->delete($ruta);
            }
        }

        return $pendientes->count();
    }

    /** RF-12, RB-05, RB-10: Tesorería confirma; si todo está pagado la matrícula pasa a «pagada». */
    public function confirmar(Pago $pago): void
    {
        $this->asegurarPendiente($pago);

        DB::transaction(function () use ($pago) {
            $pago->update(['estado' => EstadoPago::CONFIRMADO, 'motivo_rechazo' => null]);
            $this->auditoria->registrar('confirmar_pago', $pago);
            if ($pago->matricula) {
                $this->evaluarMatricula($pago->matricula);
            }
        });

        $this->avisarSiTerminoRevision($pago);
    }

    public function rechazar(Pago $pago, string $motivo): void
    {
        $this->asegurarPendiente($pago);

        $pago->update(['estado' => EstadoPago::RECHAZADO, 'motivo_rechazo' => $motivo]);
        $this->auditoria->registrar('rechazar_pago', $pago, $motivo);
        $this->avisarSiTerminoRevision($pago);
    }

    public function evaluarMatricula(Matricula $matricula): void
    {
        if ($matricula->estado !== EstadoMatricula::PENDIENTE) {
            return;
        }
        $requeridos = array_keys($this->matriculas->montosRequeridos($matricula));
        $confirmados = $matricula->pagos()->where('estado', EstadoPago::CONFIRMADO->value)
            ->pluck('tipo')->map(fn (TipoPago $t) => $t->value)->all();

        if (array_diff($requeridos, $confirmados) === []) {
            $matricula->update(['estado' => EstadoMatricula::PAGADA]);
            $this->auditoria->registrar('matricula_pagada', $matricula);
        }
    }

    private function asegurarPendiente(Pago $pago): void
    {
        if ($pago->estado !== EstadoPago::PENDIENTE) {
            throw new ReglaNegocioException('El pago ya fue procesado.');
        }
    }

    /**
     * RF-24: un solo correo por voucher, cuando Tesorería terminó de revisar todos sus conceptos.
     */
    private function avisarSiTerminoRevision(Pago $pago): void
    {
        $delVoucher = Pago::where('matricula_id', $pago->matricula_id)->where('comprobante', $pago->comprobante)->get();
        if ($delVoucher->contains(fn (Pago $p) => $p->estado === EstadoPago::PENDIENTE)) {
            return;
        }
        $rechazados = $delVoucher->filter(fn (Pago $p) => $p->estado === EstadoPago::RECHAZADO);
        $url = $pago->matricula_id ? route('matriculas.show', $pago->matricula_id) : route('pagos.index');

        if ($rechazados->isEmpty()) {
            $this->notificaciones->avisar($pago->estudiante, 'Pago confirmado', [
                'Tesorería verificó su pago con N.° de operación '.$pago->n_operacion.' por S/ '.number_format((float) $delVoucher->sum('monto'), 2).'.',
                'Ahora Secretaría Académica revisará su matrícula. Le avisaremos cuando esté confirmada.',
            ], $url, 'Ver mi matrícula');

            return;
        }

        $this->notificaciones->avisar($pago->estudiante, 'Pago rechazado', [
            'Tesorería no pudo validar su pago con N.° de operación '.$pago->n_operacion.'.',
            'Conceptos rechazados: '.$rechazados->map(fn (Pago $p) => $p->tipo->label().' (S/ '.number_format((float) $p->monto, 2).')')->implode(', ').'.',
            'Ingrese al sistema y registre un nuevo comprobante.',
        ], $url, 'Registrar nuevo comprobante', 'Motivo: '.$rechazados->first()->motivo_rechazo);
    }
}
