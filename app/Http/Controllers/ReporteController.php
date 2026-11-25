<?php

namespace App\Http\Controllers;

use App\Enums\EstadoMatricula;
use App\Models\Periodo;
use App\Models\Programa;
use App\Services\ReporteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** RF-14 y RF-15: reportes consolidados con exportación a PDF. */
class ReporteController extends Controller
{
    public function __construct(private ReporteService $reportes)
    {
    }

    public function matriculas(Request $request): Response
    {
        $filtros = $request->only(['periodo_id', 'programa_id', 'ciclo', 'estado']);
        // Primera carga (sin parámetro): período activo. «Todos» envía periodo_id vacío = sin filtro.
        if (! $request->has('periodo_id')) {
            $filtros['periodo_id'] = Periodo::activo()->value('id');
        }
        $datos = [
            'matriculas' => $this->reportes->matriculas($filtros)->get(),
            'resumen' => $this->reportes->resumenPorEstado($filtros),
            'filtros' => $filtros,
            'periodos' => Periodo::orderByDesc('fecha_inicio')->pluck('nombre', 'id'),
            'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id'),
            'estados' => EstadoMatricula::options(),
        ];

        if ($request->query('formato') === 'pdf') {
            return Pdf::loadView('pdf.reporte_matriculas', $datos)->setPaper('a4', 'landscape')->download('reporte-matriculas.pdf');
        }

        return response()->view('reportes.matriculas', $datos);
    }

    public function ingresos(Request $request): Response
    {
        $periodoId = $request->has('periodo_id')
            ? ($request->integer('periodo_id') ?: null)
            : Periodo::activo()->value('id');
        $datos = [
            'ingresos' => $this->reportes->ingresos($periodoId),
            'periodos' => Periodo::orderByDesc('fecha_inicio')->pluck('nombre', 'id'),
            'periodoId' => $periodoId,
        ];

        if ($request->query('formato') === 'pdf') {
            return Pdf::loadView('pdf.reporte_ingresos', $datos)->download('reporte-ingresos.pdf');
        }

        return response()->view('reportes.ingresos', $datos);
    }
}
