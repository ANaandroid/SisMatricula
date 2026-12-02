@extends('layouts.panel')
@section('page_title', 'Revisar matrícula')
@section('page_heading', 'Revise su matrícula '.$periodo->nombre.' · Ciclo '.$estudiante->ciclo_actual)

@section('page_content')
<div class="d-flex gap-2 mb-3 flex-wrap">
    <span class="badge rounded-pill text-bg-primary p-2">1. Cursos asignados</span>
    <span class="badge rounded-pill text-bg-primary p-2">2. Repitencia</span>
    <span class="badge rounded-pill text-bg-primary p-2">3. Revisar</span>
    <span class="badge rounded-pill bg-body-tertiary text-body border p-2">4. Pago</span>
    <span class="badge rounded-pill bg-body-tertiary text-body border p-2">5. Confirmación</span>
</div>

<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i> Aún <strong>no</strong> se registró su matrícula. Revise los cursos y montos; si algo no es correcto pulse «Volver».</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Cursos que llevará</h2></div>
            <div class="card-body p-0 table-responsive">
                <table class="table mb-0">
                    <thead class="table-cabecera"><tr><th>Curso</th><th>Ciclo</th><th>Créd.</th><th>Tipo</th></tr></thead>
                    <tbody>
                    @foreach ($cursos as $c)
                        <tr><td>{{ $c->nombre }}</td><td>{{ $c->ciclo }}</td><td>{{ $c->creditos }}</td><td>Regular</td></tr>
                    @endforeach
                    @foreach ($repitencia as $c)
                        <tr class="table-warning"><td>{{ $c->nombre }}</td><td>{{ $c->ciclo }}</td><td>{{ $c->creditos }}</td><td>Repitencia</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @if ($desaprobados->isNotEmpty() && $repitencia->isEmpty())
            <div class="alert alert-light border mt-3 mb-0"><i class="bi bi-info-circle me-1"></i> Tiene {{ $desaprobados->count() }} curso(s) desaprobado(s) y no eligió ninguno para llevar en repitencia.</div>
        @endif
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Total a pagar (RB-12)</h2></div>
            <ul class="list-group list-group-flush small">
                @foreach ($montos as $tipo => $monto)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ \App\Enums\TipoPago::from($tipo)->label() }}</span><span>S/ {{ number_format($monto, 2) }}</span></li>
                @endforeach
                <li class="list-group-item d-flex justify-content-between fw-semibold"><span>Total</span><span>S/ {{ number_format(array_sum($montos), 2) }}</span></li>
            </ul>
        </div>
        <form method="POST" action="{{ $accion }}" class="mt-3">
            @csrf
            @foreach ($repitencia as $c)<input type="hidden" name="cursos_repitencia[]" value="{{ $c->id }}">@endforeach
            <button class="btn btn-primary w-100"><i class="bi bi-check2-circle"></i> Confirmar y continuar al pago</button>
        </form>
        <form method="GET" action="{{ $volver }}" class="mt-2">
            @foreach ($repitencia as $c)<input type="hidden" name="cursos_repitencia[]" value="{{ $c->id }}">@endforeach
            <button class="btn btn-outline-secondary w-100"><i class="bi bi-arrow-left"></i> Volver</button>
        </form>
        <p class="small text-muted mt-2">Después de confirmar, aún podrá modificar sus cursos mientras no registre su pago, o corregir su comprobante mientras Tesorería no lo revise (RB-16).</p>
    </div>
</div>
@stop
