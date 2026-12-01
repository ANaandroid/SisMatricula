@extends('layouts.panel')
@section('page_title', 'Estudiante')
@section('page_heading', $estudiante->exists ? 'Editar estudiante' : 'Nuevo estudiante')

@section('page_content')
<form method="POST" action="{{ $estudiante->exists ? route('estudiantes.update', $estudiante) : route('estudiantes.store') }}" class="card shadow-sm">
    @csrf @if ($estudiante->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <h2 class="h6 text-muted mb-0">Datos personales</h2>
        <x-input name="dni" label="DNI" :value="$estudiante->dni" required inputmode="numeric" pattern="\d{8}" maxlength="8" col="col-md-4" />
        <x-input name="nombres" label="Nombres" :value="$estudiante->nombres" required maxlength="100" col="col-md-4" />
        <x-input name="apellidos" label="Apellidos" :value="$estudiante->apellidos" required maxlength="100" col="col-md-4" />
        <h2 class="h6 text-muted mb-0 mt-4">Datos académicos</h2>
        <x-select name="programa_id" label="Programa de estudios (RB-09)" :options="$programas" :value="$estudiante->programa_id" required />
        <x-select name="ciclo_actual" label="Ciclo actual" :options="array_combine(range(1, 6), range(1, 6))" :value="$estudiante->ciclo_actual" required col="col-md-3" />
        <x-input name="anio_ingreso" label="Año de ingreso" type="number" :value="$estudiante->anio_ingreso" required col="col-md-3" />
        <x-select name="tipo_ingreso" label="Tipo de ingreso" :options="$tipos" :value="$estudiante->tipo_ingreso?->value" required />
        <x-select name="estado" label="Estado" :options="$estados" :value="$estudiante->estado?->value" required />
        <h2 class="h6 text-muted mb-0 mt-4">Cuenta de acceso</h2>
        <x-input name="email" label="Correo electrónico" type="email" :value="$estudiante->user?->email" required autocomplete="off" />
        <x-input name="password" label="Contraseña {{ $estudiante->exists ? '(en blanco = sin cambio)' : 'inicial' }}" type="password" minlength="8" autocomplete="new-password" ayuda="Mínimo 8 caracteres, con letras y números." />
    </div>
    <div class="card-footer bg-body d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
        <a href="{{ route('estudiantes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@stop
