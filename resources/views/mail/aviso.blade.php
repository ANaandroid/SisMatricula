<x-mail::message>
# Hola, {{ $nombre }}

@foreach ($lineas as $linea)
{{ $linea }}

@endforeach
@if ($url)
<x-mail::button :url="$url">
{{ $boton ?? 'Ir al sistema' }}
</x-mail::button>
@endif
@if ($nota)
<x-mail::panel>
{{ $nota }}
</x-mail::panel>
@endif

Atentamente,<br>
Sistema de Matrículas · IESTP «ESPINAR»

<small>Este es un correo automático; no lo responda. Ante cualquier duda acérquese a Secretaría Académica o Tesorería.</small>
</x-mail::message>
