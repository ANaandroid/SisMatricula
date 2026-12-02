@use('App\Enums\EstadoPago')
@extends('layouts.panel')
@section('page_title', 'Pagos')
@section('page_heading', 'Bandeja de pagos (Tesorería)')

@section('page_content')
<div class="card shadow-sm">
    <div class="card-header bg-body">
        <form method="GET" class="row g-2 align-items-end">
            <x-select name="estado" label="Estado" :options="$estados + ['todos' => 'Todos']" :value="$estado" :placeholder="null" col="col-md-4" />
            <div class="col-md-2"><button class="btn btn-primary">Filtrar</button></div>
        </form>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-cabecera"><tr><th>Fecha</th><th>Estudiante</th><th>Concepto</th><th>Monto</th><th>N.° operación</th><th>Voucher</th><th>Estado</th><th class="text-end">Acción</th></tr></thead>
            <tbody>
            @forelse ($pagos as $p)
                <tr>
                    <td class="small">{{ $p->fecha_pago->format('d/m/Y H:i') }}</td>
                    <td>{{ $p->estudiante->nombreCompleto() }}<div class="small text-muted">DNI {{ $p->estudiante->dni }}</div></td>
                    <td>{{ $p->tipo->label() }}</td><td>S/ {{ number_format($p->monto, 2) }}</td><td>{{ $p->n_operacion }}</td>
                    <td><a href="{{ route('pagos.comprobante', $p) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-paperclip"></i> Ver</a></td>
                    <td><x-badge :estado="$p->estado" /></td>
                    <td class="text-end text-nowrap">
                        @if ($p->estado === EstadoPago::RECHAZADO)
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#reabrir{{ $p->id }}" title="Deshacer un rechazo equivocado"><i class="bi bi-arrow-counterclockwise"></i> Reabrir</button>
                            <x-motivo-modal :id="'reabrir'.$p->id" :action="route('pagos.reabrir', $p)" titulo="Reabrir pago rechazado" boton="Reabrir" color="secondary" />
                        @endif
                        @if ($p->estado === EstadoPago::PENDIENTE)
                            <form method="POST" action="{{ route('pagos.confirmar', $p) }}" class="d-inline">@csrf @method('PATCH')
                                <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Confirmar</button></form>
                            <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rechazo{{ $p->id }}"><i class="bi bi-x-lg"></i> Rechazar</button>
                            <x-motivo-modal :id="'rechazo'.$p->id" :action="route('pagos.rechazar', $p)" titulo="Rechazar pago" boton="Rechazar" />
                        @endif
                    </td>
                </tr>
            @empty
                <x-vacio columnas="8" icono="cash-coin" texto="No hay pagos en este estado." />
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-body">{{ $pagos->links() }}</div>
</div>
@stop
