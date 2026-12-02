@extends('layouts.panel')
@section('page_title', 'Datos de pago')
@section('page_heading', 'Datos de pago que ve el estudiante')

@section('page_content')
<form method="POST" action="{{ route('configuracion.pagos.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-body"><h2 class="h6 mb-0"><i class="bi bi-phone me-1"></i> Yape / Plin</h2></div>
                <div class="card-body row g-3">
                    <x-input name="yape_numero" label="Número de celular" :value="$datos['yape_numero']" maxlength="9" placeholder="9XXXXXXXX" inputmode="numeric" />
                    <x-input name="yape_titular" label="Titular (como aparece en Yape)" :value="$datos['yape_titular']" maxlength="100" />
                </div>
            </div>
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-body"><h2 class="h6 mb-0"><i class="bi bi-bank me-1"></i> Cuenta bancaria (opcional)</h2></div>
                <div class="card-body row g-3">
                    <x-input name="banco_nombre" label="Banco" :value="$datos['banco_nombre']" maxlength="60" placeholder="Banco de la Nación" />
                    <x-input name="banco_titular" label="Titular de la cuenta" :value="$datos['banco_titular']" maxlength="100" />
                    <x-input name="banco_cuenta" label="N.° de cuenta" :value="$datos['banco_cuenta']" maxlength="30" />
                    <x-input name="banco_cci" label="CCI (20 dígitos)" :value="$datos['banco_cci']" maxlength="20" inputmode="numeric" />
                </div>
            </div>
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-body"><h2 class="h6 mb-0"><i class="bi bi-cash-stack me-1"></i> Montos (RB-12)</h2></div>
                <div class="card-body row g-3">
                    <x-input name="monto_ficha_notas" label="Ficha de notas (S/)" :value="number_format($montos['ficha_notas'], 2, '.', '')" type="number" step="0.01" min="0" required col="col-md-4" />
                    <x-input name="monto_matricula" label="Derecho de matrícula (S/)" :value="number_format($montos['matricula'], 2, '.', '')" type="number" step="0.01" min="0" required col="col-md-4" />
                    <x-input name="monto_repitencia_por_credito" label="Repitencia por crédito (S/)" :value="number_format($montos['repitencia_por_credito'], 2, '.', '')" type="number" step="0.01" min="0" required col="col-md-4" />
                    <p class="small text-muted mb-0">Los cambios se aplican a las matrículas que se registren desde ahora; las ya registradas conservan los montos con que se crearon.</p>
                </div>
            </div>
            <div class="card shadow-sm mt-3">
                <div class="card-body">
                    <label for="pago_instrucciones" class="form-label">Indicaciones adicionales</label>
                    <textarea id="pago_instrucciones" name="pago_instrucciones" rows="2" maxlength="500" class="form-control @error('pago_instrucciones') is-invalid @enderror" placeholder="Ej. Horario de atención de Caja: lunes a viernes de 8:00 a 13:00">{{ old('pago_instrucciones', $datos['pago_instrucciones']) }}</textarea>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-body"><h2 class="h6 mb-0"><i class="bi bi-qr-code me-1"></i> Imagen del QR de Yape/Plin</h2></div>
                <div class="card-body">
                    @if ($datos['pago_qr'])
                        <img src="{{ route('pagos.qr') }}?v={{ md5($datos['pago_qr']) }}" alt="QR de pago actual" class="img-fluid border rounded mb-2" style="max-height:220px">
                        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="quitar_qr" value="1" id="quitar_qr"><label class="form-check-label" for="quitar_qr">Quitar QR</label></div>
                    @else
                        <p class="text-muted small">Aún no se cargó un QR.</p>
                    @endif
                    <label for="pago_qr" class="form-label">{{ $datos['pago_qr'] ? 'Reemplazar imagen del QR' : 'Subir imagen del QR' }}</label>
                    <input type="file" id="pago_qr" name="pago_qr" accept=".jpg,.jpeg,.png" class="form-control @error('pago_qr') is-invalid @enderror">
                    @error('pago_qr')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <p class="small text-muted mt-2 mb-0">En Yape: «Mi QR» → descargar la imagen. JPG o PNG ≤ 1 MB.</p>
                </div>
            </div>
            <div class="alert alert-warning small mt-3"><i class="bi bi-exclamation-triangle me-1"></i> Verifique con Caja que los datos sean los oficiales del IESTP. El estudiante los verá en la pantalla de pago.</div>
            <button class="btn btn-primary w-100"><i class="bi bi-save"></i> Guardar</button>
        </div>
    </div>
</form>
@stop
