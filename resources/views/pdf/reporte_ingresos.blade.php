<!doctype html>
<html lang="es"><head><meta charset="utf-8"><title>Reporte de ingresos</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
    h1 { font-size: 16px; margin: 0; } h2 { font-size: 13px; margin: 14px 0 6px; }
    .cab { border-bottom: 2px solid #1565C0; padding-bottom: 6px; margin-bottom: 10px; }
    .muted { color: #666; } table { width: 100%; border-collapse: collapse; }
    th { background: #1565C0; color: #fff; text-align: left; } th, td { border: 1px solid #90A4AE; padding: 4px 6px; }
    .datos td { border: none; padding: 2px 4px; } .firma { margin-top: 60px; text-align: center; }
</style></head><body>
<div class="cab"><h1>Reporte de pagos e ingresos</h1><div class="muted">Generado el {{ now()->format('d/m/Y H:i') }}</div></div>
<p><b>Ingresos confirmados:</b> S/ {{ number_format($ingresos['total'], 2) }} ({{ $ingresos['cantidad'] }} pagos)</p>
<h2>Por concepto</h2>
<table><thead><tr><th>Concepto</th><th>Monto (S/)</th></tr></thead><tbody>
@foreach ($ingresos['porTipo'] as $t => $v)<tr><td>{{ $t }}</td><td>{{ number_format($v, 2) }}</td></tr>@endforeach
</tbody></table>
<h2>Por programa</h2>
<table><thead><tr><th>Programa</th><th>Monto (S/)</th></tr></thead><tbody>
@foreach ($ingresos['porPrograma'] as $t => $v)<tr><td>{{ $t }}</td><td>{{ number_format($v, 2) }}</td></tr>@endforeach
</tbody></table>
</body></html>
