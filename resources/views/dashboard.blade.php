@use('App\Enums\EstadoEstudiante')
@extends('layouts.panel')
@section('page_title', 'Inicio')
@section('page_heading', 'Bienvenido, '.auth()->user()->name)

@section('page_content')
    <div class="alert alert-info border-0 shadow-sm">
        <i class="bi bi-calendar3 me-1"></i>
        @if ($periodo)
            Período activo: <strong>{{ $periodo->nombre }}</strong> · matrícula del
            {{ $periodo->fecha_inicio_matricula->format('d/m/Y') }} al {{ $periodo->fecha_fin_matricula->format('d/m/Y') }}
            ({{ $periodo->matriculaAbierta() ? 'abierta' : 'cerrada' }}).
        @else
            No hay un período académico activo.
        @endif
    </div>

    @isset($estudiante)
        @if ($estudiante?->estado !== EstadoEstudiante::RETIRADO)
            <x-progreso-matricula :matricula="$matricula" :periodo="$periodo" />
        @endif
        <div class="row g-3">
            <div class="col-md-4"><div class="card border-0 shadow-sm h-100 card-elevable"><div class="card-body">
                <div class="text-muted small">Programa</div>
                <div class="fw-semibold">{{ $estudiante?->programa->nombre ?? '—' }}</div>
                <div class="text-muted small mt-2">Ciclo actual</div><div class="fs-4">{{ $estudiante?->ciclo_actual }}</div>
            </div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm h-100 card-elevable"><div class="card-body">
                <div class="text-muted small">Matrícula del período</div>
                @if ($estudiante?->estado === EstadoEstudiante::RETIRADO)
                    <div class="my-2"><span class="badge text-bg-danger">Retirado (RB-11)</span></div>
                @elseif ($matricula)
                    <div class="my-2"><x-badge :estado="$matricula->estado" /></div>
                    <a href="{{ route('matriculas.show', $matricula) }}" class="btn btn-sm btn-outline-primary">Ver detalle</a>
                @else
                    <div class="my-2 text-muted">Sin matrícula</div>
                    <a href="{{ route('matriculas.create') }}" class="btn btn-sm btn-primary">Iniciar matrícula</a>
                @endif
            </div></div></div>
            <div class="col-md-4"><div class="card border-0 shadow-sm h-100 card-elevable"><div class="card-body">
                <div class="text-muted small">Cursos desaprobados pendientes</div>
                <div class="display-6 {{ $desaprobados >= 4 ? 'text-danger' : '' }}">{{ $desaprobados }} <small class="fs-6 text-muted">/ máx. 4</small></div>
                <div class="small text-muted">Con 5 pendientes el estudiante es retirado (RB-11).</div>
            </div></div></div>
        </div>
    @else
        <div class="row g-3">
            @foreach ([
                ['Estudiantes', $totales['estudiantes'], 'bi-people', 'primary'],
                ['Matrículas del período', $totales['matriculas'], 'bi-journal-text', 'info'],
                ['Matrículas confirmadas', $totales['confirmadas'], 'bi-check2-circle', 'success'],
                ['Pagadas por confirmar', $totales['por_confirmar'], 'bi-hourglass-split', 'warning'],
                ['Pagos por verificar', $totales['pagos_pendientes'], 'bi-cash-coin', 'danger'],
                ['Ingresos confirmados (S/)', number_format($totales['ingresos'], 2), 'bi-graph-up', 'secondary'],
            ] as [$texto, $valor, $icono, $color])
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100 card-elevable"><div class="card-body d-flex align-items-center gap-3">
                        <div class="stat-icon bg-{{ $color }}-subtle text-{{ $color }}"><i class="bi {{ $icono }} fs-4"></i></div>
                        <div><div class="text-muted small">{{ $texto }}</div><div class="h3 fw-semibold mb-0">{{ $valor }}</div></div>
                    </div></div>
                </div>
            @endforeach
        </div>
    @endisset
@stop
