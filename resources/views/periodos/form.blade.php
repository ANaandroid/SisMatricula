@extends('layouts.panel')
@section('page_title', 'Período')
@section('page_heading', $periodo->exists ? 'Editar período '.$periodo->nombre : 'Nuevo período académico')

@section('page_content')
<form method="POST" action="{{ $periodo->exists ? route('periodos.update', $periodo) : route('periodos.store') }}" class="card shadow-sm">
    @csrf @if ($periodo->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="nombre" label="Nombre (AAAA-1 / AAAA-2)" :value="$periodo->nombre" required pattern="\d{4}-[12]" placeholder="2026-2" />
        <div class="col-md-6"></div>
        <x-input name="fecha_inicio" label="Inicio del período" type="date" :value="$periodo->fecha_inicio?->format('Y-m-d')" required />
        <x-input name="fecha_fin" label="Fin del período" type="date" :value="$periodo->fecha_fin?->format('Y-m-d')" required />
        <x-input name="fecha_inicio_matricula" label="Inicio de matrícula" type="date" :value="$periodo->fecha_inicio_matricula?->format('Y-m-d')" required />
        <x-input name="fecha_fin_matricula" label="Fin de matrícula" type="date" :value="$periodo->fecha_fin_matricula?->format('Y-m-d')" required />
        <div class="col-12 small text-muted">Las fechas de matrícula deben estar dentro del período. El período se crea inactivo; actívelo desde el listado.</div>
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('periodos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
