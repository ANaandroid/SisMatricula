@extends('layouts.panel')
@section('page_title', 'Registrar pago')
@section('page_heading', 'Registrar pago · Matrícula '.$matricula->periodo->nombre)

@section('page_content')
@if ($ampliacion)
    <div class="alert alert-info"><i class="bi bi-plus-circle me-1"></i> Pago de los cursos de repitencia agregados: no se vuelve a cobrar la matrícula ni la ficha de notas (RB-18).</div>
@endif
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Resumen y pago (montos fijados por el sistema)</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($conceptos as $tipo => $monto)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ \App\Enums\TipoPago::from($tipo)->label() }}</span><span>S/ {{ number_format($monto, 2) }}</span></li>
                @empty
                    <li class="list-group-item text-muted">No hay conceptos pendientes de pago.</li>
                @endforelse
                @if ($repitencias > 0 && $costoRepitencia <= 0)
                    <li class="list-group-item d-flex justify-content-between text-muted"><span>Cursos de repitencia ({{ $repitencias }})</span><span>monto no definido</span></li>
                @endif
                <li class="list-group-item d-flex justify-content-between fw-bold"><span>TOTAL A PAGAR</span><span>S/ {{ number_format(array_sum($conceptos), 2) }}</span></li>
            </ul>
        </div>
        @if ($conceptos)
            @include('pagos.partials.datos-pago', ['total' => array_sum($conceptos), 'dni' => $matricula->estudiante->dni])
        @endif
        <p class="small text-muted mt-2">Tesorería verificará su comprobante contra el estado de cuenta (RB-10).</p>
    </div>
    <div class="col-lg-7">
        @if ($conceptos)
        <form method="POST" action="{{ route('pagos.store') }}" enctype="multipart/form-data" class="card shadow-sm">
            @csrf
            <input type="hidden" name="matricula_id" value="{{ $matricula->id }}">
            <div class="card-body row g-3">
                <x-input name="n_operacion" label="N.° de operación" required maxlength="30" placeholder="Ej. 00123456" col="col-12" />
                <div class="col-12">
                    <label for="comprobante" class="form-label">Voucher (JPG, PNG o PDF ≤ 2 MB)</label>
                    <input type="file" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,.pdf" required class="form-control @error('comprobante') is-invalid @enderror">
                    @error('comprobante')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="card-footer bg-body"><button class="btn btn-primary"><i class="bi bi-send"></i> Registrar pago</button>
                <a href="{{ route('matriculas.show', $matricula) }}" class="btn btn-outline-secondary">Volver</a></div>
        </form>
        @endif
    </div>
</div>
@stop
