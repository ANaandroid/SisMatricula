@extends('layouts.panel')
@section('page_title', 'Estudiante')
@section('page_heading', $estudiante->nombreCompleto())
@section('page_actions')<a href="{{ route('estudiantes.edit', $estudiante) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>@stop

@section('page_content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm"><div class="card-body">
            <dl class="row mb-0 small">
                <dt class="col-5">DNI</dt><dd class="col-7">{{ $estudiante->dni }}</dd>
                <dt class="col-5">Programa</dt><dd class="col-7">{{ $estudiante->programa->nombre }}</dd>
                <dt class="col-5">Ciclo actual</dt><dd class="col-7">{{ $estudiante->ciclo_actual }}</dd>
                <dt class="col-5">Ingreso</dt><dd class="col-7">{{ $estudiante->anio_ingreso }} · {{ $estudiante->tipo_ingreso->label() }}</dd>
                <dt class="col-5">Correo</dt><dd class="col-7">{{ $estudiante->user->email }}</dd>
                <dt class="col-5">Estado</dt><dd class="col-7">{{ $estudiante->estado->label() }}</dd>
                <dt class="col-5">Desaprobados pendientes</dt><dd class="col-7 {{ $desaprobados->count() >= 4 ? 'text-danger fw-bold' : '' }}">{{ $desaprobados->count() }} / 4</dd>
            </dl>
        </div></div>

        <form method="POST" action="{{ route('notas.store', $estudiante) }}" class="card shadow-sm mt-3">
            @csrf
            <div class="card-header bg-body"><h2 class="h6 mb-0">Registrar nota (RF-20)</h2></div>
            <div class="card-body row g-2">
                <x-select name="curso_id" label="Curso" :options="$cursos->mapWithKeys(fn ($c) => [$c->id => 'C'.$c->ciclo.' · '.$c->nombre])" col="col-12" required />
                <x-select name="periodo_id" label="Período" :options="$periodos" col="col-7" required />
                <x-input name="nota" label="Nota (0–20)" type="number" step="0.01" min="0" max="20" col="col-5" required />
                <div class="col-12 small text-muted">Aprobado si la nota es ≥ 13 (RB-13). Con 5 cursos desaprobados pendientes el estudiante queda retirado (RB-11).</div>
            </div>
            <div class="card-footer bg-body"><button class="btn btn-primary btn-sm"><i class="bi bi-save"></i> Registrar</button></div>
        </form>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm"><div class="card-header bg-body"><h2 class="h6 mb-0">Historial de notas</h2></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead class="table-cabecera"><tr><th>Período</th><th>Ciclo</th><th>Curso</th><th>Nota</th><th>Estado</th></tr></thead>
                    <tbody>
                    @forelse ($estudiante->notas->sortBy([['periodo.fecha_inicio', 'desc'], ['curso.ciclo', 'asc']]) as $n)
                        <tr><td>{{ $n->periodo->nombre }}</td><td>{{ $n->curso->ciclo }}</td><td>{{ $n->curso->nombre }}</td><td>{{ number_format($n->nota, 2) }}@if ($n->acta_codigo) <i class="bi bi-cloud-arrow-down text-primary" title="Acta {{ $n->acta_codigo }} del Sistema Académico"></i>@endif</td>
                            <td><span class="badge text-bg-{{ $n->estaAprobado() ? 'success' : 'danger' }}">{{ $n->estado->label() }}</span></td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-3">Sin notas registradas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card shadow-sm mt-3"><div class="card-header bg-body"><h2 class="h6 mb-0">Matrículas</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($estudiante->matriculas as $m)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $m->periodo->nombre }} · ciclo {{ $m->ciclo }}</span>
                        <span><x-badge :estado="$m->estado" /> <a href="{{ route('matriculas.show', $m) }}" class="ms-2">Ver</a></span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">Sin matrículas.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@stop
