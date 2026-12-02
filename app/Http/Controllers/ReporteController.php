<?php

namespace App\Http\Controllers;

use App\Enums\EstadoMatricula;
use App\Exports\MatriculasCsv;
use App\Models\Periodo;
use App\Models\Programa;
use App\Services\AuditoriaService;
use App\Services\ReporteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** RF-14 y RF-15: reportes consolidados con exportación a PDF. */
class ReporteController extends Controller
{
    public function __construct(private ReporteService $reportes) {}

    /** M9: filas máximas de un PDF (DomPDF en hosting compartido); para más, el CSV va por lotes. */
    private const MAX_FILAS_PDF = 1500;

    public function matriculas(Request $request): Response|RedirectResponse
    {
        $filtros = $this->filtrosMatriculas($request);
        $pdf = $request->query('formato') === 'pdf';
        if ($pdf) {
            $total = $this->reportes->matriculas($filtros)->count();
            if (empty($filtros['periodo_id']) || $total > self::MAX_FILAS_PDF) {
                return redirect()->route('reportes.matriculas', $request->except('formato'))
                    ->with('error', 'El PDF se genera por período y hasta '.self::MAX_FILAS_PDF.' filas ('.$total.' con este filtro). Elija un período o use «Exportar a Excel».');
            }
        }
        $datos = [
            'matriculas' => $pdf ? $this->reportes->matriculas($filtros)->get() : $this->reportes->matriculas($filtros)->paginate(50)->withQueryString(),
            'resumen' => $this->reportes->resumenPorEstado($filtros),
            'filtros' => $filtros,
            'periodos' => Periodo::orderByDesc('fecha_inicio')->pluck('nombre', 'id'),
            'programas' => Programa::orderBy('nombre')->pluck('nombre', 'id'),
            'estados' => EstadoMatricula::options(),
        ];

        if ($pdf) {
            return Pdf::loadView('pdf.reporte_matriculas', $datos)->setPaper('a4', 'landscape')->download('reporte-matriculas.pdf');
        }

        return response()->view('reportes.matriculas', $datos);
    }

    /** RF-28: matriculados en CSV para Excel, con los mismos filtros del reporte. */
    public function exportarMatriculas(Request $request, AuditoriaService $auditoria): Response
    {
        $filtros = $this->filtrosMatriculas($request);
        $periodo = isset($filtros['periodo_id']) ? Periodo::find($filtros['periodo_id'])?->nombre : null;
        $nombre = 'matriculados-'.($periodo ?? 'todos').'-'.now()->format('Ymd-His').'.csv';

        $auditoria->registrar('exportar_matriculas', $request->user(), 'CSV · período '.($periodo ?? 'todos').' · '.$this->reportes->matriculas($filtros)->count().' fila(s)');

        return (new MatriculasCsv($this->reportes->matriculas($filtros)))->descargar($nombre);
    }

    /** Primera carga (sin parámetro): período activo. «Todos» envía periodo_id vacío = sin filtro. */
    private function filtrosMatriculas(Request $request): array
    {
        $request->validate([
            'periodo_id' => ['nullable', 'integer'],
            'programa_id' => ['nullable', 'integer'],
            'ciclo' => ['nullable', 'integer', 'between:1,6'],
            'estado' => ['nullable', Rule::enum(EstadoMatricula::class)],
        ]);
        $filtros = array_filter($request->only(['periodo_id', 'programa_id', 'ciclo', 'estado']), fn ($v) => $v !== null && $v !== '');
        if (! $request->has('periodo_id')) {
            $filtros['periodo_id'] = Periodo::activo()->value('id');
        }

        return $filtros;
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
