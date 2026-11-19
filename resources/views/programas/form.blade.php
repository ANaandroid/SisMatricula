@extends('layouts.panel')
@section('page_title', 'Programa')
@section('page_heading', $programa->exists ? 'Editar programa' : 'Nuevo programa de estudios')

@section('page_content')
<form method="POST" action="{{ $programa->exists ? route('programas.update', $programa) : route('programas.store') }}" class="card shadow-sm">
    @csrf @if ($programa->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <x-input name="nombre" label="Nombre" :value="$programa->nombre" required maxlength="150" col="col-md-8" />
        <x-input name="duracion_ciclos" label="Duración (ciclos)" type="number" :value="$programa->duracion_ciclos" readonly col="col-md-4" />
        <div class="col-12">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea id="descripcion" name="descripcion" class="form-control" rows="3" maxlength="1000">{{ old('descripcion', $programa->descripcion) }}</textarea>
        </div>
        <x-check name="estado" label="Programa activo" :checked="$programa->estado" />
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('programas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
