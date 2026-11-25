@extends('layouts.panel')
@section('page_title', 'Reporte de ingresos')
@section('page_heading', 'Reporte de pagos e ingresos (RF-15)')
@section('page_actions')@php($consulta = array_map(fn ($v) => $v ?? '', request()->except('formato')))<a href="{{ route('reportes.ingresos', $consulta + ['formato' => 'pdf']) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> Exportar PDF</a>@stop

@section('page_content')
<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <x-select name="periodo_id" label="Período" :options="$periodos" :value="$periodoId" placeholder="Todos" col="col-md-4" />
        <div class="col-md-2"><button class="btn btn-primary">Ver</button></div>
    </form>
</div></div>
<div class="row g-3">
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body">
        <div class="text-muted small">Ingresos confirmados</div><div class="h2 mb-0">S/ {{ number_format($ingresos['total'], 2) }}</div>
        <div class="small text-muted">{{ $ingresos['cantidad'] }} pagos confirmados</div>
    </div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-header bg-body"><h2 class="h6 mb-0">Por concepto</h2></div>
        <ul class="list-group list-group-flush">@forelse ($ingresos['porTipo'] as $t => $v)<li class="list-group-item d-flex justify-content-between"><span>{{ $t }}</span><span>S/ {{ number_format($v, 2) }}</span></li>@empty<li class="list-group-item text-muted">Sin ingresos.</li>@endforelse</ul>
    </div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-header bg-body"><h2 class="h6 mb-0">Por programa</h2></div>
        <ul class="list-group list-group-flush">@forelse ($ingresos['porPrograma'] as $t => $v)<li class="list-group-item d-flex justify-content-between small"><span>{{ $t }}</span><span>S/ {{ number_format($v, 2) }}</span></li>@empty<li class="list-group-item text-muted">Sin ingresos.</li>@endforelse</ul>
    </div></div>
</div>
@stop
