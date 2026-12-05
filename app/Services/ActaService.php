<?php

namespace App\Services;

use App\Enums\EstadoEstudiante;
use App\Enums\EstadoMatricula;
use App\Enums\EstadoPeriodo;
use App\Exceptions\ActaRechazadaException;
use App\Http\Requests\Api\ActaRequest;
use App\Models\ActaRecibida;
use App\Models\ClienteApi;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\Nota;
use App\Models\Periodo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * RF-30: registra las notas finales que envía el Sistema Académico en un acta.
 * - Todo o nada: si un solo estudiante no corresponde, no se registra ninguna nota.
 * - Idempotente: reenviar la misma acta (mismo código y mismas notas) devuelve el resultado anterior sin
 *   duplicar nada; el mismo código con otras notas se rechaza (una corrección es un acta rectificatoria nueva).
 * - Precedencia regular < recuperación < rectificatoria por estudiante, curso y período: un acta de menor
 *   precedencia que llega tarde (p. ej. una regular reintentada) no pisa una nota ya corregida; se rechaza (409).
 * - El código del acta es de quien la envió: otro cliente con el mismo código recibe 409.
 * - Cada nota pasa por NotaService::registrar(), así se aplican RB-13, RB-11, la auditoría y la ficha de notas.
 */
class ActaService
{
    public function __construct(private NotaService $notas, private AuditoriaService $auditoria) {}

    /**
     * @param  array{codigo: string, periodo_id: int, curso_id: int, tipo: string, notas: array<int, array{dni: string, nota: float|int|string}>}  $datos
     * @return array{acta: ActaRecibida, repetida: bool}
     */
    public function recibir(ClienteApi $cliente, array $datos): array
    {
        $huella = $this->huella($datos);
        if ($previa = $this->previa($cliente, $datos['codigo'], $huella)) {
            return ['acta' => $previa, 'repetida' => true];
        }

        $periodo = Periodo::findOrFail($datos['periodo_id']);
        $curso = Curso::findOrFail($datos['curso_id']);
        if ($periodo->estado === EstadoPeriodo::CERRADO) {
            throw new ActaRechazadaException('El período '.$periodo->nombre.' está cerrado: ya no recibe actas. Coordine con Secretaría Académica.');
        }

        $estudiantes = $this->validarEstudiantes($datos['notas'], $periodo, $curso);

        try {
            $acta = DB::transaction(function () use ($cliente, $datos, $huella, $periodo, $curso, $estudiantes) {
                // Se crea primero: si llega la misma acta dos veces a la vez, la clave única detiene a la segunda.
                $acta = ActaRecibida::create([
                    'codigo' => $datos['codigo'], 'cliente_api_id' => $cliente->id, 'periodo_id' => $periodo->id,
                    'curso_id' => $curso->id, 'tipo' => $datos['tipo'], 'total' => count($datos['notas']),
                    'huella' => $huella, 'resultado' => [],
                ]);

                // Dentro de la transacción: si se rechaza, el acta creada arriba también se deshace.
                $this->validarPrecedencia($datos, $periodo, $curso, $estudiantes);

                $filas = [];
                foreach ($datos['notas'] as $fila) {
                    $estudiante = $estudiantes[$fila['dni']];
                    $nota = $this->notas->registrar($estudiante, $curso, $periodo, (float) $fila['nota'], $acta->codigo);
                    $filas[] = [
                        'dni' => $estudiante->dni,
                        'nota' => (float) $nota->nota,
                        'estado' => $nota->estado->value,
                        'estudiante_estado' => $estudiante->refresh()->estado->value, // puede pasar a «retirado» (RB-11)
                    ];
                }
                $acta->update(['resultado' => $filas]);

                $this->auditoria->registrar('recibir_acta', $acta, $cliente->nombre.' · '.$curso->nombre.' · '
                    .$periodo->nombre.' · '.$datos['tipo'].' · '.count($filas).' notas');

                return $acta;
            });
        } catch (UniqueConstraintViolationException) {
            // Otra petición registró la misma acta un instante antes.
            if ($previa = $this->previa($cliente, $datos['codigo'], $huella)) {
                return ['acta' => $previa, 'repetida' => true];
            }
            throw new ActaRechazadaException('No se pudo registrar el acta '.$datos['codigo'].'. Intente de nuevo.', [], 409);
        }

        return ['acta' => $acta, 'repetida' => false];
    }

    /** Acta ya recibida con este código; si es de otro cliente o las notas son otras, se rechaza (409). */
    private function previa(ClienteApi $cliente, string $codigo, string $huella): ?ActaRecibida
    {
        $previa = ActaRecibida::where('codigo', $codigo)->first();
        if ($previa && $previa->cliente_api_id !== $cliente->id) {
            throw new ActaRechazadaException('El código de acta '.$codigo.' ya lo usó otro sistema. Use un código distinto.', [], 409);
        }
        if ($previa && ! hash_equals($previa->huella, $huella)) {
            throw new ActaRechazadaException('El acta '.$codigo.' ya fue recibida con otras notas. Para corregirla envíe un acta rectificatoria con un código nuevo.', [], 409);
        }

        return $previa;
    }

    /**
     * Cada DNI debe ser un estudiante con matrícula confirmada en el período y el curso activo en ella.
     *
     * @return array<string, Estudiante> estudiantes por DNI
     */
    private function validarEstudiantes(array $notas, Periodo $periodo, Curso $curso): array
    {
        $dnis = array_column($notas, 'dni');
        $estudiantes = Estudiante::whereIn('dni', $dnis)
            ->with(['matriculas' => fn ($q) => $q->where('periodo_id', $periodo->id)->with('detallesActivos')])
            ->get()
            ->keyBy('dni');

        $errores = [];
        foreach ($dnis as $dni) {
            $estudiante = $estudiantes->get($dni);
            $matricula = $estudiante?->matriculas->first();
            $motivo = match (true) {
                $estudiante === null => 'No existe un estudiante con ese DNI.',
                $estudiante->programa_id !== $curso->programa_id => 'El curso no es de su programa de estudios.',
                in_array($estudiante->estado, [EstadoEstudiante::INACTIVO, EstadoEstudiante::EGRESADO], true) => 'El estudiante figura como «'.$estudiante->estado->label().'».',
                $matricula === null => 'No tiene matrícula en el período '.$periodo->nombre.'.',
                $matricula->estado !== EstadoMatricula::CONFIRMADA => 'Su matrícula no está confirmada (estado: '.$matricula->estado->label().').',
                ! $matricula->detallesActivos->contains('curso_id', $curso->id) => 'No está matriculado en '.$curso->nombre.'.',
                default => null,
            };
            if ($motivo !== null) {
                $errores[] = ['dni' => $dni, 'motivo' => $motivo];
            }
        }

        if ($errores !== []) {
            throw new ActaRechazadaException('El acta no se registró: '.count($errores).' estudiante(s) no corresponden. Corrija y reenvíe.', $errores);
        }

        return $estudiantes->all();
    }

    /**
     * Ningún estudiante del acta puede tener ya, en este curso y período, una nota que vino en un acta
     * de mayor precedencia (regular < recuperación < rectificatoria). Las de igual precedencia sí se
     * reemplazan: una segunda rectificatoria corrige a la primera.
     *
     * @param  array<string, Estudiante>  $estudiantes
     */
    private function validarPrecedencia(array $datos, Periodo $periodo, Curso $curso, array $estudiantes): void
    {
        $mayores = array_slice(ActaRequest::TIPOS, array_search($datos['tipo'], ActaRequest::TIPOS, true) + 1);
        if ($mayores === []) {
            return; // rectificatoria: siempre corrige
        }
        $porId = collect($estudiantes)->keyBy('id');

        $superiores = Nota::query()
            ->join('actas_recibidas', 'actas_recibidas.codigo', '=', 'notas.acta_codigo')
            ->where('notas.curso_id', $curso->id)
            ->where('notas.periodo_id', $periodo->id)
            ->whereIn('notas.estudiante_id', $porId->keys())
            ->whereIn('actas_recibidas.tipo', $mayores)
            ->get(['notas.estudiante_id', 'actas_recibidas.codigo', 'actas_recibidas.tipo']);

        if ($superiores->isEmpty()) {
            return;
        }

        throw new ActaRechazadaException(
            'El acta '.$datos['codigo'].' ('.$datos['tipo'].') no se registró: '.$superiores->count()
            .' estudiante(s) ya tienen una nota de un acta posterior que no se puede reemplazar.',
            $superiores->map(fn ($n) => [
                'dni' => $porId[$n->estudiante_id]->dni,
                'motivo' => 'Ya tiene la nota del acta '.$n->codigo.' ('.$n->tipo.').',
            ])->values()->all(),
            409,
        );
    }

    /** Huella del contenido del acta, independiente del orden de las filas y del formato del número. */
    private function huella(array $datos): string
    {
        $notas = collect($datos['notas'])->map(fn ($f) => $f['dni'].':'.number_format((float) $f['nota'], 2, '.', ''))->sort()->implode(',');

        return hash('sha256', implode('|', [$datos['periodo_id'], $datos['curso_id'], $datos['tipo'], $notas]));
    }
}
