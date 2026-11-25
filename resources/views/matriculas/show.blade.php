@extends('layouts.panel')
@section('page_title', 'Matrícula')
@section('page_heading', 'Matrícula '.$matricula->periodo->nombre.' · '.$matricula->estudiante->nombreCompleto())
@section('page_actions')
    @if ($matricula->estado->value === 'confirmada' && auth()->user()->tieneRol('estudiante'))
        <a href="{{ route('matriculas.ficha', $matricula) }}" class="btn btn-success"><i class="bi bi-file-earmark-pdf"></i> Descargar ficha de matrícula</a>
    @endif
@stop

@section('page_content')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-body d-flex justify-content-between"><h2 class="h6 mb-0">Cursos matriculados · ciclo {{ $matricula->ciclo }}</h2><x-badge :estado="$matricula->estado" /></div>
            <div class="card-body p-0 table-responsive">
                <table class="table mb-0">
                    <thead class="table-light"><tr><th>Curso</th><th>Ciclo</th><th>Créd.</th><th>Tipo</th></tr></thead>
                    <tbody>
                    @foreach ($matricula->detalles->sortBy('curso.nombre') as $d)
                        <tr @class(['table-warning' => $d->pendiente_pago])><td>{{ $d->curso->nombre }}</td><td>{{ $d->curso->ciclo }}</td><td>{{ $d->curso->creditos }}</td>
                            <td>{{ $d->tipo->label() }}@if ($d->pendiente_pago) <span class="badge text-bg-warning">Pendiente de pago</span>@endif</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @if ($ampliacion)
            <div class="alert alert-warning mt-3 small mb-0">
                <i class="bi bi-hourglass-split me-1"></i> Los cursos marcados «Pendiente de pago» se suman a su matrícula y a su ficha cuando Tesorería confirme el pago de la repitencia (RB-18).
            </div>
        @endif
        @if ($matricula->observaciones)
            <div class="alert alert-{{ $matricula->estado->value === 'observada' ? 'danger' : 'secondary' }} mt-3">
                <strong>Observación:</strong> {{ $matricula->observaciones }}
                @if ($matricula->estado->value === 'observada' && auth()->user()->tieneRol('estudiante'))
                    <form method="POST" action="{{ route('matriculas.subsanar', $matricula) }}" class="mt-2">@csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-danger">Ya subsané la observación</button></form>
                @endif
            </div>
        @endif
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-body"><h2 class="h6 mb-0">Pagos</h2></div>
            <ul class="list-group list-group-flush small">
                @forelse ($matricula->pagos as $p)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between"><span>{{ $p->tipo->label() }} · S/ {{ number_format($p->monto, 2) }}</span><x-badge :estado="$p->estado" /></div>
                        <div class="text-muted">Op. {{ $p->n_operacion }} · {{ $p->fecha_pago->format('d/m/Y H:i') }} · <a href="{{ route('pagos.comprobante', $p) }}">voucher</a></div>
                        @if ($p->motivo_rechazo)<div class="text-danger">Motivo: {{ $p->motivo_rechazo }}</div>@endif
                    </li>
                @empty
                    <li class="list-group-item text-muted">Sin pagos registrados.</li>
                @endforelse
            </ul>
            @if (auth()->user()->tieneRol('estudiante') && ($puedeModificar || $puedeRetirar))
                <div class="card-footer bg-body small">
                    @if ($puedeModificar)
                        <a href="{{ route('matriculas.edit', $matricula) }}" class="btn btn-outline-primary w-100"><i class="bi bi-pencil-square"></i> Modificar cursos</a>
                    @endif
                    @if ($puedeRetirar)
                        <form method="POST" action="{{ route('matriculas.retirar-pago', $matricula) }}" onsubmit="return confirm('¿Retirar su pago en verificación? Deberá registrar un nuevo voucher.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger w-100"><i class="bi bi-arrow-counterclockwise"></i> Retirar pago</button>
                        </form>
                        <p class="text-muted mt-2 mb-0">Puede retirarlo mientras Tesorería no lo confirme; luego podrá modificar sus cursos (RB-16).</p>
                    @endif
                </div>
            @endif
            @if ($pendientes && $matricula->estado->value === 'pendiente' && auth()->user()->tieneRol('estudiante'))
                <div class="card-footer bg-body"><a href="{{ route('pagos.create', $matricula) }}" class="btn btn-primary w-100"><i class="bi bi-upload"></i> Registrar pago (S/ {{ number_format(array_sum($pendientes), 2) }})</a></div>
            @endif
            @if (auth()->user()->tieneRol('estudiante') && ($puedeAgregar || $ampliacion))
                <div class="card-footer bg-body small">
                    @if ($porPagarAmpliacion)
                        <a href="{{ route('pagos.create', $matricula) }}" class="btn btn-primary w-100"><i class="bi bi-upload"></i> Pagar repitencia agregada (S/ {{ number_format(array_sum($porPagarAmpliacion), 2) }})</a>
                        <form method="POST" action="{{ route('matriculas.repitencia.cancelar', $matricula) }}" class="mt-2" onsubmit="return confirm('¿Quitar los cursos de repitencia pendientes de pago?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-secondary w-100"><i class="bi bi-x-circle"></i> Ya no deseo esos cursos</button>
                        </form>
                    @elseif ($puedeAgregar)
                        <a href="{{ route('matriculas.repitencia', $matricula) }}" class="btn btn-outline-primary w-100"><i class="bi bi-plus-circle"></i> Agregar cursos de repitencia</a>
                        <p class="text-muted mt-2 mb-0">Puede llevar sus cursos desaprobados pagando solo la repitencia (RB-18).</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@stop
