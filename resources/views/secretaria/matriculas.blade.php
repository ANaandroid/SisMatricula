@use('App\Enums\EstadoMatricula')
@extends('layouts.panel')
@section('page_title', 'Matrículas')
@section('page_heading', 'Matrículas (Secretaría Académica)')

@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2 align-items-end">
            <x-select name="periodo_id" label="Período" :options="$periodos" :value="$periodoId" :placeholder="null" col="col-md-3" />
            <x-select name="estado" label="Estado" :options="$estados + ['todos' => 'Todos']" :value="$estado" :placeholder="null" col="col-md-3" />
            <div class="col-md-2"><button class="btn btn-primary">Filtrar</button></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-cabecera"><tr><th>Estudiante</th><th>Programa</th><th>Ciclo</th><th>Cursos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
            <tbody>
            @forelse ($matriculas as $m)
                <tr>
                    <td>{{ $m->estudiante->nombreCompleto() }}<div class="small text-muted">DNI {{ $m->estudiante->dni }}</div></td>
                    <td class="small">{{ $m->estudiante->programa->nombre }}</td><td>{{ $m->ciclo }}</td><td>{{ $m->detalles_count }}</td>
                    <td><x-badge :estado="$m->estado" /></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('matriculas.show', $m) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                        @if ($m->estado === EstadoMatricula::PAGADA)
                            <form method="POST" action="{{ route('secretaria.matriculas.confirmar', $m) }}" class="d-inline" onsubmit="return confirm('¿Confirmar la matrícula de {{ e($m->estudiante->nombreCompleto()) }}? Se le avisará por correo y podrá descargar su ficha.')">@csrf @method('PATCH')
                                <button class="btn btn-sm btn-success"><i class="bi bi-check2-all"></i> Confirmar</button></form>
                            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#obs{{ $m->id }}">Observar</button>
                            <x-motivo-modal :id="'obs'.$m->id" :action="route('secretaria.matriculas.observar', $m)" titulo="Observar matrícula" boton="Observar" color="warning" />
                        @endif
                        @if ($m->estado === EstadoMatricula::ANULADA)
                            @can('menu-admin')
                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#reab{{ $m->id }}" title="Rehabilitar una matrícula anulada por error"><i class="bi bi-arrow-counterclockwise"></i> Reabrir</button>
                                <x-motivo-modal :id="'reab'.$m->id" :action="route('secretaria.matriculas.reabrir', $m)" titulo="Reabrir matrícula anulada" boton="Reabrir" color="secondary" />
                            @endcan
                        @else
                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#anu{{ $m->id }}">Anular</button>
                            <x-motivo-modal :id="'anu'.$m->id" :action="route('secretaria.matriculas.anular', $m)" titulo="Anular matrícula" boton="Anular" />
                        @endif
                    </td>
                </tr>
            @empty
                <x-vacio columnas="6" icono="journal-x" texto="No hay matrículas para el filtro elegido." />
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $matriculas->links() }}</div>
</div>
@stop
