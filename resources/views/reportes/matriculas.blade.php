@extends('layouts.panel')
@section('page_title', 'Reporte de matrículas')
@section('page_heading', 'Reporte de matrículas por período (RF-14)')
@section('page_actions')
    {{-- Los filtros vacíos («Todos») se conservan como "" para que la exportación no vuelva al período activo. --}}
    @php($consulta = array_map(fn ($v) => $v ?? '', request()->except('formato')))
    <a href="{{ route('reportes.matriculas.excel', $consulta) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet"></i> Exportar a Excel</a>
    <a href="{{ route('reportes.matriculas', $consulta + ['formato' => 'pdf']) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> Exportar PDF</a>
@stop

@section('page_content')
<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <x-select name="periodo_id" label="Período" :options="$periodos" :value="$filtros['periodo_id'] ?? null" placeholder="Todos" col="col-md-3" />
        <x-select name="programa_id" label="Programa" :options="$programas" :value="$filtros['programa_id'] ?? null" placeholder="Todos" col="col-md-4" />
        <x-select name="ciclo" label="Ciclo" :options="array_combine(range(1, 6), range(1, 6))" :value="$filtros['ciclo'] ?? null" placeholder="Todos" col="col-md-2" />
        <x-select name="estado" label="Estado" :options="$estados" :value="$filtros['estado'] ?? null" placeholder="Todos" col="col-md-2" />
        <div class="col-md-1"><button class="btn btn-primary w-100">Ver</button></div>
    </form>
</div></div>
<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">Total</div><div class="h3 mb-0">{{ $matriculas->total() }}</div></div></div></div>
    @foreach ($resumen as $estado => $total)
        <div class="col-md-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">{{ $estado }}</div><div class="h3 mb-0">{{ $total }}</div></div></div></div>
    @endforeach
</div>
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    @include('reportes._tabla_matriculas')
</div>@if ($matriculas->hasPages())<div class="card-footer bg-body">{{ $matriculas->links() }}</div>@endif</div>
@stop
