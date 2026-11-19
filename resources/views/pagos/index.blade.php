@extends('layouts.panel')
@section('page_title', 'Mis pagos')
@section('page_heading', 'Mis pagos')

@section('page_content')
<div class="card shadow-sm"><div class="card-body p-0 table-responsive">
    <table class="table table-hover mb-0">
        <thead class="table-light"><tr><th>Período</th><th>Concepto</th><th>Monto</th><th>Operación</th><th>Fecha</th><th>Estado</th></tr></thead>
        <tbody>
        @forelse ($pagos as $p)
            <tr><td>{{ $p->periodo->nombre }}</td><td>{{ $p->tipo->label() }}</td><td>S/ {{ number_format($p->monto, 2) }}</td><td>{{ $p->n_operacion }}</td>
                <td>{{ $p->fecha_pago->format('d/m/Y') }}</td><td><x-badge :estado="$p->estado" />@if ($p->motivo_rechazo)<div class="small text-danger">{{ $p->motivo_rechazo }}</div>@endif</td></tr>
        @empty
            <tr><td colspan="6" class="text-center py-4">Sin pagos registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div></div>
@stop
