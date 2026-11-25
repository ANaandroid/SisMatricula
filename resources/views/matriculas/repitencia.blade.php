@extends('layouts.panel')
@section('page_title', 'Agregar repitencia')
@section('page_heading', 'Agregar cursos de repitencia · Matrícula '.$matricula->periodo->nombre)

@section('page_content')
<div class="alert alert-info"><i class="bi bi-info-circle me-1"></i> Su matrícula ya está pagada. Elija los cursos desaprobados que desea llevar este período: <strong>solo pagará la repitencia</strong> (créditos × S/ {{ number_format($porCredito, 2) }}), sin volver a pagar la matrícula ni la ficha de notas (RB-18).</div>

<form method="POST" action="{{ route('matriculas.repitencia.agregar', $matricula) }}">
    @csrf
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-body"><h2 class="h6 mb-0">Cursos desaprobados que aún no lleva (RF-10, RB-07)</h2></div>
                <div class="card-body">
                    @foreach ($disponibles as $c)
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="cursos_repitencia[]" value="{{ $c->id }}" id="rep{{ $c->id }}" data-monto="{{ \App\Services\MatriculaService::costoRepitencia($c->creditos) }}" @checked(in_array($c->id, old('cursos_repitencia', [])))>
                            <label class="form-check-label" for="rep{{ $c->id }}">{{ $c->nombre }} <span class="text-muted small">(ciclo {{ $c->ciclo }} · {{ $c->creditos }} créd.@if ($porCredito > 0) · S/ {{ number_format(\App\Services\MatriculaService::costoRepitencia($c->creditos), 2) }}@endif)</span></label>
                        </div>
                    @endforeach
                    @error('cursos_repitencia')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between fw-bold"><span>Total a pagar</span><span id="total">S/ 0.00</span></div>
                    <p class="small text-muted mb-0 mt-2">Los cursos se suman a su matrícula y a su ficha cuando Tesorería confirme el pago.</p>
                </div>
            </div>
            <button class="btn btn-primary w-100 mt-3"><i class="bi bi-arrow-right-circle"></i> Agregar y continuar al pago</button>
            <a href="{{ route('matriculas.show', $matricula) }}" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
        </div>
    </div>
</form>
<script>
    (() => {
        const casillas = document.querySelectorAll('input[name="cursos_repitencia[]"]');
        const total = document.getElementById('total');
        const calcular = () => {
            let suma = 0;
            casillas.forEach(c => { if (c.checked) suma += parseFloat(c.dataset.monto); });
            total.textContent = 'S/ ' + suma.toFixed(2);
        };
        casillas.forEach(c => c.addEventListener('change', calcular));
        calcular();
    })();
</script>
@stop
