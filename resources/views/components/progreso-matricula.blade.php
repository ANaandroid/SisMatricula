<div class="card border-0 shadow-sm mb-3">
    <div class="card-body p-4">
        <div class="mb-4">
            <h2 class="h6 mb-0 text-uppercase text-body-secondary fw-semibold" style="letter-spacing:.05em">
                <i class="bi bi-signpost-split me-1" aria-hidden="true"></i> Tu matrícula paso a paso
            </h2>
        </div>

        <ol class="progreso mb-4" aria-label="Progreso de la matrícula">
            @foreach ($pasos as $paso)
                <li class="{{ $paso['estado'] }}" @if ($paso['estado'] === 'actual' || $paso['estado'] === 'alerta') aria-current="step" @endif>
                    <div class="punto">
                        <i class="bi {{ match ($paso['estado']) { 'hecho' => 'bi-check-lg', 'alerta' => 'bi-exclamation-lg', default => $paso['icono'] } }}" aria-hidden="true"></i>
                    </div>
                    <div class="etiqueta">{{ $paso['titulo'] }}</div>
                    <div class="detalle">{{ $paso['detalle'] }}</div>
                    <span class="visually-hidden">({{ ['hecho' => 'completado', 'actual' => 'paso actual', 'alerta' => 'requiere atención', 'pendiente' => 'pendiente'][$paso['estado']] }})</span>
                </li>
            @endforeach
        </ol>

        <div class="alert alert-{{ $tono }} border-0 d-flex flex-column flex-md-row align-items-md-center gap-3 mb-0">
            <div class="flex-grow-1">{{ $mensaje }}</div>
            @if ($acciones)
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($acciones as $accion)
                        <a href="{{ $accion['url'] }}" class="btn btn-sm btn-{{ $accion['estilo'] }}">
                            <i class="bi {{ $accion['icono'] }} me-1" aria-hidden="true"></i>{{ $accion['texto'] }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
