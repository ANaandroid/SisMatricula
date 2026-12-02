@use('App\Enums\EstadoPeriodo')
@extends('layouts.panel')
@section('page_title', 'Períodos')
@section('page_heading', 'Períodos académicos')
@section('page_actions')<a href="{{ route('periodos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo período</a>@stop

@section('page_content')
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-cabecera"><tr><th>Período</th><th>Inicio – fin</th><th>Matrícula</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        @forelse ($periodos as $p)
            <tr>
                <td class="fw-semibold">{{ $p->nombre }}</td>
                <td>{{ $p->fecha_inicio->format('d/m/Y') }} – {{ $p->fecha_fin->format('d/m/Y') }}</td>
                <td>{{ $p->fecha_inicio_matricula->format('d/m/Y') }} – {{ $p->fecha_fin_matricula->format('d/m/Y') }}</td>
                <td><span class="badge text-bg-{{ $p->estado === EstadoPeriodo::ACTIVO ? 'success' : ($p->estado === EstadoPeriodo::CERRADO ? 'dark' : 'secondary') }}">{{ $p->estado->label() }}</span></td>
                <td class="text-end text-nowrap">
                    @if ($p->estado === EstadoPeriodo::CERRADO)
                        <span class="small text-muted me-1"><i class="bi bi-lock-fill"></i> Cerrado</span>
                    @elseif ($p->estado !== EstadoPeriodo::ACTIVO)
                        <form method="POST" action="{{ route('periodos.activar', $p) }}" class="d-inline" onsubmit="return confirm('¿Activar el período {{ $p->nombre }}? Los demás períodos quedarán inactivos (RB-14).')">@csrf @method('PATCH')
                            <button class="btn btn-sm btn-success" title="Activar (RB-14)"><i class="bi bi-play-fill"></i> Activar</button></form>
                    @else
                        <a href="{{ route('periodos.cerrar.confirmar', $p) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-lock"></i> Cerrar</a>
                    @endif
                    <a href="{{ route('periodos.edit', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    <form method="POST" action="{{ route('periodos.destroy', $p) }}" class="d-inline" onsubmit="return confirm('¿Eliminar el período {{ $p->nombre }}? Esta acción no se puede deshacer.')">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" aria-label="Eliminar período {{ $p->nombre }}"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        @empty
            <x-vacio columnas="5" icono="calendar-x" texto="Sin períodos registrados." />
        @endforelse
        </tbody>
    </table>
</div><div class="card-footer bg-body">{{ $periodos->links() }}</div></div>
@stop
