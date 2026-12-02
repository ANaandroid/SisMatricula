<?php

namespace App\Services;

use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Enums\TipoPago;
use App\Exceptions\ReglaNegocioException;
use App\Models\Matricula;
use App\Models\Pago;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PagoService
{
    public function __construct(
        private MatriculaService $matriculas,
        private AuditoriaService $auditoria,
        private NotificacionService $notificaciones,
    ) {}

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

    /**
     * RB-18: pago de la repitencia agregada a una matrícula ya pagada o confirmada.
     *
     * @return array<string, float>
     */
    public function conceptosAmpliacion(Matricula $matricula): array
    {
        if (! $this->enAmpliacion($matricula)
            || $matricula->pagos()->where('tipo', TipoPago::REPITENCIA->value)->where('estado', EstadoPago::PENDIENTE->value)->exists()) {
            return [];
        }
        $monto = $this->matriculas->montoAmpliacion($matricula);

        return $monto > 0 ? [TipoPago::REPITENCIA->value => $monto] : [];
    }

    /** RB-18: matrícula pagada o confirmada con cursos de repitencia agregados pendientes de pago. */
    public function enAmpliacion(Matricula $matricula): bool
    {
        return in_array($matricula->estado, [EstadoMatricula::PAGADA, EstadoMatricula::CONFIRMADA], true)
            && $matricula->detallesPorPagar()->exists();
    }

    /** Lo que el estudiante debe pagar ahora: la matrícula pendiente o la repitencia agregada (RB-18). */
    public function porPagar(Matricula $matricula): array
    {
        return $matricula->estado === EstadoMatricula::PENDIENTE
            ? $this->conceptosPendientes($matricula)
            : $this->conceptosAmpliacion($matricula);
    }

    /** RF-11: el estudiante registra el voucher; se crea un pago «pendiente» por concepto. */
    public function registrar(Matricula $matricula, string $nOperacion, UploadedFile $archivo): array
    {
        // RB-17: un mismo N.° de operación no se usa en dos vouchers (fraude con capturas repetidas).
        $nOperacion = self::normalizarOperacion($nOperacion);
        if ($nOperacion === '') {
            throw new ReglaNegocioException('Ingrese el N.° de operación del voucher.');
        }

        $ruta = $archivo->store('vouchers/'.$matricula->estudiante_id, 'local');

        try {
            // Las reglas se verifican con la matrícula bloqueada: un doble clic o dos pestañas
            // no pueden registrar el mismo concepto dos veces.
            // Además, un candado por N.° de operación: dos estudiantes con la misma captura no pasan a la vez (RB-17).
            $pagos = Cache::lock('pago-operacion:'.$nOperacion, 15)->block(10, fn () => DB::transaction(function () use ($matricula, $nOperacion, $ruta) {
                $this->matriculas->bloquear($matricula);
                if ($matricula->estado !== EstadoMatricula::PENDIENTE && ! $this->enAmpliacion($matricula)) {
                    throw new ReglaNegocioException('Solo se registran pagos de matrículas pendientes o de cursos de repitencia agregados.');
                }
                $conceptos = $this->porPagar($matricula);
                if ($conceptos === []) {
                    throw new ReglaNegocioException('No hay conceptos por pagar: sus pagos ya están en verificación o confirmados.');
                }
                $duplicado = Pago::where('n_operacion', $nOperacion)
                    ->whereIn('estado', [EstadoPago::PENDIENTE->value, EstadoPago::CONFIRMADO->value])
                    ->exists();
                if ($duplicado) {
                    Log::warning('N.° de operación duplicado', ['matricula' => $matricula->id, 'operacion' => $nOperacion]);
                    throw new ReglaNegocioException('El N.° de operación '.$nOperacion.' ya fue registrado en otro pago. Verifique su voucher o acérquese a Tesorería (RB-17).');
                }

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
            }));
        } catch (Throwable $e) {
            Storage::disk('local')->delete($ruta); // sin pago registrado no queda un voucher huérfano
            throw $e instanceof LockTimeoutException
                ? new ReglaNegocioException('Se está registrando otro pago con el mismo N.° de operación. Intente de nuevo en unos segundos.')
                : $e;
        }

        Log::info('Pago registrado para verificación de Tesorería', ['matricula' => $matricula->id, 'operacion' => $nOperacion]);

        return $pagos;
    }

    /** Quita espacios y guiones y pasa a mayúsculas: «00 123-456» y «00123456» son la misma operación. */
    public static function normalizarOperacion(string $nOperacion): string
    {
        return strtoupper(preg_replace('/[\s\-]+/', '', $nOperacion));
    }

    /**
     * RB-16 / RF-21: «Corregir comprobante». Quita el voucher en verificación para que el estudiante
     * lo vuelva a registrar bien. NO es una devolución: el sistema no mueve dinero.
     */
    public function retirar(Matricula $matricula): int
    {
        // Con la matrícula bloqueada, Tesorería no puede confirmar el voucher mientras se quita.
        $pendientes = DB::transaction(function () use ($matricula) {
            $this->matriculas->bloquear($matricula);
            if ($this->enAmpliacion($matricula)) {
                // RB-18: solo el pago de la repitencia agregada (los de la matrícula ya están confirmados).
                $pendientes = $matricula->pagos()->where('tipo', TipoPago::REPITENCIA->value)->where('estado', EstadoPago::PENDIENTE->value)->get();
            } else {
                if ($matricula->estado !== EstadoMatricula::PENDIENTE) {
                    throw new ReglaNegocioException('Solo se corrige el comprobante de una matrícula pendiente (RB-16).');
                }
                if ($matricula->pagos()->where('estado', EstadoPago::CONFIRMADO->value)->exists()) {
                    throw new ReglaNegocioException('Tesorería ya confirmó un pago de esta matrícula: ya no puede corregir el comprobante. Acérquese a Tesorería (RB-16).');
                }
                $pendientes = $matricula->pagos()->where('estado', EstadoPago::PENDIENTE->value)->get();
            }
            if ($pendientes->isEmpty()) {
                throw new ReglaNegocioException('No tiene comprobantes en verificación por corregir.');
            }

            foreach ($pendientes as $pago) {
                $this->auditoria->registrar('retirar_pago', $pago, $pago->tipo->label().' S/ '.number_format((float) $pago->monto, 2).' · Op. '.$pago->n_operacion);
                $pago->delete();
            }

            return $pendientes;
        });

        // El voucher se borra solo si ningún otro pago lo usa (p. ej. uno rechazado).
        foreach ($pendientes->pluck('comprobante')->unique() as $ruta) {
            if ($ruta && ! Pago::where('comprobante', $ruta)->exists()) {
                Storage::disk('local')->delete($ruta);
            }
        }

        return $pendientes->count();
    }

    /** RB-16: el estudiante puede «Corregir comprobante» si tiene un voucher que Tesorería aún no revisó. */
    public function puedeCorregir(Matricula $matricula): bool
    {
        $pagos = $matricula->relationLoaded('pagos') ? $matricula->pagos : $matricula->pagos()->get();
        $pendiente = fn (Pago $p) => $p->estado === EstadoPago::PENDIENTE;

        if ($this->enAmpliacion($matricula)) {
            return $pagos->contains(fn (Pago $p) => $pendiente($p) && $p->tipo === TipoPago::REPITENCIA);
        }

        return $matricula->estado === EstadoMatricula::PENDIENTE
            && $pagos->contains($pendiente)
            && ! $pagos->contains(fn (Pago $p) => $p->estado === EstadoPago::CONFIRMADO);
    }

    /** RF-12, RB-05, RB-10: Tesorería confirma; si todo está pagado la matrícula pasa a «pagada». */
    public function confirmar(Pago $pago): void
    {
        // Matrícula y pago bloqueados: dos usuarios de Tesorería (o un doble clic) no confirman dos veces,
        // y al confirmar dos conceptos a la vez la matrícula igual pasa a «pagada».
        $ampliacion = DB::transaction(function () use ($pago) {
            $this->bloquearPendiente($pago);
            if ($pago->matricula?->estado === EstadoMatricula::ANULADA) {
                throw new ReglaNegocioException('La matrícula de este pago fue anulada: no se puede confirmar. Rechácelo indicando el motivo.');
            }
            $ampliacion = $this->esPagoDeAmpliacion($pago);

            $pago->update(['estado' => EstadoPago::CONFIRMADO, 'motivo_rechazo' => null]);
            $this->auditoria->registrar('confirmar_pago', $pago);
            if ($ampliacion) {
                $this->matriculas->activarAmpliacion($pago->matricula);
            } elseif ($pago->matricula) {
                $this->evaluarMatricula($pago->matricula);
            }

            return $ampliacion;
        });

        $this->avisarSiTerminoRevision($pago, $ampliacion);
    }

    public function rechazar(Pago $pago, string $motivo): void
    {
        DB::transaction(function () use ($pago, $motivo) {
            $this->bloquearPendiente($pago);
            $pago->update(['estado' => EstadoPago::RECHAZADO, 'motivo_rechazo' => $motivo]);
            $this->auditoria->registrar('rechazar_pago', $pago, $motivo);
        });

        $this->avisarSiTerminoRevision($pago);
    }

    /**
     * M2: Tesorería deshace un rechazo equivocado: el pago vuelve a «pendiente» para revisarlo de nuevo.
     * No procede si el concepto ya tiene otro pago en verificación o confirmado, o si la matrícula fue anulada.
     */
    public function reabrir(Pago $pago, string $motivo): void
    {
        DB::transaction(function () use ($pago, $motivo) {
            if ($pago->matricula_id) {
                $pago->setRelation('matricula', $this->matriculas->bloquear((int) $pago->matricula_id));
            }
            $pago->refresh();
            if ($pago->estado !== EstadoPago::RECHAZADO) {
                throw new ReglaNegocioException('Solo se reabre un pago rechazado.');
            }
            if ($pago->matricula?->estado === EstadoMatricula::ANULADA) {
                throw new ReglaNegocioException('La matrícula de este pago está anulada.');
            }
            // RB-18: en una ampliación, el pago de repitencia original (confirmado) no cuenta como «cubierto».
            $esAmpliacion = $pago->tipo === TipoPago::REPITENCIA && $pago->matricula?->detallesPorPagar()->exists();
            $vigentes = $esAmpliacion ? [EstadoPago::PENDIENTE->value] : [EstadoPago::PENDIENTE->value, EstadoPago::CONFIRMADO->value];
            $cubierto = Pago::where('matricula_id', $pago->matricula_id)->where('tipo', $pago->tipo->value)
                ->whereKeyNot($pago->id)->whereIn('estado', $vigentes)->exists();
            if ($cubierto) {
                throw new ReglaNegocioException('Este concepto ya tiene otro pago en verificación o confirmado.');
            }
            // RB-17: el N.° de operación pudo usarse en otro pago después del rechazo.
            $operacionUsada = Pago::where('n_operacion', $pago->n_operacion)->whereKeyNot($pago->id)
                ->where('comprobante', '!=', $pago->comprobante)
                ->whereIn('estado', [EstadoPago::PENDIENTE->value, EstadoPago::CONFIRMADO->value])->exists();
            if ($operacionUsada) {
                throw new ReglaNegocioException('El N.° de operación '.$pago->n_operacion.' ya figura en otro pago vigente (RB-17).');
            }
            $pago->update(['estado' => EstadoPago::PENDIENTE, 'motivo_rechazo' => null]);
            $this->auditoria->registrar('reabrir_pago', $pago, $motivo);
        });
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

    /** RB-18: pago de repitencia de una matrícula que tiene cursos agregados por pagar. */
    private function esPagoDeAmpliacion(Pago $pago): bool
    {
        return $pago->tipo === TipoPago::REPITENCIA && $pago->matricula && $pago->matricula->detallesPorPagar()->exists();
    }

    /** Bloquea matrícula y pago (siempre en ese orden) y exige que el pago siga pendiente. */
    private function bloquearPendiente(Pago $pago): void
    {
        // La matrícula se bloquea antes de cualquier otra lectura (no se usa $pago->matricula, que la leería sin bloqueo).
        if ($pago->matricula_id) {
            $pago->setRelation('matricula', $this->matriculas->bloquear((int) $pago->matricula_id));
        }
        $actual = Pago::whereKey($pago->getKey())->lockForUpdate()->first();
        if (! $actual) {
            throw new ReglaNegocioException('El estudiante quitó este comprobante para corregirlo.');
        }
        $pago->setRawAttributes($actual->getAttributes(), true);
        if ($pago->estado !== EstadoPago::PENDIENTE) {
            throw new ReglaNegocioException('El pago ya fue procesado.');
        }
    }

    /**
     * RF-24: un solo correo por voucher, cuando Tesorería terminó de revisar todos sus conceptos.
     */
    private function avisarSiTerminoRevision(Pago $pago, bool $ampliacion = false): void
    {
        $delVoucher = Pago::where('matricula_id', $pago->matricula_id)->where('comprobante', $pago->comprobante)->get();
        if ($delVoucher->contains(fn (Pago $p) => $p->estado === EstadoPago::PENDIENTE)) {
            return;
        }
        $rechazados = $delVoucher->filter(fn (Pago $p) => $p->estado === EstadoPago::RECHAZADO);
        $url = $pago->matricula_id ? route('matriculas.show', $pago->matricula_id) : route('pagos.index');

        if ($rechazados->isEmpty() && $ampliacion) {
            $this->notificaciones->avisar($pago->estudiante, 'Cursos de repitencia agregados', [
                'Tesorería verificó su pago de repitencia con N.° de operación '.$pago->n_operacion.' por S/ '.number_format((float) $delVoucher->sum('monto'), 2).'.',
                'Los cursos ya forman parte de su matrícula y figuran en su ficha.',
            ], $url, 'Ver mi matrícula');

            return;
        }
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
