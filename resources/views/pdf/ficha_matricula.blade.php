<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Ficha de matrícula</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
    h1 { font-size: 16px; margin: 0; } h2 { font-size: 13px; margin: 14px 0 6px; }
    .cab { border-bottom: 2px solid #1565C0; padding-bottom: 6px; margin-bottom: 10px; }
    .muted { color: #666; } table { width: 100%; border-collapse: collapse; }
    th { background: #1565C0; color: #fff; text-align: left; } th, td { border: 1px solid #90A4AE; padding: 4px 6px; }
    .datos td { border: none; padding: 2px 4px; } .firma { margin-top: 60px; text-align: center; }
</style></head><body>
<div class="cab">
    <h1>IESTP «ESPINAR» · FICHA DE MATRÍCULA</h1>
    <div class="muted">Período {{ $matricula->periodo->nombre }} · Emitida el {{ now()->format('d/m/Y H:i') }}</div>
</div>
<table class="datos">
    <tr><td><b>Estudiante:</b> {{ $matricula->estudiante->nombreCompleto() }}</td><td><b>DNI:</b> {{ $matricula->estudiante->dni }}</td></tr>
    <tr><td><b>Programa:</b> {{ $matricula->estudiante->programa->nombre }}</td><td><b>Ciclo:</b> {{ $matricula->ciclo }}</td></tr>
    <tr><td><b>Estado:</b> {{ $matricula->estado->label() }}</td><td><b>N.° de matrícula:</b> {{ str_pad($matricula->id, 6, '0', STR_PAD_LEFT) }}</td></tr>
</table>
<h2>Cursos matriculados</h2>
<table>
    <thead><tr><th>#</th><th>Curso</th><th>Ciclo</th><th>Créditos</th><th>Horas</th><th>Tipo</th></tr></thead>
    <tbody>
    @foreach ($matricula->detalles->sortBy('curso.nombre')->values() as $i => $d)
        <tr><td>{{ $i + 1 }}</td><td>{{ $d->curso->nombre }}</td><td>{{ $d->curso->ciclo }}</td><td>{{ $d->curso->creditos }}</td><td>{{ $d->curso->horas }}</td><td>{{ $d->tipo->label() }}</td></tr>
    @endforeach
    <tr><td colspan="3"><b>Total</b></td><td><b>{{ $matricula->detalles->sum(fn ($d) => $d->curso->creditos) }}</b></td><td><b>{{ $matricula->detalles->sum(fn ($d) => $d->curso->horas) }}</b></td><td></td></tr>
    </tbody>
</table>
<div class="firma">______________________________<br>Secretaría Académica</div>
</body></html>
