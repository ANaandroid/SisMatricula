@extends('layouts.panel')
@section('page_title', 'Cerrar período')
@section('page_heading', 'Cerrar el período '.$periodo->nombre)

@section('page_content')
<div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle"></i>
    Al cerrar el período, los estudiantes ya no podrán matricularse en él y se aplica el <b>avance de ciclo (RB-19)</b>:
    cada estudiante activo con matrícula <b>confirmada</b> pasa al ciclo siguiente, y quien terminó el último ciclo de su programa queda como <b>egresado</b>.
    Las matrículas pendientes, observadas o anuladas no avanzan.
</div>

@if ($sinNotas->isNotEmpty())
    <div class="alert alert-info">
        <p class="mb-2"><i class="bi bi-journal-x"></i> <b>{{ $sinNotas->count() }} curso(s) tienen estudiantes matriculados sin nota</b>
            (p. ej. el docente aún no envió el acta desde el Sistema Académico). Puede cerrar igual; las notas pueden llegar después solo si el período sigue abierto.</p>
        <ul class="mb-0 small">
            @foreach ($sinNotas->take(15) as $fila)
                <li>{{ $fila['curso']->programa->nombre }} · ciclo {{ $fila['curso']->ciclo }} · {{ $fila['curso']->nombre }}: faltan {{ $fila['faltan'] }} de {{ $fila['total'] }}</li>
            @endforeach
            @if ($sinNotas->count() > 15)<li>… y {{ $sinNotas->count() - 15 }} curso(s) más.</li>@endif
        </ul>
    </div>
@endif

<div class="row g-3">
    @foreach ([['Pasan al ciclo siguiente', $promover, 'arrow-up-circle', 'success', true], ['Egresan', $egresar, 'mortarboard', 'primary', false]] as [$titulo, $lista, $icono, $color, $conDestino])
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-{{ $icono }} text-{{ $color }}"></i> {{ $titulo }}</span>
                    <span class="badge text-bg-{{ $color }}">{{ $lista->count() }}</span>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-cabecera"><tr><th>Estudiante</th><th>Programa</th><th class="text-center">Ciclo</th></tr></thead>
                        <tbody>
                        @forelse ($lista as $m)
                            <tr>
                                <td>{{ $m->estudiante->nombreCompleto() }}</td>
                                <td class="small">{{ $m->estudiante->programa->nombre }}</td>
                                <td class="text-center text-nowrap">{{ $m->ciclo }}@if ($conDestino) → {{ $m->ciclo + 1 }}@endif</td>
                            </tr>
                        @empty
                            <x-vacio columnas="3" icono="people" texto="Ningún estudiante." />
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
</div>

<form method="POST" action="{{ route('periodos.cerrar', $periodo) }}" class="mt-3 d-flex gap-2"
      onsubmit="return confirm('¿Cerrar el período {{ $periodo->nombre }}? {{ $promover->count() }} estudiante(s) pasarán de ciclo y {{ $egresar->count() }} egresarán. No se puede deshacer desde el sistema.')">
    @csrf @method('PATCH')
    <button class="btn btn-dark"><i class="bi bi-lock"></i> Cerrar período y aplicar cambios</button>
    <a href="{{ route('periodos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</form>
@stop
