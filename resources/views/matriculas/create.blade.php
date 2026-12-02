@extends('layouts.panel')
@section('page_title', 'Mi matrícula')
@section('page_heading', 'Matrícula '.$periodo->nombre.' · Ciclo '.$estudiante->ciclo_actual.' · Matrícula en bloque')

@section('page_content')
<div class="d-flex gap-2 mb-3 flex-wrap">
    <span class="badge rounded-pill text-bg-primary p-2">1. Cursos asignados</span>
    <span class="badge rounded-pill text-bg-primary p-2">2. Repitencia</span>
    <span class="badge rounded-pill bg-body-tertiary text-body border p-2">3. Pago</span>
    <span class="badge rounded-pill bg-body-tertiary text-body border p-2">4. Confirmación</span>
</div>

@isset($matricula)
    <div class="alert alert-info"><i class="bi bi-pencil-square me-1"></i> Está modificando su matrícula: vuelva a elegir sus cursos de repitencia. Los montos se recalculan solos (RB-16).</div>
@endisset
<form method="POST" action="{{ isset($matricula) ? route('matriculas.update', $matricula) : route('matriculas.revisar') }}">
    @csrf
    @isset($matricula) @method('PUT') @endisset
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-body"><h2 class="h6 mb-0">Cursos del ciclo {{ $estudiante->ciclo_actual }} (asignados automáticamente · RB-02, RF-09)</h2></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table mb-0">
                        <thead class="table-cabecera"><tr><th>Curso</th><th>Créd.</th><th>Horas</th><th>Tipo</th></tr></thead>
                        <tbody>
                        @foreach ($cursos as $c)
                            <tr><td>{{ $c->nombre }}</td><td>{{ $c->creditos }}</td><td>{{ $c->horas }}</td><td>Regular</td></tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr class="fw-semibold"><td>Total: {{ $cursos->count() }} cursos regulares</td><td>{{ $cursos->sum('creditos') }}</td><td>{{ $cursos->sum('horas') }}</td><td></td></tr></tfoot>
                    </table>
                </div>
            </div>
            @if ($ficha)
                <div class="alert alert-light border mt-3 mb-0">
                    <i class="bi bi-file-earmark-text me-1"></i> Su ficha de notas del período {{ $ficha->periodo->nombre }} fue generada automáticamente (RF-08).
                    <a href="{{ route('fichas.notas', $ficha) }}" target="_blank">Ver ficha de notas (PDF)</a>
                </div>
            @else
                <div class="alert alert-light border mt-3 mb-0"><i class="bi bi-info-circle me-1"></i> Estudiante ingresante: no requiere ficha de notas (RB-03).</div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-body"><h2 class="h6 mb-0">Cursos desaprobados (opcional · RB-06, RB-07)</h2></div>
                <div class="card-body">
                    @forelse ($desaprobados as $c)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="cursos_repitencia[]" value="{{ $c->id }}" id="rep{{ $c->id }}" @checked(in_array($c->id, old('cursos_repitencia', $elegidos ?? (array) request('cursos_repitencia', []))))>
                            <label class="form-check-label" for="rep{{ $c->id }}">{{ $c->nombre }} <span class="text-muted small">(ciclo {{ $c->ciclo }} · {{ $c->creditos }} créd.@if ($montos['repitencia_por_credito'] > 0) · S/ {{ number_format(\App\Services\MatriculaService::costoRepitencia($c->creditos), 2) }}@endif)</span></label>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No tiene cursos desaprobados pendientes.</p>
                    @endforelse
                    @if ($desaprobados->isNotEmpty())
                        <p class="small text-muted mb-0 mt-2">Puede llevarlos ahora (pago aparte según los créditos de cada curso) o postergarlos hasta que vuelvan a dictarse.</p>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm mt-3">
                <div class="card-header bg-body"><h2 class="h6 mb-0">Montos (fijados por el sistema · RB-12)</h2></div>
                <ul class="list-group list-group-flush small">
                    @unless ($esIngresante)<li class="list-group-item d-flex justify-content-between"><span>Ficha de notas</span><span>S/ {{ number_format($montos['ficha_notas'], 2) }}</span></li>@endunless
                    <li class="list-group-item d-flex justify-content-between"><span>Derecho de matrícula</span><span>S/ {{ number_format($montos['matricula'], 2) }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span>Repitencia (por crédito del curso)</span>
                        <span>{{ $montos['repitencia_por_credito'] > 0 ? 'S/ '.number_format($montos['repitencia_por_credito'], 2) : 'no definido' }}</span></li>
                </ul>
            </div>
            @isset($matricula)
                <button class="btn btn-primary w-100 mt-3"><i class="bi bi-save"></i> Guardar cambios y continuar al pago</button>
                <a href="{{ route('matriculas.show', $matricula) }}" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
            @else
                <button class="btn btn-primary w-100 mt-3"><i class="bi bi-arrow-right-circle"></i> Siguiente: revisar mi matrícula</button>
            @endisset
        </div>
    </div>
</form>
@stop
