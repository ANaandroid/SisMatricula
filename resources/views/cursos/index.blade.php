@extends('layouts.panel')
@section('page_title', 'Cursos')
@section('page_heading', 'Cursos por programa y ciclo')
@section('page_actions')<a href="{{ route('cursos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo curso</a>@stop

@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2">
            <x-select name="programa_id" label="Programa" :options="$programas" :value="request('programa_id')" placeholder="Todos" col="col-md-6" />
            <x-select name="ciclo" label="Ciclo" :options="array_combine(range(1, 6), range(1, 6))" :value="request('ciclo')" placeholder="Todos" col="col-md-3" />
            <div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Filtrar</button><a href="{{ route('cursos.index') }}" class="btn btn-outline-secondary">Limpiar</a></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-light"><tr><th>Programa</th><th>Ciclo</th><th>Curso</th><th>Créditos</th><th>Horas</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($cursos as $c)
                <tr>
                    <td class="small">{{ $c->programa->nombre }}</td><td>{{ $c->ciclo }}</td><td>{{ $c->nombre }}</td><td>{{ $c->creditos }}</td><td>{{ $c->horas }}</td>
                    <td><span class="badge text-bg-{{ $c->estado ? 'success' : 'secondary' }}">{{ $c->estado ? 'Activo' : 'Inactivo' }}</span></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('cursos.edit', $c) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('cursos.destroy', $c) }}" class="d-inline" onsubmit="return confirm('¿Eliminar el curso?')">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-4">Sin cursos para el filtro elegido.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $cursos->links() }}</div>
</div>
@stop
