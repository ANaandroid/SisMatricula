@use('App\Enums\EstadoEstudiante')
@extends('layouts.panel')
@section('page_title', 'Estudiantes')
@section('page_heading', 'Estudiantes')
@section('page_actions')<a href="{{ route('estudiantes.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> Nuevo estudiante</a>@stop

@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2 align-items-end">
            <x-input name="buscar" label="DNI o apellidos" :value="$buscar" col="col-md-5" />
            <x-select name="programa_id" label="Programa" :options="$programas" :value="request('programa_id')" placeholder="Todos" col="col-md-4" />
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary">Buscar</button><a href="{{ route('estudiantes.index') }}" class="btn btn-outline-secondary">Limpiar</a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-cabecera"><tr><th>DNI</th><th>Apellidos y nombres</th><th>Programa</th><th>Ciclo</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($estudiantes as $e)
                <tr>
                    <td>{{ $e->dni }}</td><td>{{ $e->nombreCompleto() }}</td><td class="small">{{ $e->programa->nombre }}</td><td>{{ $e->ciclo_actual }}</td>
                    <td><span class="badge text-bg-{{ $e->estado === EstadoEstudiante::ACTIVO ? 'success' : ($e->estado === EstadoEstudiante::RETIRADO ? 'danger' : 'secondary') }}">{{ $e->estado->label() }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('estudiantes.show', $e) }}" class="btn btn-sm btn-outline-info" title="Ficha y notas"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('estudiantes.edit', $e) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <x-vacio columnas="6" icono="people" texto="No se encontraron estudiantes." />
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $estudiantes->links() }}</div>
</div>
@stop
