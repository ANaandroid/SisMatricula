<?php

namespace App\Exports;

use App\Enums\EstadoPago;
use App\Enums\TipoDetalle;
use App\Models\Matricula;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * RF-28: lista de matriculados en CSV para abrir en Excel (base para el reporte al MINEDU).
 *
 * - CSV estándar (RFC 4180, separador coma, decimales con punto: configuración regional de Perú).
 * - UTF-8 con BOM para que Excel muestre bien las tildes y la «ñ».
 * - Se escribe por lotes en un stream: no carga todas las matrículas en memoria.
 * - Protege contra inyección de fórmulas (CSV injection) en los textos.
 */
class MatriculasCsv
{
    private const BOM = "\xEF\xBB\xBF";

    private const COLUMNAS = [
        'DNI', 'Apellidos', 'Nombres', 'Programa de estudios', 'Período', 'Ciclo', 'Estado',
        'N.° de cursos', 'Créditos', 'Cursos de repitencia', 'Fecha de matrícula', 'Monto pagado (S/)',
    ];

    public function __construct(private Builder $consulta)
    {
    }

    public function descargar(string $nombreArchivo): StreamedResponse
    {
        return response()->streamDownload(function () {
            $salida = fopen('php://output', 'w');
            fwrite($salida, self::BOM);
            fputcsv($salida, self::COLUMNAS, ',', '"', '');

            $this->consulta
                ->with(['estudiante.programa', 'periodo', 'detallesActivos.curso', 'pagos'])
                ->lazy(200)
                ->each(fn (Matricula $m) => fputcsv($salida, $this->fila($m), ',', '"', ''));

            fclose($salida);
        }, $nombreArchivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return list<string> */
    public function fila(Matricula $matricula): array
    {
        $detalles = $matricula->detallesActivos;
        $repitencia = $detalles->filter(fn ($d) => $d->tipo === TipoDetalle::REPITENCIA);
        $pagado = $matricula->pagos->filter(fn ($p) => $p->estado === EstadoPago::CONFIRMADO)->sum('monto');

        return [
            // ="…" conserva los ceros iniciales del DNI (Excel los quitaría al tratarlo como número).
            '="'.preg_replace('/\D/', '', $matricula->estudiante->dni).'"',
            self::texto($matricula->estudiante->apellidos),
            self::texto($matricula->estudiante->nombres),
            self::texto($matricula->estudiante->programa->nombre),
            self::texto($matricula->periodo->nombre),
            (string) $matricula->ciclo,
            $matricula->estado->label(),
            (string) $detalles->count(),
            (string) $detalles->sum(fn ($d) => $d->curso->creditos),
            self::texto($repitencia->map(fn ($d) => $d->curso->nombre)->sort()->implode(' | ')),
            $matricula->fecha_matricula->format('d/m/Y'),
            number_format((float) $pagado, 2, '.', ''),
        ];
    }

    /** Evita que Excel ejecute como fórmula un texto que empieza con =, +, -, @, tab o retorno. */
    public static function texto(?string $valor): string
    {
        $valor = trim((string) $valor);

        return preg_match('/^[=+\-@\t\r]/', $valor) ? "'".$valor : $valor;
    }
}
