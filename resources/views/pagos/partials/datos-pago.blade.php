@php($dp = \App\Models\Configuracion::datosPago())
<div class="card shadow-sm mt-3">
    <div class="card-header bg-body"><h2 class="h6 mb-0"><i class="bi bi-wallet2 me-1"></i> ¿Dónde pago?</h2></div>
    <div class="card-body small">
        @if ($dp['yape_numero'])
            <div class="d-flex gap-3 align-items-start">
                @if ($dp['pago_qr'])
                    <img src="{{ route('pagos.qr') }}?v={{ md5($dp['pago_qr']) }}" alt="QR de Yape/Plin" class="border rounded" style="width:140px;height:auto">
                @endif
                <div>
                    <div class="fw-semibold">Yape / Plin</div>
                    <div class="fs-5 font-monospace">{{ trim(chunk_split($dp['yape_numero'], 3, ' ')) }}</div>
                    @if ($dp['yape_titular'])<div class="text-muted">A nombre de: {{ $dp['yape_titular'] }}</div>@endif
                </div>
            </div>
        @endif
        @if ($dp['banco_cuenta'] || $dp['banco_cci'])
            <hr>
            <div class="fw-semibold">{{ $dp['banco_nombre'] ?: 'Depósito bancario' }}</div>
            @if ($dp['banco_cuenta'])<div>Cuenta: <span class="font-monospace">{{ $dp['banco_cuenta'] }}</span></div>@endif
            @if ($dp['banco_cci'])<div>CCI: <span class="font-monospace">{{ $dp['banco_cci'] }}</span></div>@endif
            @if ($dp['banco_titular'])<div class="text-muted">Titular: {{ $dp['banco_titular'] }}</div>@endif
        @endif
        @unless ($dp['yape_numero'] || $dp['banco_cuenta'] || $dp['banco_cci'])
            <p class="mb-0 text-muted">Consulte en Caja del IESTP los medios de pago.</p>
        @endunless
        <hr>
        <ol class="mb-0 ps-3">
            <li>Pague el monto <strong>exacto</strong>: S/ {{ number_format($total, 2) }}.</li>
            <li>En el mensaje o glosa escriba su <strong>DNI</strong>@isset($dni) ({{ $dni }})@endisset.</li>
            <li>Copie el <strong>N.° de operación</strong> y adjunte la captura o el voucher.</li>
        </ol>
        @if ($dp['pago_instrucciones'])<p class="mt-2 mb-0 text-muted">{{ $dp['pago_instrucciones'] }}</p>@endif
    </div>
</div>
