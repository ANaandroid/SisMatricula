@extends('layouts.panel')
@section('page_title', 'Programas')
@section('page_heading', 'Programas de estudio')
@section('page_actions')<a href="{{ route('programas.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo programa</a>@stop

@section('page_content')
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-cabecera"><tr><th>Programa</th><th>Ciclos</th><th>Cursos</th><th>Estudiantes</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        @foreach ($programas as $p)
            <tr>
                <td class="fw-semibold">{{ $p->nombre }}</td><td>{{ $p->duracion_ciclos }}</td>
                <td><a href="{{ route('cursos.index', ['programa_id' => $p->id]) }}">{{ $p->cursos_count }}</a></td><td>{{ $p->estudiantes_count }}</td>
                <td><span class="badge text-bg-{{ $p->estado ? 'success' : 'secondary' }}">{{ $p->estado ? 'Activo' : 'Inactivo' }}</span></td>
                <td class="text-end">
                    <a href="{{ route('programas.edit', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <form method="POST" action="{{ route('programas.destroy', $p) }}" class="d-inline" onsubmit="return confirm('¿Eliminar el programa?')">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div></div>
@stop
