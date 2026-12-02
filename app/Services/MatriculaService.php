<?php

namespace App\Services;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoMatricula;
use App\Enums\EstadoNota;
use App\Enums\EstadoPago;
use App\Enums\EstadoPeriodo;
use App\Enums\Rol;
use App\Enums\TipoDetalle;
use App\Enums\TipoPago;
use App\Exceptions\ReglaNegocioException;
use App\Models\Configuracion;
use App\Models\Estudiante;
use App\Models\FichaNota;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\Periodo;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MatriculaService
{
    public function __construct(
        private FichaNotasService $fichas,
        private AuditoriaService $auditoria,
        private NotificacionService $notificaciones,
    ) {}

    /**
     * Paso 1 del CU-07: verifica período (RB-01), condición del estudiante (RB-11),
     * genera la ficha de notas si es regular (RB-04) y asigna los cursos del ciclo (RB-02).
     *
     * @return array{periodo: Periodo, existente: ?Matricula, esIngresante: bool, ficha: ?FichaNota, cursos: Collection, desaprobados: Collection}
     */
    public function prepararMatricula(Estudiante $estudiante): array
    {
        $periodo = Periodo::activo()->first();
        if (! $periodo || ! $periodo->matriculaAbierta()) {
            throw new ReglaNegocioException('La matrícula no está disponible: no hay un período activo o está fuera de las fechas de matrícula (RB-01).');
        }

        if ($estudiante->estado === EstadoEstudiante::RETIRADO) {
            throw new ReglaNegocioException('No procede la matrícula: el estudiante fue retirado por tener 5 cursos desaprobados pendientes (RB-11).');
        }
        if ($estudiante->estado !== EstadoEstudiante::ACTIVO) {
            throw new ReglaNegocioException('No procede la matrícula: el estudiante no se encuentra activo.');
        }

        $existente = $estudiante->matriculas()->where('periodo_id', $periodo->id)->first();
        $esIngresante = $estudiante->esIngresante();
        $ficha = null;
        $desaprobados = collect();

        if (! $esIngresante) {
            $anterior = $periodo->periodoAnterior();
            if (! $anterior) {
                throw new ReglaNegocioException('No existe un período anterior para generar la ficha de notas (RB-04).');
            }
            $desaprobados = $estudiante->cursosDesaprobados();
            if ($desaprobados->count() > config('matriculas.max_desaprobados_pendientes')) {
                throw new ReglaNegocioException('No procede la matrícula: tiene más de 4 cursos desaprobados pendientes (RB-11).');
            }
            $ficha = $this->fichas->generar($estudiante, $anterior);
        }

        $cursos = $estudiante->programa->cursosDelCiclo($estudiante->ciclo_actual);
        $desaprobados = $desaprobados->reject(fn ($c) => $cursos->contains('id', $c->id))->values();

        return compact('periodo', 'existente', 'esIngresante', 'ficha', 'cursos', 'desaprobados');
    }

    /** Paso 2 del CU-07: crea la matrícula «pendiente» con sus detalles en una transacción. */
    public function registrar(Estudiante $estudiante, array $cursosRepitencia = []): Matricula
    {
        $datos = $this->prepararMatricula($estudiante);

        if ($datos['existente']) {
            throw new ReglaNegocioException('Ya existe una matrícula registrada en el período '.$datos['periodo']->nombre.'.');
        }
        if ($datos['cursos']->isEmpty()) {
            throw new ReglaNegocioException('El plan de estudios no tiene cursos activos para el ciclo '.$estudiante->ciclo_actual.'.');
        }

        $cursosRepitencia = $this->validarRepitencia($datos, $cursosRepitencia);

        try {
            return DB::transaction(fn () => $this->crearMatricula($estudiante, $datos, $cursosRepitencia));
        } catch (UniqueConstraintViolationException $e) {
            // Doble envío del formulario: el índice único (estudiante, período) detuvo la segunda matrícula.
            if (! Matricula::where('estudiante_id', $estudiante->id)->where('periodo_id', $datos['periodo']->id)->exists()) {
                throw $e; // otra restricción (p. ej. un curso repetido): no es una matrícula duplicada
            }
            throw new ReglaNegocioException('Ya existe una matrícula registrada en el período '.$datos['periodo']->nombre.'.');
        }
    }

    private function crearMatricula(Estudiante $estudiante, array $datos, Collection $cursosRepitencia): Matricula
    {
        $matricula = Matricula::create([
            'estudiante_id' => $estudiante->id,
            'periodo_id' => $datos['periodo']->id,
            'ciclo' => $estudiante->ciclo_actual,
            'estado' => EstadoMatricula::PENDIENTE,
            'fecha_matricula' => now(),
        ]);

        foreach ($datos['cursos'] as $curso) {
            $matricula->detalles()->create(['curso_id' => $curso->id, 'tipo' => TipoDetalle::REGULAR]);
        }
        foreach ($cursosRepitencia as $cursoId) {
            $matricula->detalles()->create(['curso_id' => $cursoId, 'tipo' => TipoDetalle::REPITENCIA]);
        }

        $matricula->update(['montos' => $this->calcularMontos($matricula)]);
        $this->auditoria->registrar('registrar_matricula', $matricula, 'Ciclo '.$matricula->ciclo.', '.$cursosRepitencia->count().' curso(s) de repitencia');

        return $matricula;
    }

    /**
     * Resumen previo a confirmar (pantalla «Revisar matrícula»): no guarda nada.
     *
     * @return array{datos: array, repitencia: Collection, montos: array<string, float>}
     */
    public function resumen(Estudiante $estudiante, array $cursosRepitencia = []): array
    {
        $datos = $this->prepararMatricula($estudiante);
        $ids = $this->validarRepitencia($datos, $cursosRepitencia);
        $repitencia = $datos['desaprobados']->whereIn('id', $ids->all())->values();

        $montos = Configuracion::montos();
        $out = [];
        if (! $datos['esIngresante']) {
            $out[TipoPago::FICHA_NOTAS->value] = $montos['ficha_notas'];
        }
        $out[TipoPago::MATRICULA->value] = $montos['matricula'];
        $creditos = (int) $repitencia->sum('creditos');
        if ($creditos > 0 && $montos['repitencia_por_credito'] > 0) {
            $out[TipoPago::REPITENCIA->value] = self::costoRepitencia($creditos);
        }

        return ['datos' => $datos, 'repitencia' => $repitencia, 'montos' => $out];
    }

    /** RB-16: el estudiante cambia sus cursos mientras no tenga pagos en verificación ni confirmados. */
    public function puedeModificar(Matricula $matricula): bool
    {
        return $matricula->estado === EstadoMatricula::PENDIENTE
            && ! $matricula->pagos()->whereIn('estado', [EstadoPago::PENDIENTE->value, EstadoPago::CONFIRMADO->value])->exists();
    }

    /** RB-16 / RF-21: re-elige los cursos de repitencia de una matrícula pendiente sin pagos. */
    public function modificar(Matricula $matricula, array $cursosRepitencia = []): Matricula
    {
        // Con la matrícula bloqueada: otra pestaña no puede registrar un pago mientras cambian los cursos.
        return DB::transaction(function () use ($matricula, $cursosRepitencia) {
            $this->bloquear($matricula);

            return $this->aplicarModificacion($matricula, $cursosRepitencia);
        });
    }

    private function aplicarModificacion(Matricula $matricula, array $cursosRepitencia): Matricula
    {
        if ($matricula->estado !== EstadoMatricula::PENDIENTE) {
            throw new ReglaNegocioException('Solo se modifica una matrícula pendiente (RB-16).');
        }
        if ($matricula->pagos()->where('estado', EstadoPago::CONFIRMADO->value)->exists()) {
            throw new ReglaNegocioException('Tesorería ya confirmó un pago de esta matrícula: solo Secretaría o el Administrador pueden cambiarla (RB-16).');
        }
        if ($matricula->pagos()->where('estado', EstadoPago::PENDIENTE->value)->exists()) {
            throw new ReglaNegocioException('Tiene un comprobante en verificación. Use «Corregir comprobante» para poder modificar sus cursos (RB-16).');
        }

        $datos = $this->prepararMatricula($matricula->estudiante);
        if ($datos['periodo']->id !== $matricula->periodo_id) {
            throw new ReglaNegocioException('La matrícula no pertenece al período activo.');
        }
        $ids = $this->validarRepitencia($datos, $cursosRepitencia);

        return DB::transaction(function () use ($matricula, $ids) {
            $antes = $matricula->detallesActivos()->where('tipo', TipoDetalle::REPITENCIA->value)->count();
            $matricula->detallesActivos()->where('tipo', TipoDetalle::REPITENCIA->value)->delete();
            foreach ($ids as $cursoId) {
                $matricula->detalles()->create(['curso_id' => $cursoId, 'tipo' => TipoDetalle::REPITENCIA]);
            }
            $matricula->update(['montos' => $this->calcularMontos($matricula)]);
            $this->auditoria->registrar('modificar_matricula', $matricula, 'Repitencia: '.$antes.' → '.$ids->count().' curso(s)');

            return $matricula->refresh();
        });
    }

    /** RF-10: solo se eligen como repitencia cursos desaprobados del estudiante. */
    private function validarRepitencia(array $datos, array $cursosRepitencia): Collection
    {
        $permitidos = $datos['desaprobados']->pluck('id')->map(fn ($id) => (int) $id);
        $ids = collect($cursosRepitencia)->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->diff($permitidos)->isNotEmpty()) {
            throw new ReglaNegocioException('Solo puede elegir como repitencia cursos que tiene desaprobados (RF-10).');
        }

        return $ids;
    }

    /**
     * RB-12: montos fijados por el sistema para una matrícula.
     *
     * @return array<string, float> tipo de pago => monto
     */
    public function montosRequeridos(Matricula $matricula): array
    {
        // B2: lo que se fijó al registrar (o modificar) la matrícula; las antiguas sin dato se calculan.
        if (is_array($matricula->montos)) {
            return array_map('floatval', $matricula->montos);
        }

        return $this->calcularMontos($matricula);
    }

    /** RB-12: montos según las tarifas vigentes y los cursos de repitencia activos. */
    private function calcularMontos(Matricula $matricula): array
    {
        $montos = Configuracion::montos();
        // RB-03: se decide por el ciclo de la matrícula (no cambia aunque el estudiante pase de ciclo después).
        $esRegular = $matricula->ciclo > 1;

        $out = [];
        if ($esRegular) {
            $out[TipoPago::FICHA_NOTAS->value] = $montos['ficha_notas'];
        }
        $out[TipoPago::MATRICULA->value] = $montos['matricula'];

        // Repitencia: cada curso cuesta según sus créditos (créditos × monto por crédito).
        // La repitencia agregada después (RB-18) se cobra aparte: ver montoAmpliacion().
        $creditos = (int) $matricula->detallesActivos()
            ->where('tipo', TipoDetalle::REPITENCIA->value)
            ->join('cursos', 'cursos.id', '=', 'matricula_detalles.curso_id')
            ->sum('cursos.creditos');
        if ($creditos > 0 && $montos['repitencia_por_credito'] > 0) {
            $out[TipoPago::REPITENCIA->value] = self::costoRepitencia($creditos);
        }

        return $out;
    }

    /**
     * RB-18: cursos desaprobados que el estudiante aún puede agregar a una matrícula ya pagada.
     * Vacío si la matrícula no admite ampliación (estado, fechas o una ampliación en curso).
     */
    public function cursosParaAgregar(Matricula $matricula): Collection
    {
        if (! in_array($matricula->estado, [EstadoMatricula::PAGADA, EstadoMatricula::CONFIRMADA], true)
            || $matricula->detallesPorPagar()->exists()) {
            return collect();
        }
        $periodo = Periodo::activo()->first();
        if (! $periodo || $periodo->id !== $matricula->periodo_id || ! $periodo->matriculaAbierta()) {
            return collect();
        }
        $estudiante = $matricula->estudiante;
        if (! $estudiante->esApto()) {
            return collect();
        }
        $llevados = $matricula->detalles()->pluck('curso_id');

        return $estudiante->cursosDesaprobados()->reject(fn ($c) => $llevados->contains($c->id))->values();
    }

    /**
     * RF-27 / RB-18: agrega cursos de repitencia a una matrícula pagada o confirmada.
     * Quedan «pendientes de pago»; solo se cobra la repitencia (sin matrícula ni ficha).
     */
    public function agregarRepitencia(Matricula $matricula, array $cursosRepitencia): Matricula
    {
        return DB::transaction(function () use ($matricula, $cursosRepitencia) {
            $this->bloquear($matricula);

            return $this->aplicarRepitencia($matricula, $cursosRepitencia);
        });
    }

    private function aplicarRepitencia(Matricula $matricula, array $cursosRepitencia): Matricula
    {
        if (! in_array($matricula->estado, [EstadoMatricula::PAGADA, EstadoMatricula::CONFIRMADA], true)) {
            throw new ReglaNegocioException('Solo se agregan cursos de repitencia a una matrícula pagada o confirmada (RB-18).');
        }
        if ($matricula->detallesPorPagar()->exists()) {
            throw new ReglaNegocioException('Ya tiene cursos de repitencia agregados pendientes de pago. Pague o cancele esa solicitud primero (RB-18).');
        }
        $disponibles = $this->cursosParaAgregar($matricula);
        if ($disponibles->isEmpty()) {
            throw new ReglaNegocioException('No hay cursos de repitencia por agregar o está fuera de las fechas de matrícula (RB-01, RB-18).');
        }
        $ids = collect($cursosRepitencia)->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty()) {
            throw new ReglaNegocioException('Elija al menos un curso de repitencia.');
        }
        if ($ids->diff($disponibles->pluck('id'))->isNotEmpty()) {
            throw new ReglaNegocioException('Solo puede elegir como repitencia cursos que tiene desaprobados y que aún no lleva (RF-10).');
        }

        return DB::transaction(function () use ($matricula, $ids) {
            foreach ($ids as $cursoId) {
                $matricula->detalles()->create(['curso_id' => $cursoId, 'tipo' => TipoDetalle::REPITENCIA, 'pendiente_pago' => true]);
            }
            $monto = $this->montoAmpliacion($matricula);
            $this->auditoria->registrar('agregar_repitencia', $matricula, $ids->count().' curso(s), S/ '.number_format($monto, 2));
            if ($monto <= 0) {
                $this->activarAmpliacion($matricula); // sin costo de repitencia configurado: no hay nada que pagar
            }

            return $matricula->refresh();
        });
    }

    /** RB-18: monto de la repitencia agregada pendiente de pago (créditos × monto por crédito). */
    public function montoAmpliacion(Matricula $matricula): float
    {
        $creditos = (int) $matricula->detallesPorPagar()
            ->join('cursos', 'cursos.id', '=', 'matricula_detalles.curso_id')
            ->sum('cursos.creditos');

        return $creditos > 0 ? self::costoRepitencia($creditos) : 0.0;
    }

    /** RB-18: el estudiante desiste de los cursos agregados mientras no tenga un pago en verificación. */
    public function cancelarAmpliacion(Matricula $matricula): void
    {
        DB::transaction(function () use ($matricula) {
            $this->bloquear($matricula);
            $porPagar = $matricula->detallesPorPagar()->count();
            if ($porPagar === 0) {
                throw new ReglaNegocioException('No tiene cursos de repitencia pendientes de pago.');
            }
            if ($matricula->pagos()->where('tipo', TipoPago::REPITENCIA->value)->where('estado', EstadoPago::PENDIENTE->value)->exists()) {
                throw new ReglaNegocioException('Tiene un comprobante de repitencia en verificación. Use primero «Corregir comprobante» (RB-16).');
            }
            $matricula->detallesPorPagar()->delete();
            $this->auditoria->registrar('cancelar_repitencia', $matricula, $porPagar.' curso(s)');
        });
    }

    /**
     * Bloquea la fila de la matrícula hasta el fin de la transacción (SELECT … FOR UPDATE) y recarga su estado.
     * Todo cambio de cursos o pagos de una matrícula pasa por aquí, así esas operaciones nunca se cruzan.
     * Debe ser la PRIMERA lectura de la transacción: en MySQL una lectura previa fija una foto vieja de los datos.
     */
    public function bloquear(Matricula|int $matricula): Matricula
    {
        $id = $matricula instanceof Matricula ? $matricula->getKey() : $matricula;
        $actual = Matricula::whereKey($id)->lockForUpdate()->first();
        if (! $actual) {
            throw new ReglaNegocioException('La matrícula ya no existe.');
        }
        if ($matricula instanceof Matricula) {
            $matricula->setRawAttributes($actual->getAttributes(), true);

            return $matricula;
        }

        return $actual;
    }

    /** RB-18: al confirmar Tesorería el pago, los cursos agregados pasan a la matrícula. */
    public function activarAmpliacion(Matricula $matricula): int
    {
        $n = $matricula->detallesPorPagar()->update(['pendiente_pago' => false]);
        if ($n > 0) {
            $this->auditoria->registrar('repitencia_agregada', $matricula, $n.' curso(s)');
        }

        return $n;
    }

    /** RB-12: costo de repitencia para una cantidad de créditos. */
    public static function costoRepitencia(int $creditos): float
    {
        return round($creditos * (float) Configuracion::montos()['repitencia_por_credito'], 2);
    }

    /** RB-05 / RF-17: solo se confirma una matrícula pagada. */
    public function confirmar(Matricula $matricula): void
    {
        // M1: la condición del estudiante pudo cambiar después de matricularse (p. ej. notas cargadas tarde).
        $estudiante = $matricula->estudiante;
        if ($estudiante->estado !== EstadoEstudiante::ACTIVO) {
            throw new ReglaNegocioException('No se puede confirmar: el estudiante figura como «'.$estudiante->estado->label().'». Revise su condición o anule la matrícula.');
        }
        $this->transicionar($matricula, [EstadoMatricula::PAGADA], EstadoMatricula::CONFIRMADA,
            'Solo se puede confirmar una matrícula cuyo pago esté confirmado (RB-05).');
        $this->auditoria->registrar('confirmar_matricula', $matricula);
        $this->notificaciones->avisar($matricula->estudiante, 'Matrícula confirmada', [
            'Secretaría Académica confirmó su matrícula del período '.$matricula->periodo->nombre.' (ciclo '.$matricula->ciclo.').',
            'Ya puede descargar su ficha de matrícula en PDF desde el sistema.',
        ], route('matriculas.show', $matricula), 'Descargar mi ficha');
    }

    public function observar(Matricula $matricula, string $motivo): void
    {
        $this->transicionar($matricula, [EstadoMatricula::PAGADA], EstadoMatricula::OBSERVADA,
            'Solo se puede observar una matrícula pagada.', ['observaciones' => $motivo]);
        $this->auditoria->registrar('observar_matricula', $matricula, $motivo);
        $this->notificaciones->avisar($matricula->estudiante, 'Matrícula observada', [
            'Secretaría Académica observó su matrícula del período '.$matricula->periodo->nombre.'.',
            'Subsane la observación y luego pulse «Ya subsané la observación» en el sistema.',
        ], route('matriculas.show', $matricula), 'Ver la observación', 'Observación: '.$motivo);
    }

    /** RB-15: la matrícula observada vuelve a «pendiente» cuando el estudiante subsana. */
    public function subsanar(Matricula $matricula, PagoService $pagos): void
    {
        $this->transicionar($matricula, [EstadoMatricula::OBSERVADA], EstadoMatricula::PENDIENTE,
            'La matrícula no tiene observaciones por subsanar.');
        $this->auditoria->registrar('subsanar_matricula', $matricula);
        $pagos->evaluarMatricula($matricula->refresh());
    }

    /** RB-15: una matrícula confirmada solo la anula el Administrador. */
    public function anular(Matricula $matricula, string $motivo, User $usuario): void
    {
        if ($matricula->estado === EstadoMatricula::ANULADA) {
            throw new ReglaNegocioException('La matrícula ya está anulada.');
        }
        if ($matricula->estado === EstadoMatricula::CONFIRMADA && ! $usuario->tieneRol(Rol::ADMIN)) {
            throw new ReglaNegocioException('Una matrícula confirmada solo puede anularla el Administrador (RB-15).');
        }
        $this->transicionar($matricula, [$matricula->estado], EstadoMatricula::ANULADA,
            'La matrícula cambió de estado mientras se anulaba. Recargue la página.', ['observaciones' => $motivo]);
        $this->auditoria->registrar('anular_matricula', $matricula, $motivo);
        $this->notificaciones->avisar($matricula->estudiante, 'Matrícula anulada', [
            'Su matrícula del período '.$matricula->periodo->nombre.' fue anulada.',
            'Si cree que es un error, acérquese a Secretaría Académica.',
        ], null, null, 'Motivo: '.$motivo);
    }

    /**
     * A3: el Administrador rehabilita una matrícula anulada por error. Vuelve a «pendiente» y,
     * si sus pagos ya estaban confirmados, pasa sola a «pagada».
     */
    public function reabrir(Matricula $matricula, string $motivo, PagoService $pagos): void
    {
        if ($matricula->periodo->estado === EstadoPeriodo::CERRADO) {
            throw new ReglaNegocioException('El período '.$matricula->periodo->nombre.' está cerrado: no se reabren sus matrículas.');
        }
        DB::transaction(function () use ($matricula, $motivo, $pagos) {
            $this->transicionar($matricula, [EstadoMatricula::ANULADA], EstadoMatricula::PENDIENTE,
                'Solo se reabre una matrícula anulada.', ['observaciones' => null]);
            $this->auditoria->registrar('reabrir_matricula', $matricula, $motivo);
            $pagos->evaluarMatricula($matricula);
        });
        $this->notificaciones->avisar($matricula->estudiante, 'Matrícula reabierta', [
            'Su matrícula del período '.$matricula->periodo->nombre.' fue rehabilitada y continúa su trámite.',
        ], route('matriculas.show', $matricula), 'Ver mi matrícula');
    }

    /** M1: cursos llevados como repitencia que el estudiante ya aprobó (aviso para Secretaría). */
    public function repitenciasYaAprobadas(Matricula $matricula): Collection
    {
        $aprobados = Nota::where('estudiante_id', $matricula->estudiante_id)
            ->where('estado', EstadoNota::APROBADO->value)->pluck('curso_id');

        return $matricula->detalles
            ->filter(fn ($d) => $d->tipo === TipoDetalle::REPITENCIA && $aprobados->contains($d->curso_id))
            ->map(fn ($d) => $d->curso->nombre)->values();
    }

    /**
     * Cambia el estado solo si la matrícula sigue en uno de los estados de origen (UPDATE condicional):
     * si dos personas actúan a la vez sobre la misma matrícula, solo una lo logra.
     *
     * @param  list<EstadoMatricula>  $desde
     */
    private function transicionar(Matricula $matricula, array $desde, EstadoMatricula $hacia, string $error, array $extra = []): void
    {
        $cambios = ['estado' => $hacia->value, 'updated_at' => now()] + $extra;
        $filas = Matricula::whereKey($matricula->getKey())
            ->whereIn('estado', array_map(fn (EstadoMatricula $e) => $e->value, $desde))
            ->update($cambios);
        if ($filas === 0) {
            throw new ReglaNegocioException($error);
        }
        $matricula->refresh();
    }

    /** RF-23: código de verificación de la ficha (no se puede adivinar sin la APP_KEY). */
    public static function codigoVerificacion(Matricula $matricula): string
    {
        $firma = strtoupper(substr(hash_hmac('sha256', 'matricula:'.$matricula->id, (string) (config('matriculas.ficha_hmac_key') ?: config('app.key'))), 0, 10));

        return str_pad((string) $matricula->id, 6, '0', STR_PAD_LEFT).'-'.$firma;
    }

    /** RF-23: devuelve la matrícula de un código válido, o null. */
    public static function porCodigo(string $codigo): ?Matricula
    {
        if (! preg_match('/^(\d{1,10})-([0-9A-F]{10})$/', strtoupper(trim($codigo)), $m)) {
            return null;
        }
        $matricula = Matricula::find((int) $m[1]);

        return $matricula && hash_equals(self::codigoVerificacion($matricula), strtoupper(trim($codigo))) ? $matricula : null;
    }

    /** RF-13: ficha de matrícula en PDF, solo para matrículas confirmadas. */
    public function generarFichaPdf(Matricula $matricula): DomPdf
    {
        if ($matricula->estado !== EstadoMatricula::CONFIRMADA) {
            throw new ReglaNegocioException('La ficha de matrícula solo se emite para matrículas confirmadas (RF-13).');
        }
        $matricula->load(['estudiante.programa', 'periodo', 'detallesActivos.curso']);
        $matricula->setRelation('detalles', $matricula->detallesActivos);

        $codigo = self::codigoVerificacion($matricula);
        $url = route('verificar', $codigo);
        $qr = (new QRCode(new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'svgAddXmlHeader' => true,
            'addQuietzone' => true,
            'quietzoneSize' => 1,
        ])))->render($url);

        return Pdf::loadView('pdf.ficha_matricula', compact('matricula', 'codigo', 'url', 'qr'));
    }
}
