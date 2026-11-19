<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Ficha de notas</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
    h1 { font-size: 16px; margin: 0; } h2 { font-size: 13px; margin: 14px 0 6px; }
    .cab { border-bottom: 2px solid #1565C0; padding-bottom: 6px; margin-bottom: 10px; }
    .muted { color: #666; } table { width: 100%; border-collapse: collapse; }
    th { background: #1565C0; color: #fff; text-align: left; } th, td { border: 1px solid #90A4AE; padding: 4px 6px; }
    .datos td { border: none; padding: 2px 4px; } .firma { margin-top: 60px; text-align: center; }
</style></head><body>
<div class="cab">
    <h1>IESTP «ESPINAR» · FICHA DE NOTAS</h1>
    <div class="muted">Período {{ $ficha->periodo->nombre }} · Generada el {{ $ficha->generada_en->format('d/m/Y H:i') }}</div>
</div>
<table class="datos">
    <tr><td><b>Estudiante:</b> {{ $ficha->estudiante->nombreCompleto() }}</td><td><b>DNI:</b> {{ $ficha->estudiante->dni }}</td></tr>
    <tr><td colspan="2"><b>Programa:</b> {{ $ficha->estudiante->programa->nombre }}</td></tr>
</table>
<h2>Calificaciones</h2>
<table>
    <thead><tr><th>Curso</th><th>Ciclo</th><th>Nota</th><th>Condición</th></tr></thead>
    <tbody>
    @forelse ($ficha->notas() as $n)
        <tr><td>{{ $n->curso->nombre }}</td><td>{{ $n->curso->ciclo }}</td><td>{{ number_format($n->nota, 2) }}</td><td>{{ $n->estado->label() }}</td></tr>
    @empty
        <tr><td colspan="4">Sin notas registradas en el período.</td></tr>
    @endforelse
    </tbody>
</table>
<p><b>Promedio:</b> {{ $ficha->promedio() !== null ? number_format($ficha->promedio(), 2) : '—' }} · Nota mínima aprobatoria: 13</p>
</body></html>
