@foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $clave => $color)
    @if (session($clave))
        <div class="alert alert-{{ $color }} alert-dismissible fade show" role="alert">
            {{ session($clave) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif
@endforeach
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Revise los datos del formulario:</strong>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
