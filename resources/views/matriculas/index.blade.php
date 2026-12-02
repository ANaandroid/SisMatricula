@use('App\Enums\EstadoMatricula')
@extends('layouts.panel')
@section('page_title', 'Historial')
@section('page_heading', 'Historial de matrículas')

@section('page_content')
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-cabecera"><tr><th>Período</th><th>Ciclo</th><th>Fecha</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
        <tbody>
        @forelse ($matriculas as $m)
            <tr>
                <td>{{ $m->periodo->nombre }}</td><td>{{ $m->ciclo }}</td><td>{{ $m->fecha_matricula->format('d/m/Y H:i') }}</td><td><x-badge :estado="$m->estado" /></td>
                <td class="text-end">
                    <a href="{{ route('matriculas.show', $m) }}" class="btn btn-sm btn-outline-primary">Detalle</a>
                    @if ($m->estado === EstadoMatricula::CONFIRMADA)<a href="{{ route('matriculas.ficha', $m) }}" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-pdf"></i> Ficha</a>@endif
                </td>
            </tr>
        @empty
            <x-vacio columnas="5" icono="journal-plus" texto="Aún no tiene matrículas." />
        @endforelse
        </tbody>
    </table>
</div></div>
@stop
