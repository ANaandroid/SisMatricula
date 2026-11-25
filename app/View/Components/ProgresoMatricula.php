<?php

namespace App\View\Components;

use App\Enums\EstadoMatricula;
use App\Enums\EstadoPago;
use App\Models\Matricula;
use App\Models\Periodo;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Barra de progreso de la matrícula del período activo (panel del estudiante).
 *
 * Traduce el estado de la matrícula y de sus pagos a cuatro pasos —Matrícula, Pago, Verificación
 * y Confirmación— y decide el mensaje y la siguiente acción. Solo lee datos: no cambia estados.
 */
class ProgresoMatricula extends Component
{
    private const PASOS = [
        ['Matrícula', 'Elige tus cursos', 'bi-journal-check'],
        ['Pago', 'Sube tu comprobante', 'bi-receipt'],
        ['Verificación', 'Tesorería revisa tu pago', 'bi-search'],
        ['Confirmación', 'Secretaría valida tu matrícula', 'bi-patch-check'],
    ];

    /** @var array<int, array{titulo: string, detalle: string, icono: string, estado: string}> */
    public array $pasos = [];

    public string $mensaje = '';

    /** Color Bootstrap del mensaje: primary, success, warning o danger. */
    public string $tono = 'primary';

    /** @var array<int, array{texto: string, url: string, icono: string, estilo: string}> */
    public array $acciones = [];

    public function __construct(public ?Matricula $matricula = null, public ?Periodo $periodo = null)
    {
        [$actual, $alerta] = $this->evaluar();

        foreach (self::PASOS as $i => [$titulo, $detalle, $icono]) {
            $paso = $i + 1;
            $estado = match (true) {
                $paso === $alerta => 'alerta',
                $paso < $actual => 'hecho',
                $paso === $actual => 'actual',
                default => 'pendiente',
            };
            $this->pasos[] = ['titulo' => $titulo, 'detalle' => $detalle, 'icono' => $icono, 'estado' => $estado];
        }
    }

    /**
     * @return array{0: int, 1: int|null} paso actual (5 = todo completo) y paso con alerta
     */
    private function evaluar(): array
    {
        $m = $this->matricula;

        if (! $m) {
            if ($this->periodo?->matriculaAbierta()) {
                $this->mensaje = 'Aún no te matriculas en el período '.$this->periodo->nombre.'. Empieza eligiendo tus cursos.';
                $this->accion('Iniciar matrícula', route('matriculas.create'), 'bi-play-circle');
            } else {
                $this->mensaje = 'La matrícula no está abierta en este momento. Revisa las fechas del período.';
                $this->tono = 'warning';
            }

            return [1, null];
        }

        $verDetalle = fn (string $estilo = 'outline-primary') => $this->accion('Ver mi matrícula', route('matriculas.show', $m), 'bi-eye', $estilo);
        $pagos = $m->pagos()->latest('id')->get();

        switch ($m->estado) {
            case EstadoMatricula::ANULADA:
                $this->mensaje = 'Tu matrícula fue anulada'.($m->observaciones ? ': '.$m->observaciones : '.').' Acércate a Secretaría Académica.';
                $this->tono = 'danger';
                $verDetalle();

                return [1, 1];

            case EstadoMatricula::PENDIENTE:
                if ($pagos->contains('estado', EstadoPago::PENDIENTE)) {
                    $this->mensaje = 'Recibimos tu comprobante. Tesorería lo está verificando; te avisaremos por correo.';
                    $verDetalle();

                    return [3, null];
                }

                $rechazado = $pagos->first()?->estado === EstadoPago::RECHAZADO ? $pagos->first() : null;
                if ($rechazado) {
                    $this->mensaje = 'Tesorería rechazó tu comprobante'.($rechazado->motivo_rechazo ? ': '.$rechazado->motivo_rechazo : '.').' Vuelve a registrar el pago.';
                    $this->tono = 'danger';
                } else {
                    $this->mensaje = 'Tus cursos están reservados. Realiza el pago y sube tu comprobante.';
                    $this->tono = 'warning';
                }
                $this->accion('Registrar pago', route('pagos.create', $m), 'bi-upload');
                $verDetalle('link');

                return [2, $rechazado ? 2 : null];

            case EstadoMatricula::PAGADA:
                $this->mensaje = 'Tu pago fue verificado. Secretaría Académica confirmará tu matrícula.';
                $verDetalle();
                $this->ampliacion($m, $pagos);

                return [4, null];

            case EstadoMatricula::OBSERVADA:
                $this->mensaje = 'Secretaría observó tu matrícula'.($m->observaciones ? ': '.$m->observaciones : '.').' Corrígela y vuelve a enviarla.';
                $this->tono = 'danger';
                $verDetalle('danger');

                return [4, 4];

            default: // CONFIRMADA
                $this->mensaje = '¡Tu matrícula está confirmada! Ya puedes descargar tu ficha.';
                $this->tono = 'success';
                $this->accion('Descargar ficha', route('matriculas.ficha', $m), 'bi-file-earmark-pdf', 'success');
                $verDetalle('link');
                $this->ampliacion($m, $pagos);

                return [5, null];
        }
    }

    /** RB-18: cursos de repitencia agregados que aún falta pagar. */
    private function ampliacion(Matricula $m, Collection $pagos): void
    {
        if (! $m->detallesPorPagar()->exists()) {
            return;
        }
        if ($pagos->contains('estado', EstadoPago::PENDIENTE)) {
            $this->mensaje .= ' El comprobante de tus cursos de repitencia agregados está en verificación.';

            return;
        }
        $this->mensaje .= ' Tienes cursos de repitencia agregados pendientes de pago.';
        $this->tono = 'warning';
        array_unshift($this->acciones, ['texto' => 'Pagar repitencia', 'url' => route('pagos.create', $m), 'icono' => 'bi-upload', 'estilo' => 'warning']);
    }

    private function accion(string $texto, string $url, string $icono, string $estilo = 'primary'): void
    {
        $this->acciones[] = compact('texto', 'url', 'icono', 'estilo');
    }

    public function render(): View
    {
        return view('components.progreso-matricula');
    }
}
