@extends('layouts.panel')
@section('page_title', 'Curso')
@section('page_heading', $curso->exists ? 'Editar curso' : 'Nuevo curso')

@section('page_content')
<form method="POST" action="{{ $curso->exists ? route('cursos.update', $curso) : route('cursos.store') }}" class="card shadow-sm">
    @csrf @if ($curso->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-select name="programa_id" label="Programa de estudios" :options="$programas" :value="$curso->programa_id" required />
        <x-input name="nombre" label="Nombre del curso" :value="$curso->nombre" required maxlength="150" />
        <x-select name="ciclo" label="Ciclo" :options="array_combine(range(1, 6), range(1, 6))" :value="$curso->ciclo" required col="col-md-4" />
        <x-input name="creditos" label="Créditos" type="number" min="1" max="10" :value="$curso->creditos" required col="col-md-4" />
        <x-input name="horas" label="Horas semanales" type="number" min="1" max="20" :value="$curso->horas" required col="col-md-4" />
        <x-check name="estado" label="Curso activo (se asigna en la matrícula en bloque)" :checked="$curso->estado" />
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('cursos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
